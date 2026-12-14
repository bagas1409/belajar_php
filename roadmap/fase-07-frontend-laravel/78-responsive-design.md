# 78. Responsive Design

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, Tailwind CSS v4, Vite.

---

## 1. Gambaran Besar

Banyak mahasiswa hanya menguji tampilan aplikasinya di layar laptop berukuran besar. Begitu dosen atau pengguna membuka aplikasi lewat HP, tabel transaksi meluber keluar layar, kartu katalog menumpuk sempit, dan tombol aksi terpotong.

Responsive Design memastikan satu kode Blade yang sama mampu menyesuaikan susunan elemen secara otomatis di layar kecil (HP), sedang (tablet), hingga lebar (desktop). Dengan pola *mobile-first*, halaman katalog dan tabel data tetap nyaman dibaca serta mudah diklik di perangkat apa pun.

---

## 2. Analogi Dunia Nyata

Bayangkan **rak barang di minimarket yang modular**:
- Di **lorong sempit (layar HP)**, barang disusun 1 kolom memanjang ke bawah agar pembeli bisa lewat tanpa berdesakan.
- Di **lorong sedang (tablet)**, rak dilebarkan menjadi 2 kolom berdampingan.
- Di **aula utama (desktop)**, rak digelar 4 kolom sejajar dengan detail lengkap yang terlihat sekaligus.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Susunan dasar di lorong sempit | Class default tanpa prefix (`grid-cols-1`, `flex-col`) |
| Lebar lorong sedang | Prefix breakpoint `sm:` (640px) atau `md:` (768px) |
| Lebar aula utama | Prefix breakpoint `lg:` (1024px) atau `xl:` (1280px) |
| Rak yang digeser menyamping | Tabel dengan pembungkus `overflow-x-auto` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di CSS Biasa / Media Query | Di Tailwind CSS v4 (Blade) | Status & Catatan |
| :--- | :--- | :--- |
| `@media (min-width: 768px) { ... }` | Prefix `md:...` (misal `md:grid-cols-3`) | **SAMA** secara mekanisme (*mobile-first*), jauh lebih singkat. |
| Sembunyikan di HP: `display: none` di mobile, `block` di desktop | `hidden md:block` | **SAMA**: `hidden` berlaku dari 0px ke atas, ditimpa `md:block` mulai 768px. |
| Menguji di browser dengan mengecilkan jendela | **DevTools Toggle Device Toolbar** (`Ctrl+Shift+M`) | **SAMA**: Bisa meniru ukuran iPhone, iPad, atau desktop dengan akurat. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Pendekatan *Mobile-First* dan Breakpoint

Di Tailwind, aturan tanpa prefix berlaku untuk **semua ukuran layar (dimulai dari HP)**. Prefix seperti `md:` artinya **"mulai lebar 768px ke atas"**.

```blade
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    {{-- Kartu produk --}}
</div>
```

Penjelasan:
- `grid-cols-1`: Di HP (layar paling kecil), tampil 1 kolom.
- `sm:grid-cols-2`: Mulai lebar `640px`, berubah menjadi 2 kolom.
- `lg:grid-cols-4`: Mulai lebar `1024px`, berubah menjadi 4 kolom.

### 4.2 Flex Responsif untuk Header Halaman

```blade
<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <h1 class="text-xl font-bold">Katalog Produk</h1>
    <x-shop-button class="w-full sm:w-auto">+ Tambah Produk</x-shop-button>
</div>
```

Penjelasan:
- Di HP: Judul di atas, tombol selebar penuh (`w-full`) di bawahnya agar mudah ditekan jempol.
- Di layar `sm:` ke atas: Judul di kiri, tombol di kanan (`sm:flex-row sm:justify-between sm:w-auto`).

### 4.3 Dua Strategi Membuat Tabel Nyaman di HP

Tabel HTML punya banyak kolom yang mustahil muat di layar 375px tanpa merusak layout. Ada dua solusi utama:

