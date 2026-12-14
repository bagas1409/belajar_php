# 64. Middleware

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Bayangkan kamu punya halaman `/dashboard-member` dan `/kelola-data`. Tentu kamu tidak mau sembarang pengunjung yang belum login bisa langsung membuka halaman itu. Kalau kamu menulis `if (!sudahLogin()) { redirect('/login'); }` di setiap method pada 20 Controller yang berbeda, kode akan penuh duplikasi dan sangat rawan ada satu method yang lupa dicek!

**Middleware** adalah mekanisme pemeriksaan berantai yang berdiri di antara *request* masuk dan *Controller*. Setiap request harus melewati pos-pos pemeriksaan ini sebelum sampai ke Controller—dan bahkan setelah Controller selesai, response masih bisa melewati middleware lagi (misalnya untuk mencatat log waktu eksekusi). Di **Laravel 13**, pendaftaran dan alias middleware dilakukan di `bootstrap/app.php` (bukan lagi `app/Http/Kernel.php` seperti pada Laravel versi lawas).

---

## 2. Analogi Dunia Nyata

Bayangkan alur masuk ke **gedung perkantoran eksklusif / bandara**:
1. **Pos 1 (Satpam Pintu Gerbang):** Mengecek apakah kamu tamu biasa atau karyawan (Middleware `auth` / `guest`).
2. **Pos 2 (Mesin Antrean):** Memastikan kamu tidak menerobos masuk berkali-kali dalam satu detik (Middleware `throttle`).
3. **Pos 3 (Buku Tamu):** Mencatat jam masuk dan tujuanmu sebelum kamu naik lift menuju ruang direktur (Middleware pencatat akses).

Kalau gagal di Pos 1, kamu langsung diputar balik ke lobi (redirect ke `/login`)—kamu tidak pernah sempat bertemu direktur (**Controller**).

| Bagian Analogi (Gedung Perkantoran) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Tamu yang ingin menemui direktur | **HTTP Request** |
| Pos pemeriksaan satpam berantai | **Middleware Pipeline** |
| Perintah "Silakan lanjut ke pos berikutnya" | **`return $next($request);`** |
| Satpam memutarbalikkan tamu yang tidak punya kartu akses | **`return redirect('/login')` atau `abort(403)`** |
| Buku daftar kode pos satpam di kantor pusat | **`withMiddleware()` di `bootstrap/app.php`** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Express.js / Fase 5 (PHP Manual) | Di Laravel 13 | Catatan Perbedaan |
| :--- | :--- | :--- |
| Fungsi `guardAuth()` dipanggil manual di awal setiap halaman/controller (Fase 5) | `->middleware('auth')` di route atau `HasMiddleware` di Controller | Tidak ada lagi duplikasi pemanggilan fungsi penjaga di setiap method! |
| `app.use((req, res, next) => { ... next(); })` di Express.js | `public function handle(Request $request, Closure $next): Response` | **SAMA** secara konsep (*pipeline* dengan `$next`). |
| Mendaftarkan middleware di `app/Http/Kernel.php` (Laravel ≤10) | Mendaftarkan di `bootstrap/app.php` lewat `->withMiddleware(...)` | **BERBEDA di Laravel 11–13**: `Kernel.php` sudah dihapus; semua alias, global, dan grup middleware ada di `bootstrap/app.php`. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Middleware Bawaan Laravel 13
Laravel sudah menyediakan banyak middleware siap pakai di grup `web` (otomatis aktif di `routes/web.php`), antara lain:
* `EncryptCookies` & `StartSession`: mengelola cookie terenkripsi dan session.
* `ValidateCsrfToken`: memeriksa token `@csrf` pada request `POST/PUT/PATCH/DELETE` (mencegah CSRF).
* `auth` (`Authenticate`): hanya mengizinkan pengguna yang **sudah login**; tamu dilempar ke halaman login.
* `guest` (`RedirectIfAuthenticated`): kebalikannya—hanya mengizinkan yang **belum login** (cocok untuk halaman `/login` dan `/register` agar user yang sudah login langsung diarahkan ke dashboard).
* `throttle:10,1`: membatasi maksimal 10 request per 1 menit (*rate limiting*).

### B. Membuat Middleware Sendiri
Buat file middleware dengan Artisan:

```powershell
php artisan make:middleware CatatAksesMiddleware
```

