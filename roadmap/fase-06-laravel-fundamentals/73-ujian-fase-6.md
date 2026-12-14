# 73. Ujian Fase 6

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## Petunjuk Ujian
Ujian ini mengukur penguasaanmu terhadap seluruh fondasi Laravel 13 dan PostgreSQL 19 sebelum melangkah ke Fase 7 (Frontend Laravel). Kerjakan **Bagian A (10 Soal Campuran)** dan **Bagian B (2 Tantangan Kode Tanpa Kerangka)** secara mandiri terlebih dahulu sebelum memeriksa Rubrik & Contoh Solusi Pembanding.

---

## Bagian A: Soal Campuran (Analisis, Debugging, & Konsep)

1. **(Laravel 13 Architecture)** Di proyek Laravel 13 baru, seorang teman mencarimu karena tidak menemukan file `app/Http/Kernel.php` untuk mendaftarkan alias middleware `'admin'`. Di file mana dan di dalam method apa alias middleware tersebut harus didaftarkan pada Laravel 13?
2. **(Keamanan `.env`)** Proyek Laravel-mu baru saja di-deploy ke server, namun saat terjadi error SQL, browser menampilkan password PostgreSQL di layar. Variabel `.env` apa yang lupa diubah, dan apa nilai yang seharusnya dipakai di server produksi?
3. **(Routing & Bug)** Perhatikan `routes/web.php` berikut. Mengapa saat pengguna mengakses `/artikel/populer`, aplikasi selalu memanggil method `show('populer')` alih-alih `populer()`? Bagaimana memperbaikinya?
   ```php
   Route::get('/artikel/{slug}', [ArtikelController::class, 'show']);
   Route::get('/artikel/populer', [ArtikelController::class, 'populer']);
   ```
4. **(Migration)** Kamu sudah menjalankan `php artisan migrate` dan meng-push migration `create_pegawai_table` ke Git tim. Keesokan harinya kamu butuh menambah kolom `jabatan` pada tabel `pegawai`. Mengapa kamu **tidak boleh** langsung mengedit file `create_pegawai_table.php` yang lama? Apa yang harus dilakukan?
5. **(Mass Assignment & Keamanan)** Temukan celah keamanan fatal pada kode di bawah ini dan jelaskan bagaimana penyerang bisa memanfaatkannya serta cara memperbaikinya:
   ```php
   // Model Akun.php
   protected $guarded = [];
   // Kolom di tabel: id, nama, email, saldo, is_verified

   // AkunController.php
   public function store(Request $request) {
       Akun::create($request->all());
   }
   ```
6. **(PostgreSQL & Eloquent)** Saat mencari nama pelanggan `"budi"` menggunakan `Pelanggan::where('nama', 'LIKE', '%budi%')->get()`, data `"Budi Santoso"` di PostgreSQL tidak ditemukan. Mengapa itu terjadi dan bagaimana cara memperbaikinya di PostgreSQL?
7. **(Validation)** Mengapa pada form **Edit** profil pengguna, aturan `'email' => 'required|email|unique:users,email'` sering gagal saat pengguna menyimpan perubahan tanpa mengganti emailnya? Tuliskan perbaikan aturan validasinya!
8. **(Authentication & Session)** Sebutkan 2 alasan keamanan mengapa tombol Logout harus dikirim lewat `POST` dengan `@csrf` dan wajib memanggil `$request->session()->invalidate()` + `regenerateToken()`.
9. **(Middleware)** Apa akibatnya jika di dalam method `handle(Request $request, Closure $next)` pada sebuah custom middleware, kamu lupa menuliskan `return $next($request);`?
10. **(Starter Kit vs Manual Blade)** Mengapa pada Fase 6 ini kita membangun login/register secara manual dengan Blade, dan bagaimana kaitannya dengan starter kit resmi Laravel 13 terbaru?

---

## Bagian B: Tantangan Kode Tanpa Kerangka

Buatlah solusi untuk dua tantangan berikut dari nol (tanpa kerangka kode):