**Strategi A — Tabel bisa digulir horizontal (`overflow-x-auto`):**
Cocok untuk tabel data admin yang padat.
```blade
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
        <thead class="bg-slate-50">
            <tr>
                <th class="px-4 py-3 whitespace-nowrap">Invoice</th>
                <th class="px-4 py-3 whitespace-nowrap">Pelanggan</th>
                <th class="px-4 py-3 whitespace-nowrap">Total</th>
                <th class="px-4 py-3 whitespace-nowrap">Status</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            {{-- Baris data --}}
        </tbody>
    </table>
</div>
```
Perhatikan `whitespace-nowrap` pada `<th>` / `<td>` agar teks judul kolom tidak patah menjadi 3 baris sempit saat digeser.

**Strategi B — Tabel di desktop, Kartu di HP (`hidden md:block` vs `md:hidden`):**
Cocok untuk halaman publik atau daftar pesanan user agar tidak perlu menggeser layar ke samping.

### 4.4 Perjalanan Sebuah Request & Rendering Responsif

```text
Server Laravel merender SATU file HTML Blade yang sama
  → Browser HP (lebar 390px) membaca CSS: hanya aturan tanpa prefix (grid-cols-1, md:hidden) yang aktif
  → Browser Desktop (lebar 1280px) membaca HTML yang sama: aturan md: / lg: aktif menimpa aturan HP
```
*(Tidak ada request ulang ke server saat layar diperbesar atau diperkecil — semua adaptasi dilakukan oleh CSS di browser.)*

---

## 5. Studi Kasus Utama: Halaman Katalog dan Tabel Pesanan yang Nyaman di HP dan Desktop

Cerita: Aplikasi toko butuh halaman yang menampilkan daftar produk dalam bentuk grid kartu responsif, sekaligus tabel riwayat pesanan terbaru yang berubah menjadi kartu di HP (atau tetap rapi tanpa meluber).

### Langkah 1: Siapkan Data Contoh di Route (`routes/web.php`)

```php
Route::get('/katalog-responsif', function () {
    $products = [
        ['name' => 'Kopi Arabika Gayo', 'price' => 85000, 'stock' => 14],
        ['name' => 'Teh Hijau Matcha', 'price' => 65000, 'stock' => 8],
        ['name' => 'Cokelat Bubuk Murni', 'price' => 55000, 'stock' => 0],
        ['name' => 'Madu Hutan Sumbawa', 'price' => 120000, 'stock' => 5],
    ];

    $orders = [
        ['code' => 'INV-001', 'customer' => 'Andi Pratama', 'total' => 150000, 'status' => 'Lunas'],
        ['code' => 'INV-002', 'customer' => 'Siti Aminah', 'total' => 85000, 'status' => 'Menunggu'],
    ];

    return view('katalog-responsif', compact('products', 'orders'));
});
```

### Langkah 2: View Responsif (`resources/views/katalog-responsif.blade.php`)

```blade
<x-layouts.public title="Katalog & Pesanan">
    {{-- Header Responsif --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Katalog Toko</h1>
            <p class="text-sm text-slate-500">Nyaman dilihat di layar HP maupun desktop.</p>
        </div>
        <x-shop-button class="w-full sm:w-auto">+ Produk Baru</x-shop-button>
    </div>

    {{-- Grid Kartu Produk: 1 kolom (HP) -> 2 (sm) -> 4 (lg) --}}
    <div class="mb-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($products as $product)
            <x-card class="flex flex-col justify-between">
                <div>
                    <h2 class="font-semibold text-slate-800">{{ $product['name'] }}</h2>
                    <p class="mt-1 text-sm font-bold text-toko-primary">
                        Rp {{ number_format($product['price'], 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-3 text-xs text-slate-500">Stok: {{ $product['stock'] }}</p>
            </x-card>
        @endforeach
    </div>

    <h2 class="mb-4 text-lg font-bold text-slate-900">Pesanan Terbaru</h2>

    {{-- Tampilan HP: Daftar Kartu (tersembunyi mulai md) --}}
    <div class="space-y-3 md:hidden">
        @foreach ($orders as $order)
            <div class="rounded-lg border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-slate-900">{{ $order['code'] }}</span>
                    <x-badge>{{ $order['status'] }}</x-badge>
                </div>
                <p class="mt-1 text-sm text-slate-600">{{ $order['customer'] }}</p>
                <p class="mt-2 text-sm font-bold">Rp {{ number_format($order['total'], 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>

    {{-- Tampilan Tablet/Desktop: Tabel dengan overflow-x-auto --}}
    <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white md:block">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 whitespace-nowrap">Kode</th>
                    <th class="px-4 py-3 whitespace-nowrap">Pelanggan</th>
                    <th class="px-4 py-3 whitespace-nowrap">Total</th>
                    <th class="px-4 py-3 whitespace-nowrap">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($orders as $order)
                    <tr>
                        <td class="px-4 py-3 font-medium whitespace-nowrap">{{ $order['code'] }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $order['customer'] }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">Rp {{ number_format($order['total'], 0, ',', '.') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap"><x-badge>{{ $order['status'] }}</x-badge></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.public>
```

