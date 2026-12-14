# 63. Controller

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di materi sebelumnya, kita menulis fungsi *Closure* langsung di dalam `routes/web.php`. Kalau aplikasimu hanya punya 3 halaman, itu masih oke. Tapi bayangkan jika aplikasimu punya 30 halaman dengan validasi, query database, dan logika bisnis masing-masing—file `routes/web.php` akan membengkak menjadi ribuan baris dan mustahil dirawat!

**Controller** hadir sebagai "ruang kerja" tempat mengelompokkan logika penanganan request berdasarkan fitur (misalnya `AnggotaController` untuk semua urusan anggota klub). Dengan Controller, `routes/web.php` tetap tipis seperti daftar isi buku, sementara kodenya terorganisir rapi, mudah diuji, dan mendukung *Dependency Injection* otomatis dari Laravel.

---

## 2. Analogi Dunia Nyata

Bayangkan **Klub Olahraga Kampus**:
* `routes/web.php` adalah **meja resepsionis** yang hanya memegang daftar loket: "Urusan pendaftaran? Ke Loket Anggota. Urusan pembayaran? Ke Loket Kasir."
* **Controller** adalah **petugas di masing-masing loket** (`AnggotaController`, `PembayaranController`). Satu petugas ahli menangani berbagai aksi terkait bidangnya: melihat daftar (`index`), membuka formulir daftar (`create`), menyimpan data baru (`store`), melihat detail (`show`), mengubah (`edit`/`update`), dan menghapus (`destroy`).

| Bagian Analogi (Klub Olahraga) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Loket khusus urusan anggota | `AnggotaController` (`app/Http/Controllers/AnggotaController.php`) |
| Tugas-tugas standar petugas loket (daftar, tambah, detail, ubah, hapus) | **Resource Controller** (7 method standar) |
| Petugas khusus yang hanya mengerjakan 1 tugas spesifik (misal cetak kartu) | **Invokable Controller** (`__invoke`) |
| Alat bantu yang otomatis disediakan kantor ke meja petugas (printer, pulpen) | **Dependency Injection** di parameter method Controller |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 5 (MVC Manual) | Di Laravel 13 | Catatan Perbedaan |
| :--- | :--- | :--- |
| Membuat file `app/Controllers/AnggotaController.php` manual dari nol | `php artisan make:controller AnggotaController --resource` | Laravel langsung membuatkan kerangka class lengkap dengan 7 method standar. |
| Menerima `PDO` lewat `__construct` manual | Menulis tipe kelas di parameter method/constructor (misal `Request $request`) | **Service Container** otomatis menyuntikkan objek tanpa perlu `new` manual. |
| Menulis 7 rute `GET/POST/PUT/DELETE` satu per satu | `Route::resource('anggota', AnggotaController::class)` | Satu baris otomatis menghasilkan 7 rute dengan nama konsisten! |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat Controller dengan Artisan
Jalankan di terminal:

```powershell
# Controller kosong
php artisan make:controller AnggotaController

# Resource Controller (langsung berisi 7 method CRUD)
php artisan make:controller AnggotaController --resource

# Invokable Controller (hanya 1 method __invoke)
php artisan make:controller CetakKartuController --invokable
```

### B. 7 Method Standar Resource Controller & Kenapa Namanya Begitu
Saat kamu memakai `--resource` dan mendaftarkan `Route::resource('anggota', AnggotaController::class)`, Laravel membuat konvensi standar industri (*RESTful conventions*):

