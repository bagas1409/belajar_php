# 60. Instalasi Laravel

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di Fase 5, kamu sudah merasakan bagaimana membangun aplikasi web dari nol menggunakan PHP murni: menulis router sendiri, mengatur koneksi PDO, menangani session, dan menyusun pola MVC manual. Itu latihan yang sangat berharga supaya kamu paham cara kerja mesin di balik layar, tetapi untuk proyek nyata seperti tugas kuliah atau skripsi, menulis semuanya dari nol setiap kali mulai proyek jelas memakan waktu dan rawan celah keamanan.

**Laravel 13** hadir sebagai *framework* PHP modern yang menyediakan kerangka kerja siap pakai: sistem *routing*, *database migration*, ORM (*Eloquent*), validasi, autentikasi, hingga proteksi keamanan bawaan seperti CSRF dan *hashing* password. Dalam konvensi modern Laravel 13, konfigurasi inti aplikasi seperti *routing*, *middleware*, dan penanganan *exception* dipusatkan di file `bootstrap/app.php` (bukan lagi `app/Http/Kernel.php` seperti di versi lama) dan sudah dilengkapi rute pemeriksaan kesehatan aplikasi bawaan `health: '/up'`. Kalau kamu tidak memahami cara instalasi dan konfigurasi awal Laravel dengan benar—terutama menyambungkan file `.env` ke **PostgreSQL 19**—kamu akan langsung mentok di layar error database bahkan sebelum menulis satu baris kode fitur pun.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu ingin membuka **kedai kopi modern**.

* **PHP murni (Fase 1–5)** itu seperti membangun kedai dari bahan mentah: kamu memotong kayu sendiri untuk meja, merakit mesin seduh sendiri, dan mencetak buku kasir sendiri. Kamu paham setiap sekrupnya, tapi butuh waktu lama sebelum bisa menjual kopi pertama.
* **Laravel** itu seperti menyewa **gerai waralaba siap pakai yang sudah lengkap**: listrik sudah terpasang, mesin espresso standar industri sudah tersedia, meja kasir sudah rapi, dan sistem keamanan pintu sudah aktif. Tugasmu tinggal mengisi daftar menu, resep kopi, dan melayani pelanggan.

| Bagian Analogi (Kedai Kopi) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Pemasok peralatan & bahan baku | **Composer** (pengelola paket PHP) |
| Paket lengkap gerai siap pakai | **Framework Laravel 13** |
| Buku catatan rahasia (kode brankas, kunci pintu, alamat gudang) | **File `.env`** dan **`APP_KEY`** |
| Formulir kosong catatan rahasia untuk karyawan baru | **File `.env.example`** |
| Gudang penyimpanan bahan baku | **Database PostgreSQL 19** |
| Saklar listrik sementara saat uji coba dapur | **`php artisan serve`** (khusus *development*) |
| Pengecekan apakah mesin espresso dan gudang sudah nyambung | **`php artisan tinker` / `php artisan db:show`** |
| Paket dekorasi & seragam siap tempel | **Starter Kit** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / React / Fase PHP Sebelumnya | Di Laravel 13 | Catatan Perbedaan Perilaku |
| :--- | :--- | :--- |
| `npm create vite@latest` / `npx create-next-app` | `composer create-project laravel/laravel nama-proyek` atau `laravel new nama-proyek` | **SAMA** secara konsep (menyiapkan struktur proyek awal), **BERBEDA** alat: Laravel memakai **Composer** untuk PHP dan **npm + Vite** untuk aset CSS/JS. |
| File `.env` dengan `dotenv` + `process.env.DB_HOST` | File `.env` bawaan Laravel + helper `env()` / `config()` | **SAMA** tidak boleh di-*commit* ke Git. **BERBEDA**: Laravel sudah memuat `.env` otomatis tanpa perlu `require('dotenv')` atau `vlucas/phpdotenv` manual seperti di Fase 5. |
| `npm run dev` untuk menjalankan dev server | `php artisan serve` (untuk PHP) dan `npm run dev` (untuk Vite) | **BERBEDA**: `php artisan serve` hanya menjalankan server PHP lokal untuk *development* (bukan produksi). |
| Menulis kelas `Database` + DSN `pgsql:host=...` manual (Fase 4–5) | Mengisi `DB_CONNECTION=pgsql` di `.env` | **BERBEDA**: Laravel membaca konfigurasi di `config/database.php` yang mengambil nilai dari `.env`, lalu mengelola koneksi PDO secara otomatis. |
| Mengecek koneksi database lewat skrip `test_db.php` | `php artisan db:show` atau `php artisan tinker` | Lebih praktis karena tidak perlu membuat file uji coba sementara. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Prasyarat Sistem (PHP 8.6, Composer, Ekstensi, PostgreSQL 19, Node.js)