**Tebak dulu:**
1. Di layar lebar `700px` (antara `sm` 640px dan `md` 768px), bagian pesanan mana yang tampil: versi kartu HP atau versi tabel?
2. Jika kamu lupa menambahkan `<meta name="viewport" content="width=device-width, initial-scale=1.0">` di `<head>` layout, apa akibatnya di HP?

*Jawaban:*
1. Versi **kartu HP**, karena tabel baru muncul di `md:block` (mulai `768px`), sedangkan versi kartu memakai `md:hidden` (sembunyi mulai `768px`).
2. Browser HP akan mengecilkan seluruh halaman desktop (zoom out) agar muat di layar kecil, sehingga class `sm:` dan `md:` tidak bekerja sesuai harapan.

**Cara menjalankan:**
Jalankan `php artisan serve` dan `npm run dev`, lalu buka `http://127.0.0.1:8000/katalog-responsif`.

---

## 6. Cek di Browser / Terminal / Database

1. **Mode Responsif DevTools:** Buka DevTools (`F12`), klik ikon HP/Tablet di pojok kiri atas DevTools (**Toggle Device Toolbar** atau `Ctrl+Shift+M`).
2. **Uji 3 ukuran wajib:**
   - **375px (iPhone SE):** Pastikan tidak ada scrollbar horizontal di `<body>`, grid produk 1 kolom, dan pesanan tampil sebagai kartu.
   - **768px (iPad):** Grid produk 2 kolom, pesanan berubah menjadi tabel.
   - **1280px (Desktop):** Grid produk 4 kolom.

---

## 7. Kesalahan Umum

