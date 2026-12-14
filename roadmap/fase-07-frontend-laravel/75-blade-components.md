# 75. Blade Components

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, PHP 8.4+, Tailwind CSS v4, Alpine.js 3.x.

---

## 1. Gambaran Besar

Saat aplikasi berkembang, kamu akan menulis tombol, kotak pesan (*alert*), badge status, dan kartu informasi yang sama di puluhan file Blade. Kalau kamu terus menyalin-tempel HTML-nya atau hanya mengandalkan `@include`, mengubah satu warna tombol saja mengharuskanmu mengedit banyak file, dan meneruskan atribut HTML tambahan (seperti `id`, `disabled`, atau `class` ekstra) jadi sangat merepotkan.

Blade Components menyelesaikan masalah ini dengan membungkus potongan UI menjadi tag HTML kustom seperti `<x-button>` atau `<x-alert>`. Kamu bisa mengirim data lewat atribut (`props`), menaruh isi di tengah tag (`slot`), dan menggabungkan class CSS bawaan dengan class tambahan secara otomatis.

---

## 2. Analogi Dunia Nyata

Bayangkan **batu bata LEGO siap pakai**:
- Daripada setiap kali membangun rumah harus mencetak adonan plastik dari nol (`copy-paste HTML`), kamu cukup punya cetakan komponen standar: pintu, jendela, dinding.
- **Props (`@props`)** adalah pilihan spesifikasi bata saat memesan (misalnya pintu warna merah atau biru).
- **Slot (`{{ $slot }}`)** adalah bagian tengah bingkai jendela tempat kamu bebas menaruh isi apa saja.
- **Attributes (`$attributes`)** adalah stiker atau aksesori tambahan yang boleh ditempelkan dari luar tanpa merusak cetakan dasarnya.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Cetakan LEGO standar | File di `resources/views/components/button.blade.php` |
| Memasang bata di bangunan | Memanggil `<x-button>Simpan</x-button>` di view |
| Pilihan warna/ukuran bata | `@props(['variant' => 'primary'])` |
| Lubang tengah bingkai untuk diisi | `{{ $slot }}` |
| Aksesori tambahan dari luar | `$attributes->merge(['class' => '...'])` |

---

## 3. Peta dari yang Sudah Kamu Tahu

Jika kamu pernah memakai komponen di **React**, konsep Blade Components akan terasa sangat akrab.

| Di React Component | Di Laravel Blade Component | Status & Catatan |
| :--- | :--- | :--- |
| `<Button variant="danger">Hapus</Button>` | `<x-button variant="danger">Hapus</x-button>` | **SAMA** cara pakainya, bedanya di Blade selalu diawali prefix `x-`. |
| `function Button({ variant = 'primary', children })` | `@props(['variant' => 'primary'])` dan `{{ $slot }}` | **SAMA**: `children` di React = `$slot` di Blade. |
| `...restProps` (`<button {...props}>`) | `{{ $attributes }}` | **SAMA**: meneruskan atribut HTML seperti `type="submit"`, `disabled`, `id`. |
| Menggabung `className` dengan library `clsx`/`twMerge` | `$attributes->merge(['class' => '...'])` | **SAMA** tujuannya, sudah bawaan Blade tanpa install package tambahan. |
| Komponen hanya berupa fungsi JSX | **Anonymous Component** (hanya file `.blade.php`) | **SAMA**: paling sering dipakai untuk UI murni. |
| Komponen dengan logika kompleks sebelum render | **Class-based Component** (`app/View/Components/...`) | **BERBEDA**: berguna saat komponen perlu menghitung data atau memanggil service PHP. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Anonymous Component & Penamaan `<x-...>`

Letakkan file di `resources/views/components/badge.blade.php`:

```blade
<span class="inline-block rounded px-2 py-0.5 text-xs font-medium bg-slate-100 text-slate-800">
    {{ $slot }}
</span>
```

Cara memanggilnya di view mana pun:

```blade
<x-badge>Aktif</x-badge>
```

Aturan penamaan folder:
- `resources/views/components/badge.blade.php` → `<x-badge>`
- `resources/views/components/form/input.blade.php` → `<x-form.input>` (subfolder dipisah titik `.`)
- `resources/views/components/card/index.blade.php` → `<x-card>`

### 4.2 Mendefinisikan `@props` dan Mengirim Data Dinamis (`:`)

Gunakan `@props` di baris paling atas komponen untuk menentukan atribut mana yang merupakan data komponen (bukan atribut HTML biasa), lengkap dengan nilai default.

```blade
{{-- resources/views/components/alert.blade.php --}}
@props([
    'type' => 'info',
])

@php
    $styles = match ($type) {
        'success' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        'danger'  => 'bg-red-50 text-red-800 border-red-200',
        default   => 'bg-sky-50 text-sky-800 border-sky-200',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-lg border p-4 {$styles}"]) }}>
    {{ $slot }}
</div>
```

