# 62. Routing

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di aplikasi web, setiap URL yang diketik pengguna (seperti `/dokter`, `/dokter/12`, atau `/janji-temu`) harus tahu kode mana yang bertanggung jawab memprosesnya. Tanpa sistem *routing* yang rapi, kamu harus membuat puluhan file `.php` terpisah atau menulis `switch ($_SERVER['REQUEST_URI'])` yang cepat sekali menjadi kusut.

Di Laravel, *routing* memetakan URL + metode HTTP (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`) langsung ke sebuah *Closure* atau method di *Controller*. Kamu juga bisa memberi nama pada rute (*named route*), mengelompokkannya berdasarkan awalan URL, memvalidasi format parameter URL, hingga mengikat parameter URL langsung ke model database (*Route Model Binding*). Kalau kamu tidak menguasai routing, link antarhalamanmu akan mudah patah saat URL diubah dan struktur aplikasimu akan berantakan.

---

## 2. Analogi Dunia Nyata

Bayangkan sistem **resepsionis dan papan petunjuk di sebuah klinik kesehatan**:

| Bagian Analogi (Klinik Kesehatan) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Tamu datang meminta jadwal dokter (`GET`) atau mendaftar (`POST`) | **HTTP Method (`Route::get`, `Route::post`, dll.)** |
| Nomor antrean atau kode dokter di papan (`dokter/12`) | **Route Parameter (`{id}`)** |
| Nama panggilan ruangan ("Ruang Poli Umum") agar tidak usah menghafal nomor pintu | **Named Route (`->name('dokter.show')`)** |
| Sayap gedung khusus "Admin Klinik" (`/admin/...`) | **Route Group (`prefix`, `name`, `middleware`)** |
| Petugas yang mengecek: "Nomor telepon harus angka, bukan huruf!" | **Parameter Constraint (`->whereNumber('id')`)** |
| Meja informasi darurat kalau tamu nyasar mencari ruang yang tidak ada | **`Route::fallback(...)`** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di React Router / Express / Fase 5 | Di Laravel 13 (`routes/web.php`) | Catatan Perbedaan |
| :--- | :--- | :--- |
| `<Route path="/dokter/:id" />` (React Router) | `Route::get('/dokter/{id}', ...)` | **SAMA** secara konsep, **BERBEDA** sintaks: Laravel memakai kurung kurawal `{id}`, bukan `:id`. |
| `if ($uri === '/dokter')` di router manual Fase 5 | `Route::get('/dokter', [DokterController::class, 'index'])` | Jauh lebih ringkas dan sudah mendukung semua metode HTTP. |
| `<Link to="/dokter/5">` (hardcode string URL) | `route('dokter.show', ['id' => 5])` | **BERBEDA & LEBIH AMAN**: Jika URL `/dokter` diganti jadi `/tenaga-medis`, semua link `route('dokter.show')` otomatis ikut berubah tanpa mencari satu per satu. |
| Cek `is_numeric($id)` manual di dalam fungsi | `->whereNumber('id')` atau `->whereAlpha('kode')` | Laravel menolak URL yang tidak sesuai pola dengan `404` sebelum Controller dijalankan. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Route Dasar: Closure vs Controller
Di `routes/web.php`:

```php
<?php

use App\Http\Controllers\DokterController;
use Illuminate\Support\Facades\Route;

// 1. Route dengan Closure (cocok untuk halaman statis/uji coba sederhana)
Route::get('/tentang', function () {
    return '<h1>Klinik Sehat Sentosa</h1>';
});

// 2. Route mengarah ke Controller (standar aplikasi nyata)
Route::get('/jadwal-dokter', [DokterController::class, 'index'])
    ->name('dokter.index');
```
* Penjelasan:
  * `Route::get(...)`: hanya merespons HTTP `GET`. Tersedia juga `post`, `put`, `patch`, `delete`, dan `match(['get', 'post'], ...)`.
  * `[DokterController::class, 'index']`: memanggil method `index()` pada `DokterController`.
  * `->name('dokter.index')`: memberi nama rute agar bisa dipanggil dengan helper `route('dokter.index')`.

### B. Parameter Wajib, Opsional, dan Constraint
```php
// Parameter wajib: /dokter/15
Route::get('/dokter/{id}', function (string $id) {
    return "Menampilkan detail dokter ID: {$id}";
})->whereNumber('id')->name('dokter.show');

// Parameter opsional: /jadwal atau /jadwal/senin
Route::get('/jadwal/{hari?}', function (string $hari = 'semua') {
    return "Menampilkan jadwal hari: {$hari}";
})->whereIn('hari', ['semua', 'senin', 'selasa', 'rabu', 'kamis', 'jumat']);
```
* Penjelasan:
  * `{hari?}` dengan tanda tanya berarti opsional; parameter fungsi **wajib** memiliki nilai default (`= 'semua'`).
  * `->whereNumber('id')`: memastikan `{id}` hanya angka; jika diisi `/dokter/abc`, Laravel langsung mengembalikan `404`.
  * `->whereIn(...)` atau `->where('[A-Za-z]+')`: membatasi nilai parameter yang diizinkan.

### C. Route Group (`prefix`, `name`, `middleware`)
Daripada mengulang `/admin/...` dan `admin.` di banyak rute, bungkus dengan `Route::prefix()->name()->group()`:

```php
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/dashboard', fn () => 'Dashboard Admin')->name('dashboard'); // URL: /admin/dashboard, Name: admin.dashboard
        Route::get('/dokter', [DokterController::class, 'adminIndex'])->name('dokter.index');
    });
