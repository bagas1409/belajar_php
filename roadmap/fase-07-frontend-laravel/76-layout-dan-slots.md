# 76. Layout dan Slots

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, PHP 8.4+, Tailwind CSS v4, Alpine.js 3.x.

---

## 1. Gambaran Besar

Setiap halaman di aplikasi web punya bagian yang sama persis: tag `<html>`, `<head>`, pemanggilan CSS/JS Vite, navbar, dan footer. Kalau kamu menulis ulang kerangka HTML lengkap di setiap file `.blade.php`, mengubah satu link di navbar berarti mengedit puluhan file satu per satu.

Layout dan Slots membuatmu cukup menulis kerangka halaman satu kali saja, lalu halaman-halaman lain tinggal mengisi bagian kontennya (termasuk bagian spesifik seperti judul halaman, header aksi, atau script tambahan). Dengan memahami ini, kamu bisa memisahkan tampilan situs publik dan area admin dengan bersih dan terstruktur.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **kerangka panggung acara (layout)**:
- Struktur utama panggung (atap, lampu utama, sound system, pintu masuk) sudah terpasang tetap (`x-layouts.app`).
- Di tengah panggung ada **slot utama** (`{{ $slot }}`) tempat acara hari itu berlangsung (seminar, konser, atau wisuda).
- Di samping kanan panggung ada **slot tambahan bernama** (*named slot*, misalnya `<x-slot:actions>`) untuk menaruh papan nama pembicara atau tombol khusus acara hari itu.
- Jika acara hari itu butuh alat musik tambahan di sudut panggung, panitia cukup mendorongnya ke area `@stack('scripts')` lewat `@push('scripts')`.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Kerangka panggung tetap | `resources/views/components/layouts/app.blade.php` |
| Area utama panggung | `{{ $slot }}` |
| Sudut khusus papan nama/tombol | Named slot (`<x-slot:header>`, `{{ $header }}`) |
| Kotak peralatan tambahan per acara | `@stack('scripts')` dan `@push('scripts')` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di React Router / PHP Native (`include`) | Di Laravel Blade Modern | Status & Catatan |
| :--- | :--- | :--- |
| React Router: `<Outlet />` di dalam `<AppLayout>` | `{{ $slot }}` di dalam `components/layouts/app.blade.php` | **SAMA** konsepnya: layout membungkus konten halaman. |
| React: mengirim JSX lewat prop `<Layout header={<Header />}>` | Named slot `<x-slot:header>...</x-slot:header>` | **SAMA** tujuan: mengirim lebih dari satu area konten ke layout. |
| PHP native (Fase 2): `include 'header.php'` & `include 'footer.php'` | `<x-layouts.app> ... </x-layouts.app>` | **BERBEDA**: Blade Component membungkus dari luar ke dalam, lebih aman dari tag HTML yang lupa ditutup. |
| Laravel gaya lama: `@extends('layouts.app')` + `@section` + `@yield` | Gaya modern: Component Layout (`<x-layouts.app>`) | **BERBEDA**: Gaya lama `@extends/@section` masih jalan, tetapi Laravel modern lebih menyarankan Component Layout karena mendukung `@props` dan sintaks `<x-...>` yang seragam. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Membuat Component Layout Utama

Simpan di `resources/views/components/layouts/app.blade.php`:

```blade
@props([
    'title' => config('app.name', 'Aplikasi'),
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <nav class="border-b bg-white px-6 py-4">
        <a href="/" class="font-bold text-indigo-600">TokoKita</a>
    </nav>

    <main class="mx-auto max-w-5xl p-6">
        {{ $slot }}
    </main>

    @stack('scripts')
</body>
</html>
```

Penjelasan:
- `@props(['title' => ...])`: Memungkinkan tiap halaman mengirim judul tab browsernya sendiri lewat `<x-layouts.app title="Beranda">`.
- `{{ $slot }}`: Tempat seluruh isi halaman di dalam `<x-layouts.app>...</x-layouts.app>` akan disisipkan.
- `@stack('styles')` dan `@stack('scripts')`: Penampung kosong untuk CSS atau JS tambahan yang hanya dibutuhkan halaman tertentu (misalnya library grafik di halaman laporan saja).

### 4.2 Named Slots (`<x-slot:nama>`)

Kadang satu `{{ $slot }}` saja tidak cukup. Misalnya layout punya area header halaman dan tombol aksi di kanan atas yang opsional.

```blade
{{-- Di dalam layout: --}}
@isset($header)
    <div class="mb-6 flex items-center justify-between border-b pb-4">
        {{ $header }}
    </div>
@endisset
```

Di halaman pemanggil:

```blade
<x-layouts.app title="Daftar Produk">
    <x-slot:header>
        <h1 class="text-2xl font-bold">Daftar Produk</h1>
        <x-button>+ Tambah Produk</x-button>
    </x-slot:header>

    <p>Ini masuk ke $slot utama.</p>
</x-layouts.app>
```

