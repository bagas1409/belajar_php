# 94. Caching

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Halaman beranda toko online sering menampilkan hal yang sama untuk ribuan pengunjung: daftar 10 produk terpopuler, daftar kategori, dan statistik total transaksi. Menjalankan query agregat (`SUM`, `COUNT`, `JOIN`) berulang kali ke PostgreSQL setiap kali ada 1 orang membuka halaman beranda adalah pemborosan besar yang bisa membuat database kewalahan.

**Caching** menyimpan hasil perhitungan berat itu di tempat penyimpanan cepat (memori atau tabel cache) selama jangka waktu tertentu (**TTL**). Kalau kamu tidak paham caching—dan terutama cara menghapusnya saat data berubah (**cache invalidation**)—aplikasi kamu bisa sangat lambat saat ramai, atau sebaliknya: menampilkan data basi (harga lama yang sudah diubah admin!).

---

## 2. Analogi Dunia Nyata

Bayangkan **papan tulis menu "Best Seller Hari Ini" di depan kafe**.

Setiap kali ada pelanggan bertanya "Apa menu paling laris?", pelayan tidak perlu berlari ke ruang arsip untuk menghitung ribuan struk penjualan selama sebulan terakhir. Cukup tulis hasilnya sekali di papan tulis (**Cache**) dan perbarui setiap 1 jam sekali (**TTL**). Namun, jika tiba-tiba ada menu yang stoknya habis atau harganya naik, manajer harus langsung menghapus papan tulis itu (**Cache Invalidation**) agar pelanggan tidak melihat info basi!

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Menghitung ribuan struk dari awal | Query berat PostgreSQL (`JOIN`, `withCount`, `SUM`) |
| Papan tulis di depan kasir | `Cache::remember('home.popular_products', ...)` |
| Jam berlaku papan tulis (misal 60 menit) | **TTL** (Time To Live) |
| Menghapus papan tulis saat harga berubah | **Cache Invalidation** (`Cache::forget(...)`) |
| Info harga lama yang lupa dihapus | **Stale Data** (jebakan data basi) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di React (TanStack Query) / HTTP | Di Laravel (Server-side Caching) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| TanStack Query: `staleTime: 60000` (cache di memori browser 1 user) | `Cache::remember('key', 3600, fn () => ...)` (cache di server untuk **SEMUA** user) | **BERBEDA:** Cache di server menghemat beban PostgreSQL untuk ribuan pengunjung sekaligus! |
| `queryClient.invalidateQueries(['products'])` | `Cache::forget('home.popular_products')` | **SAMA tujuannya:** Menghapus cache lama ketika ada perubahan data (`store`/`update`/`delete`). |
| `localStorage` | Cache Driver (`database`, `file`, `redis`) | **MENJEBAK!** Jangan pernah menyimpan data spesifik milik user tertentu ke dalam cache key global tanpa menyertakan `user_id` di key-nya! |

---

## 4. Konsep Inti, Langkah demi Langkah

### Driver Cache di Laravel 13
Di `.env`, `CACHE_STORE` default di Laravel 13 adalah `database` (memakai tabel `cache`).
- **`database`**: Menyimpan data ter-serialize di tabel PostgreSQL `cache`. Mudah dipakai tanpa instalasi tambahan.
- **`file`**: Menyimpan file cache di `storage/framework/cache/data`.
- **`redis`**: Menyimpan di RAM (paling cepat untuk produksi dan mendukung **Cache Tags**).

### `Cache::remember()` dan TTL
`Cache::remember($key, $ttl, $callback)` bekerja dengan logika: "Cek apakah `$key` ada di cache. Jika ada, kembalikan langsung tanpa menjalankan `$callback`. Jika tidak ada atau sudah kedaluwarsa, jalankan `$callback`, simpan hasilnya selama `$ttl`, lalu kembalikan."