File dibuat di `app/Http/Middleware/CatatAksesMiddleware.php`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CatatAksesMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Kode SEBELUM Controller dijalankan (Before Middleware)
        Log::info('Request masuk', [
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'ip' => $request->ip(),
        ]);

        // Teruskan request ke middleware berikutnya / Controller
        $response = $next($request);

        // Kode SESUDAH Controller dijalankan (After Middleware)
        $response->headers->set('X-Dicatat-Oleh', 'Middleware-Laravel-13');

        return $response;
    }
}
```
* Penjelasan:
  * `$next($request)`: meneruskan request ke pos berikutnya. Jika tidak dipanggil dan kita langsung `return redirect(...)` atau `abort(403)`, Controller **tidak akan pernah dijalankan**.
  * Kode sebelum `$next($request)` berjalan saat request **masuk**; kode sesudahnya berjalan saat response **keluar**.

### C. Mendaftarkan Alias & Grup di `bootstrap/app.php` (Laravel 13)
Buka `bootstrap/app.php` dan daftarkan alias di dalam `->withMiddleware(...)`:

```php
<?php

use App\Http\Middleware\CatatAksesMiddleware;
use App\Http\Middleware\CekMemberMiddleware;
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
        // Mendaftarkan alias agar bisa dipanggil singkat: ->middleware('member')
        $middleware->alias([
            'catat' => CatatAksesMiddleware::class,
            'member' => CekMemberMiddleware::class,
        ]);

        // Contoh menambahkan middleware ke semua rute grup 'web'
        // $middleware->appendToGroup('web', CatatAksesMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
```

### D. Menerapkan Middleware di Route, Group, dan Controller
1. **Di satu Route:**
   ```php
   Route::get('/member/area', [MemberController::class, 'index'])
       ->middleware(['catat', 'member']);
   ```
2. **Di Route Group:**
   ```php
   Route::middleware(['catat', 'member'])->group(function () {
       Route::get('/member/profil', [MemberController::class, 'profil']);
       Route::get('/member/riwayat', [MemberController::class, 'riwayat']);
   });
   ```
3. **Di dalam Controller (Konvensi Laravel 11–13 dengan `HasMiddleware`):**
   ```php
   use Illuminate\Routing\Controllers\HasMiddleware;
   use Illuminate\Routing\Controllers\Middleware;

   class MemberController extends Controller implements HasMiddleware
   {
       public static function middleware(): array
       {
           return [
               'catat',
               new Middleware('member', except: ['infoPublik']),
           ];
       }
   }
   ```
   > **Catatan:** Di Laravel 13, base `Controller` tidak lagi memiliki `$this->middleware(...)` di constructor. Gunakan interface `HasMiddleware` atau pasang langsung di `routes/web.php`.

### E. Perjalanan Request & Urutan Eksekusi Middleware
```text
Request masuk → Middleware 1 (before) → Middleware 2 (before) → Controller
                                                                   │
Response keluar ← Middleware 1 (after) ← Middleware 2 (after) ◄────┘
```
* Jika Middleware 1 adalah `catat` dan Middleware 2 adalah `member`, maka `catat` berjalan lebih dulu. Jika `member` menolak akses (`abort(403)`), Controller tidak pernah disentuh.

---

## 5. Studi Kasus Utama: Area Member vs Tamu + Pencatat Akses

**Situasi:** Kamu mengelola situs komunitas **Ruang Baca**. Ada halaman publik `/tamu` untuk semua orang, dan halaman khusus `/area-member` yang hanya boleh dibuka jika ada query/header tiruan `?kode=RAHASIA` (sebagai simulasi sebelum kita memakai `Auth` di Materi 71). Semua akses ke kedua halaman harus dicatat oleh `CatatAksesMiddleware`.

### Langkah 1: Buat `CekMemberMiddleware`
```powershell
php artisan make:middleware CekMemberMiddleware
```
Isi `app/Http/Middleware/CekMemberMiddleware.php`:
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekMemberMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->query('kode') !== 'RAHASIA') {
            return redirect()->route('tamu.index')
                ->with('peringatan', 'Akses ditolak! Khusus member terdaftar.');
        }

        return $next($request);
    }
}
```

