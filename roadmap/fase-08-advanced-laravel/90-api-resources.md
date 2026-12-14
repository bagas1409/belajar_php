# 90. API Resources

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Mengembalikan model Eloquent langsung lewat `return response()->json($product);` memang cepat, tapi berbahaya dan berantakan. Pertama, semua kolom tabel—termasuk kolom internal atau data sensitif yang lupa disembunyikan—bisa ikut terkirim ke client. Kedua, struktur JSON menjadi terikat erat dengan nama kolom database: kalau kamu mengganti nama kolom di PostgreSQL, aplikasi React dan Expo milikmu langsung rusak.

**API Resources** bertindak sebagai lapisan penerjemah antara Model database dan output JSON. Tanpa lapisan ini, respons API dan format error validasi (`422`) akan tidak konsisten antar endpoint, membuat developer frontend (termasuk dirimu sendiri saat menulis `axios` atau `TanStack Query`) pusing menebak struktur datanya.

---

## 2. Analogi Dunia Nyata

Bayangkan **kotak kemasan produk sebelum dikirim ke pembeli**.

Di gudang pabrik, barang masih punya label internal pabrik, harga modal, catatan cacat produksi, dan nomor rak gudang. Sebelum dikirim ke pelanggan, bagian pengemasan memindahkan barang ke kotak yang rapi, hanya menempelkan informasi yang boleh dilihat pembeli (nama produk, harga jual, kategori), lalu menyusunnya dalam format kemasan yang seragam.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Barang mentah di gudang beserta catatan internal | Model Eloquent (`Product`, `Category`) |
| Bagian pengemasan & kotak rapi | `JsonResource` (`ProductResource`) |
| Kardus besar berisi banyak kotak + nomor halaman | `ResourceCollection` + `meta` & `links` pagination |
| Brosur tambahan yang hanya diselipkan jika diminta | `whenLoaded('category')` & `when(...)` |
| Formulir komplain standar kalau ada syarat kurang | Format error JSON konsisten (`422` per kolom, `404`, `500`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 7 (Blade) / JavaScript | Di Laravel (API Resources) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| Blade: Memilih field yang ditampilkan di HTML | `ProductResource::toArray()` memilih field untuk JSON | **SAMA tujuannya:** Mengontrol penuh apa yang boleh dilihat client. |
| JS: `products.map(p => ({ id: p.id, name: p.title }))` | `ProductResource::collection($products)` | **BERBEDA:** `::collection()` otomatis mempertahankan `meta` & `links` saat inputnya hasil `paginate()`! |
| Fase 6: `$hidden = ['password']` di Model | `ProductResource` (whitelist eksplisit di satu tempat) | **MENJEBAK!** Mengandalkan `$hidden` di Model berisiko lupa saat menambah kolom baru; API Resource memakai *whitelist* (hanya yang ditulis yang keluar). |

---

## 4. Konsep Inti, Langkah demi Langkah

### Membuat `JsonResource` dan `ResourceCollection`
Buat resource dengan perintah Artisan:
```bash
php artisan make:resource ProductResource
php artisan make:resource CategoryResource
```

Di dalam `app/Http/Resources/ProductResource.php`:
```php
<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'price' => $this->price,
            'formatted_price' => 'Rp ' . number_format($this->price, 0, ',', '.'),
            'stock' => $this->stock,
            // Hanya tampilkan jika relasi 'category' sudah di-eager load!
            'category' => new CategoryResource($this->whenLoaded('category')),
            // Kolom bersyarat: hanya tampil untuk admin
            'cost_price' => $this->when($request->user()?->role === 'admin', $this->cost_price),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
```
Penjelasan baris per baris:
- `$this->id`, `$this->name`, dll. otomatis membaca properti model `Product` yang sedang dibungkus.
- `$this->whenLoaded('category')` sangat krusial! Jika controller memakai `Product::with('category')`, field `category` akan muncul. Jika tidak di-load, field `category` **tidak akan ikut memicu query N+1** dan otomatis dihilangkan dari JSON.
- `$this->when(kondisi, nilai)` menyembunyikan field sensitif (misal `cost_price` / harga modal) dari user biasa.

### `meta` dan `links` pada Pagination
Jika controller mengembalikan:
```php
$products = Product::with('category')->paginate(10);
return ProductResource::collection($products);
```
Laravel otomatis menghasilkan struktur JSON standar:
```json
{
  "data": [
    { "id": 1, "name": "Kopi Arabika", "price": 85000, "category": { "id": 2, "name": "Minuman" } }
  ],
  "links": {
    "first": "http://127.0.0.1:8000/api/v1/products?page=1",
    "last": "http://127.0.0.1:8000/api/v1/products?page=5",
    "prev": null,
    "next": "http://127.0.0.1:8000/api/v1/products?page=2"
  },
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 10,
    "total": 48
  }
}
```
Jika butuh struktur koleksi khusus (misal menambah `"currency": "IDR"` di tingkat root), kamu bisa membuat `php artisan make:resource ProductCollection` (`extends ResourceCollection`).

### Format Error Konsisten (`422` dan Exception ke JSON)
Saat validasi gagal di API (dengan header `Accept: application/json`), Laravel otomatis membalas `422` dengan format:
```json
{
  "message": "The name field is required. (and 1 more error)",
  "errors": {
    "name": ["Nama produk wajib diisi."],
    "price": ["Harga minimal 1000."]
  }
}
```
Agar semua endpoint `/api/*` **selalu** mengembalikan JSON bahkan saat terjadi `404 ModelNotFoundException` atau error tak terduga (walau client lupa mengirim `Accept: application/json`), atur di `bootstrap/app.php`:

```php
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

->withExceptions(function (Exceptions $exceptions) {
    $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
        return $request->is('api/*') || $request->expectsJson();
    });

    $exceptions->render(function (NotFoundHttpException $e, Request $request) {
        if ($request->is('api/*')) {
            return response()->json([
                'message' => 'Data yang diminta tidak ditemukan.',
            ], 404);
        }
    });
})
```

---

## 5. Studi Kasus Utama: Katalog Produk untuk Web React & App Expo

**Situasi:**
Kita menyediakan endpoint katalog produk (`GET /api/v1/products` dan `POST /api/v1/products`) untuk dikonsumsi oleh aplikasi web React (memakai `axios` + `TanStack Query`) dan aplikasi mobile Expo. Kita ingin harga modal (`cost_price`) tidak pernah bocor ke pembeli, relasi `category` dimuat aman tanpa N+1, dan format error `422` tampil rapi per kolom di form React/Expo.

### Tebak dulu
1. Apa yang terjadi pada output JSON `ProductResource` jika di controller kita menulis `Product::paginate(10)` **tanpa** `->with('category')`?
2. Mengapa di React / TanStack Query kita perlu membaca `response.data.data` (dua kali `.data`) saat memakai `axios`?

> **Jawaban Tebak Dulu:**
> 1. Berkat `$this->whenLoaded('category')`, kunci `"category"` tidak muncul sama sekali di JSON dan tidak memicu N+1 query.
> 2. `.data` pertama adalah isi body HTTP dari `axios`, sedangkan `.data` kedua adalah wrapper `"data": [...]` bawaan Laravel API Resource.

### Implementasi Lengkap

**Backend (`app/Http/Controllers/Api/V1/ProductController.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = Product::query()
            ->with('category:id,name,slug')
            ->when($request->query('search'), fn ($q, $s) => $q->where('name', 'ILIKE', "%{$s}%"))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:1000'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $product = Product::create($validated)->load('category:id,name,slug');

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }
}
```
*(Perhatikan `ILIKE` digunakan karena database kita PostgreSQL untuk pencarian case-insensitive!)*

**Frontend React / Expo (`src/hooks/useProducts.js` dengan Axios + TanStack Query):**
```javascript
import axios from 'axios';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';

const api = axios.create({
  baseURL: 'http://127.0.0.1:8000/api/v1',
  headers: { Accept: 'application/json' },
});

export function useProducts(page = 1, search = '') {
  return useQuery({
    queryKey: ['products', page, search],
    queryFn: async () => {
      const res = await api.get('/products', { params: { page, search } });
      return res.data; // Berisi { data: [...], meta: {...}, links: {...} }
    },
  });
}

export function useCreateProduct() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: (payload) => api.post('/products', payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['products'] });
    },
    onError: (error) => {
      if (error.response?.status === 422) {
        // Konsisten: error.response.data.errors berisi { name: [...], price: [...] }
        console.log('Validasi gagal per kolom:', error.response.data.errors);
      }
    },
  });
}
```

---

## 6. Cek di Browser / Terminal / Database

1. **Uji `GET /api/v1/products?page=1` di terminal (`curl`) atau Postman:**
   Pastikan `cost_price` tidak muncul untuk user biasa, dan `meta.current_page` serta `links.next` muncul.
2. **Uji `GET /api/v1/products/99999` (ID tidak ada):**
   Pastikan status `404` dengan JSON `{"message": "Data yang diminta tidak ditemukan."}`, bukan halaman HTML.
3. **Di React DevTools / Tab Network Browser:**
   Periksa response JSON dari endpoint `/api/v1/products` dan pastikan saat form kosong dikirim, status `422` mengembalikan objek `errors` per nama field.

---

## 7. Kesalahan Umum

1. **Mengakses `$this->category->name` langsung di Resource tanpa `whenLoaded`**
   - **Salah:** `'category_name' => $this->category->name,`
   - **Gejala:** Kena `LazyLoadingViolationException` atau N+1 query saat meloop 50 produk.
   - **Benar:** `'category' => new CategoryResource($this->whenLoaded('category')),` atau `'category_name' => $this->whenLoaded('category', fn () => $this->category->name),`.

2. **Mengubah `ProductResource::collection($products)` menjadi `->toArray()` manual lalu dibungkus `response()->json()`**
   - **Salah:** `return response()->json(['data' => ProductResource::collection($products)]);`
   - **Gejala:** Kunci `meta` dan `links` untuk pagination hilang!
   - **Benar:** Langsung `return ProductResource::collection($products);` dari controller.

3. **Memakai `LIKE` alih-alih `ILIKE` di PostgreSQL untuk pencarian**
   - **Salah:** `->where('name', 'LIKE', "%kopi%")` saat data di DB berjudul `"Kopi Arabika"`.
   - **Gejala:** Data tidak ditemukan karena `LIKE` di PostgreSQL bersifat *case-sensitive* (membedakan huruf besar/kecil).
   - **Benar:** Gunakan `ILIKE` di PostgreSQL agar pencarian tidak memedulikan huruf besar/kecil.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** API Resource adalah pertahanan terakhir agar kolom sensitif (seperti `password`, `remember_token`, `cost_price`, `internal_notes`) tidak pernah bocor ke publik lewat API.
- **Keterkaitan:** Dengan API Resource + Sanctum yang rapi, backend Laravel kamu sekarang 100% siap dihubungkan dengan frontend React maupun aplikasi Expo. Di materi berikutnya (**91. Database Transactions**), kita akan mengamankan operasi kritis seperti transfer saldo dan pemesanan stok terakhir dari serangan *race condition*.

---

## 9. Latihan Bertingkat

**Kasus Baru:** API **Daftar Artikel Blog** (`Article`: `id`, `user_id`, `title`, `slug`, `body`, `is_published`, `internal_review_note`).

- **Level 1 (Mudah):** Buat `ArticleResource` yang hanya mengekspos `id`, `title`, `slug`, `body`, dan `published_at` (format ISO 8601), tanpa membocorkan `internal_review_note`.
- **Level 2 (Sedang):** Tambahkan relasi `author` memakai `UserResource` (hanya `id` dan `name`) dengan `whenLoaded('author')`, dan tampilkan `internal_review_note` hanya jika `$request->user()?->role === 'editor'`.
- **Level 3 (Menantang):** Tanpa kerangka kode, buat endpoint `GET /api/v1/articles` dengan pagination 10 item per halaman dan pencarian judul (`ILIKE` di PostgreSQL), lalu tulis fungsi `fetchArticles(page, search)` dengan `axios` di JS yang mengembalikan data dan metadata pagination-nya.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Gunakan `$this->created_at?->toIso8601String()`.
- Level 2: Gunakan `$this->when($request->user()?->role === 'editor', $this->internal_review_note)`.
- Level 3: Gunakan `ArticleResource::collection($articles)` langsung sebagai return value controller.

</details>

---

## 10. Cek Pemahaman

1. Mengapa mengembalikan model Eloquent langsung (`return $product;`) di API berbahaya meskipun kita sudah memakai `$hidden`?
2. Apa fungsi `$this->whenLoaded('category')` di dalam `ProductResource`?
3. Jelaskan dengan kata-katamu sendiri: kenapa `ProductResource::collection($products)` sebaiknya langsung di-return dari controller alih-alih dibungkus ulang dengan `response()->json()`?
4. Bagaimana cara memastikan endpoint `/api/*` selalu membalas JSON saat terjadi error `404` atau `500`?
5. Apa perbedaan `LIKE` dan `ILIKE` di PostgreSQL saat membuat fitur pencarian API?

---

## 11. Ringkasan Cepat

- `JsonResource` memformat satu model; `Resource::collection()` memformat banyak model sekaligus menjaga `meta` dan `links` pagination.
- Selalu gunakan **whitelist** di `toArray()` agar kolom sensitif tidak pernah bocor.
- Pakai `$this->whenLoaded('relasi')` untuk mencegah N+1 query saat relasi belum di-load.
- Pakai `$this->when(kondisi, nilai)` untuk kolom yang hanya boleh dilihat role tertentu.
- Atur `shouldRenderJsonWhen` di `bootstrap/app.php` agar semua error di `/api/*` selalu berbentuk JSON.
- Format error validasi `422` Laravel (`message` + `errors` per kolom) bisa langsung dipakai di `onError` Axios / TanStack Query.
- **Materi berikutnya:** **91. Database Transactions** — memastikan operasi ubah banyak tabel sekaligus (seperti checkout & transfer saldo) bersifat atomik dan aman dari *race condition*.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1 & 2 (`app/Http/Resources/ArticleResource.php`):**
```php
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'title' => $this->title,
        'slug' => $this->slug,
        'body' => $this->body,
        'author' => new UserResource($this->whenLoaded('author')),
        'internal_review_note' => $this->when(
            $request->user()?->role === 'editor',
            $this->internal_review_note
        ),
        'published_at' => $this->created_at?->toIso8601String(),
    ];
}
```

**Level 3 (Controller & JS):**
```php
// ArticleController@index
public function index(Request $request): AnonymousResourceCollection
{
    $articles = Article::query()
        ->with('author:id,name')
        ->where('is_published', true)
        ->when($request->query('search'), fn ($q, $s) => $q->where('title', 'ILIKE', "%{$s}%"))
        ->latest()
        ->paginate(10);

    return ArticleResource::collection($articles);
}
```
```javascript
export async function fetchArticles(page = 1, search = '') {
  const { data } = await api.get('/articles', { params: { page, search } });
  return data; // { data: [...], meta: {...}, links: {...} }
}
```

</details>