Sebelum memasang Laravel 13, pastikan komputer kamu memiliki:
1. **PHP 8.6** (minimal sesuai rilis modern) beserta ekstensi yang dibutuhkan Laravel: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, dan `curl`.
2. **Composer** (pengelola paket PHP).
3. **PostgreSQL 19** yang sudah berjalan.
4. **Node.js & npm** (untuk menjalankan **Vite** yang mengompilasi CSS/Tailwind dan JavaScript).

Cek kesiapan lewat terminal:

```powershell
php -v
php -m
composer --version
node -v
```

* Penjelasan:
  * `php -v`: memastikan versi PHP yang aktif (misalnya PHP 8.6.x).
  * `php -m`: menampilkan daftar ekstensi PHP yang aktif. Pastikan `pdo_pgsql` dan `pgsql` ada di daftar! Jika belum, buka `php.ini` dan hapus tanda titik koma (`;`) di depan `extension=pdo_pgsql` dan `extension=pgsql`.
  * `composer --version`: memastikan Composer terpasang.
  * `node -v`: memastikan Node.js tersedia untuk Vite.

### B. Membuat Proyek Laravel 13 Baru

Ada dua cara resmi membuat proyek Laravel 13:

**Cara 1: Menggunakan Composer (paling universal, tidak perlu installer tambahan)**
```powershell
composer create-project laravel/laravel belajar-laravel
cd belajar-laravel
```

**Cara 2: Menggunakan Laravel Installer (`laravel new`)**
```powershell
composer global require laravel/installer
laravel new belajar-laravel
```

Saat menjalankan `laravel new`, installer akan menanyakan beberapa pilihan interaktif, termasuk **starter kit**, **database** (pilih `pgsql` / PostgreSQL), dan **testing framework** (pilih `Pest` atau `PHPUnit`).

> **Kenapa kita belajar TANPA starter kit dulu?**
> Pada dokumentasi Laravel terbaru, starter kit resmi (seperti pilihan **Livewire dengan Flux**, atau **React / Vue / Svelte dengan Inertia**) langsung menghasilkan puluhan file komponen frontend, rute autentikasi otomatis, dan konfigurasi stack tertentu yang berada di luar cakupan jalur **Blade + Tailwind + Alpine.js** kita. Jika langsung memakai starter kit di materi pertama, kamu akan melihat banyak kode "ajaib" tanpa tahu bagaimana alur route, controller, session, dan autentikasinya bekerja. Belajar dari proyek Laravel polosan dulu membuat fondasimu kokoh—nanti di Materi 71 kita juga akan melihat bagaimana starter kit itu bekerja setelah kamu bisa membangun login sendiri dari nol.

### C. Menjalankan Server Development (`php artisan serve`)

Masuk ke folder proyek lalu jalankan:

```powershell
php artisan serve
```

Output di terminal:
```text
   INFO  Server running on [http://127.0.0.1:8000].

  Press Ctrl+C to stop the server
```

> **Peringatan Penting:** `php artisan serve` (sama seperti `php -S` di Fase 1) **HANYA untuk development** di laptop kamu. Server ini berjalan satu proses (*single-threaded*) dan tidak dirancang untuk menangani banyak pengguna bersamaan atau keamanan produksi. Di server produksi nanti (Fase 8), aplikasi Laravel dijalankan menggunakan **Nginx + PHP-FPM** atau **Apache**.