```php
use Illuminate\Support\Facades\Cache;

$popularProducts = Cache::remember('home.popular_products', now()->addMinutes(30), function () {
    return Product::with('category:id,name')
        ->withCount('orderItems')
        ->orderByDesc('order_items_count')
        ->take(8)
        ->get();
});
```
Penjelasan baris per baris:
- `'home.popular_products'` adalah nama kunci unik cache.
- `now()->addMinutes(30)` adalah TTL (Time To Live) selama 30 menit.
- Closure di parameter ketiga **hanya dijalankan** saat cache kosong/kedaluwarsa.

### Invalidasi Cache (Bagian Tersulit!)
Ada ungkapan terkenal di dunia pemrograman: *"Hanya ada dua hal sulit di ilmu komputer: penamaan variabel dan cache invalidation."*

Jika admin mengubah harga produk, pengunjung harus langsung melihat harga baru tanpa menunggu TTL 30 menit habis. Caranya: hapus cache tersebut di Controller atau Model Observer!
```php
Cache::forget('home.popular_products');
```

### Cache Tags (Bila Didukung Driver)
Jika kamu punya banyak variasi cache (misal halaman 1, halaman 2, filter kategori A), sulit menghapusnya satu per satu dengan `Cache::forget()`. Dengan Redis/Memcached, kamu bisa memberi label (tag):
```php
// Menyimpan dengan tag 'products'
Cache::tags(['products'])->remember("products.page.{$page}", 600, fn () => ...);

// Menghapus SEMUA cache yang bertag 'products' sekaligus!
Cache::tags(['products'])->flush();
```
> **Peringatan Jujur:** Cache Tags **TIDAK didukung** oleh driver `file` dan `database` (akan melempar error `This cache store does not support tagging`). Gunakan hanya jika `CACHE_STORE=redis` atau `memcached`.

### Perintah Optimasi Cache Laravel (`config`, `route`, `view`) & Efek Sampingnya
Saat aplikasi siap tayang di server produksi, Laravel punya perintah untuk mengompilasi semua file konfigurasi, route, dan template Blade menjadi satu file cepat:
```bash
php artisan optimize
# Atau satu per satu:
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
**Efek samping yang wajib kamu tahu:**
1. Setelah `config:cache` dijalankan, Laravel **berhenti membaca file `.env` secara langsung**! Setiap pemanggilan `env('NAMA_VAR')` di luar folder `config/` akan mengembalikan **`null`**. Selalu baca `.env` lewat `config('app.name')`, bukan `env('APP_NAME')` di controller/view!
2. `route:cache` akan gagal jika ada route memakai Closure (`Route::get('/', fn () => ...)`). Semua route sebaiknya mengarah ke Controller.
3. Jangan jalankan `config:cache` saat masih development di laptop, karena perubahan `.env` tidak akan terbaca sebelum kamu menjalankan `php artisan optimize:clear`.

### HTTP Caching Singkat
Selain cache data di server, server juga bisa memberi tahu browser agar menyimpan response menggunakan header `Cache-Control` atau `ETag` (misal untuk file aset Vite yang namanya sudah ber-hash seperti `app-x8f92.js`, browser boleh menyimpannya selama 1 tahun).

---

## 5. Studi Kasus Utama: Halaman Beranda dengan Statistik Berat & Produk Populer

**Situasi:**
Halaman beranda aplikasi toko kita menampilkan 3 metrik statistik (total produk, total pelanggan, total omzet bulan ini) dan 8 produk terpopuler. Tanpa cache, setiap pengunjung memicu 4 query berat. Kita akan meng-cache keduanya dan otomatis menghapus cache ketika ada produk diubah oleh admin.

### Tebak dulu
1. Jika admin mengubah nama sebuah produk, tapi kita lupa memanggil `Cache::forget('home.popular_products')`, apa yang dilihat pengunjung di halaman beranda?
2. Apa yang terjadi jika kita menjalankan `php artisan config:cache` di laptop, lalu kita mengedit `DB_DATABASE` di `.env` tanpa menjalankan `config:clear`?

> **Jawaban Tebak Dulu:**
> 1. Pengunjung masih melihat **nama produk yang lama (data basi)** sampai masa TTL cache habis.
> 2. Laravel tetap memakai nilai database yang lama dari file cache `bootstrap/cache/config.php` sampai kita menjalankan `php artisan config:clear` (atau `optimize:clear`).

### Implementasi Lengkap

**1. Controller Beranda (`app/Http/Controllers/HomeController.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $stats = Cache::remember('home.stats', now()->addMinutes(15), function (): array {
            return [
                'total_products' => Product::count(),
                'total_customers' => User::where('role', 'customer')->count(),
                'monthly_revenue' => (int) Order::where('status', 'paid')
                    ->whereMonth('created_at', now()->month)
                    ->sum('total_amount'),
            ];
        });

        $popularProducts = Cache::remember('home.popular_products', now()->addMinutes(30), function () {
            return Product::query()
                ->with('category:id,name')
                ->where('stock', '>', 0)
                ->latest()
                ->take(8)
                ->get();
        });

        return view('home', compact('stats', 'popularProducts'));
    }
}
```

**2. Invalidasi Otomatis via Observer (`app/Observers/ProductObserver.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    public function saved(Product $product): void
    {
        $this->clearProductCaches();
    }

    public function deleted(Product $product): void
    {
        $this->clearProductCaches();
    }

    private function clearProductCaches(): void
    {
        Cache::forget('home.popular_products');
        Cache::forget('home.stats');
    }
}
```
Daftarkan `#[ObservedBy([ProductObserver::class])]` di atas `class Product extends Model`. Event `saved` otomatis terpanggil baik saat `create` maupun `update`!

