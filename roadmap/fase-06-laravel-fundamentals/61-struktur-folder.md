# 61. Struktur Folder

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Saat pertama kali membuka proyek Laravel 13 di VS Code, kamu mungkin langsung kaget melihat belasan folder dan file yang tampak asing: ada `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`, `storage/`, `tests/`, dan `vendor/`. Rasanya seperti masuk ke gedung perkantoran besar tanpa peta—kamu bingung harus menaruh kode di mana atau mencari file tertentu di folder mana.

Kalau kamu tidak paham fungsi tiap folder ini, kamu akan sering menaruh file di tempat yang salah (misalnya menaruh gambar rahasia di `public/`, atau mengedit file di `vendor/` yang nanti tertimpa saat update). Di materi ini, kita akan melakukan "tur gedung" untuk memahami peta lengkap struktur folder Laravel 13, siklus hidup *request*, pengantar **Service Container** & **Service Provider**, serta bagaimana semuanya terhubung langsung dengan pola MVC buatanmu di Fase 5.

---

## 2. Analogi Dunia Nyata

Bayangkan proyek Laravel seperti **gedung rumah sakit modern**:

| Bagian Analogi (Gedung Rumah Sakit) | Folder / Komponen di Laravel 13 |
| :--- | :--- |
| **Lobi & Meja Resepsionis Depan** (satu-satunya pintu masuk tamu dari jalan raya) | **`public/`** (dan `public/index.php`) |
| **Papan Petunjuk Arah** (mengarahkan pasien ke poli gigi, poli anak, dll.) | **`routes/`** (`web.php`, `console.php`) |
| **Ruang Dokter, Perawat, & Rekam Medis** (logika inti pelayanan) | **`app/`** (Controllers, Models, Middleware) |
| **Panel Listrik & Sistem Keamanan Gedung** (menghidupkan seluruh sistem saat pagi hari) | **`bootstrap/`** (`app.php`, `providers.php`) |
| **Buku SOP & Pengaturan Gedung** (jam buka, suhu AC, alamat gudang) | **`config/`** |
| **Cetak Biru & Arsip Pembangunan Gudang** | **`database/`** (migrations, seeders, factories) |
| **Dapur Desain & Brosur** (bahan mentah tampilan sebelum dicetak) | **`resources/`** (views Blade, CSS, JS) |
| **Gudang Penyimpanan & Buku Catatan Harian** (file upload, log error, cache) | **`storage/`** |
| **Ruang Uji Kualitas** (mengecek apakah alat medis berfungsi baik) | **`tests/`** |
| **Alat Medis Beli Jadi dari Pabrik** (jangan dibongkar sendiri!) | **`vendor/`** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di MVC Manual Fase 5 | Di Struktur Folder Laravel 13 | Catatan Perbedaan |
| :--- | :--- | :--- |
| `public/index.php` (Front Controller) | `public/index.php` | **SAMA!** Tetap menjadi satu-satunya titik masuk HTTP request. |
| `app/Controllers/` & `app/Models/` | `app/Http/Controllers/` & `app/Models/` | **SAMA** secara konsep PSR-4 autoloading (namespace `App\...`). |
| `views/` | `resources/views/` | **BERBEDA lokasi & ekstensi**: Laravel memakai ekstensi `.blade.php` di dalam `resources/views/`. |
| `routes.php` buatan sendiri | `routes/web.php` | Laravel memisahkan rute web, console, dan API (`routes/api.php` jika diaktifkan). |
| `config.php` manual | Folder `config/` (`app.php`, `database.php`, dll.) | Konfigurasi dipecah rapi per topik dan membaca nilai dari `.env`. |
| Menginstansiasi objek manual (`new UserRepo($pdo)`) | **Service Container** & **Service Provider** | **BARU**: Laravel otomatis merakit dan menyuntikkan dependensi (*Dependency Injection*). |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Mengenal Setiap Folder Utama Laravel 13

1. **`app/`**: Tempat 80% kode aplikasimu berada.
   * `app/Http/Controllers/`: Pengendali alur request (seperti Controller di Fase 5).
   * `app/Http/Middleware/`: Penjaga/penyaring sebelum request masuk ke Controller.
   * `app/Models/`: Representasi tabel database (Eloquent ORM).
   * `app/Providers/`: Berisi `AppServiceProvider.php` untuk mendaftarkan layanan aplikasi.
2. **`bootstrap/`**:
   * `bootstrap/app.php`: **Pusat konfigurasi Laravel 13** (routing, middleware, exception).
   * `bootstrap/providers.php`: Daftar *Service Provider* yang dimuat saat aplikasi menyala.