### D. Mengenal `.env`, `.env.example`, dan `APP_KEY`

Buka folder proyekmu. Kamu akan menemukan file `.env` dan `.env.example`.

* **`.env`**: berisi konfigurasi rahasia lingkungan saat ini (nama aplikasi, mode debug, `APP_KEY`, password database). File ini sudah otomatis masuk daftar `.gitignore` agar **TIDAK PERNAH di-commit** ke GitHub/GitLab.
* **`.env.example`**: templat konfigurasi tanpa rahasia (password dikosongkan). File ini **BOLEH dan WAJIB di-commit** ke Git agar anggota tim lain tahu variabel apa saja yang harus diisi saat mengkloning proyek.
* **`APP_KEY`**: kunci enkripsi acak 32-byte yang digunakan Laravel untuk mengenkripsi *session*, *cookie*, dan data sensitif lainnya. Jika `APP_KEY` kosong, Laravel akan menolak berjalan.

Jika kamu mengkloning proyek Laravel dari Git (yang hanya memiliki `.env.example`), buat `.env` dan generate `APP_KEY` dengan:

```powershell
copy .env.example .env
php artisan key:generate
```

### E. Konfigurasi Koneksi PostgreSQL 19 di `.env`

Secara default, `.env` baru di Laravel sering kali memakai `sqlite`. Ubah bagian database di `.env` menjadi konfigurasi **PostgreSQL 19**:

```env
APP_NAME="Halo Laravel"
APP_ENV=local
APP_KEY=base64:contohKunciAcakHasilGenerate...
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=belajar_laravel
DB_USERNAME=postgres
DB_PASSWORD=password_kamu
```

* Penjelasan baris per baris:
  * `APP_DEBUG=true`: menampilkan pesan error detail saat belajar di lokal. Di produksi nanti **WAJIB** diubah menjadi `false` agar detail sistem tidak bocor ke publik.
  * `DB_CONNECTION=pgsql`: memberi tahu Laravel untuk memakai driver PostgreSQL (`pdo_pgsql`).
  * `DB_HOST=127.0.0.1` & `DB_PORT=5432`: alamat dan port default PostgreSQL 19.
  * `DB_DATABASE=belajar_laravel`: nama database yang **harus sudah kamu buat** di PostgreSQL (misalnya lewat `psql`: `CREATE DATABASE belajar_laravel;`).
  * `DB_USERNAME` & `DB_PASSWORD`: kredensial user PostgreSQL milikmu.

### F. Konvensi Modern Laravel 13: `bootstrap/app.php` dan `health: '/up'`

Buka file `bootstrap/app.php`. Di Laravel 13, file inilah pusat kendali aplikasi (menggantikan `app/Http/Kernel.php` dan `app/Console/Kernel.php` pada versi lama):

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
```

* Penjelasan:
  * `withRouting(...)`: mendaftarkan file rute web (`routes/web.php`), perintah artisan (`routes/console.php`), dan endpoint bawaan `health: '/up'` untuk mengecek apakah aplikasi hidup (sangat berguna untuk *monitoring* atau *load balancer*).
  * `withMiddleware(...)`: tempat mendaftarkan *middleware* (dibahas di Materi 64).
  * `withExceptions(...)`: tempat mengatur penanganan error global.

### G. Mengenal Vite dan npm di Laravel Secara Singkat

Laravel menggunakan **Vite** untuk mengompilasi file CSS (seperti Tailwind CSS) dan JavaScript di folder `resources/css/` dan `resources/js/`.
* Saat baru menginstal proyek, jalankan `npm install` satu kali untuk mengunduh dependensi frontend.
* Saat mengembangkan tampilan, jalankan `npm run dev` di terminal terpisah agar perubahan CSS/JS langsung terlihat (*hot reload*).
* Saat siap rilis ke server, jalankan `npm run build` untuk menghasilkan aset statis terkompresi di `public/build/`.

### H. Perjalanan Sebuah Request di Laravel 13

```text
Browser mengakses http://127.0.0.1:8000/up
   │
   ▼
php artisan serve menerima request → meneruskan ke public/index.php
   │
   ▼