| HTTP Method | URL | Method Controller | Nama Rute (`route()`) | Tujuan |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/anggota` | `index()` | `anggota.index` | Menampilkan daftar semua anggota |
| `GET` | `/anggota/create` | `create()` | `anggota.create` | Menampilkan **form HTML** tambah anggota |
| `POST` | `/anggota` | `store(Request $request)` | `anggota.store` | Memproses & menyimpan data baru dari form `create` |
| `GET` | `/anggota/{anggotum}` | `show(string $id)` | `anggota.show` | Menampilkan detail 1 anggota |
| `GET` | `/anggota/{anggotum}/edit` | `edit(string $id)` | `anggota.edit` | Menampilkan **form HTML** edit anggota |
| `PUT/PATCH` | `/anggota/{anggotum}` | `update(Request $request, string $id)` | `anggota.update` | Memproses & memperbarui data dari form `edit` |
| `DELETE` | `/anggota/{anggotum}` | `destroy(string $id)` | `anggota.destroy` | Menghapus data anggota |

> **Catatan:** Jangan bingung jika di `php artisan route:list` muncul parameter `{anggotum}` atau `{anggota}`. Laravel memakai aturan bahasa Inggris (*plural/singular* otomatis) saat menamai parameter resource. Kamu bisa mengaturnya dengan `->parameters(['anggota' => 'id'])` agar namanya selalu `{id}`.

### C. Invokable Controller (Single Action Controller)
Jika sebuah fitur hanya punya satu aksi (misalnya menampilkan halaman statistik atau mengunduh laporan), gunakan `__invoke`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class CetakKartuController extends Controller
{
    public function __invoke(Request $request, string $id): string
    {
        return "Mencetak kartu anggota #{$id}";
    }
}
```
Daftarkan di `routes/web.php` tanpa menyebut nama method:
```php
Route::get('/anggota/{id}/cetak', CetakKartuController::class)->name('anggota.cetak');
```

### D. Menjaga Controller Tetap Ramping (*Skinny Controller*)
Controller bertugas **menerima request, memanggil validasi/model/service, dan mengembalikan response** (view atau redirect). Hindari menumpuk ratusan baris rumus bisnis atau query SQL mentah di dalam Controller—nanti di Fase 6–8 kita akan memindahkannya ke Model, Form Request, dan Service Layer.

### E. Perjalanan Sebuah Request ke Controller
```text
Browser: GET /anggota/3
   │
   ▼
routes/web.php mencocokkan ke AnggotaController@show
   │
   ▼
Service Container membuat instance AnggotaController & menyuntikkan argumen ($id = '3')
   │
   ▼
Method show() mengambil data anggota #3 → return view('anggota.show', ...)
   │
   ▼
HTML dikirim ke Browser
```

---

## 5. Studi Kasus Utama: Manajemen Anggota Klub

**Situasi:** Kamu membuat modul **Manajemen Anggota Klub Fotografi**. Kita akan membuat `AnggotaController` menggunakan `--resource` dengan data sementara berbentuk array (sebelum belajar database di Materi 66–68), lalu menghubungkannya ke `routes/web.php`.

### Langkah 1: Generate Controller
```powershell
php artisan make:controller AnggotaController --resource
```

### Langkah 2: Isi `app/Http/Controllers/AnggotaController.php`
```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnggotaController extends Controller
{
    private array $daftarAnggota = [
        1 => ['nama' => 'Raka Pratama', 'divisi' => 'Landscape'],
        2 => ['nama' => 'Nadia Putri', 'divisi' => 'Portrait'],
    ];

    public function index(): string
    {
        $html = '<h1>Daftar Anggota Klub Fotografi</h1><ul>';
        foreach ($this->daftarAnggota as $id => $anggota) {
            $url = route('anggota.show', ['id' => $id]);
            $html .= "<li><a href='{$url}'>{$anggota['nama']} ({$anggota['divisi']})</a></li>";
        }
        $html .= '</ul>';

        return $html;
    }

    public function create(): string
    {
        return '<h1>Form Tambah Anggota Baru</h1>';
    }

    public function store(Request $request): RedirectResponse
    {
        // Logika simpan data (nanti pakai Eloquent di Materi 68)
        return redirect()->route('anggota.index');
    }

    public function show(string $id): string
    {
        $anggota = $this->daftarAnggota[(int) $id] ?? null;

        if ($anggota === null) {
            abort(404, 'Anggota tidak ditemukan');
        }

        return "<h1>Detail: {$anggota['nama']}</h1><p>Divisi: {$anggota['divisi']}</p>";
    }

    public function edit(string $id): string
    {
        return "<h1>Form Edit Anggota #{$id}</h1>";
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        return redirect()->route('anggota.show', ['id' => $id]);
    }

    public function destroy(string $id): RedirectResponse
    {
        return redirect()->route('anggota.index');
    }
}
```

