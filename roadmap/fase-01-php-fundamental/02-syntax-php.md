# 2. Syntax PHP

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6 (kompatibel penuh dengan PHP 8.2–8.5).  
> Dokumentasi resmi: [php.net/manual/en/language.basic-syntax.php](https://www.php.net/manual/en/language.basic-syntax.php)

---

## 1. Gambaran Besar

Setelah tahu cara menjalankan file `.php` di Materi 1, sekarang kita perlu mempelajari aturan tata bahasa (*syntax*) dasar PHP agar kode yang kita tulis bisa dimengerti oleh mesin PHP. Tanpa memahami aturan dasar seperti tag pembuka, titik koma, komentar, dan kepekaan huruf besar-kecil (*case sensitivity*), kode yang kelihatannya sepele bisa langsung menghasilkan error layar putih atau *Parse error*. Materi ini juga meluruskan kebiasaan penting saat mencampur PHP dengan HTML serta alasan teknis kenapa file PHP murni sebaiknya tidak ditutup dengan `?>`.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu sedang menulis **naskah resep di sebuah dokumen campuran**: sebagian berisi **catatan untuk pelayan** (HTML yang langsung dibaca) dan sebagian lagi berisi **instruksi rahasia untuk koki** (kode PHP).

Agar koki tidak salah membaca catatan pelayan, setiap instruksi untuk koki harus diberi **tanda kurung khusus** (`<?php ... ?>`), dan setiap kalimat perintah harus diakhiri **tanda titik** (`;` di PHP). Kalau kamu lupa tanda titik atau salah menandai batas instruksi, koki akan bingung dan berhenti memasak.

| Bagian Analogi (Naskah Resep) | Bagian Teknis Aslinya |
| :--- | :--- |
| Tanda mulai instruksi koki | Tag pembuka `<?php` |
| Tanda selesai instruksi koki | Tag penutup `?>` |
| Tanda titik di akhir setiap perintah | Titik koma `;` (*semicolon*) |
| Catatan pinggir yang diabaikan koki | Komentar (`//`, `#`, `/* ... */`) |
| Mengucapkan hasil masakan ke piring | `echo` / `print` (atau `<?= ... ?>`) |
| Naskah yang 100% berisi instruksi koki | File PHP murni (tanpa tag penutup `?>`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| Langsung tulis kode di file `.js` | Wajib diawali tag `<?php` | **BERBEDA** |
| Titik koma (`;`) opsional di banyak kasus | Titik koma (`;`) **WAJIB** di akhir setiap pernyataan | **BERBEDA (Sering bikin error!)** |
| Komentar `//` dan `/* ... */` | Sama persis: `//` dan `/* ... */` (plus `#` untuk satu baris) | **SAMA** |
| Semua nama variabel & fungsi peka huruf besar-kecil (*case-sensitive*) | Nama variabel (`$nama` vs `$Nama`) peka huruf, **tetapi** nama fungsi & keyword (`echo` vs `ECHO`) **tidak peka huruf** | **BERBEDA (Menjebak!)** |
| JSX menyisipkan JS di dalam HTML dengan `{nilai}` | PHP menyisipkan kode di dalam HTML dengan `<?php echo $nilai; ?>` atau `<?= $nilai ?>` | **MIRIP konsepnya** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Tag Pembuka & Penutup (`<?php ... ?>`)

Mesin PHP hanya akan mengeksekusi kode yang berada di dalam tag `<?php` dan `?>`. Apa pun di luar tag tersebut dianggap teks/HTML biasa dan langsung dikirim ke browser.

```php
<?php
echo "Halo dari dalam PHP!";
?>
```

Penjelasan baris per baris:
- Baris 1: `<?php` menandai awal blok kode PHP.
- Baris 2: `echo` mencetak teks ke output, diakhiri titik koma `;`.
- Baris 3: `?>` menandai akhir blok kode PHP.

### B. `echo` vs `print` dan Short Echo Tag (`<?=`)

Untuk mencetak teks atau HTML ke output, PHP punya `echo` dan `print`:
- `echo` bisa menerima beberapa argumen dipisah koma (misal `echo "Halo ", "Dunia";`) dan tidak mengembalikan nilai. Ini yang paling sering dipakai.
- `print` hanya menerima satu argumen dan selalu mengembalikan nilai `1` (jarang dipakai).

Jika kamu sedang berada di dalam HTML dan hanya ingin mencetak satu nilai dengan cepat, gunakan **short echo tag** `<?= ... ?>`. Ini adalah singkatan resmi dari `<?php echo ...; ?>` dan selalu aktif di PHP modern.

```php
<p>Nama: <?= "Budi Santoso" ?></p>
```

Output HTML yang dihasilkan:

```html
<p>Nama: Budi Santoso</p>
```

### C. Komentar

Komentar tidak pernah dijalankan oleh PHP dan tidak pernah dikirim ke browser. Gunakan untuk mencatat alasan (*why*) di balik kode.

```php
<?php
// Ini komentar satu baris gaya C/JS (paling umum dipakai)
# Ini juga komentar satu baris gaya shell

/*
   Ini komentar banyak baris.
   Cocok untuk penjelasan yang panjang.
*/
echo "Kode ini tetap jalan.";
```

### D. Titik Koma (`;`)

Setiap pernyataan (*statement*) di PHP wajib diakhiri titik koma `;`. Satu-satunya pengecualian kecil adalah pernyataan terakhir tepat sebelum tag penutup `?>`, tetapi tetap biasakan selalu menulis `;` agar tidak lupa saat menambah baris baru.

### E. Case Sensitivity (Kepekaan Huruf Besar-Kecil)

Bagian ini sering bikin bingung pemula yang datang dari JavaScript:
- **Keyword dan nama fungsi TIDAK case-sensitive:** `echo`, `ECHO`, `Echo`, `strlen()`, `STRLEN()` dianggap sama oleh PHP. Namun, standar PSR-12 mewajibkan huruf kecil (`echo`, `if`, `function`).
- **Nama variabel (`$...`) SANGAT case-sensitive:** `$nama` dan `$Nama` adalah dua variabel yang berbeda total!

```php
<?php
$kota = "Bandung";
ECHO "Saya tinggal di $kota\n"; // Jalan, walau ECHO huruf besar
// echo $Kota; // Warning: Undefined variable $Kota
```

Output di terminal:

```text
Saya tinggal di Bandung
```

### F. Mencampur PHP dengan HTML

Kamu bisa membuka dan menutup tag PHP berkali-kali di dalam satu file HTML.

```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Contoh Campur</title>
</head>
<body>
    <h1><?= "Selamat Pagi!" ?></h1>
    <p>Tahun sekarang: <?php echo date('Y'); ?></p>
</body>
</html>
```

### G. Kenapa File PHP Murni Tidak Perlu Tag Penutup `?>`

Jika sebuah file hanya berisi kode PHP (tanpa HTML di bawahnya), **jangan tulis `?>` di akhir file**. Kenapa?

Jika ada spasi atau baris baru tidak sengaja setelah `?>`, PHP akan langsung mengirim spasi itu sebagai output ke browser. Akibatnya nanti saat kita belajar `header()` atau `session_start()` di Fase 5, PHP akan error *"Cannot modify header information - headers already sent"*. Ini aturan standar resmi PSR-12.

### H. Perjalanan Sebuah Request (Saat Mencampur PHP & HTML)

```text
[Browser] ──(GET /kartu.php)──▶ [Web Server] ──▶ [Mesin PHP]
                                                    │
                    ┌───────────────────────────────┤
                    │ Bagian HTML di luar <?php ?>  │ Bagian di dalam <?php ?>
                    │ disalin apa adanya            │ dieksekusi & diganti output echo
                    └───────────────────────────────┤
                                                    ▼
[Browser] ◀──(HTTP Response: HTML utuh)──────── [Web Server]
```

Jika terjadi **syntax error** (misal lupa `;`), mesin PHP gagal membaca file sebelum sempat menjalankannya dan langsung mengembalikan pesan *Parse error* (atau layar kosong jika `display_errors` mati).

---

## 5. Studi Kasus Utama: Kartu Nama Digital

Kamu ingin membuat **kartu nama digital** sederhana untuk profilmu sebagai mahasiswa semester 7 yang siap magang. Pertama kita buat versi terminal untuk menguji sintaks, lalu versi halaman web yang rapi.

### Tahap 1: Versi CLI (`fase1/02-kartu-nama/cli.php`)

```php
<?php
// Kartu nama versi terminal (file PHP murni: tanpa tag penutup)
echo "=== KARTU NAMA DIGITAL ===\n";
echo "Nama   : Raka Pratama\n";
echo "Peran  : Mahasiswa Semester 7 & Calon Backend Dev\n";
echo "Kontak : raka@kampus.ac.id\n";
```

Penjelasan baris per baris:
- Baris 1: `<?php` membuka kode PHP.
- Baris 2: Komentar satu baris.
- Baris 3–6: Mencetak empat baris teks dengan `echo` dan karakter baris baru `\n`.
- Tidak ada `?>` di baris terakhir karena ini file PHP murni.

Jalankan di terminal:

```powershell
php fase1/02-kartu-nama/cli.php
```

**Tebak dulu:** Apa yang terjadi kalau kita menuliskan `ECHO` dengan huruf kapital pada baris ke-3?

**Jawaban:** Tetap berjalan normal dan mencetak `=== KARTU NAMA DIGITAL ===`, karena perintah bawaan `echo` tidak peka huruf besar-kecil (tetapi kita tetap menulis huruf kecil sesuai standar PSR-12).

---

### Tahap 2: Versi Web Rapi (`fase1/02-kartu-nama/index.php`)

```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Nama Digital - Raka Pratama</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-sm w-full rounded-2xl shadow-lg p-6 border border-slate-200">
        <div class="flex items-center gap-4 mb-4">
            <div class="w-14 h-14 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-xl">
                <?= "RP" ?>
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-900">
                    <?= "Raka Pratama" ?>
                </h1>
                <p class="text-sm text-indigo-600 font-medium">
                    <?php echo "Calon Backend Developer"; ?>
                </p>
            </div>
        </div>

        <p class="text-sm text-slate-600 mb-4">
            Mahasiswa semester 7 yang sedang mendalami PHP & PostgreSQL.
        </p>

        <div class="border-t pt-3 text-xs text-slate-500 flex justify-between">
            <span><?= "raka@kampus.ac.id" ?></span>
            <span>&copy; <?= date('Y') ?></span>
        </div>
    </div>
</body>
</html>
```

Penjelasan:
- Di sini kita mencampur HTML + Tailwind dengan `<?= ... ?>` dan `<?php echo ...; ?>`.
- Perhatikan pada tag `<?= ... ?>`, titik koma di ujung sebelum `?>` bersifat opsional (sehingga `<?= date('Y') ?>` valid dan ringkas).

Cara menjalankan:

```powershell
cd fase1/02-kartu-nama
php -S localhost:8000
```

Buka `http://localhost:8000` di browser.

**Tebak dulu:** Jika kamu melihat *View Page Source*, apakah komentar `<!-- ... -->` (jika ada) tetap terlihat, sedangkan komentar `//` di dalam `<?php ... ?>` hilang?

**Jawaban:** Benar! Komentar HTML dikirim ke browser, sedangkan komentar PHP hanya dibaca oleh server dan tidak pernah ikut terkirim.

---

## 6. Cek di Browser / Terminal

1. **Cek sintaks tanpa menjalankan kode (`php -l`):**  
   PHP punya fitur *linter* bawaan! Jalankan:
   ```powershell
   php -l fase1/02-kartu-nama/index.php
   ```
   Jika benar, output-nya: `No syntax errors detected in ...`.
2. **Cek di Browser (`Ctrl+U`):**  
   Pastikan `<?= "Raka Pratama" ?>` sudah berubah menjadi `Raka Pratama` murni di dalam tag `<h1>`.

---

## 7. Kesalahan Umum

### 1. Lupa Titik Koma (`;`)
- **Kode salah:**
  ```php
  <?php
  echo "Baris pertama"
  echo "Baris kedua";
  ```
- **Gejala:** `Parse error: syntax error, unexpected token "echo", expecting "," or ";"`
- **Penyebab:** Baris 2 tidak ditutup dengan `;`, sehingga PHP mengira perintah belum selesai.
- **Versi benar:** Tambahkan `;` setelah `"Baris pertama"`.

### 2. Memakai `<?` (Short Open Tag) Bukan `<?php`
- **Kode salah:**
  ```php
  <?
  echo "Halo";
  ```
- **Gejala:** Kode tercetak mentah di browser atau memicu *syntax error* karena di banyak server konfigurasi `short_open_tag` dimatikan.
- **Versi benar:** Selalu pakai `<?php` secara lengkap (atau `<?= ... ?>` khusus untuk mencetak).

### 3. Spasi atau Teks Sebelum `<?php` pada File PHP Murni + Lupa Menghapus `?>`
- **Kode salah:**
  ```php
  <?php
  echo "Halo";
  ?>
     
  ```
- **Gejala:** Ada spasi/baris kosong ekstra di awal/akhir output, yang nanti merusak header HTTP atau JSON.
- **Versi benar:** Hapus tag penutup `?>` di akhir file yang hanya berisi kode PHP.

### 4. Salah Menulis Komentar Multi-Baris
- **Kode salah:**
  ```php
  <?php
  /* Komentar belum ditutup
  echo "Halo";
  ```
- **Gejala:** `Parse error: Unterminated comment` atau seluruh kode di bawahnya dianggap komentar dan tidak jalan.
- **Versi benar:** Tutup komentar dengan `*/`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Komentar di dalam blok `<?php // ... ?>` aman dari intipan pengunjung (tidak muncul di *View Page Source*), berbeda dengan komentar HTML `<!-- ... -->` yang bisa dibaca semua orang. Jadi jangan pernah menulis catatan sensitif pakai komentar HTML.
- **Keterkaitan:** Aturan `<?php`, `;`, dan `<?= ... ?>` ini akan kamu pakai di **setiap file PHP** sampai Fase 5. Nanti di Fase 7 (Laravel Blade), `<?= ... ?>` berevolusi menjadi `{{ ... }}` yang otomatis aman dari serangan XSS.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Label informasi **Buku Perpustakaan** (judul, penulis, tahun terbit).

### Level 1 (Mudah)
Buat file `buku_cli.php` yang mencetak 3 baris informasi buku favoritmu di terminal menggunakan `echo` dan komentar penjelasan di atasnya.

### Level 2 (Sedang)
Buat file `buku.php` berisi HTML sederhana (`<h1>`, `<p>`) yang menampilkan judul buku dan penulis menggunakan tag `<?= ... ?>`, serta tahun saat ini memakai `<?php echo date('Y'); ?>`.

### Level 3 (Menantang)
Buat halaman `rak.php` berisi 2 kartu buku berdampingan (boleh pakai CSS/Tailwind sederhana) di mana semua data teks (kode rak, judul, status tersedia) dicetak melalui tag PHP (`echo` dan `<?= ?>`), dan cek dengan `php -l rak.php` bahwa tidak ada error sintaks sama sekali.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: Jangan sertakan `?>` di akhir file CLI.
- Level 2: Pastikan nama filenya `.php` dan dijalankan lewat `php -S localhost:8000`.
- Level 3: Gunakan `php -l nama_file.php` di terminal untuk memastikan tidak ada titik koma yang terlewat.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `<?php echo "Halo"; ?>` dan `<?= "Halo" ?>`?
2. Apa yang terjadi jika kamu menjalankan file berikut? Kenapa?
   ```php
   <?php
   ECHO "Halo";
   $nama = "Ani";
   echo $Nama;
   ```
3. Mengapa file yang isinya 100% kode PHP disarankan **tidak** memakai tag penutup `?>`?
4. Bagaimana cara mengecek error sintaks file PHP lewat terminal tanpa menjalankannya?
5. **Jelaskan dengan kata-katamu sendiri:** Apa bedanya komentar PHP (`//`) dengan komentar HTML (`<!-- -->`) bagi pengunjung website?

---

## 11. Ringkasan Cepat

1. Kode PHP wajib dibuka dengan `<?php`.
2. Gunakan `echo` (atau `<?= ... ?>` di dalam HTML) untuk mencetak output.
3. Titik koma (`;`) **wajib** di akhir setiap pernyataan PHP.
4. Komentar PHP: `//` atau `#` (satu baris), `/* ... */` (banyak baris).
5. Keyword/fungsi tidak *case-sensitive*, tapi variabel (`$...`) **sangat** *case-sensitive*.
6. File PHP murni **tidak perlu** tag penutup `?>` di akhir.
7. Gunakan `php -l file.php` untuk cek sintaks cepat.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1 (`buku_cli.php`)
```php
<?php
// Menampilkan info buku di terminal
echo "Judul  : Laskar Pelangi\n";
echo "Penulis: Andrea Hirata\n";
echo "Tahun  : 2005\n";
```

### Level 2 (`buku.php`)
```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Info Buku</title>
</head>
<body>
    <h1><?= "Laskar Pelangi" ?></h1>
    <p>Penulis: <?= "Andrea Hirata" ?></p>
    <p>Diakses tahun: <?php echo date('Y'); ?></p>
</body>
</html>
```

### Level 3 (`rak.php`)
```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rak Perpustakaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8 flex gap-4">
    <div class="bg-white p-5 rounded-xl shadow w-64">
        <span class="text-xs text-blue-600 font-bold"><?= "RAK-A1" ?></span>
        <h2 class="font-bold text-lg"><?= "Bumi Manusia" ?></h2>
        <p class="text-sm text-green-600"><?php echo "Tersedia"; ?></p>
    </div>
    <div class="bg-white p-5 rounded-xl shadow w-64">
        <span class="text-xs text-blue-600 font-bold"><?= "RAK-B2" ?></span>
        <h2 class="font-bold text-lg"><?= "Filosofi Teras" ?></h2>
        <p class="text-sm text-red-600"><?php echo "Dipinjam"; ?></p>
    </div>
</body>
</html>
```

</details>

---

**Materi berikutnya:** [3. Variabel dan Tipe Data](03-variabel-dan-tipe-data.md)  
Kenapa urutannya begitu? Setelah menguasai aturan penulisan dasar PHP, sekarang saatnya menyimpan nilai sementara di dalam **variabel** dan mengenal berbagai jenis datanya agar program kita bisa mengolah informasi yang dinamis.