bootstrap/app.php memuat konfigurasi routing, middleware, & exception
   │
   ▼
Route cocok dengan health: '/up' (atau routes/web.php untuk halaman lain)
   │
   ▼
Jika ada query database, Laravel membaca config/database.php (.env) → PostgreSQL 19
   │
   ▼
Response HTML / Status 200 OK dikirim kembali → Tampil di Browser
```

* **Jika gagal** (misal kredensial `.env` salah saat mencoba menyentuh database): Laravel menangkap `QueryException` dan—karena `APP_DEBUG=true`—menampilkan halaman error lengkap (*Ignition/Whoops*) berisi pesan error SQL serta baris kode penyebabnya.

---

## 5. Studi Kasus Utama: "Halo Laravel" Terhubung ke PostgreSQL 19

**Situasi:** Kamu baru saja memasang Laravel 13 untuk proyek tugas akhir. Sebelum mulai membuat tabel atau halaman, kamu ingin memastikan aplikasi "Halo Laravel" berjalan di browser, endpoint `/up` merespons sehat, dan koneksi ke database PostgreSQL 19 benar-benar tersambung.

### Langkah 1: Buat Database di PostgreSQL 19
Buka terminal `psql` (atau pgAdmin/DBeaver) dan buat database kosong:

```sql
CREATE DATABASE halo_laravel;
```

### Langkah 2: Buat Proyek dan Atur `.env`
Jalankan perintah di terminal:

```powershell
composer create-project laravel/laravel halo-laravel
cd halo-laravel
npm install
```

Edit file `.env` (pastikan `.env.example` juga tetap rapi dan tidak berisi password asli):
```env
APP_NAME="Halo Laravel"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=halo_laravel
DB_USERNAME=postgres
DB_PASSWORD=rahasia_lokal_kamu
```

### Langkah 3: Buat Route Uji Koneksi Sederhana
Buka file `routes/web.php` dan tambahkan route `/cek-db` (kita rapikan nanti di Materi 62):

```php
<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return '<h1>Halo Laravel 13!</h1><p>Aplikasi berjalan dengan PHP ' . PHP_VERSION . '</p>';
});

Route::get('/cek-db', function () {
    try {
        $pdo = DB::connection()->getPdo();
        $dbName = DB::connection()->getDatabaseName();
        $version = DB::selectOne('SELECT version() AS v')->v;

        return "Terhubung ke PostgreSQL! Database: {$dbName} | Versi: {$version}";
    } catch (\Throwable $e) {
        return 'Gagal terhubung ke database: ' . $e->getMessage();
    }
});
```

### Tebak Dulu!
1. Menurutmu, kalau kita langsung menjalankan `php artisan serve` dan membuka `http://127.0.0.1:8000/up` tanpa menulis apa pun di `routes/web.php`, apa yang akan tampil?
2. Jika kita mengganti `DB_DATABASE=database_ngawur` di `.env` lalu membuka `/cek-db`, apa yang akan muncul?

**Jawaban:**
1. Halaman `Application up` berwarna hijau/putih dengan status HTTP `200 OK`, karena `health: '/up'` sudah didaftarkan otomatis di `bootstrap/app.php`.
2. Pesan `Gagal terhubung ke database: SQLSTATE[08006] [7] FATAL: database "database_ngawur" does not exist`.

---

## 6. Cek di Browser / Terminal / Database

1. **Cek lewat Artisan (`db:show`):**
   ```powershell
   php artisan db:show
   ```
   Output yang diharapkan:
   ```text
   PostgreSQL 19.x .....................................................
   Database .......................................... halo_laravel
   Host ................................................. 127.0.0.1
   Port ...................................................... 5432
   Username .............................................. postgres
   ```
2. **Cek lewat `php artisan tinker` (REPL interaktif Laravel):**
   ```powershell
   php artisan tinker
   ```
   Di dalam prompt tinker, ketik:
   ```php
   DB::connection()->getPdo();
   DB::select('SELECT current_database(), version()');
   ```
   Jika muncul objek `PDO` dan array berisi nama database `halo_laravel`, koneksi 100% sukses! Ketik `exit` untuk keluar dari tinker.