```

### D. Resource Route dan Route Model Binding
Untuk operasi CRUD standar (7 aksi: `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`), cukup satu baris:

```php
Route::resource('dokter', DokterController::class);
```

Dan jika kamu punya Model `Dokter` (dibahas detail di Materi 67), Laravel mendukung **Route Model Binding**:

```php
use App\Models\Dokter;

// Laravel otomatis mencari Dokter berdasarkan ID di URL, atau melempar 404 jika tidak ada!
Route::get('/dokter/{dokter}', function (Dokter $dokter) {
    return "Nama Dokter: {$dokter->nama}";
});
```
* Penjelasan: Nama parameter `{dokter}` harus sama dengan nama variabel `$dokter` yang bertipe `Dokter`.

### E. Fallback Route (404 Kustom)
Letakkan di **paling bawah** `routes/web.php`:

```php
Route::fallback(function () {
    return response('Maaf, halaman klinik yang kamu cari tidak ditemukan.', 404);
});
```

### F. Perjalanan Sebuah Request pada Routing
```text
Browser mengirim GET /dokter/7
   │
   ▼
public/index.php → bootstrap/app.php → memuat routes/web.php
   │
   ▼
Router memeriksa daftar rute dari ATAS ke BAWAH
   │
   ├─ Cocok dengan '/dokter/{id}' & lolos whereNumber('id') → panggil Controller
   │
   └─ Tidak ada yang cocok → jalankan Route::fallback() (atau halaman 404 default)
```

---

## 5. Studi Kasus Utama: Situs Klinik (Jadwal Dokter & Detail Dokter)

**Situasi:** Kamu diminta membuat sistem rute untuk situs **Klinik Sehat** yang memiliki halaman beranda, daftar jadwal dokter (bisa difilter berdasarkan poli secara opsional), halaman detail dokter, dan area admin klinik.

### Versi Dasar (`routes/web.php` dengan Closure dulu)
```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return '<a href="/jadwal">Lihat Jadwal Dokter</a>';
});

Route::get('/jadwal/{poli?}', function (string $poli = 'semua') {
    return "Menampilkan jadwal poli: {$poli}";
});

Route::get('/dokter/{id}', function (string $id) {
    return "Profil Dokter #{$id}";
});
```

### Versi Lebih Rapi (Named Route, Constraint, Group, & Fallback)
```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $urlJadwal = route('klinik.jadwal', ['poli' => 'gigi']);
    $urlDetail = route('klinik.dokter.show', ['id' => 101]);

    return "
        <h1>Klinik Sehat</h1>
        <ul>
            <li><a href='{$urlJadwal}'>Jadwal Poli Gigi</a></li>
            <li><a href='{$urlDetail}'>Profil Dokter #101</a></li>
        </ul>
    ";
})->name('klinik.beranda');