### Langkah 3: Daftarkan di `routes/web.php`
```php
<?php

use App\Http\Controllers\AnggotaController;
use Illuminate\Support\Facades\Route;

Route::resource('anggota', AnggotaController::class)
    ->parameters(['anggota' => 'id']);
```

### Tebak Dulu!
1. Jika pengguna membuka `/anggota/99`, apa yang tampil?
2. Jika kita hanya butuh `index` dan `show` saja (tidak mau `create`, `store`, `edit`, `update`, `destroy`), bagaimana cara membatasi `Route::resource`?

**Jawaban:**
1. Halaman error **404 Not Found** dengan pesan `'Anggota tidak ditemukan'` karena pemanggilan `abort(404, ...)`.
2. Tambahkan `->only(['index', 'show'])` (atau `->except(['destroy'])` untuk mengecualikan tertentu).

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan `php artisan route:list --path=anggota`. Perhatikan bagaimana 1 baris `Route::resource` menghasilkan 7 rute sekaligus (`GET /anggota`, `POST /anggota`, `GET /anggota/create`, dst.).
2. Jalankan `php artisan serve` dan uji di browser:
   * `http://127.0.0.1:8000/anggota` → tampil daftar 2 anggota dengan link.
   * Klik salah satu anggota → pindah ke `/anggota/1`.
   * Coba `/anggota/99` → status `404` di DevTools Network.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa meng-import namespace Controller di `routes/web.php`
* **Gejala:** Error `Target class [AnggotaController] does not exist.`
* **Penyebab:** Menulis `[AnggotaController::class, 'index']` tanpa `use App\Http\Controllers\AnggotaController;` di bagian atas `routes/web.php`.
* **Versi Benar:** Selalu tambahkan `use App\Http\Controllers\AnggotaController;` atau biarkan ekstensi VS Code meng-import otomatis.

### Kesalahan 2: Salah eja nama method di array route
* **Gejala:** Error `Method App\Http\Controllers\AnggotaController::tampil does not exist.`
* **Penyebab:** Di route tertulis `'tampil'`, sedangkan di Controller nama method-nya `show`.
* **Versi Benar:** Samakan persis nama method di route dan di Controller.

### Kesalahan 3: Meletakkan parameter tambahan sebelum `Request $request` atau lupa tipe kembalian
* **Gejala:** Error atau kebingungan saat mengakses URL berparameter, terutama jika urutan parameter tidak konsisten.
* **Penyebab:** Pada method `update(Request $request, string $id)`, `$request` yang di-inject otomatis oleh Service Container harus ditaruh di depan parameter rute `{id}`.
* **Versi Benar:** Selalu taruh dependensi yang disuntikkan (`Request $request`) terlebih dahulu, baru diikuti parameter URL (`string $id`).

---

## 8. Keamanan dan Keterkaitan

* **Jangan Ekspos Method yang Tidak Dipakai:** Jika modulmu hanya bersifat baca-saja (*read-only*), batasi `Route::resource(...)->only(['index', 'show'])` agar rute `store`/`destroy` tidak terbuka percuma. Selain itu, jangan menaruh method helper internal sebagai `public` jika tidak perlu—gunakan `private` atau `protected` (atau pindahkan ke class terpisah).
* **Keterkaitan:** Di Materi 64 (*Middleware*) kita akan belajar cara melindungi method Controller tertentu agar hanya bisa diakses pengguna yang sudah login, dan di Materi 65 kita akan membedah objek `Request` dan `Response` secara mendalam.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Manajemen **Ruang Meeting Kantor**.