### Tantangan 1: Sistem Antrean Tiket Konsultasi (Mini App)
Bangun fitur **Tiket Konsultasi Mahasiswa** dengan daftar kebutuhan berikut:
1. Buat migration & model `Tiket` (`nama_mahasiswa`, `nim`, `topik`, `status` default `'menunggu'`, `prioritas` integer default `1`). Lindungi dengan `$fillable` (kolom `status` tidak boleh diisi lewat mass assignment pengguna).
2. Buat `TiketFactory` menggunakan Faker `id_ID` dan tanam 25 data dummy melalui `DatabaseSeeder` (hanya berjalan jika `app()->isLocal()`).
3. Buat `TiketController` (`index`, `create`, `store`, `selesai`) + `StoreTiketRequest` dengan validasi lengkap (`nim` unik, `topik` minimal 10 karakter) dan pesan error kustom bahasa Indonesia.
4. Sediakan pencarian `ILIKE` di halaman daftar tiket, flash message setelah berhasil membuat/menyelesaikan tiket, dan `old()` + `@error` di form Blade.

### Tantangan 2: Middleware Penjaga Akses Berbasis Jam + Audit Log
Bangun sebuah custom middleware `JamLayananMiddleware` dan pasang di `bootstrap/app.php` dengan alias `'jam.layanan'`:
1. Middleware menerima parameter jam buka dan jam tutup, misalnya `->middleware('jam.layanan:08,17')`.
2. Jika jam saat ini (`(int) date('H')`) berada di luar rentang tersebut, tolak akses dengan `abort(403, 'Layanan hanya buka pukul 08:00 - 17:00.')` dan catat percobaan akses di luar jam ke `storage/logs/laravel.log`.
3. Jika lolos, teruskan request dan tambahkan response header `X-Status-Layanan: Buka`.

---

## Rubrik Penilaian

| Kriteria | Bobot | Standar Lulus (Skor ≥ 80) |
| :--- | :---: | :--- |
| **Arsitektur & Konvensi Laravel 13** | 20% | Middleware/routing diatur di `bootstrap/app.php` & `routes/web.php`; urutan rute benar; Controller ramping. |
| **Database & Migration PostgreSQL** | 20% | Tipe kolom tepat, `foreignId`/`unique` benar, memakai `ILIKE` untuk pencarian PostgreSQL, seeder aman. |
| **Keamanan (Mass Assignment, Validation, Auth)** | 30% | Selalu pakai `$fillable` & `$request->validated()`, `@csrf` di semua form POST, `session()->regenerate()` saat login, tidak ada `$request->all()` ke `create()`. |
| **Kelengkapan Fitur & UX** | 20% | Flash message, `old()`, `@error` per kolom tampil rapi; `findOrFail` dipakai untuk 404. |
| **Kebersihan Kode (PSR-12 & Type Hint)** | 10% | Penamaan jelas, return type (`View`, `RedirectResponse`, `Response`) konsisten. |

---

## Kunci Jawaban Bagian A & Contoh Solusi Pembanding Bagian B

<details>
<summary>Buka Pembahasan Jawaban Setelah Mengerjakan Ujian</summary>

### Pembahasan Bagian A
1. Di `bootstrap/app.php` di dalam closure `->withMiddleware(function (Middleware $middleware) { $middleware->alias(['admin' => ...]); })`.
2. `APP_DEBUG=true` lupa diubah. Di produksi wajib `APP_DEBUG=false` dan `APP_ENV=production`.
3. Karena Laravel mencocokkan rute dari atas ke bawah; `{slug}` menangkap `'populer'`. Perbaikan: pindahkan rute statis `/artikel/populer` **ke atas** `/artikel/{slug}`.
4. Karena file lama sudah tercatat di tabel `migrations` sehingga tidak akan dijalankan lagi oleh tim/produksi. Buat migration baru (`php artisan make:migration add_jabatan_to_pegawai_table`) dengan `Schema::table(...)`.
5. Celah **Mass Assignment**: penyerang bisa mengirim `saldo=99999999` dan `is_verified=1` lewat DevTools. Perbaikan: hapus `$guarded = []`, ganti dengan `protected $fillable = ['nama', 'email'];`, dan gunakan `$request->validated()` alih-alih `$request->all()`.
6. Di PostgreSQL, operator `LIKE` bersifat *case-sensitive*. Gunakan `ILIKE`: `Pelanggan::where('nama', 'ILIKE', '%budi%')->get()`.
7. Aturan `unique` menganggap email milik baris yang sedang diedit sebagai duplikat. Perbaikan: `Rule::unique('users', 'email')->ignore($user->id)`.
8. (a) Mencegah serangan CSRF yang memaksa user logout lewat tag `<img src="/logout">` jika memakai `GET`; (b) `invalidate()` menghapus data sesi lama dan `regenerateToken()` mengganti token CSRF agar sesi lama tidak bisa dipakai ulang.
9. Halaman akan tampil putih kosong karena tidak ada objek `Response` yang dikembalikan.
10. Starter kit resmi Laravel 13 memakai stack Livewire/Flux atau Inertia (React/Vue/Svelte) yang berada di luar cakupan jalur Blade kita; membangun manual membuat kita paham penuh alur `Auth`, session, validasi, dan throttle tanpa bergantung pada stack lain.