Route::get('/jadwal/{poli?}', function (string $poli = 'semua') {
    return "Menampilkan jadwal poli: " . e($poli);
})->whereAlpha('poli')->name('klinik.jadwal');

Route::get('/dokter/{id}', function (string $id) {
    return "Profil lengkap Dokter #{$id}";
})->whereNumber('id')->name('klinik.dokter.show');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/antrean', function () {
        return 'Halaman Kelola Antrean Klinik';
    })->name('antrean');
});

Route::fallback(function () {
    return response('Halaman klinik tidak ditemukan (404).', 404);
});
```

Jalankan server dengan `php artisan serve`, lalu buka `http://127.0.0.1:8000/`.

### Tebak Dulu!
1. Apa yang terjadi jika pengguna mengakses `/dokter/budi` pada versi rapi di atas?
2. Apa output `route('admin.antrean')`?

**Jawaban:**
1. Karena ada `->whereNumber('id')`, rute `/dokter/{id}` tidak cocok untuk `"budi"`, sehingga request jatuh ke `Route::fallback()` dan menampilkan `"Halaman klinik tidak ditemukan (404)."` dengan status `404`.
2. `http://127.0.0.1:8000/admin/antrean`.

---

## 6. Cek di Browser / Terminal / Database

1. **Perintah wajib untuk mengecek semua rute:**
   ```powershell
   php artisan route:list
   ```
   Output akan menampilkan tabel berisi `Method`, `URI`, `Name`, dan `Action`. Gunakan flag `--path=admin` atau `--name=klinik` untuk menyaring daftar rute yang panjang.
2. **Cek di Browser & DevTools Network:**
   * Buka `/dokter/101` → Status `200 OK`.
   * Buka `/dokter/budi` → Tab Network menampilkan status `404 Not Found`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Salah urutan rute (rute dinamis ditaruh di atas rute statis)
* **Gejala:** Membuka `/dokter/tambah` malah dianggap sebagai detail dokter dengan `$id = 'tambah'` (atau 404 karena constraint angka).
* **Penyebab:** Laravel mencocokkan rute dari atas ke bawah dan berhenti di rute pertama yang cocok.
* **Versi Benar:** Selalu taruh rute statis (`/dokter/tambah`) **di atas** rute berparameter (`/dokter/{id}`).

### Kesalahan 2: Lupa nilai default pada parameter opsional
* **Gejala:** Error `ArgumentCountError: Too few arguments to function...` saat membuka URL tanpa parameter.
* **Penyebab:** Menulis `{poli?}` di URL, tetapi fungsi penerima menulis `function (string $poli)` tanpa nilai default.
* **Versi Benar:** Berikan nilai default: `function (string $poli = 'semua')`.

### Kesalahan 3: Mengakses rute `POST` langsung lewat address bar browser
* **Gejala:** Error `405 Method Not Allowed` (`The GET method is not supported for route ...`).
* **Penyebab:** Address bar browser selalu mengirim `GET`, sedangkan rute didaftarkan dengan `Route::post(...)`.
* **Versi Benar:** Rute `POST` harus dipanggil lewat `<form method="POST">` (dengan `@csrf`) atau lewat klien HTTP seperti Postman/Thunder Client.

---

## 8. Keamanan dan Keterkaitan

* **Validasi Parameter & Escaping:** Jangan langsung mencetak parameter URL mentah ke HTML tanpa escaping (gunakan helper `e($poli)` atau `{{ $poli }}` di Blade) untuk mencegah XSS. Selain itu, gunakan *constraint* (`whereNumber`, `whereAlphaNumeric`) agar input aneh langsung ditolak di level router.
* **Keterkaitan:** Routing adalah gerbang pertama sebelum masuk ke **Controller** (Materi 63) dan **Middleware** (Materi 64). Di Fase 8 nanti, kamu juga akan memakai konsep yang sama di `routes/api.php` untuk endpoint REST API.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Situs **Perpustakaan Daerah**.

