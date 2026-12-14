# 71. Authentication

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di Fase 5, kamu membangun sistem login dari nol: memanggil `password_hash()`, `password_verify()`, `session_regenerate_id()`, dan menjaga setiap halaman secara manual. Meskipun berhasil, satu kesalahan kecil saja (misalnya lupa regenerasi session saat login atau lupa hash password saat register) bisa membuka celah keamanan serius.

Laravel menyediakan sistem **Authentication** yang tangguh melalui **`Auth` facade**, middleware `auth` & `guest`, *hashing* password otomatis, fitur *Remember Me*, hingga pembatasan percobaan login (*throttle*) untuk mencegah *brute-force*. Di materi ini, kita akan membangun alur **Register, Login, Dashboard, dan Logout secara manual menggunakan Blade** agar kamu benar-benar mengerti cara kerjanya, baru kemudian kita lihat secara jujur apa saja *starter kit* resmi yang ada di dokumentasi Laravel 13 terbaru.

---

## 2. Analogi Dunia Nyata

Bayangkan **sistem kartu akses di platform kursus kampus**:
* **User Provider** adalah **buku induk mahasiswa** (tabel `users` di PostgreSQL) tempat menyimpan identitas dan password ter-hash.
* **Guard** adalah **cara pemeriksaan identitas**—untuk web biasa menggunakan **Session Cookie** (`web` guard), sedangkan untuk aplikasi HP/API nanti menggunakan **Token** (dibahas di Fase 8).
* **Login (`Auth::attempt`)** adalah proses satpam mencocokkan NIM/email dan password di buku induk, lalu **mencetak kartu akses baru yang segar** (`session()->regenerate()`) agar kartu lama yang mungkin dicuri orang tidak berlaku lagi.
* **Throttle Login** adalah **aturan blokir sementara**: salah memasukkan password 5 kali berturut-turut, loket dikunci 1 menit agar pencuri tidak bisa menebak password terus-menerus.

| Bagian Analogi (Kartu Akses Kampus) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Buku induk pemilik akun | **Provider** (Eloquent `App\Models\User`) |
| Metode pemeriksaan kartu akses (Session vs Token) | **Guard** (`web` guard di `config/auth.php`) |
| Satpam yang memeriksa email & password | **`Auth::attempt($credentials, $remember)`** |
| Mengganti nomor gelang/kartu akses setelah login | **`$request->session()->regenerate()`** |
| Mengunci loket setelah 5x salah password | **`RateLimiter`** / throttle login |
| Pintu khusus peserta yang sudah masuk / belum masuk | Middleware **`auth`** dan **`guest`** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 5 (Auth PHP Manual) | Di Laravel 13 (`Auth` Facade) | Catatan Perbedaan |
| :--- | :--- | :--- |
| `password_hash($pw, PASSWORD_DEFAULT)` | `Hash::make($pw)` atau cast `'password' => 'hashed'` di Model `User` | Model `User` bawaan Laravel 13 sudah punya cast `'password' => 'hashed'` sehingga otomatis di-hash saat disimpan! |
| `SELECT * FROM users` + `password_verify()` + `$_SESSION['user_id'] = ...` | `Auth::attempt(['email' => ..., 'password' => ...])` | Satu baris mengecek user, memverifikasi hash password, dan menyimpan sesi login! |
| `session_regenerate_id(true)` | `$request->session()->regenerate()` | Tetap **WAJIB** dipanggil setelah login berhasil untuk mencegah *Session Fixation*. |
| Menulis `if (!isset($_SESSION['user_id']))` di tiap file | `->middleware('auth')` di `routes/web.php` | Otomatis mengarahkan tamu yang belum login ke rute bernama `'login'`. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Guard dan Provider (Pengantar)
Di `config/auth.php`:
* **Guard (`web`):** Menggunakan **session** dan **cookie** untuk melacak status login di browser.
* **Provider (`users`):** Menggunakan Model Eloquent `App\Models\User` (tabel `users` di PostgreSQL) untuk mengambil data pengguna.

### B. `Auth` Facade yang Sering Dipakai
```php
use Illuminate\Support\Facades\Auth;

// 1. Mencoba login (otomatis cek email & password_verify)
$berhasil = Auth::attempt($credentials, $remember); // bool

// 2. Meloginkan user langsung (misal setelah register)
Auth::login($user);

// 3. Mengecek apakah sedang login
if (Auth::check()) { ... }

// 4. Mengambil objek User yang sedang login (atau null)
$user = Auth::user();
$userId = Auth::id();

// 5. Logout
Auth::logout();
```