Cara memanggil dengan teks biasa vs ekspresi/variabel PHP:
- Teks biasa: `<x-alert type="success">Data tersimpan!</x-alert>`
- Variabel/ekspresi PHP (tambahkan titik dua `:` di depan nama prop):
  `<x-alert :type="$statusType">{{ $message }}</x-alert>`

> **Catatan:** Jangan lupa titik dua `:` saat mengirim variabel PHP atau nilai boolean (`:disabled="true"`). Tanpa `:`, nilai yang masuk dianggap string biasa `"$statusType"` atau `"true"`.

### 4.3 `$attributes` dan `merge()`

Semua atribut yang **tidak** terdaftar di `@props` otomatis masuk ke kantong `$attributes`.

```blade
{{-- resources/views/components/button.blade.php --}}
@props(['variant' => 'primary'])

@php
    $color = $variant === 'danger'
        ? 'bg-red-600 hover:bg-red-700 text-white'
        : 'bg-indigo-600 hover:bg-indigo-700 text-white';
@endphp

<button {{ $attributes->merge(['type' => 'button', 'class' => "rounded-md px-4 py-2 text-sm font-semibold {$color}"]) }}>
    {{ $slot }}
</button>
```

Penjelasan:
- Jika kamu memanggil `<x-button type="submit" class="w-full">Kirim</x-button>`:
  - `type="submit"` menimpa default `'type' => 'button'`.
  - `class="w-full"` **digabung** (bukan menimpa) dengan `rounded-md px-4 py-2 ...`.
  - Atribut lain seperti `disabled` atau `@click="..."` ikut tercetak otomatis.

### 4.4 Class-Based Component (Kapan Dipakai?)

Jika komponen butuh logika PHP yang agak panjang (misalnya format tanggal, cek permission, atau query ringan), buat dengan Artisan:

```bash
php artisan make:component StatusBadge
```

Perintah ini membuat 2 file:
1. `app/View/Components/StatusBadge.php` (kelas PHP yang menerima parameter di `__construct` — semua property `public` otomatis tersedia di view komponen).
2. `resources/views/components/status-badge.blade.php`.

Untuk komponen UI murni (tombol, kartu, input, alert), **Anonymous Component** jauh lebih cepat dan disarankan.

### 4.5 Perjalanan Sebuah Request dengan Blade Component

```text
Controller mengirim view('ui.demo')
  → Blade Compiler menemukan tag <x-alert type="success">
  → Blade membaca resources/views/components/alert.blade.php
  → Mengisi @props(['type' => 'success']), menggabung $attributes, mengisi $slot
  → Merender seluruhnya menjadi HTML standar
  → Mengirim HTML ke browser (browser tidak pernah tahu ada tag <x-alert>)
```

---

## 5. Studi Kasus Utama: Pustaka Komponen UI (Tombol, Kartu, Input, Alert, Badge)

Cerita: Tim kita sering membuat halaman admin dan publik yang memakai elemen UI sama berulang kali. Kita akan membuat satu pustaka komponen mini di `resources/views/components/` lalu merakitnya menjadi komponen bersarang di satu halaman demo.

### Langkah 1: Komponen Kartu (`resources/views/components/card.blade.php`)

```blade
@props(['title' => null])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-6 shadow-sm']) }}>
    @if ($title)
        <h2 class="mb-4 text-lg font-semibold text-slate-800">{{ $title }}</h2>
    @endif

    <div class="space-y-4">
        {{ $slot }}
    </div>
</div>
```

### Langkah 2: Komponen Input (`resources/views/components/input.blade.php`)

```blade
@props([
    'label',
    'name',
    'type' => 'text',
])

<div>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-slate-700">
        {{ $label }}
    </label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        {{ $attributes->merge([
            'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none'
        ]) }}
    >
</div>
```

### Langkah 3: Komponen Bersarang di Halaman Demo (`resources/views/components-demo.blade.php`)

Tambahkan route sementara di `routes/web.php`:
```php
Route::view('/components-demo', 'components-demo');
```

Isi `resources/views/components-demo.blade.php` (memakai komponen `<x-card>`, `<x-alert>`, `<x-badge>`, `<x-input>`, dan `<x-button>` dari bagian Konsep Inti):