3. **`config/`**: Berisi file konfigurasi PHP seperti `app.php`, `database.php`, `auth.php`, `session.php`. File-file ini mengambil nilai dari `.env` melalui fungsi `env('NAMA_VAR', 'default')`.
4. **`database/`**:
   * `migrations/`: Riwayat perubahan struktur tabel PostgreSQL.
   * `factories/` & `seeders/`: Pembuat data contoh/dummy.
5. **`public/`**: Satu-satunya folder yang boleh diakses langsung oleh browser (`index.php`, `favicon.ico`, `build/` hasil Vite). **Jangan pernah menaruh file sensitif di sini!**
6. **`resources/`**:
   * `views/`: File tampilan `.blade.php`.
   * `css/` & `js/`: Sumber CSS/Tailwind dan JS sebelum dikompilasi oleh Vite.
7. **`routes/`**:
   * `web.php`: Rute halaman web (memiliki session & proteksi CSRF).
   * `console.php`: Perintah Artisan custom.
8. **`storage/`**: Menyimpan file upload pengguna (`storage/app/`), file log error (`storage/logs/laravel.log`), dan cache framework (`storage/framework/`).
9. **`tests/`**: Tempat menulis *Unit Test* dan *Feature Test* (Pest/PHPUnit).
10. **`vendor/`**: Tempat Composer menyimpan seluruh kode library Laravel dan pihak ketiga. **Jangan pernah mengedit file di dalam `vendor/`** karena akan hilang saat `composer update`.

### B. Siklus Hidup Request (Request Lifecycle)

Bagaimana Laravel memproses satu permintaan dari browser?

```text
1. Browser meminta GET /profil
   │
   ▼
2. Web server mengarahkan ke public/index.php
   │
   ▼
3. public/index.php memuat autoloader Composer (vendor/autoload.php)
   dan memanggil bootstrap/app.php untuk membuat instance Aplikasi
   │
   ▼
4. Service Container & Service Providers (bootstrap/providers.php) didaftarkan
   │
   ▼
5. Request melewati Middleware global & grup 'web' (cek session, CSRF, dll.)
   │
   ▼
6. Router (routes/web.php) mencocokkan URL '/profil' → memanggil Controller
   │
   ▼
7. Controller meminta data ke Model (PostgreSQL) → mengirim ke View (resources/views/)
   │
   ▼
8. Response HTML dikembalikan melalui Middleware → tampil di Browser
```

* **Jika rute tidak cocok (gagal):** Router tidak menemukan `/halaman-hantu`, maka Laravel melempar `NotFoundHttpException` dan menampilkan halaman **404 Not Found**.

### C. Pengantar Service Container dan Service Provider

Di Fase 3, kamu belajar *Dependency Injection* (memberikan objek yang dibutuhkan dari luar, bukan membuatnya dengan `new` di dalam fungsi). Bayangkan kalau sebuah Controller butuh `Mailer`, `Mailer` butuh `Config`, dan `Config` butuh `Logger`—merakit semuanya secara manual dengan `new` sangat melelahkan!

* **Service Container** adalah "kotak ajaib pintar" milik Laravel yang bertugas merakit dan menyuntikkan objek yang kamu butuhkan secara otomatis. Ketika kamu menulis `public function index(Request $request)` di Controller, Service Container-lah yang otomatis membuatkan dan menyuntikkan objek `$request` tersebut.
* **Service Provider** (`app/Providers/AppServiceProvider.php`) adalah "buku petunjuk pemasangan" yang memberi tahu Service Container cara membuat layanan tertentu saat aplikasi baru menyala (*booting*).

---

## 5. Studi Kasus Utama: "Tur Gedung" Menelusuri Perjalanan Satu Request

**Situasi:** Kamu ingin membuktikan sendiri alur perjalanan request dari `routes/web.php` → `app/Http/Controllers/` → `resources/views/` sambil melihat bagaimana `config/` dan `storage/logs/` ikut bekerja.

### Langkah 1: Buat Controller Sederhana
Buat file `app/Http/Controllers/TurController.php` (atau lewat perintah `php artisan make:controller TurController`):

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class TurController extends Controller
{
    public function index(Request $request): View
    {
        // Mencatat aktivitas ke storage/logs/laravel.log
        Log::info('Pengunjung membuka halaman tur gedung', [
            'ip' => $request->ip(),
            'app_name' => config('app.name'),
        ]);

        // Mengirim data ke resources/views/tur.blade.php
        return view('tur', [
            'namaAplikasi' => config('app.name'),
            'alamatIp' => $request->ip(),
        ]);
    }
}
```
* Penjelasan:
  * `Request $request`: Disuntikkan otomatis oleh **Service Container**.
  * `Log::info(...)`: Menulis catatan ke `storage/logs/laravel.log`.
  * `config('app.name')`: Membaca nilai `name` dari file `config/app.php` (yang asalnya dari `APP_NAME` di `.env`).
  * `return view('tur', ...)`: Mencari file `resources/views/tur.blade.php`.

### Langkah 2: Buat View Blade
Buat file `resources/views/tur.blade.php`:

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tur Gedung Laravel</title>
</head>
<body>
    <h1>Selamat datang di {{ $namaAplikasi }}</h1>
    <p>Request kamu berhasil melewati <code>public/index.php</code> → <code>bootstrap/app.php</code> → <code>routes/web.php</code> → <code>TurController</code>!</p>
    <p>Alamat IP kamu: <strong>{{ $alamatIp }}</strong></p>
</body>
</html>
```