### C. Keamanan Sesi Saat Login & Logout
Saat login berhasil:
```php
$request->session()->regenerate(); // Mencegah Session Fixation!
```
Saat logout:
```php
Auth::logout();
$request->session()->invalidate();      // Menghapus data sesi lama
$request->session()->regenerateToken(); // Mengganti token CSRF baru
```

### D. Throttle Login (Mencegah Brute-Force)
Penyerang bisa memakai bot untuk mencoba ribuan kombinasi password per detik. Kita bisa membatasinya dengan `RateLimiter` di Laravel (atau middleware `throttle:5,1` pada rute POST login):

```php
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

$throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
    $detik = RateLimiter::availableIn($throttleKey);
    return back()->withErrors([
        'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.",
    ]);
}
```
Jika gagal login, panggil `RateLimiter::hit($throttleKey, 60);`. Jika berhasil, panggil `RateLimiter::clear($throttleKey);`.

### E. Alur Reset Password & Verifikasi Email (Gambaran Konsep)
Laravel juga menyediakan alur bawaan untuk dua fitur penting ini:
1. **Verifikasi Email:** Model `User` mengimplementasikan interface `MustVerifyEmail`. Setelah register, Laravel mengirim tautan bertanda tangan (*signed URL*) ke email pengguna; rute sensitif dilindungi middleware `verified`.
2. **Reset Password:** Pengguna meminta link reset → Laravel membuat token acak sementara di tabel `password_reset_tokens` dan mengirimkannya via email → pengguna mengisi password baru menggunakan token tersebut. (Pengiriman email & antrean dibahas di Fase 8).

---

## 5. Studi Kasus Utama: Area Akun Platform Kursus (Manual Blade)

**Situasi:** Kamu membangun fitur **Register, Login, Dashboard, dan Logout** untuk platform kursus **KelasKita** secara manual menggunakan Blade, PostgreSQL, dan `Auth` facade—lengkap dengan `remember me`, regenerasi sesi, dan throttle 5x percobaan.

### Langkah 1: Pastikan Migration `users` Sudah Dijalankan
Laravel sudah menyediakan migration `users` bawaan (`0001_01_01_000000_create_users_table.php`). Pastikan kamu sudah menjalankan:
```powershell
php artisan migrate
```
Dan pastikan di `app/Models/User.php` ada `'name'`, `'email'`, `'password'` di `$fillable` serta `'password' => 'hashed'` di `casts()`.

### Langkah 2: Buat `AuthController.php`
```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Password otomatis di-hash oleh cast 'password' => 'hashed' di Model User
        $user = User::create($validated);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('sukses', 'Akun berhasil dibuat!');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['email']) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $detik = RateLimiter::availableIn($throttleKey);
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => "Terlalu banyak percobaan. Tunggu {$detik} detik."]);
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        RateLimiter::hit($throttleKey, 60);

        // Pesan error seragam agar penyerang tidak tahu email terdaftar atau tidak
        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'Email atau password salah.']);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Kamu telah keluar.');
    }
}
```

### Langkah 3: Buat View Blade (`register.blade.php`, `login.blade.php`, `dashboard.blade.php`)
**`resources/views/auth/login.blade.php`:**
```html
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Login - KelasKita</title></head>
<body>
    <h1>Masuk ke Platform Kursus</h1>

    @if (session('sukses'))
        <p style="color: green;">{{ session('sukses') }}</p>
    @endif

    <form action="{{ route('login.post') }}" method="POST">
        @csrf
        <div>
            <label>Email:</label><br>
            <input type="email" name="email" value="{{ old('email') }}" required>
            @error('email') <div style="color: red;">{{ $message }}</div> @enderror
        </div>
        <div style="margin-top: 8px;">
            <label>Password:</label><br>
            <input type="password" name="password" required>
        </div>
        <div style="margin-top: 8px;">
            <label><input type="checkbox" name="remember"> Ingat saya</label>
        </div>
        <button type="submit" style="margin-top: 10px;">Masuk</button>
    </form>
    <p>Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a></p>
</body>
</html>
```