---

## 6. Cek di Browser / Terminal / Database

1. **Uji cache hit vs cache miss di `php artisan tinker`:**
   ```php
   DB::enableQueryLog();
   // Panggilan ke-1 (Cache Miss: query SQL dijalankan)
   Cache::remember('test.count', 60, fn () => \App\Models\Product::count());
   count(DB::getQueryLog()); // 1

   // Panggilan ke-2 (Cache Hit: 0 query SQL!)
   DB::flushQueryLog();
   Cache::remember('test.count', 60, fn () => \App\Models\Product::count());
   count(DB::getQueryLog()); // 0
   ```
2. **Bersihkan seluruh cache saat debugging:**
   ```bash
   php artisan cache:clear
   php artisan optimize:clear
   ```

---

## 7. Kesalahan Umum

1. **Memakai cache key yang sama untuk data pribadi tiap user**
   - **Salah:** `Cache::remember('my_orders', 300, fn () => auth()->user()->orders);`
   - **Gejala:** User B melihat daftar pesanan milik User A! Ini celah keamanan privasi fatal.
   - **Benar:** Sertakan ID user di key: `Cache::remember("user.{$userId}.orders", 300, ...)`.

2. **Menggunakan `env()` langsung di Controller/Service setelah `config:cache`**
   - **Salah:** `$apiKey = env('PAYMENT_KEY');` di dalam `PaymentService`.
   - **Gejala:** Berjalan normal di lokal, tapi tiba-tiba bernilai `null` di server produksi setelah `php artisan optimize`.
   - **Benar:** Taruh di `config/services.php`, lalu panggil `config('services.payment.key')`.

3. **Memakai `Cache::tags()` saat driver masih `database` atau `file`**
   - **Salah:** `Cache::tags(['products'])->flush();` di lingkungan lokal default.
   - **Gejala:** Error `BadMethodCallException: This cache store does not support tagging`.
   - **Benar:** Gunakan `Cache::forget('key')` atau beralih ke Redis jika butuh tagging.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Jangan pernah meng-cache data sensitif (seperti halaman profil atau token) tanpa memisahkan key per `user_id`. Selain itu, berhati-hatilah menggunakan `php artisan cache:clear` di produksi jika kamu memakai driver yang sama dengan session/rate-limiter, karena bisa ikut menghapus batas percobaan login (*throttle*).