```blade
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pustaka Komponen UI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 p-8">
    <div class="mx-auto max-w-lg space-y-6">
        <x-alert type="success" class="shadow-xs">
            Semua komponen UI berhasil dimuat!
        </x-alert>

        <x-card title="Pengaturan Profil">
            <div class="flex items-center justify-between">
                <span class="text-sm text-slate-600">Status Akun</span>
                <x-badge class="bg-emerald-100 text-emerald-800">Terverifikasi</x-badge>
            </div>

            <x-input label="Nama Lengkap" name="full_name" placeholder="Budi Santoso" required />
            <x-input label="Email" name="email" type="email" value="budi@kampus.ac.id" />

            <div class="flex justify-end gap-2 pt-2">
                <x-button variant="danger">Hapus</x-button>
                <x-button type="submit">Simpan</x-button>
            </div>
        </x-card>
    </div>
</body>
</html>
```

**Tebak dulu:**
1. Pada `<x-input label="Nama Lengkap" name="full_name" placeholder="Budi Santoso" required />`, ke mana perginya atribut `placeholder` dan `required` yang tidak ditulis di `@props`?
2. Pada `<x-button type="submit">Simpan</x-button>`, apakah nilai `type` akhirnya tetap `"button"` atau berubah menjadi `"submit"`?

*Jawaban:*
1. Keduanya otomatis masuk ke `$attributes` dan tercetak langsung di tag `<input ... placeholder="Budi Santoso" required>`.
2. Berubah menjadi `"submit"`, karena nilai yang dikirim pemanggil menimpa default di `$attributes->merge(['type' => 'button', ...])`.

**Cara menjalankan:**
Jalankan `php artisan serve` dan `npm run dev` di dua terminal terpisah, lalu buka `http://127.0.0.1:8000/components-demo`.

---

## 6. Cek di Browser / Terminal / Database

1. **Inspect Element di Browser:** Arahkan kursor ke tombol "Simpan" atau kotak kartu, klik kanan → **Inspect**. Pastikan tidak ada tag `<x-card>` atau `<x-button>` di DOM — yang ada hanya `<div>`, `<button>`, `<input>`, dan class Tailwind yang sudah tergabung rapi.
2. **Cek kompilasi komponen jika ada perubahan aneh:** Jalankan `php artisan view:clear` di terminal.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa Titik Dua (`:`) Saat Mengirim Variabel PHP
- **Kode salah:**
  `<x-alert type="$status">Halo</x-alert>`
- **Gejala:** Komponen menerima teks literal `"$status"` alih-alih isi variabel `$status` (misalnya `'danger'`).
- **Penyebab:** Tanpa prefix `:`, Blade menganggap nilai atribut sebagai string biasa.
- **Versi benar:** `<x-alert :type="$status">Halo</x-alert>`.

### Kesalahan 2: Tidak Memasukkan Variabel ke `@props`
- **Kode salah:** Langsung memakai `{{ $title }}` di komponen tanpa mendeklarasikan `@props(['title' => null])`, lalu memanggil `<x-card title="Profil">`.
- **Gejala:** `<div title="Profil">` ikut tercetak sebagai atribut HTML tooltip bawaan browser di elemen pembungkus (`$attributes`).
- **Penyebab:** Blade menganggap semua atribut yang tidak terdaftar di `@props` sebagai atribut HTML biasa.
- **Versi benar:** Selalu daftarkan prop data di `@props([...])`.

### Kesalahan 3: Menulis `class="..."` Biasa Bersama `$attributes->merge()`
- **Kode salah:**
  `<button class="px-4 py-2" {{ $attributes }}>`
- **Gejala:** Jika pemanggil mengirim `<x-button class="bg-red-500">`, HTML menghasilkan **dua atribut `class` terpisah** atau salah satunya diabaikan browser.
- **Penyebab:** Atribut `class` dari `$attributes` tidak digabung dengan `class` statis.
- **Versi benar:** Selalu masukkan class bawaan ke dalam `$attributes->merge(['class' => 'px-4 py-2'])`.

---

## 8. Keamanan dan Keterkaitan

- **Escaping tetap berlaku:** Semua prop yang dicetak dengan `{{ $label }}` dan isi `{{ $slot }}` otomatis di-escape oleh Blade. Jangan mencetak `$slot` dengan `{!! $slot !!}` kecuali memang disengaja, karena tag HTML dari pemanggil sudah otomatis dirender sebagai HTML di `$slot` (Blade tidak meng-escape `$slot` itu sendiri — hanya ekspresi `{{ $var }}` di dalamnya yang di-escape).
- **Keterkaitan:** Komponen yang baru kita buat akan menjadi bahan baku utama di **Materi 76 (Layout dan Slots)** untuk menyusun kerangka halaman utuh, serta di **Materi 80–82** untuk modal, dropdown, form, dan tabel.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Pustaka komponen untuk **Sistem Antrean Klinik** (berbeda dari profil).