### Langkah 3: Daftarkan Route di `routes/web.php`
```php
<?php

use App\Http\Controllers\TurController;
use Illuminate\Support\Facades\Route;

Route::get('/tur', [TurController::class, 'index']);
```

### Tebak Dulu!
1. Jika kita membuka `http://127.0.0.1:8000/tur`, di folder mana catatan `Pengunjung membuka halaman tur gedung` tersimpan?
2. Bagaimana jika kita memanggil `view('halaman.tur')` (memakai titik)? Di mana Laravel mencari file tersebut?

**Jawaban:**
1. Di dalam `storage/logs/laravel.log`.
2. Di `resources/views/halaman/tur.blade.php` (tanda titik `.` di nama view berarti masuk ke subfolder).

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan `php artisan serve` dan buka `http://127.0.0.1:8000/tur`.
2. Buka file `storage/logs/laravel.log` di VS Code. Kamu akan melihat baris log terbaru berisi timestamp, `"Pengunjung membuka halaman tur gedung"`, dan alamat IP `127.0.0.1`.
3. Coba gunakan `dd()` (*Dump and Die*) sementara di `TurController::index()` sebelum `return view(...)`:
   ```php
   dd(config('app.name'), $request->path());
   ```
   Browser akan berhenti dan menampilkan struktur data rapi dengan latar hitam. Hapus kembali `dd()` setelah selesai memeriksa.
4. Jalankan `php artisan route:list` di terminal untuk memastikan rute `/tur` sudah terdaftar mengarah ke `TurController@index`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Mengakses file di `resources/views/` langsung lewat URL browser
* **Gejala:** Membuka `http://127.0.0.1:8000/resources/views/tur.blade.php` menghasilkan error **404 Not Found**.
* **Penyebab:** Browser hanya boleh mengakses folder `public/`. File di `resources/` tidak diekspos ke publik.
* **Versi Benar:** Selalu daftarkan URL di `routes/web.php` yang mengembalikan `view('tur')`.

### Kesalahan 2: Mengedit file di dalam folder `vendor/`
* **Gejala:** Perubahan kode yang dibuat tiba-tiba hilang saat menjalankan `composer update` atau saat proyek di-clone di komputer lain.
* **Penyebab:** Folder `vendor/` dikelola sepenuhnya oleh Composer dan diabaikan oleh Git.
* **Versi Benar:** Lakukan kustomisasi hanya di folder `app/`, `config/`, atau `resources/`.

### Kesalahan 3: Memanggil `env()` langsung di dalam Controller atau View
* **Gejala:** Saat konfigurasi di-cache untuk produksi (`php artisan config:cache`), `env('APP_NAME')` di Controller tiba-tiba mengembalikan `null`!
* **Penyebab:** Saat config sudah di-cache, Laravel tidak lagi membaca file `.env`, melainkan hanya membaca file hasil cache dari folder `config/`.
* **Versi Benar:** Panggil `env()` **hanya** di dalam file `config/*.php`, lalu di Controller/View panggil lewat `config('app.name')`.

---

## 8. Keamanan dan Keterkaitan

* **Kenapa `public/` dipisahkan dari folder lain?** Di Fase 5, kita juga memisahkan `public/` agar file konfigurasi, source code PHP, dan file log tidak bisa diunduh langsung lewat browser (misalnya `http://situsku.com/.env` atau `http://situsku.com/storage/logs/laravel.log`). Pada server produksi (Nginx/Apache), *document root* wajib diarahkan ke folder `public/`, bukan ke folder root proyek!
* **Keterkaitan:** Memahami peta folder ini adalah bekal wajib sebelum kita menyelami **Routing** (`routes/`), **Controller** (`app/Http/Controllers/`), **Migration** (`database/migrations/`), dan **Blade** (`resources/views/`) di materi-materi berikutnya.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi **Portal Informasi Cuaca Kampus**.