- **Keterkaitan:** Aplikasi kita sekarang sudah lengkap: relasi rapi, service layer, policy, REST API, transaksi aman, queue, event, dan caching. Di materi berikutnya (**95. Testing**), kita akan membuktikan bahwa semua fitur kritis itu benar-benar berjalan tanpa bug secara otomatis!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Halaman **Leaderboard Skor Kuis** (`QuizAttempt`: `user_id`, `score`) yang menghitung 10 besar skor tertinggi.

- **Level 1 (Mudah):** Gunakan `Cache::remember('quiz.leaderboard', 600, ...)` untuk menyimpan 10 skor tertinggi beserta nama user (`with('user:id,name')`).
- **Level 2 (Sedang):** Setiap kali ada peserta baru menyelesaikan kuis (`QuizAttemptObserver::created`), hapus cache `'quiz.leaderboard'` agar papan peringkat langsung terbarui.
- **Level 3 (Menantang):** Tanpa kerangka kode, buat endpoint `GET /api/v1/leaderboard` yang mengembalikan data dari cache, dan tambahkan query parameter `?refresh=1` khusus untuk `admin` agar bisa memaksa penghapusan dan pengisian ulang cache secara manual.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: `QuizAttempt::with('user:id,name')->orderByDesc('score')->take(10)->get()`.
- Level 2: `Cache::forget('quiz.leaderboard')` di method `created()` Observer.
- Level 3: Cek `if ($request->boolean('refresh') && $request->user()?->role === 'admin') { Cache::forget('quiz.leaderboard'); }`.

</details>

---

## 10. Cek Pemahaman

1. Apa fungsi parameter kedua (`TTL`) pada `Cache::remember()`?
2. Mengapa *cache invalidation* dianggap bagian tersulit dari caching, dan bagaimana Model Observer membantu menyelesaikannya?
3. Jelaskan dengan kata-katamu sendiri: apa efek samping menjalankan `php artisan config:cache` jika di kode Controller kamu masih memanggil `env('APP_NAME')`?
4. Mengapa `Cache::tags()` gagal dijalankan jika `CACHE_STORE` masih bernilai `database` atau `file`?
5. Apa risiko keamanan jika kamu menulis `Cache::remember('cart_items', 600, fn () => auth()->user()->cartItems)`?

---

## 11. Ringkasan Cepat

- Gunakan `Cache::remember($key, $ttl, $callback)` untuk menyimpan hasil query berat atau statistik beranda.
- Selalu pikirkan **invalidasi cache** (`Cache::forget`) lewat Controller atau Model Observer saat data berubah agar tidak muncul data basi.
- Sertakan `user_id` di dalam cache key jika datanya bersifat pribadi per pengguna.
- `Cache::tags()` hanya bekerja di driver memori seperti **Redis**, bukan `database` atau `file`.
- Di produksi, jalankan `php artisan optimize` (`config:cache`, `route:cache`, `view:cache`); di lokal, bersihkan dengan `php artisan optimize:clear` jika perlu.
- Jangan pernah memanggil `env()` di luar folder `config/` agar tidak bernilai `null` saat config di-cache.
- **Materi berikutnya:** **95. Testing** — menulis tes otomatis dengan Pest untuk memastikan registrasi, transaksi, Policy, dan API tidak pernah rusak saat kita mengubah kode.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1 & 3 (Controller/Endpoint):**
```php
public function index(Request $request): JsonResponse
{
    if ($request->boolean('refresh') && $request->user()?->role === 'admin') {
        Cache::forget('quiz.leaderboard');
    }

    $leaderboard = Cache::remember('quiz.leaderboard', 600, function () {
        return QuizAttempt::with('user:id,name')
            ->orderByDesc('score')
            ->take(10)
            ->get();
    });

    return response()->json(['data' => $leaderboard]);
}
```

**Level 2 (`app/Observers/QuizAttemptObserver.php`):**
```php
public function created(QuizAttempt $attempt): void
{
    Cache::forget('quiz.leaderboard');
}
```

</details>