### 4.3 `@push` dan `@stack` untuk Aset Per Halaman

Di halaman tertentu yang butuh script khusus:

```blade
<x-layouts.app title="Grafik Penjualan">
    <canvas id="salesChart"></canvas>

    @push('scripts')
        <script>
            console.log('Script ini hanya dimuat di halaman Grafik Penjualan!');
        </script>
    @endpush
</x-layouts.app>
```

### 4.4 Gaya Lama `@extends` / `@section` / `@yield` (Sekadar Mengenal)

Jika kamu membaca tutorial atau proyek Laravel lama, kamu akan sering bertemu pola ini:
- Di layout lama: `@yield('title')` dan `@yield('content')`.
- Di halaman anak: `@extends('layouts.app')` lalu `@section('content') ... @endsection`.

Pola tersebut masih didukung Laravel, tetapi **untuk proyek baru kita memakai Component Layout (`<x-layouts.app>`)** karena lebih konsisten dengan Blade Components, mudah menerima `@props`, dan mendukung banyak named slot secara bersih.

### 4.5 Perjalanan Sebuah Request

```text
Request ke /admin/dashboard
  → Controller merender view('admin.dashboard')
  → Blade melihat tag pembuka <x-layouts.admin title="Dashboard">
  → Blade mengumpulkan isi <x-slot:actions>, $slot utama, dan @push('scripts')
  → Blade menyuntikkannya ke kerangka resources/views/components/layouts/admin.blade.php
  → Hasil akhir berupa satu dokumen HTML lengkap dari <!DOCTYPE html> sampai </html>
```

---

## 5. Studi Kasus Utama: Dua Layout Berbeda (Situs Publik dan Area Admin)

Cerita: Aplikasi kita punya dua dunia berbeda: **Situs Publik** (tampilan terang dengan navbar horizontal di atas dan footer) dan **Area Admin** (sidebar gelap di kiri + area kerja di kanan). Kita akan membuat kedua layout tersebut dan menyusun masing-masing satu halaman memakai komponen dari Materi 75.

### Langkah 1: Layout Publik (`resources/views/components/layouts/public.blade.php`)

```blade
@props(['title' => 'Beranda'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — Portal Publik</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white text-slate-800">
    <header class="border-b border-slate-200 px-6 py-4">
        <div class="mx-auto flex max-w-5xl items-center justify-between">
            <a href="/" class="text-lg font-bold text-indigo-600">KampusPortal</a>
            <nav class="flex gap-4 text-sm">
                <a href="/" class="hover:text-indigo-600">Beranda</a>
                <a href="/admin" class="hover:text-indigo-600">Admin</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl flex-1 px-6 py-8">
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 py-4 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} KampusPortal
    </footer>
</body>
</html>
```

### Langkah 2: Layout Admin (`resources/views/components/layouts/admin.blade.php`)

```blade
@props(['title' => 'Dashboard'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — Admin Panel</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="flex min-h-screen bg-slate-100 text-slate-800">
    <aside class="w-60 bg-slate-900 p-5 text-slate-200">
        <p class="mb-6 text-lg font-bold text-white">Admin Panel</p>
        <nav class="space-y-2 text-sm">
            <a href="/admin" class="block rounded px-3 py-2 hover:bg-slate-800">Ringkasan</a>
            <a href="/" class="block rounded px-3 py-2 hover:bg-slate-800">Lihat Situs</a>
        </nav>
    </aside>

    <div class="flex-1 p-8">
        @isset($header)
            <div class="mb-6 flex items-center justify-between">
                {{ $header }}
            </div>
        @endisset

        {{ $slot }}
    </div>

    @stack('scripts')
</body>
</html>
```

### Langkah 3: Halaman Publik & Halaman Admin

`resources/views/home.blade.php`:
```blade
<x-layouts.public title="Beranda">
    <x-card title="Selamat Datang">
        <p class="text-slate-600">Ini adalah halaman publik dengan navbar atas dan footer.</p>
    </x-card>
</x-layouts.public>
```

`resources/views/admin/dashboard.blade.php`:
```blade
<x-layouts.admin title="Ringkasan">
    <x-slot:header>
        <h1 class="text-2xl font-bold text-slate-900">Ringkasan Sistem</h1>
        <x-button>+ Buat Laporan</x-button>
    </x-slot:header>

    <x-alert type="info">
        Kamu sedang melihat area admin dengan layout sidebar.
    </x-alert>

    @push('scripts')
        <script>
            console.log('Dashboard admin siap digunakan.');
        </script>
    @endpush
</x-layouts.admin>
```

Tambahkan route di `routes/web.php`:
```php
Route::view('/', 'home');
Route::view('/admin', 'admin.dashboard');
```