1. **Level 1 (Mudah):** Buat file konfigurasi baru `config/kampus.php` yang mengembalikan array berisi `'nama' => env('NAMA_KAMPUS', 'Universitas Nusantara')` dan `'kota' => 'Bandung'`. Tampilkan nilai `config('kampus.nama')` melalui sebuah route `/info-kampus` di `routes/web.php`.
2. **Level 2 (Sedang):** Buat `CuacaController` di `app/Http/Controllers/CuacaController.php` yang menerima `Request $request`, mencatat log ke `storage/logs/laravel.log` setiap kali halaman cuaca diakses, lalu merender view `resources/views/cuaca/index.blade.php` yang menampilkan nama kampus dari `config('kampus.nama')` dan suhu tiruan `28°C`.
3. **Level 3 (Menantang):** Tanpa melihat kode di atas, buatlah mekanisme di `app/Providers/AppServiceProvider.php` (method `boot()`) untuk membagikan variabel `namaKampus` secara otomatis ke **semua** view Blade menggunakan `View::share(...)`, lalu buktikan di view `cuaca/index.blade.php` bahwa variabel tersebut bisa langsung ditampilkan tanpa dikirim dari `CuacaController`.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: File di `config/kampus.php` cukup `return ['nama' => ..., 'kota' => ...];`.
* Level 2: Ingat, `cuaca/index.blade.php` dipanggil dengan `view('cuaca.index', ...)`.
* Level 3: Import `use Illuminate\Support\Facades\View;` di `AppServiceProvider.php`, lalu panggil `View::share('namaKampus', config('kampus.nama'));` di dalam `boot()`.

</details>

---

## 10. Cek Pemahaman

1. Di folder mana kamu harus menaruh file CSS/JS mentah sebelum dikompilasi Vite, dan di folder mana hasil kompilasinya disimpan?
2. Mengapa kita tidak boleh memanggil fungsi `env()` secara langsung di dalam Controller atau View Blade?
3. Apa akibatnya jika *document root* server produksi diarahkan ke folder root proyek Laravel alih-alih ke folder `public/`?
4. Apa fungsi `bootstrap/app.php` pada Laravel 13?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana alur perjalanan sebuah request dari saat pengguna mengetik URL di browser hingga HTML tampil di layar pada Laravel 13?

---

## 11. Ringkasan Cepat

1. `public/index.php` adalah satu-satunya pintu masuk HTTP request; jangan taruh rahasia di `public/`.
2. `bootstrap/app.php` adalah pusat konfigurasi routing, middleware, dan exception di Laravel 13.
3. `app/` berisi logika inti aplikasi (Controllers, Models, Middleware, Providers).
4. `routes/` memetakan URL ke kode yang menjalankannya (`web.php` untuk halaman web).
5. `resources/views/` menyimpan template `.blade.php`; `storage/` menyimpan log, cache, dan upload.
6. Selalu baca konfigurasi lewat `config('...')`, bukan `env('...')` di luar folder `config/`.
7. **Service Container** otomatis menyuntikkan dependensi (seperti `Request`) ke Controller.

---

**Materi Berikutnya:** [62. Routing](./62-routing.md) — Sekarang kamu sudah tahu peta gedung Laravel. Saatnya belajar mengatur "papan petunjuk arah" (`routes/web.php`) agar setiap URL bisa diarahkan dengan rapi, dinamis, dan aman.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   `config/kampus.php`:
   ```php
   <?php
   return [
       'nama' => env('NAMA_KAMPUS', 'Universitas Nusantara'),
       'kota' => 'Bandung',
   ];
   ```
   `routes/web.php`:
   ```php
   Route::get('/info-kampus', function () {
       return config('kampus.nama');
   });
   ```
2. **Level 2:**
   `app/Http/Controllers/CuacaController.php`:
   ```php
   <?php

   namespace App\Http\Controllers;

   use Illuminate\Http\Request;
   use Illuminate\Support\Facades\Log;
   use Illuminate\View\View;

   class CuacaController extends Controller
   {
       public function index(Request $request): View
       {
           Log::info('Akses halaman cuaca', ['ip' => $request->ip()]);

           return view('cuaca.index', [
               'kampus' => config('kampus.nama'),
               'suhu' => '28°C',
           ]);
       }
   }
   ```
   `resources/views/cuaca/index.blade.php`:
   ```html
   <h1>Cuaca {{ $kampus }}</h1>
   <p>Suhu saat ini: {{ $suhu }}</p>
   ```
3. **Level 3:**
   Di `app/Providers/AppServiceProvider.php`:
   ```php
   <?php

   namespace App\Providers;

   use Illuminate\Support\Facades\View;
   use Illuminate\Support\ServiceProvider;

   class AppServiceProvider extends ServiceProvider
   {
       public function register(): void
       {
           //
       }

       public function boot(): void
       {
           View::share('namaKampus', config('kampus.nama'));
       }
   }
   ```
   Di `resources/views/cuaca/index.blade.php`, `{{ $namaKampus }}` langsung tersedia di seluruh view tanpa perlu dikirim manual dari Controller.