### Kesalahan 1: Mengira `sm:` Artinya "Untuk Layar HP"
- **Kode salah:** `<div class="sm:grid-cols-1 lg:grid-cols-4">`
- **Gejala:** Pada lebar 375px (di bawah `640px`), elemen tidak punya aturan `grid-cols-1`.
- **Penyebab:** `sm:` berarti `min-width: 640px` (layar kecil ke atas), bukan "khusus HP".
- **Versi benar:** Tulis aturan HP **tanpa prefix** (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-4`).

### Kesalahan 2: Elemen Meluber Horizontal di HP (`Horizontal Overflow`)
- **Kode salah:** Memakai lebar tetap besar seperti `w-[500px]` di dalam kartu atau tabel tanpa `overflow-x-auto`.
- **Gejala:** Halaman bisa digeser ke kanan-kiri di HP dan muncul ruang kosong putih di sisi kanan.
- **Penyebab:** Lebar elemen melebihi lebar viewport HP (375px).
- **Versi benar:** Gunakan lebar fleksibel (`w-full max-w-lg`) dan bungkus tabel lebar dengan `overflow-x-auto`.

### Kesalahan 3: Lupa Meta Viewport di Layout
- **Gejala:** Tampilan di HP terlihat kecil seperti versi desktop yang di-zoom out.
- **Versi benar:** Pastikan `<meta name="viewport" content="width=device-width, initial-scale=1.0">` selalu ada di `<head>`.

---

## 8. Keamanan dan Keterkaitan

- **Jangan menyembunyikan data rahasia hanya dengan `hidden`:** Class Tailwind `hidden md:block` hanya menyembunyikan elemen secara visual di CSS. Datanya tetap ada di HTML dan bisa dibaca lewat Inspect Element! Jika data memang tidak boleh dilihat role tertentu, saring di PHP (`@can` / `@if`) sebelum dirender.
- **Keterkaitan:** Kemampuan responsif ini akan langsung dipakai di **Materi 81 (Sidebar dan Navbar)** untuk membuat sidebar yang otomatis menjadi drawer di HP dan menetap di kiri pada layar desktop.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Halaman **Jadwal Praktikum Laboratorium** (`schedules` berisi `lab`, `subject`, `day`, `time`, `quota`).

### Level 1 (Mudah)
Buat grid kartu jadwal yang tampil 1 kolom di HP, 2 kolom di tablet (`md:`), dan 3 kolom di desktop (`lg:`).

### Level 2 (Sedang)
Buat tabel jadwal yang dibungkus `overflow-x-auto` dan `min-w-full`, dengan kolom `Lab`, `Mata Kuliah`, `Hari & Jam`, dan `Kuota` memakai `whitespace-nowrap`. Sembunyikan kolom `Kuota` di layar kecil (`hidden sm:table-cell`) agar tabel lebih ringkas.

### Level 3 (Menantang)
Buat halaman daftar jadwal lengkap tanpa kerangka kode dengan syarat:
- Bagian atas punya judul di kiri dan form pencarian + tombol "Reset" yang menumpuk vertikal di HP, lalu sejajar horizontal di `md:` ke atas.
- Daftar jadwal tampil sebagai kartu di HP (`md:hidden`) dan tabel di desktop (`hidden md:block`).

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: `grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3`.
- Level 2: Untuk menyembunyikan sel tabel dan menampilkannya kembali sebagai sel tabel di layar `sm:`, gunakan `hidden sm:table-cell` (bukan `sm:block`!).
- Level 3: Gunakan `flex flex-col gap-3 md:flex-row md:items-center md:justify-between`.

</details>

---

## 10. Cek Pemahaman

1. Apa arti pendekatan *mobile-first* di Tailwind CSS? Berikan contohnya pada `grid-cols`.
2. Mengapa pada `<th>` atau `<td>` di dalam `hidden sm:block` kita harus memakai `sm:table-cell` dan bukan `sm:block`?
3. Kapan kamu memilih `overflow-x-auto` pada tabel, dan kapan memilih pola kartu di HP + tabel di desktop?
4. Mengapa class `hidden` tidak boleh dipakai untuk menyembunyikan tombol admin dari pengguna biasa?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara menguji halaman Blade agar yakin tidak ada elemen yang meluber di layar HP menggunakan DevTools?

---

## 11. Ringkasan Cepat

- Selalu pasang `<meta name="viewport" content="width=device-width, initial-scale=1.0">` di layout.
- Tailwind bersifat *mobile-first*: tulis gaya HP tanpa prefix, lalu timpa dengan `sm:`, `md:`, `lg:`, `xl:`.
- Gunakan `w-full max-w-...` alih-alih lebar piksel tetap agar tidak meluber di HP.
- Bungkus tabel lebar dengan `overflow-x-auto` dan beri `whitespace-nowrap` pada sel penting.
- Untuk pengalaman HP terbaik, kamu bisa memadukan `md:hidden` (kartu) dan `hidden md:block` (tabel).
- Uji minimal di 375px, 768px, dan 1280px lewat DevTools Device Toolbar (`Ctrl+Shift+M`).

---

**Materi berikutnya:** [79. Alpine.js](./79-alpinejs.md). Tampilan kita sudah rapi dan responsif, tetapi belum interaktif (belum bisa buka-tutup tab, accordion, atau hitung karakter tanpa reload). Di materi berikutnya kita akan memasang Alpine.js 3.x lewat Vite.
