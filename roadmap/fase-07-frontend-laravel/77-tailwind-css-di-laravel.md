# 77. Tailwind CSS di Laravel

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 6+.

---

## 1. Gambaran Besar

Kamu sudah bisa memakai class Tailwind seperti `bg-indigo-600` atau `p-4`, tetapi cara memasang dan mengonfigurasi Tailwind di Laravel sering berubah antarversi dan punya jebakan khas. Di Tailwind CSS v4, file `tailwind.config.js` sudah tidak dipakai lagi dan digantikan oleh konfigurasi langsung di dalam CSS serta plugin Vite khusus.

Kalau kamu tidak paham bagaimana Vite dan Tailwind memindai file `.blade.php`, class yang kamu tulis bisa tiba-tiba tidak muncul warnanya, atau tampilan rusak saat aplikasi di-build untuk produksi. Materi ini fokus pada integrasi Tailwind v4 + Vite di Laravel, sistem desain berbasis `@theme`, dan cara menghindari jebakan class dinamis.

---

## 2. Analogi Dunia Nyata

Bayangkan **penjahit seragam dengan pemindai otomatis**:
- File-file Blade milikmu adalah **daftar pesanan baju** yang tersebar di lemari `resources/views/`.
- **Vite + `@tailwindcss/vite`** adalah asisten pemindai yang membaca semua file Blade tersebut, mencatat warna dan ukuran apa saja yang benar-benar dipesan (`bg-indigo-600`, `p-4`), lalu menjahit satu file CSS ramping yang hanya berisi class yang terpakai.
- **`@theme` di `resources/css/app.css`** adalah **katalog warna dan font resmi toko** (misalnya warna merek `brand-primary`) yang langsung bisa dipakai sebagai utility class (`bg-brand-primary`).
- Jika kamu menulis nama class secara terpotong seperti `'bg-' + $warna + '-500'`, pemindai tidak bisa menebak isinya karena pemindai membaca teks mentah sebelum PHP berjalan — hasilnya baju dengan warna itu tidak pernah dijahit!

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Mesin jahit cepat | Vite (`vite.config.js` + `@tailwindcss/vite`) |
| Katalog warna & font resmi | Blok `@theme { ... }` di `resources/css/app.css` |
| Daftar lemari pesanan yang dipindai | Direktif `@source '../views';` di `resources/css/app.css` |
| Pesanan terpotong yang gagal dijahit | Jebakan class dinamis (`bg-{{ $color }}-500`) |
| Uji coba pas badan langsung di toko | `npm run dev` (Vite dev server + HMR) |
| Baju jadi siap kirim ke pelanggan | `npm run build` (output ke `public/build/`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Tailwind v3 / React Vite Lama | Di Laravel 13 + Tailwind CSS v4 | Status & Catatan Penting |
| :--- | :--- | :--- |
| Konfigurasi di `tailwind.config.js` (`content`, `theme.extend`) | Konfigurasi langsung di `resources/css/app.css` (`@source`, `@theme`) | **BERBEDA**: Tidak ada lagi `tailwind.config.js` di Tailwind v4. |
| Memakai PostCSS (`postcss.config.js`) + `@tailwind base/components/utilities` | Memakai plugin `@tailwindcss/vite` di `vite.config.js` dan `@import "tailwindcss";` | **BERBEDA**: Jauh lebih cepat dan ringkas. |
| React SPA: `npm run dev` menjalankan satu server saja | Laravel + Vite: jalankan `php artisan serve` **dan** `npm run dev` bersamaan | **BERBEDA**: PHP melayani HTML, Vite melayani CSS/JS + hot reload. |
| Utility class seperti `flex`, `p-4`, `hover:bg-slate-100` | Tetap sama persis | **SAMA**: Semua cara menulis utility class Tailwind yang sudah kamu hafal tetap berlaku. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Integrasi Vite + Tailwind CSS v4 di Laravel 13

Pastikan paket `@tailwindcss/vite` dan `tailwindcss` v4 terpasang (di proyek Laravel 13 baru biasanya sudah tersedia di `package.json`, jika belum: `npm install -D tailwindcss @tailwindcss/vite`).

Periksa `vite.config.js`:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
```

Penjelasan:
- `laravel(...)`: Menghubungkan Vite dengan Laravel dan memantau perubahan file (termasuk Blade) lewat `refresh: true`.
- `tailwindcss()`: Plugin resmi Tailwind CSS v4 untuk Vite (menggantikan setup PostCSS lama).

### 4.2 `resources/css/app.css`: `@import`, `@source`, dan `@theme`

```css
@import "tailwindcss";

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';
@source '../**/*.blade.php';
@source '../**/*.js';

@theme {
    --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    --color-brand-500: #4f46e5;
    --color-brand-600: #4338ca;
}
```

Penjelasan baris per baris:
- `@import "tailwindcss";`: Mengimpor seluruh sistem utility Tailwind v4 (menggantikan 3 baris `@tailwind` di v3).
- `@source '...'`: Memberitahu Tailwind folder mana saja yang harus dipindai agar class yang dipakai di Blade (termasuk template pagination bawaan Laravel) ikut dihasilkan ke CSS.
- `@theme { ... }`: Mendefinisikan token desain kustom. Dengan `--color-brand-500`, kamu langsung bisa menulis `bg-brand-500` atau `text-brand-600` di Blade.

### 4.3 Jebakan Class Dinamis (Sangat Sering Terjadi!)

Tailwind bekerja dengan **memindai string utuh** di dalam file source sebelum PHP dijalankan.

**JANGAN PERNAH** merakit nama class dari potongan string:
```blade
{{-- SALAH: Tailwind melihat "bg-" dan "-100", BUKAN "bg-emerald-100" --}}
<span class="bg-{{ $color }}-100 text-{{ $color }}-800">Aktif</span>
```

**SELALU** tulis nama class secara utuh di dalam array/match PHP:
```blade
{{-- BENAR: Semua nama class utuh terlihat oleh pemindai Tailwind --}}
@php
    $badgeClass = match ($status) {
        'paid' => 'bg-emerald-100 text-emerald-800',
        'pending' => 'bg-amber-100 text-amber-800',
        default => 'bg-slate-100 text-slate-800',
    };
@endphp
<span class="rounded px-2 py-1 text-xs {{ $badgeClass }}">{{ $status }}</span>
```

### 4.4 `@apply` vs Komponen Blade

Di proyek HTML biasa, orang sering memakai `@apply` di CSS untuk membuat class seperti `.btn-primary`. Di Laravel, **lebih baik memakai Komponen Blade (`<x-button>`)** daripada `@apply`, karena:
1. Ukuran file CSS tetap kecil (tidak menduplikasi aturan CSS).
2. Jika suatu saat butuh mengubah struktur HTML tombol (misalnya menambah ikon atau spinner), komponen Blade bisa melakukannya, sedangkan `@apply` tidak bisa.
3. Simpan `@apply` hanya untuk kasus langka seperti styling konten artikel HTML mentah (`.prose p { @apply mb-4; }`).

### 4.5 `npm run dev` vs `npm run build`

- **`npm run dev`**: Menjalankan Vite development server. Laravel (lewat `@vite([...])`) otomatis memuat CSS/JS langsung dari server Vite dengan *Hot Module Replacement* (edit Blade/CSS langsung ter-update di browser). **Jangan tutup terminal ini saat sedang ngoding.**
- **`npm run build`**: Mengompilasi dan meminifikasi CSS/JS menjadi file statis di `public/build/`. Wajib dijalankan sebelum deploy ke server produksi (atau jika kamu ingin mematikan Vite dev server).

### 4.6 Perjalanan Sebuah Request Aset Vite

```text
[Saat Development — npm run dev aktif]
Browser memuat halaman → Blade @vite() mendeteksi file public/hot
  → HTML menyisipkan <script src="http://localhost:5173/resources/js/app.js">
  → Browser mengambil CSS/JS langsung dari Vite Dev Server (super cepat, auto-reload)

[Saat Produksi — setelah npm run build]
Browser memuat halaman → File public/hot tidak ada
  → Blade @vite() membaca public/build/manifest.json
  → HTML menyisipkan <link rel="stylesheet" href="/build/assets/app-abc123.css">
  → Browser memuat file statis terkompresi dari Nginx/Apache
```

---

## 5. Studi Kasus Utama: Menyiapkan Sistem Desain untuk Aplikasi Toko

Cerita: Kita sedang menyiapkan sistem desain untuk aplikasi toko online. Toko punya warna merek khusus (`toko-primary`, `toko-accent`), dukungan dark mode berbasis class `.dark` (agar nanti bisa di-toggle dengan Alpine.js), dan komponen tombol serta kartu yang memakai token warna tersebut.

### Langkah 1: Konfigurasi `resources/css/app.css`

```css
@import "tailwindcss";

@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
@source '../../storage/framework/views/*.php';
@source '../**/*.blade.php';
@source '../**/*.js';

/* Aktifkan dark mode manual dengan class .dark pada <html> */
@custom-variant dark (&:where(.dark, .dark *));

@theme {
    --font-sans: 'Inter', ui-sans-serif, system-ui, sans-serif;
    --color-toko-primary: #0f766e;
    --color-toko-primary-hover: #115e59;
    --color-toko-accent: #f59e0b;
}
```

### Langkah 2: Komponen Tombol Toko (`resources/views/components/shop-button.blade.php`)

```blade
@props(['variant' => 'primary'])

@php
    $variantClasses = match ($variant) {
        'accent'  => 'bg-toko-accent text-slate-950 hover:opacity-90',
        'outline' => 'border border-slate-300 text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800',
        default   => 'bg-toko-primary text-white hover:bg-toko-primary-hover',
    };
@endphp

<button {{ $attributes->merge(['type' => 'button', 'class' => "rounded-lg px-4 py-2 text-sm font-semibold transition {$variantClasses}"]) }}>
    {{ $slot }}
</button>
```

### Langkah 3: Halaman Preview Sistem Desain (`resources/views/design-system.blade.php`)

```blade
<!DOCTYPE html>
<html lang="id" class="">
<head>
    <meta charset="UTF-8">
    <title>Sistem Desain Toko</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 p-8 text-slate-800 dark:bg-slate-950 dark:text-slate-100">
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-xl font-bold text-toko-primary">Katalog TokoKita</h1>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                Sistem desain menggunakan token warna kustom Tailwind v4.
            </p>
            <div class="mt-4 flex gap-3">
                <x-shop-button>Beli Sekarang</x-shop-button>
                <x-shop-button variant="accent">Promo Kilat</x-shop-button>
                <x-shop-button variant="outline">Detail</x-shop-button>
            </div>
        </div>
    </div>
</body>
</html>
```

**Tebak dulu:**
1. Jika kamu mengubah `<html lang="id" class="">` menjadi `<html lang="id" class="dark">`, apa yang terjadi pada background `<body>`?
2. Jika kamu mematikan `npm run dev` tanpa menjalankan `npm run build`, apa yang terjadi saat halaman dibuka di browser?

*Jawaban:*
1. Background `<body>` berubah gelap (`bg-slate-950`) dan teks menjadi terang (`text-slate-100`) karena `@custom-variant dark` aktif oleh class `.dark` di `<html>`.
2. Halaman tampil tanpa styling Tailwind (HTML polos) atau muncul error Vite manifest not found karena file `public/hot` sudah terhapus tetapi `public/build/manifest.json` belum ada.

**Cara menjalankan:**
Pastikan `php artisan serve` dan `npm run dev` berjalan, lalu buka `http://127.0.0.1:8000/design-system`. Untuk menguji build produksi, hentikan `npm run dev`, jalankan `npm run build`, lalu refresh halaman.

---

## 6. Cek di Browser / Terminal / Database

1. **Cek apakah Vite berjalan:** Di DevTools → tab **Network** (filter `CSS`), saat `npm run dev` aktif kamu akan melihat request ke `http://[::1]:5173/resources/css/app.css` (atau `localhost:5173`). Setelah `npm run build`, request berubah ke `/build/assets/app-xxxx.css`.
2. **Cek token `@theme`:** Klik kanan tombol "Beli Sekarang" → Inspect → lihat panel Styles; `bg-toko-primary` harus terpasang dengan warna `#0f766e`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Merakit Class Dinamis dari Variabel
- **Kode salah:** `<div class="text-{{ $level }}-600">`
- **Gejala:** Teks tidak berwarna saat dirender, padahal di Inspect Element class `text-red-600` tertulis di HTML.
- **Penyebab:** Tailwind memindai file Blade secara statis, tidak mengeksekusi PHP, sehingga `text-red-600` tidak pernah dibuat di file CSS.
- **Versi benar:** Petakan di `match` atau array PHP dengan nama class utuh (`'danger' => 'text-red-600'`).

### Kesalahan 2: Lupa Memasukkan `@vite` di `<head>`
- **Kode salah:** Membuat file layout baru tanpa baris `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
- **Gejala:** Semua class Tailwind tidak berefek sama sekali.
- **Penyebab:** Browser tidak diberi tahu untuk memuat stylesheet hasil kompilasi Vite.
- **Versi benar:** Selalu sertakan `@vite(...)` di `<head>` setiap layout.

### Kesalahan 3: Menjalankan `npm run build` di Lokal Lalu Lupa Saat Ngoding Lagi
- **Gejala:** Kamu mengedit class Blade baru, me-refresh browser, tetapi tampilan tidak berubah meski `npm run dev` lupa dinyalakan.
- **Penyebab:** Laravel memakai file lama di `public/build/` hasil build sebelumnya.
- **Versi benar:** Selama development, selalu jalankan `npm run dev` agar perubahan CSS/Blade langsung terkompilasi otomatis.

---

## 8. Keamanan dan Keterkaitan

- **Jangan menaruh file rahasia di `resources/js/` atau `resources/css/`:** Semua yang dibundle Vite akan dikirim ke browser dan bisa dibaca siapa saja. Kredensial API tetap hanya di `.env` dan diakses dari PHP server.
- **Keterkaitan:** Dengan sistem desain dan `@theme` yang rapi di sini, di **Materi 78 (Responsive Design)** kita akan menata tampilan katalog dan tabel agar nyaman di HP maupun desktop.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem desain untuk **Aplikasi Manajemen Acara Kampus** dengan warna merek utama `#be123c` (`acara-crimson`) dan warna sekunder `#0284c7` (`acara-sky`).

### Level 1 (Mudah)
Tambahkan token `--color-acara-crimson: #be123c;` dan `--color-acara-sky: #0284c7;` di dalam `@theme` pada `resources/css/app.css`, lalu buat tombol `<button class="bg-acara-crimson text-white ...">` di satu view uji.

### Level 2 (Sedang)
Buat komponen `<x-event-badge :status="$status">` yang menerima status `'upcoming'`, `'ongoing'`, atau `'finished'`. Petakan warna background dan teksnya menggunakan `match` dengan nama class Tailwind **utuh** (bukan string concatenation!).

### Level 3 (Menantang)
Uji perbedaan development vs production build tanpa kerangka kode:
- Buat halaman ringkas yang memakai token `@theme` dan mode gelap (`dark:...`).
- Jalankan `npm run build`, periksa file apa yang muncul di `public/build/manifest.json`, dan pastikan halaman tetap tampil rapi walau `npm run dev` dimatikan.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Ingat di Tailwind v4, variabel CSS `--color-acara-crimson` otomatis menjadi utility `bg-acara-crimson`, `text-acara-crimson`, `border-acara-crimson`.
- Level 2: Gunakan `@php $classes = match($status) { ... }; @endphp`.
- Level 3: Setelah `npm run build`, buka `public/build/manifest.json` untuk melihat nama file hash yang dihasilkan Vite.

</details>

---

## 10. Cek Pemahaman

1. Mengapa di Laravel 13 + Tailwind CSS v4 kita tidak lagi memakai `tailwind.config.js`? Di mana konfigurasi sekarang ditulis?
2. Apa fungsi direktif `@source` di dalam `resources/css/app.css`?
3. Mengapa menulis `bg-{{ $warna }}-500` di Blade adalah jebakan yang membuat warna gagal muncul?
4. Kapan sebaiknya memakai Komponen Blade dibanding `@apply` di CSS?
5. **Jelaskan dengan kata-katamu sendiri:** Apa perbedaan `npm run dev` dan `npm run build`, serta kapan masing-masing dijalankan?

---

## 11. Ringkasan Cepat

- Tailwind CSS v4 di Laravel memakai plugin `@tailwindcss/vite` di `vite.config.js`.
- Konfigurasi CSS utama ada di `resources/css/app.css` memakai `@import "tailwindcss";`, `@source`, dan `@theme`.
- Token di `@theme` (misal `--color-toko-primary`) otomatis menjadi utility class (`bg-toko-primary`).
- **Jangan pernah** merakit nama class Tailwind secara terpotong dari string/variabel PHP; selalu tulis nama class utuh.
- Utamakan Komponen Blade daripada `@apply` untuk elemen UI yang berulang.
- Gunakan `npm run dev` saat ngoding, dan wajib jalankan `npm run build` sebelum deploy.

---

**Materi berikutnya:** [78. Responsive Design](./78-responsive-design.md). Setelah integrasi Tailwind v4 dan sistem desain beres, kita akan mempraktikkan layout responsif *mobile-first* untuk katalog dan tabel data di layar HP hingga desktop.
