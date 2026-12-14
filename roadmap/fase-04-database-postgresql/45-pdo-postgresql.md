# 45. PDO PostgreSQL

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PHP 8.6 & PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [php.net/manual/en/book.pdo.php](https://www.php.net/manual/en/book.pdo.php)  
> **Prasyarat:** Kamu sudah bisa membuat tabel dan query `SELECT` di PostgreSQL (Materi 36–44), serta paham dasar OOP, `try/catch`, dan `require_once` (Fase 2–3).

---

## 1. Gambaran Besar

Sampai Materi 44, kode PHP kita belum pernah berbicara langsung dengan PostgreSQL—semua query masih diketik manual di `psql`. Untuk membangun aplikasi web dinamis, PHP butuh "jembatan" yang bisa membuka koneksi ke PostgreSQL, mengirim query SQL, lalu mengubah hasilnya menjadi array asosiatif PHP. Jembatan standar di PHP modern adalah **PDO (*PHP Data Objects*)** dengan driver **`pdo_pgsql`**. Tanpa mengonfigurasi PDO dengan benar, error database bisa membuat layar putih tanpa pesan jelas atau bahkan membocorkan password database ke pengunjung!

---

## 2. Analogi Dunia Nyata

Bayangkan aplikasi PHP-mu adalah **kantor cabang ekspedisi** yang perlu mengambil data dari **gudang pusat (PostgreSQL)**:
- **Ekstensi `pdo_pgsql`** adalah **sopir yang punya SIM khusus** untuk masuk ke gudang PostgreSQL (kalau belum aktif di `php.ini`, sopirnya dilarang masuk!).
- **DSN (*Data Source Name*)** adalah **alamat lengkap gudang**: jenis database (`pgsql`), alamat server (`host=127.0.0.1`), pintu gerbang (`port=5432`), dan nama ruangannya (`dbname=ekspedisi_db`).
- **Objek `PDO`** adalah **saluran telepon/kurir resmi** yang sudah terotentikasi dengan `user` dan `password`.
- **`query()`, `fetch()`, `fetchAll()`** adalah **permintaan mengambil 1 lembar resi atau seluruh daftar paket** dalam format array rapi (`PDO::FETCH_ASSOC`).
- **`PDOException`** adalah **alarm darurat** jika koneksi putus atau query salah ketik.

| Bagian Analogi (Kantor Ekspedisi) | Bagian Teknis Aslinya |
| :--- | :--- |
| Sopir ber-SIM khusus PostgreSQL | Ekstensi PHP **`pdo_pgsql`** |
| Alamat lengkap gudang | **DSN** (`pgsql:host=127.0.0.1;port=5432;dbname=...`) |
| Kurir resmi yang terhubung | Objek **`new PDO($dsn, $user, $pass, $options)`** |
| Ambil 1 baris / semua baris | **`fetch()`** / **`fetchAll()`** dengan `PDO::FETCH_ASSOC` |
| Alarm jika terjadi gangguan | **`PDOException`** + `try/catch` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di File JSON (Fase 2) | Di PHP + PDO PostgreSQL (Fase 4) | Status & Catatan |
| :--- | :--- | :--- |
| `file_get_contents('data.json')` + `json_decode` | `$pdo->query('SELECT ...')->fetchAll()` | **SAMA hasilnya** berupa array asosiatif multidimensi! |
| `file_exists()` untuk cek file | `try { new PDO(...); } catch (PDOException $e)` | **BERBEDA:** Koneksi jaringan/DB bisa gagal kapan saja, wajib `try/catch` |
| Menyimpan array di file `.json` | Menyimpan kredensial DB di file `config/` terpisah | **ATURAN KEAMANAN:** Jangan tulis password DB di file tampilan |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Memastikan Ekstensi `pdo_pgsql` Aktif

Jalankan di terminal:
```powershell
php -m
```
Pastikan di daftarnya muncul **`PDO`** dan **`pdo_pgsql`**. Jika belum ada:
1. Cari lokasi `php.ini` dengan `php --ini`.
2. Buka `php.ini`, hapus tanda titik koma `;` di depan `;extension=pdo_pgsql` dan `;extension=pgsql`.
3. Simpan, lalu cek ulang `php -m`.

### B. Memahami DSN dan 3 Opsi Wajib PDO

```php
<?php

declare(strict_types=1);

$dsn = 'pgsql:host=127.0.0.1;port=5432;dbname=ekspedisi_db';
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo = new PDO($dsn, 'postgres', 'passwordmu', $options);
```

Penjelasan baris per baris:
- `'pgsql:host=127.0.0.1;port=5432;dbname=ekspedisi_db'`: **DSN** untuk PostgreSQL (perhatikan awalan `pgsql:`, bukan `mysql:`).
- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`: wajib! Jika ada SQL error, PDO langsung melempar `PDOException` agar bisa ditangkap `try/catch` (bukan diam-diam gagal).
- `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`: hasil `fetch()`/`fetchAll()` langsung berupa array asosiatif `['resi' => 'EXP-01']`, tidak dobel dengan indeks angka `[0]`.
- `PDO::ATTR_EMULATE_PREPARES => false`: memaksa PostgreSQL menyiapkan *prepared statement* secara asli di sisi server database (lebih aman dan akurat).

### C. Menyimpan Kredensial di Luar Kode Tampilan

Jangan pernah menaruh password database langsung di `index.php` atau file yang bisa terbaca publik. Simpan konfigurasi di file terpisah (misalnya `config/database.php` yang nanti di `.gitignore` atau membaca `getenv()`), lalu `require_once` dari sana.

### D. Mengambil Data dengan `query()`, `fetchAll()`, dan `fetch()`

- **`query()`** dipakai **HANYA** untuk query statis yang **tidak mengandung input pengguna sama sekali** (kalau ada input pengguna, wajib `prepare()` — dibahas di Materi 46!).
- **`fetchAll()`**: mengambil seluruh baris sebagai array multidimensi.
- **`fetch()`**: mengambil **1 baris saja** (atau `false` jika tidak ketemu).

### E. Perjalanan Sebuah Request (Web + Database)

1. **Alur Sukses:** Browser meminta `GET http://localhost:8000/index.php` → built-in web server PHP menjalankan `public/index.php` → PHP memuat `config/database.php` dan membuat koneksi `new PDO(...)` → PostgreSQL mengeksekusi `SELECT ...` dan mengirim baris data → PHP merender tabel HTML (aman dengan `htmlspecialchars()`) → Browser menampilkan dashboard paket.
2. **Alur Gagal (Database Mati / Password Salah):** Browser meminta `GET /index.php` → `new PDO(...)` gagal dan melempar `PDOException` → blok `catch (PDOException $e)` mencatat error asli ke `error_log($e->getMessage())` di server, lalu menampilkan pesan ramah *"Layanan sedang gangguan, silakan coba beberapa saat lagi"* ke browser (tanpa membocorkan password/DSN!).

---

## 5. Studi Kasus Utama: Dashboard Mini Ekspedisi

Kamu membangun dashboard mini ekspedisi untuk menampilkan daftar paket pengiriman dari database `ekspedisi_db`.

### Langkah 1: Siapkan Database (`fase4/45_ekspedisi.sql`)

```sql
CREATE TABLE paket (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    no_resi VARCHAR(20) NOT NULL UNIQUE,
    penerima VARCHAR(100) NOT NULL,
    kota_tujuan VARCHAR(80) NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Diproses',
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

INSERT INTO paket (no_resi, penerima, kota_tujuan, status) VALUES
('EXP-1001', 'Andi Saputra', 'Surabaya', 'Dalam Pengiriman'),
('EXP-1002', 'Siti Aminah', 'Bandung', 'Terkirim'),
('EXP-1003', 'Budi Santoso', 'Medan', 'Diproses');
```
Jalankan di terminal:
```powershell
psql -U postgres -c "CREATE DATABASE ekspedisi_db;"
psql -U postgres -d ekspedisi_db -f fase4/45_ekspedisi.sql
```

### Langkah 2: File Koneksi (`fase4/ekspedisi/config/database.php`)

```php
<?php

declare(strict_types=1);

function buatKoneksiPdo(): PDO
{
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '5432';
    $db   = getenv('DB_NAME') ?: 'ekspedisi_db';
    $user = getenv('DB_USER') ?: 'postgres';
    $pass = getenv('DB_PASS') ?: 'postgres'; // Ganti sesuai password lokalmu

    $dsn = "pgsql:host={$host};port={$port};dbname={$db}";

    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}
```

### Langkah 3: Halaman Dashboard (`fase4/ekspedisi/public/index.php`)

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

$daftarPaket = [];
$errorPesan = null;

try {
    $pdo = buatKoneksiPdo();
    $stmt = $pdo->query('SELECT id, no_resi, penerima, kota_tujuan, status FROM paket ORDER BY id DESC');
    $daftarPaket = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Gagal mengambil data paket: ' . $e->getMessage());
    $errorPesan = 'Gagal terhubung ke database. Silakan periksa log server.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Ekspedisi</title>
</head>
<body>
    <h1>Daftar Paket Ekspedisi</h1>

    <?php if ($errorPesan !== null): ?>
        <p style="color: red;"><?= htmlspecialchars($errorPesan, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif ($daftarPaket === []): ?>
        <p>Belum ada data paket.</p>
    <?php else: ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>No. Resi</th>
                    <th>Penerima</th>
                    <th>Kota Tujuan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($daftarPaket as $paket): ?>
                    <tr>
                        <td><?= htmlspecialchars($paket['no_resi'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($paket['penerima'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($paket['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($paket['status'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
```

Cara menjalankan server lokal:
```powershell
php -S localhost:8000 -t fase4/ekspedisi/public
```
Buka `http://localhost:8000` di browser.

**Tebak dulu:**
Jika kita sengaja mengubah `$db` di `database.php` menjadi `'database_ngawur'`, apa yang muncul di browser? Apakah password PostgreSQL kita ikut tampil di layar?

**Jawaban:**
Browser hanya menampilkan pesan aman berwarna merah: **`Gagal terhubung ke database. Silakan periksa log server.`** Password dan nama database tidak bocor ke browser karena `PDOException` ditangkap oleh `try/catch` dan detailnya hanya dikirim ke `error_log`.

---

## 6. Cek di Browser / Terminal

1. **Browser:** Buka `http://localhost:8000`, pastikan 3 baris paket (`EXP-1003` di atas karena `ORDER BY id DESC`) tampil rapi.
2. **DevTools Network:** Buka tab Network -> reload -> klik `localhost` -> pastikan Status Code `200 OK`.
3. **Terminal (`php -S`):** Jika terjadi error PDO saat diuji dengan nama DB salah, pesan lengkap `SQLSTATE[08006]...` muncul di log terminal `php -S`, bukan di layar pengguna!

---

## 7. Kesalahan Umum

### 1. Error `could not find driver`
- **Gejala:** `PDOException: could not find driver`.
- **Penyebab:** Ekstensi `pdo_pgsql` belum diaktifkan di `php.ini`, atau salah menulis DSN (misalnya `postgresql:` alih-alih `pgsql:`).
- **Versi benar:** Aktifkan `extension=pdo_pgsql` di `php.ini` dan gunakan awalan `pgsql:` pada DSN.

### 2. Tidak Menangkap `PDOException` di Sekitar `new PDO(...)`
- **Gejala:** Saat database mati, PHP menampilkan *Fatal error: Uncaught PDOException* beserta stack trace yang kadang memunculkan argumen `new PDO(...)` (berisiko membocorkan kredensial!).
- **Versi benar:** Selalu bungkus koneksi dan eksekusi query dengan `try/catch (PDOException $e)`.

### 3. Memakai `query()` untuk SQL yang Mengandung Input Pengguna
- **Kode salah:** `$pdo->query("SELECT * FROM paket WHERE no_resi = '" . $_GET['resi'] . "'");`
- **Gejala:** Aplikasi langsung rentan **SQL Injection**!
- **Versi benar:** Gunakan `$pdo->prepare()` + `execute()` untuk semua query yang menerima data dinamis (dibahas tuntas di Materi 46).

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:**
  - Selalu pakai `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` saat mencetak data dari database ke HTML agar terhindar dari **XSS** (jika ada data berisiko di kolom `penerima`).
  - Simpan kredensial di luar kode tampilan (dan jangan pernah commit password asli ke Git).
- **Keterkaitan:**
  - Di **Materi 46**, kita akan mengganti `query()` menjadi **Prepared Statements** untuk menangani input pencarian, login, `INSERT ... RETURNING id`, dan `IN (...)` secara aman.
  - Di **Materi 47 (Praktik)**, fungsi `buatKoneksiPdo()` ini akan kita bungkus rapi menjadi kelas OOP di `src/Database.php`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi **Daftar Kontak Darurat** di database `kontak_db`.

```sql
CREATE TABLE kontak (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(25) NOT NULL,
    kategori VARCHAR(40) NOT NULL
);
INSERT INTO kontak (nama, no_telepon, kategori) VALUES
('Polisi', '110', 'Keamanan'),
('Ambulans', '118', 'Medis'),
('Pemadam Kebakaran', '113', 'Darurat');
```

### Level 1 (Mudah)
Buat skrip PHP CLI `fase4/45_latihan_cli.php` yang terhubung ke `kontak_db` lewat PDO dan mencetak semua nama dan nomor telepon kontak ke terminal menggunakan `fetchAll()`.

### Level 2 (Sedang)
Tambahkan query kedua di skrip yang sama untuk menghitung **jumlah total kontak** menggunakan `SELECT COUNT(*) AS total FROM kontak` dan `fetch()`, lalu cetak: `Total kontak terdaftar: 3`.

### Level 3 (Menantang)
Ubah menjadi halaman web sederhana `fase4/45_latihan_web.php` yang menampilkan kontak dalam daftar `<ul><li>...</li></ul>` dengan `htmlspecialchars()`, lengkap dengan penanganan `try/catch (PDOException $e)` yang ramah jika password salah.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: Pakai `$pdo->query('SELECT nama, no_telepon FROM kontak ORDER BY id ASC')->fetchAll()`.
- Level 2: `$row = $pdo->query('SELECT COUNT(*) AS total FROM kontak')->fetch(); echo $row['total'];`

</details>

---

## 10. Cek Pemahaman

1. Apa kepanjangan **PDO** dan ekstensi PHP apa yang wajib aktif untuk PostgreSQL?
2. Mengapa opsi `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` sangat penting dipasang?
3. Apa perbedaan hasil `fetch()` dengan `fetchAll()`, dan apa fungsi `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`?
4. Mengapa kita tidak boleh membiarkan pesan mentah `PDOException` tampil di layar browser pengguna?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan `$pdo->query()` boleh dipakai, dan kapan kita dilarang memakainya?

---

## 11. Ringkasan Cepat

1. **PDO** adalah antarmuka standar PHP untuk berkomunikasi dengan berbagai database termasuk PostgreSQL (`pdo_pgsql`).
2. Format DSN PostgreSQL: `pgsql:host=127.0.0.1;port=5432;dbname=nama_db`.
3. Pasang 3 opsi wajib: `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, dan `EMULATE_PREPARES => false`.
4. Simpan kredensial koneksi di file konfigurasi/env terpisah, bukan di kode tampilan.
5. Gunakan `query()` hanya untuk SQL statis tanpa input user; ambil data dengan `fetch()` (1 baris) atau `fetchAll()` (banyak baris).
6. Selalu bungkus dengan `try/catch (PDOException $e)` dan catat error detail ke `error_log()`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
// Level 1 & 2 (fase4/45_latihan_cli.php)
declare(strict_types=1);

try {
    $pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=kontak_db', 'postgres', 'postgres', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $semuaKontak = $pdo->query('SELECT nama, no_telepon, kategori FROM kontak ORDER BY id ASC')->fetchAll();
    foreach ($semuaKontak as $k) {
        echo "{$k['nama']} ({$k['kategori']}): {$k['no_telepon']}\n";
    }

    $ringkasan = $pdo->query('SELECT COUNT(*) AS total FROM kontak')->fetch();
    echo "Total kontak terdaftar: {$ringkasan['total']}\n";
} catch (PDOException $e) {
    fwrite(STDERR, "Koneksi gagal: " . $e->getMessage() . "\n");
    exit(1);
}
```

</details>

---

**Materi berikutnya:** [46. Prepared Statements](46-prepared-statements.md)  
Kenapa urutannya begitu? Di Materi 45 kita baru mengambil data tanpa input pengguna. Begitu ada form login atau kotak pencarian, memakai `query()` biasa bisa membuat seluruh database dibobol lewat **SQL Injection**! Di Materi 46 kita peragakan serangannya dulu lalu menutup celahnya selamanya dengan **Prepared Statements**.

Ketik **"lanjut"** jika kamu siap masuk ke Materi 46!
