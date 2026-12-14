# 16. Include dan Require

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/function.require.php](https://www.php.net/manual/en/function.require.php)

---

## 1. Gambaran Besar

Bayangkan kamu membuat website sekolah yang punya 5 halaman: Beranda, Profil, Guru, Berita, dan Kontak. Kalau kamu menyalin kode `<header>`, menu navigasi, dan `<footer>` ke semua 5 file itu, lalu besok kepala sekolah minta satu menu diubah, kamu harus mengedit 5 file satu per satu! Dengan **`include`** dan **`require`**, kamu cukup membuat satu file `header.php` dan `footer.php`, lalu menyisipkannya di semua halaman. Di materi ini kita juga belajar memakai `__DIR__` agar jalur file tidak pernah gagal meskipun skrip dipanggil dari folder yang berbeda.

---

## 2. Analogi Dunia Nyata

Bayangkan **merakit buku panduan sekolah**:
- **`include`**: menyisipkan brosur tambahan—kalau brosurnya hilang, buku tetap bisa dicetak meski ada catatan peringatan.
- **`require`**: menyisipkan bab inti atau daftar isi wajib—kalau hilang, percetakan langsung **berhenti total** karena buku tidak layak terbit.
- **`require_once` / `include_once`**: memastikan bab yang sama tidak dijilid dua kali secara tidak sengaja.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Brosur opsional (hilang = lanjut) | `include` / `include_once` |
| Bab wajib (hilang = berhenti total) | `require` / `require_once` |
| Alamat pasti gudang percetakan | Konstanta `__DIR__` |
| Komponen kepala & kaki halaman | `includes/header.php` & `includes/footer.php` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / React | Di PHP | Status |
| :--- | :--- | :--- |
| `import Header from './Header'` (ES Module) | `require_once __DIR__ . '/includes/header.php';` | **MIRIP tujuan, beda mekanisme** |
| Komponen React terisolasi per file | File yang di-`require` mewarisi variabel dari tempat ia dipanggil (mirip copy-paste saat runtime) | **BERBEDA (Penting!)** |
| Path relatif `./komponen` sering dipakai | Di PHP, path relatif berisiko error jika dijalankan dari folder lain; **wajib pakai `__DIR__`** | **BERBEDA (Jebakan klasik!)** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Perbedaan `include`, `require`, `include_once`, dan `require_once`

| Perintah | Jika File Tidak Ditemukan | Jika Dipanggil 2x | Kapan Dipakai |
| :--- | :--- | :--- | :--- |
| `include` | Muncul *Warning*, skrip **tetap lanjut** | Dimuat 2x | Bagian opsional (misal banner promo) |
| `require` | Muncul *Fatal error*, skrip **berhenti total** | Dimuat 2x | Template wajib (`header.php`, `footer.php`) |
| `include_once` | *Warning*, lanjut | Hanya dimuat **1x** | Opsional tapi jangan dobel |
| `require_once` | *Fatal error*, berhenti | Hanya dimuat **1x** | File fungsi/konfigurasi (mencegah error *Cannot redeclare function*) |

### B. Jalur File yang Aman dengan `__DIR__`

Jangan menulis `require 'includes/header.php';` saja, karena path relatif dihitung dari **folder tempat PHP dijalankan**, bukan folder tempat file berada.

Gunakan konstanta ajaib **`__DIR__`** (yang selalu berisi path absolut folder tempat file saat ini berada):

```php
<?php
require_once __DIR__ . '/../includes/header.php';
```

### C. Struktur Folder yang Rapi

```text
fase2/16-situs-sekolah/
├── includes/
│   ├── header.php
│   └── footer.php
└── public/
    ├── index.php
    └── guru.php
```

### D. Perjalanan Sebuah Request

```text
[Browser: GET /index.php] ──▶ [Web Server] ──▶ [PHP: public/index.php]
                                                    │
                    ┌── require __DIR__.'/../includes/header.php' (sukses)
                    ├── HTML konten utama index.php
                    └── require __DIR__.'/../includes/footer.php' (sukses)
                                                    ▼
[Browser] ◀──(HTTP Response: 1 halaman HTML utuh)─── [Web Server]
```

Jika file `header.php` salah ketik namanya, `require` langsung menghentikan eksekusi dan memunculkan `Fatal error: Failed opening required ...`.

---

## 5. Studi Kasus Utama: Situs Sekolah Multi-Halaman

Kamu membuat situs **SMA Harapan Bangsa** dengan 2 halaman (`index.php` dan `guru.php`) yang berbagi `header.php` dan `footer.php` yang sama, termasuk menandai menu mana yang sedang aktif.

### 1. `fase2/16-situs-sekolah/includes/header.php`
```php
<?php
$judulHalaman = $judulHalaman ?? 'SMA Harapan Bangsa';
$menuAktif = $menuAktif ?? 'beranda';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($judulHalaman) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col">
    <header class="bg-indigo-700 text-white">
        <div class="max-w-3xl mx-auto px-6 py-4 flex justify-between items-center">
            <span class="font-bold text-lg">SMA Harapan Bangsa</span>
            <nav class="flex gap-4 text-sm">
                <a href="index.php" class="<?= $menuAktif === 'beranda' ? 'underline font-bold' : 'opacity-80' ?>">Beranda</a>
                <a href="guru.php" class="<?= $menuAktif === 'guru' ? 'underline font-bold' : 'opacity-80' ?>">Daftar Guru</a>
            </nav>
        </div>
    </header>
    <main class="flex-1 max-w-3xl w-full mx-auto p-6">
```

### 2. `fase2/16-situs-sekolah/includes/footer.php`
```php
    </main>
    <footer class="bg-white border-t text-center text-xs text-slate-500 py-4">
        &copy; <?= date('Y') ?> SMA Harapan Bangsa
    </footer>
</body>
</html>
```

### 3. `fase2/16-situs-sekolah/public/index.php`
```php
<?php
declare(strict_types=1);

$judulHalaman = 'Beranda - SMA Harapan Bangsa';
$menuAktif = 'beranda';

require __DIR__ . '/../includes/header.php';
?>
<div class="bg-white rounded-2xl shadow p-6">
    <h1 class="text-2xl font-bold text-slate-900 mb-2">Selamat Datang!</h1>
    <p class="text-slate-600">Ini adalah halaman utama situs sekolah yang memakai layout bersama.</p>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
```

### 4. `fase2/16-situs-sekolah/public/guru.php`
```php
<?php
declare(strict_types=1);

$judulHalaman = 'Daftar Guru - SMA Harapan Bangsa';
$menuAktif = 'guru';

require __DIR__ . '/../includes/header.php';

$guru = ['Pak Budi (Matematika)', 'Bu Sari (Bahasa Indonesia)', 'Pak Eko (Informatika)'];
?>
<div class="bg-white rounded-2xl shadow p-6">
    <h1 class="text-2xl font-bold text-slate-900 mb-4">Daftar Guru</h1>
    <ul class="list-disc pl-5 space-y-1 text-slate-700">
        <?php foreach ($guru as $nama): ?>
            <li><?= $nama ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php
require __DIR__ . '/../includes/footer.php';
```

Cara menjalankan: `php -S localhost:8000 -t fase2/16-situs-sekolah/public`, lalu buka `http://localhost:8000` dan klik menu **Daftar Guru**.

**Tebak dulu:** Kenapa di `public/index.php` variabel `$menuAktif` didefinisikan **sebelum** baris `require ... header.php`?

**Jawaban:** Karena kode di `header.php` langsung membaca `$menuAktif` untuk menentukan link mana yang diberi garis bawah (`underline`). Jika didefinisikan setelah `require`, `header.php` belum tahu nilai `$menuAktif`.

---

## 6. Cek di Browser / Terminal

- Jalankan server dengan `-t fase2/16-situs-sekolah/public`—perhatikan bahwa folder `includes/` berada **di luar** `public/`, sehingga pengunjung browser tidak bisa membuka `/includes/header.php` secara langsung lewat URL! Ini praktik keamanan yang sangat bagus.

---

## 7. Kesalahan Umum

### 1. Memanggil File Fungsi dengan `require` (Bukan `require_once`) Dua Kali
- **Gejala:** `Fatal error: Cannot redeclare hitungHarga() (previously declared in ...)`.
- **Versi benar:** Selalu gunakan `require_once` untuk file yang berisi definisi fungsi.

### 2. Lupa `__DIR__` pada Path
- **Kode salah:** `require '../includes/header.php';`
- **Gejala:** Jalan saat dijalankan dari folder `public/`, tapi error saat di-include dari file di subfolder lain.
- **Versi benar:** `require __DIR__ . '/../includes/header.php';`

### 3. Mendefinisikan `$judulHalaman` Setelah `require header.php`
- **Gejala:** Judul tab browser selalu memakai nilai default, mengabaikan judul halaman.
- **Versi benar:** Set semua variabel konfigurasi halaman **sebelum** `require header.php`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Meletakkan `includes/` di luar folder `public/` mencegah file komponen diakses langsung oleh pengguna. Dan jangan pernah memasukkan input user ke dalam `require $_GET['page'] . '.php'` (celah *Local File Inclusion / LFI*!).
- **Keterkaitan:** Pola memisah `header.php` dan `footer.php` ini adalah cikal bakal **Blade Layout** (`@extends` / `<x-layout>`) di Fase 7 Laravel.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Situs **Portofolio Mahasiswa** (Halaman `profil.php` dan `proyek.php`).

### Level 1 (Mudah)
Buat file `helper.php` berisi fungsi `formatTahun(int $tahun): string`, lalu panggil dari `coba.php` menggunakan `require_once __DIR__ . '/helper.php';`.

### Level 2 (Sedang)
Buat folder `komponen/navbar.php` dan dua halaman (`profil.php`, `proyek.php`) yang meng-`require` navbar tersebut.

### Level 3 (Menantang)
Tambahkan `$halamanAktif` dan `$judul` sebelum `require navbar.php`, serta buat `komponen/footer.php` agar kedua halaman memiliki tampilan utuh yang konsisten.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1–3: Pastikan memakai `__DIR__ . '/...'` dan `require_once` khusus untuk `helper.php`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan utama antara `include` dan `require` ketika file yang dipanggil tidak ditemukan?
2. Kapan wajib memakai `require_once` dibanding `require` biasa?
3. Mengapa `__DIR__` jauh lebih aman daripada path relatif biasa?
4. Mengapa folder `includes/` sebaiknya diletakkan di luar `public/`?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa variabel `$judul` harus ditulis sebelum `require header.php`?

---

## 11. Ringkasan Cepat

1. `include` = warning jika gagal; `require` = fatal error & stop jika gagal.
2. `require_once` mencegah file fungsi dimuat dua kali.
3. Selalu awali path dengan `__DIR__ . '/...'`.
4. Pisahkan `public/` (yang boleh diakses browser) dan `includes/` (komponen internal).
5. Set variabel halaman (`$judul`, `$menuAktif`) sebelum `require header.php`.
6. Jangan pernah menaruh input user langsung di dalam `include`/`require`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
`helper.php`:
```php
<?php
declare(strict_types=1);
function formatTahun(int $tahun): string {
    return "Angkatan $tahun";
}
```
`coba.php`:
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/helper.php';
echo formatTahun(2023) . "\n";
```

### Level 2 & 3
`komponen/navbar.php`:
```php
<?php $judul = $judul ?? 'Portofolio'; $aktif = $aktif ?? ''; ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title><?= $judul ?></title></head><body>
<nav>
    <a href="profil.php"><?= $aktif === 'profil' ? '[Profil]' : 'Profil' ?></a> |
    <a href="proyek.php"><?= $aktif === 'proyek' ? '[Proyek]' : 'Proyek' ?></a>
</nav><hr>
```
`komponen/footer.php`:
```php
<hr><footer>&copy; <?= date('Y') ?> Portofolio</footer></body></html>
```
`profil.php`:
```php
<?php
$judul = 'Profil Saya';
$aktif = 'profil';
require __DIR__ . '/komponen/navbar.php';
?>
<h1>Halo, saya mahasiswa semester 7!</h1>
<?php require __DIR__ . '/komponen/footer.php'; ?>
```

</details>

---

**Materi berikutnya:** [17. Superglobals: $_GET, $_POST, $_SERVER](17-superglobals-get-post-server.md)  
Kenapa urutannya begitu? Struktur file sudah rapi, sekarang saatnya menerima input nyata dari browser pengguna melalui URL (`$_GET`), form (`$_POST`), dan info permintaan server (`$_SERVER`).