**Tebak dulu:**
1. Jika halaman `home.blade.php` tidak mendefinisikan `<x-slot:header>`, apakah layout `admin.blade.php` akan error? (Bagaimana kalau halaman admin lain tidak mengirim `<x-slot:header>`?)
2. Di halaman `admin/dashboard.blade.php`, di posisi mana `<script>console.log(...)</script>` akan muncul dalam HTML akhir?

*Jawaban:*
1. `home.blade.php` memakai `layouts.public` yang tidak punya `$header`. Jika halaman lain memakai `layouts.admin` tanpa `<x-slot:header>`, tidak akan error karena di layout kita sudah membungkusnya dengan `@isset($header)`.
2. Tepat di posisi `@stack('scripts')` di dalam `layouts/admin.blade.php` (tepat sebelum `</body>`).

**Cara menjalankan:**
Jalankan `php artisan serve` dan `npm run dev`, lalu bandingkan tampilan `http://127.0.0.1:8000/` dan `http://127.0.0.1:8000/admin`.

---

## 6. Cek di Browser / Terminal / Database

1. **Tab Console DevTools:** Buka `/admin`, lalu buka DevTools → tab **Console**. Kamu harus melihat pesan `Dashboard admin siap digunakan.` muncul, sedangkan di `/` pesan itu **tidak** muncul karena `@push('scripts')` hanya ada di halaman admin.
2. **View Page Source:** Pastikan di `/` maupun `/admin`, tag `<!DOCTYPE html>` hanya muncul satu kali dan tidak ganda.

---

## 7. Kesalahan Umum

### Kesalahan 1: Memakai Named Slot Tanpa `@isset` di Layout
- **Kode salah:** Langsung menulis `{{ $header }}` di layout tanpa `@isset($header)`.
- **Gejala:** Error `Undefined variable $header` ketika ada satu halaman yang tidak mengirim `<x-slot:header>`.
- **Penyebab:** Named slot bersifat wajib kecuali diberi nilai default atau dicek dengan `@isset`.
- **Versi benar:** Bungkus dengan `@isset($header) ... @endisset` atau daftarkan `'header' => null` di `@props`.

### Kesalahan 2: Salah Menulis Nama `@stack` dan `@push`
- **Kode salah:** Layout menulis `@stack('scripts')`, halaman menulis `@push('script')` (kurang huruf `s`).
- **Gejala:** Script tidak error, tetapi **tidak pernah muncul** di HTML akhir.
- **Penyebab:** Nama stack dan push harus sama persis.
- **Versi benar:** Pastikan keduanya konsisten (`@stack('scripts')` dan `@push('scripts')`).

### Kesalahan 3: Mencampur `@extends` dan `<x-layouts...>` dalam Satu Halaman
- **Kode salah:** Memakai `<x-layouts.admin>` di halaman yang di dalamnya masih ada `@section('content')`.
- **Gejala:** Konten tidak tampil atau muncul error layout tidak ditemukan.
- **Penyebab:** Kedua pendekatan adalah sistem layout yang berbeda.
- **Versi benar:** Pilih satu jalur konsisten (kita memakai Component Layout `<x-layouts.nama>`).

---

## 8. Keamanan dan Keterkaitan

- **Memisahkan layout publik dan admin:** Memisahkan layout membantu memastikan elemen sensitif admin (seperti link manajemen user) tidak ikut ter-render di halaman publik. Namun ingat: **menyembunyikan tombol di layout bukanlah otorisasi!** Route `/admin` tetap wajib dilindungi middleware `auth` dan pemeriksaan role di sisi server.
- **Keterkaitan:** Di **Materi 77 (Tailwind CSS di Laravel)** kita akan memastikan konfigurasi Vite + Tailwind CSS v4 membaca seluruh file layout dan komponen ini dengan benar.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi **Platform Kursus Online** dengan dua layout: layout siswa (`layouts.student`) dan layout autentikasi bersih di tengah layar (`layouts.auth` untuk login/register).

### Level 1 (Mudah)
Buat layout `resources/views/components/layouts/auth.blade.php` yang menengahkan konten di layar (`flex min-h-screen items-center justify-center bg-slate-100`), menerima `@props(['title' => 'Masuk'])`, dan merender `{{ $slot }}` di dalam `<div class="w-full max-w-md">`.

### Level 2 (Sedang)
Buat halaman `resources/views/auth/login.blade.php` yang memakai `<x-layouts.auth title="Login Siswa">`, lalu di dalamnya gunakan `<x-card title="Masuk ke Akun">` dan `<x-input>` untuk email dan password.