### Langkah 2: Daftarkan Alias di `bootstrap/app.php`
Tambahkan `'catat' => CatatAksesMiddleware::class` dan `'member' => CekMemberMiddleware::class` di `->withMiddleware(...)` seperti contoh pada Bagian 4.C.

### Langkah 3: Pasang di `routes/web.php`
```php
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['catat'])->group(function () {
    Route::get('/tamu', function () {
        $pesan = session('peringatan') ?? 'Selamat datang di Lobby Tamu!';
        return "<h1>Area Tamu</h1><p>{$pesan}</p>";
    })->name('tamu.index');

    Route::get('/area-member', function () {
        return '<h1>Area Eksklusif Member</h1><p>Halo Member! Kamu lolos pemeriksaan middleware.</p>';
    })->middleware('member')->name('member.area');
});
```

### Tebak Dulu!
1. Apa yang terjadi jika kamu membuka `http://127.0.0.1:8000/area-member` tanpa parameter `?kode=RAHASIA`?
2. Jika kamu membuka `http://127.0.0.1:8000/area-member?kode=RAHASIA`, header HTTP tambahan apa yang terlihat di DevTools Network?

**Jawaban:**
1. `CekMemberMiddleware` memblokir request dan mengarahkan browser (*redirect 302*) ke `/tamu` dengan pesan `'Akses ditolak! Khusus member terdaftar.'`.
2. Header `X-Dicatat-Oleh: Middleware-Laravel-13` yang dipasang oleh `CatatAksesMiddleware` pada fase *after middleware*.

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan `php artisan route:list --path=area-member` → kolom middleware akan menampilkan `web, catat, member`.
2. Buka DevTools → tab **Network**:
   * Akses `/area-member` → lihat status `302 Found` menuju `/tamu`.
   * Akses `/area-member?kode=RAHASIA` → klik request tersebut di tab Network → bagian **Response Headers** → cek keberadaan `X-Dicatat-Oleh`.
3. Buka `storage/logs/laravel.log` → pastikan setiap akses tercatat dengan IP dan URL lengkap.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa `return $next($request);` di dalam Middleware
* **Gejala:** Halaman tampil putih kosong (tanpa output apa-apa) walaupun tidak ada pesan error.
* **Penyebab:** Method `handle()` selesai tanpa mengembalikan objek `Response` dari `$next($request)`.
* **Versi Benar:** Selalu akhiri jalur lolos dengan `return $next($request);`.

### Kesalahan 2: Mencari `app/Http/Kernel.php` di Laravel 13
* **Gejala:** Bingung mengikuti tutorial lama karena file `Kernel.php` tidak ada di proyek.
* **Penyebab:** Sejak Laravel 11 hingga Laravel 13, `Kernel.php` digantikan oleh `bootstrap/app.php`.
* **Versi Benar:** Daftarkan semua alias dan grup middleware di `bootstrap/app.php` dalam `->withMiddleware(...)`.

### Kesalahan 3: Salah urutan middleware atau lupa mendaftarkan alias
* **Gejala:** Error `Target class [member] does not exist.`
* **Penyebab:** Menulis `->middleware('member')` di route, padahal alias `'member'` belum didaftarkan di `bootstrap/app.php`.
* **Versi Benar:** Daftarkan alias di `$middleware->alias(['member' => CekMemberMiddleware::class])`.

---

## 8. Keamanan dan Keterkaitan

* **Jangan Pernah Percaya Pemeriksaan Client-Side:** Menyembunyikan tombol menu admin di HTML/JavaScript bukan keamanan—penyerang bisa langsung mengetik URL-nya di browser. Pemeriksaan otentikasi (`auth`) dan peran/hak akses wajib dipasang di **Middleware** (sisi server) agar request ilegal dihentikan sebelum menyentuh Controller.
* **Keterkaitan:** Di Materi 71 (*Authentication*), kita akan memakai middleware bawaan `auth`, `guest`, dan `throttle` untuk melindungi sistem login yang sesungguhnya.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Portal **Ujian Online Kampus**.