### Contoh Solusi Pembanding Tantangan 2 (`JamLayananMiddleware.php`)
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class JamLayananMiddleware
{
    public function handle(Request $request, Closure $next, string $buka = '8', string $tutup = '17'): Response
    {
        $jamSekarang = (int) date('H');

        if ($jamSekarang < (int) $buka || $jamSekarang >= (int) $tutup) {
            Log::warning('Akses di luar jam layanan', [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'jam' => $jamSekarang,
            ]);

            abort(403, "Layanan hanya buka pukul {$buka}:00 - {$tutup}:00.");
        }

        $response = $next($request);
        $response->headers->set('X-Status-Layanan', 'Buka');

        return $response;
    }
}
```
Daftarkan di `bootstrap/app.php`:
```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->alias([
        'jam.layanan' => \App\Http\Middleware\JamLayananMiddleware::class,
    ]);
})
```

</details>

---

## Penutup Fase 6: Laravel Fundamentals

Selamat! Kamu telah menuntaskan seluruh fondasi **Laravel 13 + PostgreSQL 19**.

### Rangkuman Fase 6
Kamu memulai dari instalasi Laravel 13 tanpa starter kit, memahami arsitektur modern `bootstrap/app.php`, menelusuri struktur folder dan siklus hidup request, mengatur `routes/web.php`, merapikan logika di Controller, menyaring akses dengan Middleware, mengolah `Request` & `Response`, mengelola skema PostgreSQL lewat Migration, menjaga keamanan Model dengan `$fillable`, melakukan CRUD dengan Eloquent ORM, mengisi data uji dengan Seeder & Factory, memvalidasi input lewat Form Request, hingga membangun sistem Authentication Blade manual yang aman.

### Daftar Periksa "Standar Lulus" Fase 6
- [ ] Bisa membuat proyek Laravel 13 baru dan menghubungkannya ke PostgreSQL 19 lewat `.env` tanpa membocorkan rahasia ke Git.
- [ ] Paham perbedaan peran `bootstrap/app.php`, `routes/web.php`, `Controller`, `Middleware`, `Model`, dan `View`.
- [ ] Mampu membuat migration berelasi (`foreignId` + `constrained`) dan tidak pernah mengubah migration lama yang sudah berjalan.
- [ ] Selalu melindungi Model dengan `$fillable` dan validasi dengan Form Request (`$request->validated()`).
- [ ] Mampu membangun alur Register, Login, Logout Blade dengan `Auth` facade, `session()->regenerate()`, dan `RateLimiter`.

### Kesalahan yang Paling Sering Terjadi di Fase 6
1. Lupa menyertakan `@csrf` di form `POST` sehingga terkena error `419 Page Expired`.
2. Memanggil `env()` langsung di Controller/View alih-alih lewat `config()`.
3. Memakai `$request->all()` ke `Model::create()` tanpa `$fillable` (celah Mass Assignment).
4. Memakai `LIKE` alih-alih `ILIKE` saat pencarian teks di PostgreSQL.
5. Lupa mengecualikan ID saat validasi `unique` pada form edit/update.

### Apa yang Akan Dipelajari di Fase Berikutnya?
Di **Fase 7: Frontend Laravel**, kita akan mempercantik tampilan aplikasi Laravel-mu agar siap dipamerkan sebagai dashboard modern! Kamu akan belajar **Blade Template & Components**, **Layout & Slots**, integrasi **Tailwind CSS + Vite** versi terbaru, **Responsive Design**, komponen interaktif ringan dengan **Alpine.js** (modal konfirmasi hapus, dropdown, sidebar), form & tabel lengkap, hingga **Pagination** yang rapi.

---

**Fase Berikutnya:** [Fase 7: Frontend Laravel](../fase-07-frontend-laravel/README.md)