### Level 3 (Menantang)
Buat layout `resources/views/components/layouts/student.blade.php` tanpa kerangka kode dengan syarat:
- Menerima prop `title` dan `courseName` (opsional, default `null`).
- Memiliki named slot opsional `sidebar` untuk daftar bab kursus (tampil di kiri hanya jika `@isset($sidebar)`).
- Memiliki `@stack('scripts')` di bagian bawah `<body>`.
- Buat satu halaman contoh yang memakai layout ini lengkap dengan `<x-slot:sidebar>` dan `@push('scripts')`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Jangan lupa sertakan `<head>` lengkap dengan `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
- Level 2: Pastikan sudah ada komponen `<x-card>` dan `<x-input>` dari Materi 75.
- Level 3: Gunakan `@isset($sidebar) <aside class="w-64 ...">{{ $sidebar }}</aside> @endisset`.

</details>

---

## 10. Cek Pemahaman

1. Apa keuntungan utama memakai Component Layout (`<x-layouts.app>`) dibandingkan gaya lama `@extends` / `@section`?
2. Bagaimana cara membuat sebuah *named slot* di layout agar tidak menyebabkan error jika halaman pemanggil tidak mengisinya?
3. Kapan kamu perlu memakai `@push('scripts')` alih-alih menaruh `<script>` langsung di dalam file layout utama?
4. Mengapa memisahkan layout admin dan layout publik saja belum cukup untuk mengamankan halaman admin?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana alur kerja `{{ $slot }}`, `<x-slot:header>`, dan `@props(['title'])` saat sebuah halaman dirender oleh Blade?

---

## 11. Ringkasan Cepat

- Simpan layout di `resources/views/components/layouts/` agar bisa dipanggil sebagai `<x-layouts.app>` atau `<x-layouts.admin>`.
- Gunakan `@props(['title' => '...'])` untuk meneruskan judul halaman dan metadata lain ke layout.
- `{{ $slot }}` menampung isi utama halaman; gunakan `<x-slot:nama>` untuk area tambahan seperti header atau sidebar.
- Selalu cek keberadaan named slot opsional dengan `@isset($nama)`.
- Gunakan `@stack('scripts')` di layout dan `@push('scripts')` di halaman anak untuk aset khusus per halaman.
- Gaya lama `@extends/@section/@yield` masih ada di proyek lama, tetapi gunakan Component Layout untuk proyek baru.

---

**Materi berikutnya:** [77. Tailwind CSS di Laravel](./77-tailwind-css-di-laravel.md). Layout dan komponen kita sudah memakai class Tailwind; di materi berikutnya kita akan membedah cara kerja Tailwind CSS v4 bersama Vite di Laravel 13, termasuk jebakan class dinamis yang sering membuat pemula bingung.

---

<details>
<summary>Kunci Jawaban Latihan Bertingkat</summary>

### Level 1
`resources/views/components/layouts/auth.blade.php`:
```blade
@props(['title' => 'Masuk'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-4">
    <div class="w-full max-w-md">
        {{ $slot }}
    </div>
</body>
</html>
```

### Level 2
`resources/views/auth/login.blade.php`:
```blade
<x-layouts.auth title="Login Siswa">
    <x-card title="Masuk ke Akun">
        <form method="POST" action="/login" class="space-y-4">
            @csrf
            <x-input label="Email" name="email" type="email" required />
            <x-input label="Password" name="password" type="password" required />
            <x-button type="submit" class="w-full">Masuk</x-button>
        </form>
    </x-card>
</x-layouts.auth>
```

### Level 3
`resources/views/components/layouts/student.blade.php`:
```blade
@props(['title' => 'Belajar', 'courseName' => null])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50">
    <header class="border-b bg-white px-6 py-4">
        <span class="font-bold text-indigo-600">Ruang Siswa</span>
        @if ($courseName)
            <span class="ml-2 text-sm text-slate-500">/ {{ $courseName }}</span>
        @endif
    </header>

    <div class="mx-auto flex max-w-6xl gap-6 p-6">
        @isset($sidebar)
            <aside class="w-64 shrink-0 rounded-lg border bg-white p-4">
                {{ $sidebar }}
            </aside>
        @endisset

        <main class="flex-1">
            {{ $slot }}
        </main>
    </div>

    @stack('scripts')
</body>
</html>
```

Halaman `resources/views/student/lesson.blade.php`:
```blade
<x-layouts.student title="Bab 1" courseName="Laravel Dasar">
    <x-slot:sidebar>
        <ul class="space-y-2 text-sm">
            <li class="font-semibold text-indigo-600">1. Pengenalan</li>
            <li>2. Routing</li>
        </ul>
    </x-slot:sidebar>

    <x-card title="Bab 1: Pengenalan">
        <p>Materi video dan teks di sini.</p>
    </x-card>

    @push('scripts')
        <script>console.log('Pelacak progres belajar aktif.');</script>
    @endpush
</x-layouts.student>
```

</details>