### Level 1 (Mudah)
Buat anonymous component `resources/views/components/pill.blade.php` yang menerima slot teks dan menggabung `$attributes->merge(['class' => 'rounded-full px-3 py-1 text-xs font-semibold bg-slate-200 text-slate-800'])`. Panggil dengan `<x-pill class="bg-amber-100 text-amber-800">Menunggu</x-pill>`.

### Level 2 (Sedang)
Buat komponen `<x-stat-box>` dengan `@props(['label', 'value', 'trend' => null])`. Tampilkan label di atas, angka `$value` besar di tengah, dan jika `$trend` tidak null tampilkan teks `$trend` di bawah. Panggil komponen ini 2 kali dengan variabel PHP berbeda menggunakan sintaks `:value="$totalPasien"`.

### Level 3 (Menantang)
Buat komponen `<x-panel>` tanpa kerangka kode dengan syarat:
- Menerima prop `title` (wajib) dan `collapsible` (boolean default `false`).
- Membungkus konten dengan `card` rapi dan mendukung `$attributes->merge(...)`.
- Di dalamnya ada bagian header yang menampilkan `$title` dan sebuah `<x-pill>` bersarang jika `$collapsible` bernilai `true` (tampilkan teks `"Bisa dilipat"`).

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Cukup `<span {{ $attributes->merge(['class' => '...']) }}>{{ $slot }}</span>`.
- Level 2: Gunakan `@if ($trend)` di dalam komponen, dan `:value="$var"` saat memanggil.
- Level 3: Definisikan `@props(['title', 'collapsible' => false])`, lalu gunakan `@if ($collapsible) <x-pill>Bisa dilipat</x-pill> @endif`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `{{ $slot }}` pada Blade Component dan `children` pada React Component?
2. Mengapa kita perlu menulis `@props(['variant' => 'primary'])` di bagian atas file komponen?
3. Apa perbedaan `<x-alert :type="$tipe">` dengan `<x-alert type="$tipe">`?
4. Kapan sebaiknya kamu memilih **Anonymous Component** daripada **Class-based Component**?
5. **Jelaskan dengan kata-katamu sendiri:** Apa fungsi `$attributes->merge(['class' => '...'])` dan masalah apa yang muncul kalau kita tidak memakainya?

---

## 11. Ringkasan Cepat

- Simpan anonymous component di `resources/views/components/nama.blade.php` dan panggil dengan `<x-nama>`.
- Subfolder dipisah dengan titik: `components/form/input.blade.php` → `<x-form.input>`.
- Daftarkan semua parameter data di `@props([...])` agar tidak bocor menjadi atribut HTML.
- Gunakan titik dua (`:`) saat mengirim variabel, array, atau boolean ke komponen (`:items="$list"`).
- Gunakan `{{ $slot }}` untuk konten utama yang diapit tag pembuka dan penutup komponen.
- Gunakan `$attributes->merge(['class' => '...'])` agar class tambahan dari pemanggil tergabung rapi.
- Pakai Class-based component (`php artisan make:component`) hanya jika komponen butuh logika PHP kompleks.

---

**Materi berikutnya:** [76. Layout dan Slots](./76-layout-dan-slots.md). Setelah bisa membuat komponen kecil seperti tombol dan kartu, kita akan belajar menyusun kerangka halaman utuh (*layout*) memakai komponen dan *named slots*.

---

<details>
<summary>Kunci Jawaban Latihan Bertingkat</summary>

### Level 1
`resources/views/components/pill.blade.php`:
```blade
<span {{ $attributes->merge(['class' => 'rounded-full px-3 py-1 text-xs font-semibold bg-slate-200 text-slate-800']) }}>
    {{ $slot }}
</span>
```
Pemanggilan: `<x-pill class="bg-amber-100 text-amber-800">Menunggu</x-pill>`.

### Level 2
`resources/views/components/stat-box.blade.php`:
```blade
@props([
    'label',
    'value',
    'trend' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-lg border border-slate-200 bg-white p-4']) }}>
    <p class="text-xs font-medium text-slate-500">{{ $label }}</p>
    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $value }}</p>
    @if ($trend)
        <p class="mt-1 text-xs text-emerald-600">{{ $trend }}</p>
    @endif
</div>
```
Pemanggilan:
```blade
<x-stat-box label="Pasien Hari Ini" :value="$totalPasien" trend="+12% dari kemarin" />
<x-stat-box label="Dokter Bertugas" :value="$totalDokter" />
```

### Level 3
`resources/views/components/panel.blade.php`:
```blade
@props([
    'title',
    'collapsible' => false,
])

<section {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    <header class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
        <h3 class="font-semibold text-slate-800">{{ $title }}</h3>
        @if ($collapsible)
            <x-pill class="bg-indigo-100 text-indigo-700">Bisa dilipat</x-pill>
        @endif
    </header>
    <div class="p-5">
        {{ $slot }}
    </div>
</section>
```

</details>