1. **Level 1 (Mudah):** Buat middleware `CekJamUjianMiddleware` yang hanya mengizinkan akses jika query `?aktif=1` ada di URL; jika tidak, kembalikan `abort(403, 'Ujian belum dibuka')`. Daftarkan alias `'jam.ujian'` di `bootstrap/app.php` dan pasang pada rute `/ruang-ujian`.
2. **Level 2 (Sedang):** Buat middleware dengan parameter `CekPeranMiddleware` (`handle(Request $request, Closure $next, string $peran)`) yang mengecek `$request->query('peran') === $peran`. Pasang pada rute `/dosen/nilai` dengan `->middleware('peran:dosen')`.
3. **Level 3 (Menantang):** Tanpa melihat contoh di atas, buat middleware `UkurWaktuMiddleware` (*before & after*) yang mencatat durasi eksekusi request dalam milidetik (`microtime(true)`) lalu menyisipkan header `X-Waktu-Eksekusi-Ms` pada response. Terapkan ke seluruh grup rute `web` melalui `bootstrap/app.php`.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: `php artisan make:middleware CekJamUjianMiddleware`.
* Level 2: Parameter ketiga di `handle(Request $request, Closure $next, string $peran)` otomatis menerima teks setelah tanda titik dua (`peran:dosen`).
* Level 3: `$mulai = microtime(true); $response = $next($request); $durasi = round((microtime(true) - $mulai) * 1000, 2);`. Gunakan `$middleware->appendToGroup('web', UkurWaktuMiddleware::class);`.

</details>

---

## 10. Cek Pemahaman

1. Di mana tempat mendaftarkan alias middleware di Laravel 13?
2. Apa yang terjadi pada Controller jika sebuah middleware memanggil `return redirect('/login')` tanpa memanggil `$next($request)`?
3. Apa perbedaan *Before Middleware* dan *After Middleware*? Berikan masing-masing satu contoh kegunaannya!
4. Mengapa kita tidak bisa lagi memakai `$this->middleware(...)` di constructor Controller pada proyek Laravel 13 baru? Apa penggantinya?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa middleware jauh lebih baik daripada menulis pengecekan `if (!login)` di setiap method Controller?

---

## 11. Ringkasan Cepat

1. Middleware adalah pos pemeriksaan berantai sebelum (dan sesudah) Controller dijalankan.
2. Buat middleware dengan `php artisan make:middleware NamaMiddleware`.
3. `return $next($request)` meneruskan request; `redirect()`/`abort()` menghentikan alur.
4. Di **Laravel 13**, semua alias dan grup middleware didaftarkan di `bootstrap/app.php` (`->withMiddleware()`), bukan `Kernel.php`.
5. Gunakan middleware bawaan seperti `auth`, `guest`, dan `throttle:10,1`.
6. Middleware bisa dipasang di route, route group, atau Controller (`HasMiddleware`).

---

**Materi Berikutnya:** [65. Request dan Response](./65-request-dan-response.md) — Setelah request lolos dari penjagaan middleware dan masuk ke Controller, bagaimana cara membaca data form, file, atau query string dari `$request`, lalu membalasnya dengan view, redirect + flash message, atau JSON? Kita bahas di Materi 65.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   `CekJamUjianMiddleware.php`:
   ```php
   public function handle(Request $request, Closure $next): Response
   {
       if ($request->query('aktif') !== '1') {
           abort(403, 'Ujian belum dibuka');
       }

       return $next($request);
   }
   ```
   Di `bootstrap/app.php`: `'jam.ujian' => CekJamUjianMiddleware::class`.
   Di `routes/web.php`: `Route::get('/ruang-ujian', fn () => 'Selamat mengerjakan!')->middleware('jam.ujian');`.
2. **Level 2:**
   `CekPeranMiddleware.php`:
   ```php
   public function handle(Request $request, Closure $next, string $peran): Response
   {
       if ($request->query('peran') !== $peran) {
           abort(403, "Hanya untuk peran: {$peran}");
       }

       return $next($request);
   }
   ```
   Di `routes/web.php`: `Route::get('/dosen/nilai', fn () => 'Input Nilai')->middleware('peran:dosen');`.
3. **Level 3:**
   `UkurWaktuMiddleware.php`:
   ```php
   public function handle(Request $request, Closure $next): Response
   {
       $mulai = microtime(true);
       $response = $next($request);
       $durasiMs = round((microtime(true) - $mulai) * 1000, 2);

       $response->headers->set('X-Waktu-Eksekusi-Ms', (string) $durasiMs);

       return $response;
   }
   ```
   Di `bootstrap/app.php`: `$middleware->appendToGroup('web', UkurWaktuMiddleware::class);`.