**`resources/views/auth/register.blade.php`:**
```html
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Daftar - KelasKita</title></head>
<body>
    <h1>Daftar Akun Baru</h1>
    <form action="{{ route('register.post') }}" method="POST">
        @csrf
        <div>
            <label>Nama:</label><br>
            <input type="text" name="name" value="{{ old('name') }}" required>
            @error('name') <div style="color: red;">{{ $message }}</div> @enderror
        </div>
        <div style="margin-top: 8px;">
            <label>Email:</label><br>
            <input type="email" name="email" value="{{ old('email') }}" required>
            @error('email') <div style="color: red;">{{ $message }}</div> @enderror
        </div>
        <div style="margin-top: 8px;">
            <label>Password:</label><br>
            <input type="password" name="password" required>
            @error('password') <div style="color: red;">{{ $message }}</div> @enderror
        </div>
        <div style="margin-top: 8px;">
            <label>Konfirmasi Password:</label><br>
            <input type="password" name="password_confirmation" required>
        </div>
        <button type="submit" style="margin-top: 10px;">Daftar</button>
    </form>
    <p>Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
</body>
</html>
```

**`resources/views/dashboard.blade.php`:**
```html
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Dashboard - KelasKita</title></head>
<body>
    <h1>Dashboard Kursus</h1>
    <p>Halo, <strong>{{ auth()->user()->name }}</strong> ({{ auth()->user()->email }})!</p>

    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit">Keluar (Logout)</button>
    </form>
</body>
</html>
```

### Langkah 4: Daftarkan Route di `routes/web.php`
```php
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
```

### Tebak Dulu!
1. Jika pengguna yang **sudah login** mencoba membuka `/login` lagi, apa yang terjadi?
2. Jika pengguna yang **belum login** mencoba membuka `/dashboard`, ke mana ia diarahkan?

**Jawaban:**
1. Karena rute `/login` dilindungi middleware `guest`, Laravel otomatis mengarahkannya ke `/dashboard` (halaman home/dashboard user yang sudah login).
2. Karena rute `/dashboard` dilindungi middleware `auth`, Laravel otomatis mengarahkannya ke rute bernama `'login'` (`/login`).

### Catatan Jujur Tentang Starter Kit Resmi Laravel 13
Sekarang kamu sudah paham cara kerja autentikasi Blade dari nol! Di dokumentasi resmi Laravel 13 terbaru, ketika menjalankan `laravel new nama-proyek`, Laravel menawarkan **Starter Kit resmi** yang langsung menghasilkan halaman login, register, lupa password, verifikasi email, dan pengaturan profil.

Namun **perlu disampaikan terus terang**: starter kit resmi Laravel terbaru saat ini menggunakan stack **React (Inertia)**, **Vue (Inertia)**, **Svelte (Inertia)**, atau **Livewire (dengan Flux UI)**—yang seluruhnya berada **di luar cakupan jalur belajar kita** (kita fokus pada **Blade + Tailwind CSS + Alpine.js + REST API**). Karena itu, untuk proyek Blade di roadmap ini, kita tetap mempertahankan jalur **Blade manual** seperti yang baru saja kamu bangun agar kamu punya kendali penuh atas setiap baris kode tanpa ketergantungan stack lain.

---

## 6. Cek di Browser / Terminal / Database

1. Buka `/register`, buat akun baru → otomatis masuk ke `/dashboard` dan nama tampil.
2. Cek tabel `users` di PostgreSQL lewat `tinker`:
   ```php
   App\Models\User::first()->password; // Pasti berbentuk hash bcrypt ($2y$...), bukan teks polos!
   ```
3. Klik Logout → coba akses `/dashboard` lagi → otomatis terlempar ke `/login`.
4. Coba salah masukkan password 5 kali berturut-turut → pada percobaan ke-6 muncul pesan throttle *"Terlalu banyak percobaan. Tunggu ... detik."*

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa memberi nama `->name('login')` pada rute GET `/login`
* **Gejala:** Error `Route [login] not defined.` saat tamu mencoba mengakses halaman yang dilindungi middleware `auth`.
* **Penyebab:** Middleware `auth` secara default mengalihkan pengguna ke rute bernama `'login'`.
* **Versi Benar:** Selalu beri `->name('login')` pada rute halaman login.

### Kesalahan 2: Lupa `$request->session()->regenerate()` setelah login
* **Gejala:** Tidak ada error, tetapi aplikasi rentan terhadap serangan *Session Fixation*.
* **Penyebab:** ID session sebelum dan sesudah login tetap sama.
* **Versi Benar:** Selalu panggil `$request->session()->regenerate();` tepat setelah `Auth::attempt()` atau `Auth::login()` berhasil.

### Kesalahan 3: Menampilkan pesan berbeda untuk "email tidak ditemukan" vs "password salah"
* **Gejala:** Penyerang bisa melakukan *user enumeration* (menebak email siapa saja yang terdaftar di sistem).
* **Penyebab:** Memberi pesan spesifik saat email tidak ada di database.
* **Versi Benar:** Selalu tampilkan pesan seragam: `'Email atau password salah.'`.

---

## 8. Keamanan dan Keterkaitan