1. **Level 1 (Mudah):** Buat 2 rute di `routes/web.php`: `/buku` (bernama `buku.index`) yang menampilkan `"Daftar Buku Perpustakaan"` dan `/buku/{id}` (bernama `buku.show`, hanya menerima angka) yang menampilkan `"Detail Buku ID: ..."`.
2. **Level 2 (Sedang):** Buat grup rute dengan prefix `petugas` dan nama `petugas.` yang berisi rute `/dashboard` (`petugas.dashboard`) dan `/peminjaman/{status?}` (`petugas.peminjaman`) dengan nilai default `'aktif'` dan constraint hanya boleh `'aktif'` atau `'selesai'`.
3. **Level 3 (Menantang):** Tanpa melihat kode di atas, buat rute `/katalog/{kategori}/{tahun?}` di mana `kategori` hanya boleh huruf, `tahun` opsional (default `'terbaru'`) dan hanya boleh 4 digit angka (`where('[0-9]{4}')`), serta tambahkan `Route::fallback` yang mengembalikan respons JSON `['error' => 'Rute tidak ditemukan']` dengan status `404`.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: Gunakan `->whereNumber('id')`.
* Level 2: Gunakan `->whereIn('status', ['aktif', 'selesai'])`.
* Level 3: `response()->json(['error' => '...'], 404)`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa rute `/dokter/baru` harus ditulis di atas `/dokter/{id}`?
2. Apa keuntungan memakai `route('dokter.show', ['id' => 5])` dibandingkan menulis URL `'/dokter/5'` secara langsung di HTML?
3. Apa perbedaan `404 Not Found` dan `405 Method Not Allowed` saat menguji rute di browser?
4. Bagaimana cara mengecek seluruh daftar rute yang aktif beserta nama dan controller-nya lewat terminal?
5. **Jelaskan dengan kata-katamu sendiri:** Apa itu *Route Model Binding* dan masalah apa yang ia selesaikan?

---

## 11. Ringkasan Cepat

1. `routes/web.php` memetakan URL + HTTP method ke Closure atau Controller.
2. Gunakan `->name('...')` agar URL bisa dipanggil dinamis via `route('...')`.
3. Parameter wajib `{id}`, opsional `{id?}` (wajib beri default di fungsi).
4. Saring format parameter dengan `whereNumber()`, `whereAlpha()`, `whereIn()`, dll.
5. Taruh rute statis di atas rute berparameter; taruh `Route::fallback()` paling bawah.
6. Kelompokkan rute sejenis dengan `Route::prefix()->name()->middleware()->group()`.
7. Cek seluruh rute kapan saja dengan `php artisan route:list`.

---

**Materi Berikutnya:** [63. Controller](./63-controller.md) — Menaruh logika di dalam Closure di `routes/web.php` akan membuat file rute cepat penuh. Di materi berikutnya kita akan memindahkan logika tersebut ke **Controller** agar rapi dan terstruktur.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   Route::get('/buku', fn () => 'Daftar Buku Perpustakaan')->name('buku.index');
   Route::get('/buku/{id}', fn (string $id) => "Detail Buku ID: {$id}")
       ->whereNumber('id')
       ->name('buku.show');
   ```
2. **Level 2:**
   ```php
   Route::prefix('petugas')->name('petugas.')->group(function () {
       Route::get('/dashboard', fn () => 'Dashboard Petugas')->name('dashboard');
       Route::get('/peminjaman/{status?}', fn (string $status = 'aktif') => "Peminjaman: {$status}")
           ->whereIn('status', ['aktif', 'selesai'])
           ->name('peminjaman');
   });
   ```
3. **Level 3:**
   ```php
   Route::get('/katalog/{kategori}/{tahun?}', function (string $kategori, string $tahun = 'terbaru') {
       return "Katalog {$kategori} ({$tahun})";
   })->whereAlpha('kategori')->where('tahun', '[0-9]{4}');

   Route::fallback(function () {
       return response()->json(['error' => 'Rute tidak ditemukan'], 404);
   });
   ```