1. **Level 1 (Mudah):** Buat `RuangController` dengan `php artisan make:controller RuangController --resource` dan daftarkan dengan `Route::resource('ruang', RuangController::class)` (gunakan `only(['index', 'show'])`). Isi `index` dan `show` agar mengembalikan teks sederhana.
2. **Level 2 (Sedang):** Buat Invokable Controller bernama `CekKapasitasController` yang menerima parameter `{kapasitas}` dari URL dan mengembalikan teks `"Ruang dengan kapasitas minimal {kapasitas} orang tersedia."`. Daftarkan di `/ruang-kapasitas/{kapasitas}` dengan constraint angka.
3. **Level 3 (Menantang):** Tanpa melihat kode di atas, buatlah `LaporanController` yang menggunakan *Dependency Injection* `Request $request` di dalam method `harian(Request $request)`, membaca query string `?tanggal=...` (default hari ini dengan `date('Y-m-d')`), dan mengembalikan respons JSON berisi tanggal dan IP pengakses.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: `Route::resource('ruang', RuangController::class)->only(['index', 'show']);`
* Level 2: Gunakan `php artisan make:controller CekKapasitasController --invokable`.
* Level 3: Gunakan `$request->query('tanggal', date('Y-m-d'))` dan `response()->json([...])`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan method `create()` dan `store()` pada Resource Controller?
2. Kapan sebaiknya kita memilih membuat **Invokable Controller** dibandingkan Resource Controller?
3. Bagaimana cara membatasi `Route::resource` agar hanya mendaftarkan rute `index`, `create`, dan `store` saja?
4. Apa fungsi *Dependency Injection* pada method Controller seperti `store(Request $request)`?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa logika aplikasi sebaiknya dipindah dari `routes/web.php` ke Controller, dan mengapa Controller sendiri sebaiknya dijaga tetap ramping?

---

## 11. Ringkasan Cepat

1. Buat Controller lewat `php artisan make:controller NamaController` (tambah `--resource` atau `--invokable`).
2. `Route::resource()` otomatis membuat 7 rute CRUD standar (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`).
3. Gunakan `->only([...])` atau `->except([...])` untuk membatasi aksi resource.
4. **Invokable Controller** memakai satu method `__invoke()` untuk fitur tunggal.
5. **Service Container** menyuntikkan objek (seperti `Request`) otomatis lewat parameter method.
6. Jaga Controller tetap ramping; jangan menumpuk semua logika bisnis di dalamnya.

---

**Materi Berikutnya:** [64. Middleware](./64-middleware.md) — Sekarang Controller sudah siap melayani request, tetapi bagaimana cara kita memastikan hanya "member" atau "admin" yang boleh masuk ke Controller tertentu? Jawabannya ada di **Middleware**.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```powershell
   php artisan make:controller RuangController --resource
   ```
   Di `routes/web.php`:
   ```php
   Route::resource('ruang', RuangController::class)->only(['index', 'show']);
   ```
2. **Level 2:**
   `app/Http/Controllers/CekKapasitasController.php`:
   ```php
   <?php

   namespace App\Http\Controllers;

   class CekKapasitasController extends Controller
   {
       public function __invoke(string $kapasitas): string
       {
           return "Ruang dengan kapasitas minimal {$kapasitas} orang tersedia.";
       }
   }
   ```
   Di `routes/web.php`:
   ```php
   Route::get('/ruang-kapasitas/{kapasitas}', CekKapasitasController::class)
       ->whereNumber('kapasitas');
   ```
3. **Level 3:**
   `app/Http/Controllers/LaporanController.php`:
   ```php
   <?php

   namespace App\Http\Controllers;

   use Illuminate\Http\JsonResponse;
   use Illuminate\Http\Request;

   class LaporanController extends Controller
   {
       public function harian(Request $request): JsonResponse
       {
           $tanggal = $request->query('tanggal', date('Y-m-d'));

           return response()->json([
               'tanggal' => $tanggal,
               'ip_pengakses' => $request->ip(),
           ]);
       }
   }
   ```