* **Ringkasan Pertahanan Auth:**
  1. Password wajib di-hash (otomatis lewat cast `'hashed'` di Model `User`).
  2. Logout wajib memakai `POST` + `@csrf` (bukan `GET`, agar orang lain tidak bisa memaksa kita logout lewat tag `<img>`!).
  3. Wajib `$request->session()->regenerate()` saat login dan `invalidate()` + `regenerateToken()` saat logout.
  4. Pasang `RateLimiter` untuk mencegah serangan tebak password (*brute-force*).
* **Keterkaitan:** Seluruh materi Fase 6 (dari Instalasi sampai Authentication) akan kita gabungkan di **Materi 72 (PRAKTIK)** untuk membangun sistem manajemen data lengkap dengan Laravel!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Portal **Anggota Perpustakaan**.

1. **Level 1 (Mudah):** Buat rute `/profil` yang dilindungi middleware `auth`, lalu tampilkan nama dan email pengguna yang sedang login (`auth()->user()`) di sebuah view Blade `profil.blade.php`.
2. **Level 2 (Sedang):** Tambahkan fitur **Ubah Nama Profil** (`POST /profil`) di `ProfilController` yang memvalidasi `name` wajib string maks 100 karakter, lalu memperbarui data `auth()->user()->update($validated)` dan kembali dengan flash message `'sukses'`.
3. **Level 3 (Menantang):** Tanpa melihat kode di atas, buatlah fitur **Ganti Password** (`POST /profil/password`) untuk pengguna yang sedang login: validasi `current_password` (gunakan aturan bawaan Laravel `'current_password'`!), `password` baru minimal 8 karakter + `confirmed`, lalu perbarui password dan regenerasi token sesi.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: `Route::get('/profil', ...)->middleware('auth')->name('profil');`.
* Level 2: `$request->user()->update($validated);`.
* Level 3: Laravel punya aturan validasi bawaan `'current_password'` yang otomatis mengecek kecocokan dengan password user yang sedang login!

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan **Guard** dan **Provider** dalam sistem autentikasi Laravel?
2. Mengapa tombol Logout harus menggunakan `<form method="POST">` + `@csrf` dan bukan link `<a href="/logout">`?
3. Apa fungsi `$request->session()->regenerate()` saat login dan `invalidate()` saat logout?
4. Bagaimana cara kerja **Throttle Login** (`RateLimiter`) dalam melindungi form login?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa di kursus ini kita membangun halaman login/register secara manual menggunakan Blade alih-alih langsung memakai starter kit resmi Laravel 13?

---

## 11. Ringkasan Cepat

1. `Auth::attempt($credentials, $remember)` memverifikasi email & password ter-hash serta membuat sesi login.
2. Model `User` Laravel 13 otomatis meng-hash password lewat cast `'password' => 'hashed'`.
3. Lindungi halaman privat dengan `->middleware('auth')` dan halaman login/register dengan `->middleware('guest')`.
4. Wajib panggil `$request->session()->regenerate()` saat login dan `invalidate()` + `regenerateToken()` saat logout.
5. Gunakan `RateLimiter` untuk membatasi percobaan login gagal (*throttle*).
6. Berikan pesan error seragam (`Email atau password salah.`).
7. Kita memakai jalur Blade manual agar tetap fokus dan paham penuh tanpa stack di luar cakupan (Livewire/Inertia).

---

**Materi Berikutnya:** [72. PRAKTIK: Sistem Manajemen Data dengan Laravel](./72-praktik-sistem-manajemen-data-dengan-laravel.md) — Saatnya menggabungkan seluruh ilmu Fase 6 (Routing, Controller, Middleware, Migration, Model, Eloquent, Seeder/Factory, Validation, dan Authentication) ke dalam satu proyek nyata yang utuh!

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   Route::get('/profil', fn () => view('profil', ['user' => auth()->user()]))
       ->middleware('auth')
       ->name('profil');
   ```
2. **Level 2:**
   ```php
   public function updateNama(Request $request): RedirectResponse
   {
       $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);
       $request->user()->update($validated);

       return back()->with('sukses', 'Nama profil berhasil diperbarui.');
   }
   ```
3. **Level 3:**
   ```php
   public function updatePassword(Request $request): RedirectResponse
   {
       $validated = $request->validate([
           'current_password' => ['required', 'current_password'],
           'password' => ['required', 'string', 'min:8', 'confirmed'],
       ]);

       $request->user()->update(['password' => $validated['password']]);
       $request->session()->regenerateToken();

       return back()->with('sukses', 'Password berhasil diubah.');
   }
   ```