3. **Cek di Browser:**
   * Jalankan `php artisan serve`.
   * Buka `http://127.0.0.1:8000` → tampil "Halo Laravel 13!".
   * Buka `http://127.0.0.1:8000/up` → tampil indikator sehat bawaan Laravel 13.
   * Buka `http://127.0.0.1:8000/cek-db` → tampil pesan terhubung ke PostgreSQL 19.
4. **Cek di DevTools Network:** Buka tab Network → muat ulang `/up` → pastikan status `200 OK`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa mengaktifkan ekstensi `pdo_pgsql` di PHP
* **Gejala:** Error `could not find driver` saat menjalankan `php artisan db:show` atau `migrate`.
* **Penyebab:** PHP belum mengaktifkan ekstensi driver PostgreSQL.
* **Versi Benar:** Buka `php.ini` (cek lokasinya dengan `php --ini`), hilangkan komentar `;` pada `extension=pdo_pgsql` dan `extension=pgsql`, lalu restart terminal/server.

### Kesalahan 2: Mengubah `.env` tapi masih terbaca konfigurasi lama
* **Gejala:** Password atau nama database di `.env` sudah diganti, tapi Laravel masih error memakai nilai lama.
* **Penyebab:** Konfigurasi pernah di-*cache* (misal lewat `php artisan config:cache`) atau `php artisan serve` belum di-restart setelah mengedit `.env`.
* **Versi Benar:** Jalankan `php artisan config:clear` dan restart `php artisan serve` (`Ctrl+C` lalu jalankan lagi).

### Kesalahan 3: `No application encryption key has been specified`
* **Gejala:** Layar error 500 bertuliskan `MissingAppKeyException`.
* **Penyebab:** File `.env` baru disalin dari `.env.example` dan `APP_KEY=` masih kosong.
* **Versi Benar:** Jalankan `php artisan key:generate`.

### Kesalahan 4: Menjalankan `php artisan migrate` sebelum database dibuat di PostgreSQL
* **Gejala:** Error `FATAL: database "..." does not exist`.
* **Penyebab:** Berbeda dengan SQLite yang otomatis membuat file `.sqlite`, PostgreSQL mengharuskan database target sudah dibuat terlebih dahulu.
* **Versi Benar:** Buat database dulu di `psql` atau pgAdmin dengan `CREATE DATABASE nama_db;`.

---

## 8. Keamanan dan Keterkaitan

* **Bahaya Kebocoran `.env`:** File `.env` menyimpan `APP_KEY` dan password PostgreSQL. Jangan pernah menaruh `.env` di repository Git! Pastikan `.gitignore` selalu mencantumkan `.env`, dan sediakan `.env.example` yang bersih dari rahasia. Selain itu, pastikan di server produksi nanti `APP_DEBUG=false` dan `APP_ENV=production` agar saat terjadi error, Laravel tidak menampilkan isi variabel lingkungan ke browser pengguna.
* **Keterkaitan:** Pondasi instalasi dan koneksi PostgreSQL ini akan langsung dipakai di seluruh Fase 6 (Migration, Eloquent, Authentication) hingga nanti saat proyek Laravel menjadi backend REST API untuk aplikasi React/Expo di Fase 8.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Proyek **Sistem Inventaris Kampus** (`inventaris_kampus`).

1. **Level 1 (Mudah):** Buat proyek Laravel 13 baru bernama `inventaris-kampus` tanpa starter kit, buat database `inventaris_kampus` di PostgreSQL 19, dan hubungkan lewat `.env`. Pastikan `php artisan db:show` berhasil menampilkan info PostgreSQL.
2. **Level 2 (Sedang):** Buat file `.env.example` yang aman untuk tim jika nanti proyek ini diunggah ke GitHub (pastikan semua nilai rahasia dikosongkan, tapi `DB_CONNECTION=pgsql` tetap terdokumentasi). Lalu buat route `/status-kampus` di `routes/web.php` yang mengembalikan JSON berisi status koneksi DB dan versi PHP menggunakan `response()->json(...)`.
3. **Level 3 (Menantang):** Tanpa melihat catatan di atas, simulasikan kondisi seorang teman tim baru saja melakukan `git clone` proyekmu (hanya ada `.env.example`, tidak ada `.env` dan tidak ada folder `vendor/`). Tuliskan urutan perintah terminal dari awal hingga aplikasi bisa dibuka di browser dan terhubung ke PostgreSQL!

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: Cek `DB_CONNECTION=pgsql` dan `DB_PORT=5432`.
* Level 2: `response()->json(['status' => 'ok', ...])` sudah bawaan Laravel.
* Level 3: Ingat bahwa `vendor/` juga di-gitignore! Jadi selain `.env` dan `APP_KEY`, paket PHP perlu diinstal ulang dengan Composer.

</details>

---

## 10. Cek Pemahaman

1. Apa peran `bootstrap/app.php` di Laravel 13 dibandingkan versi Laravel lama?
2. Apa yang terjadi jika kita meng-commit file `.env` ke repository publik GitHub? Apa pengganti yang aman untuk tim?
3. Kenapa kita memilih belajar Laravel tanpa *starter kit* terlebih dahulu di Fase 6 ini?
4. Apa perbedaan fungsi `php artisan serve` dengan `npm run dev`? Bolehkah `php artisan serve` dipakai di server produksi?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara memastikan bahwa proyek Laravel 13 kamu benar-benar sudah tersambung ke database PostgreSQL 19?

---

## 11. Ringkasan Cepat

1. Laravel 13 menggunakan `bootstrap/app.php` untuk mengatur *routing*, *middleware*, dan *exception*, serta menyediakan endpoint `health: '/up'`.
2. Gunakan `composer create-project laravel/laravel nama-proyek` atau `laravel new` (tanpa starter kit untuk belajar fondasi).
3. Hubungkan PostgreSQL 19 dengan mengatur `DB_CONNECTION=pgsql` di `.env` dan membuat databasenya terlebih dahulu.
4. **Jangan pernah commit `.env`**; sediakan `.env.example` dan generate kunci dengan `php artisan key:generate`.
5. Cek koneksi PostgreSQL lewat `php artisan db:show` atau `php artisan tinker`.
6. `php artisan serve` hanya untuk *development* lokal, bukan produksi.
7. Gunakan `npm install` + `npm run dev` saat mengembangkan aset CSS/JS lewat Vite.

---

**Materi Berikutnya:** [61. Struktur Folder](./61-struktur-folder.md) — Setelah berhasil menginstal Laravel 13, sekarang kita akan melakukan "tur gedung" untuk memahami fungsi setiap folder di proyek Laravel dan bagaimana satu request berjalan dari pintu masuk hingga keluar menjadi response.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```powershell
   composer create-project laravel/laravel inventaris-kampus
   cd inventaris-kampus
   # Di psql: CREATE DATABASE inventaris_kampus;
   # Edit .env -> DB_CONNECTION=pgsql, DB_DATABASE=inventaris_kampus, DB_USERNAME=postgres, DB_PASSWORD=...
   php artisan db:show
   ```
2. **Level 2:**
   Di `.env.example`, ubah menjadi:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=inventaris_kampus
   DB_USERNAME=postgres
   DB_PASSWORD=
   ```
   Di `routes/web.php`:
   ```php
   Route::get('/status-kampus', function () {
       DB::connection()->getPdo();
       return response()->json([
           'database' => DB::connection()->getDatabaseName(),
           'php_version' => PHP_VERSION,
           'status' => 'connected',
       ]);
   });
   ```
3. **Level 3:**
   ```powershell
   cd nama-proyek
   composer install          # Mengunduh ulang folder vendor/
   npm install               # Mengunduh ulang node_modules/
   copy .env.example .env    # Membuat file .env lokal
   php artisan key:generate  # Mengisi APP_KEY
   # (Atur DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env sesuai PostgreSQL lokal)
   php artisan db:show       # Memastikan koneksi ke PostgreSQL berhasil
   php artisan serve         # Menjalankan server development
   ```
