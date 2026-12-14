# 46. Prepared Statements

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PHP 8.6 & PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [php.net/manual/en/pdo.prepared-statements.php](https://www.php.net/manual/en/pdo.prepared-statements.php)  
> **Prasyarat dari Materi 45:** Kamu sudah bisa membuat koneksi `PDO` ke PostgreSQL dengan opsi `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, dan `EMULATE_PREPARES => false`.

---

## 1. Gambaran Besar

Begitu aplikasi web menerima input dari pengguna—seperti kotak pencarian produk atau form login—kita **tidak boleh lagi** memakai `$pdo->query()` dengan menggabungkan string SQL. Jika kamu menyambungkan `$_POST['email']` langsung ke string SQL, penyerang bisa mengetikkan karakter kutip tunggal seperti `' OR '1'='1` untuk membajak logika query dan masuk tanpa password! **Prepared Statements** adalah teknik memisahkan *kerangka perintah SQL* dari *data input pengguna* sehingga input seberbahaya apa pun selalu diperlakukan murni sebagai teks biasa, bukan perintah SQL.

---

## 2. Analogi Dunia Nyata

Bayangkan **formulir resmi di loket bank**:
- **Tanpa Prepared Statement (Penggabungan String):** Kamu memberi kertas kosong ke nasabah dan membiarkannya menulis sendiri kalimat perintah untuk petugas. Nasabah nakal bisa menulis: *"Ambil uang dari akun Budi ATAU ambil dari semua akun yang ada!"*—petugas pun tertipu dan mengeksekusi perintah tambahannya!
- **Dengan Prepared Statement:** Petugas sudah mencetak **template formulir baku** lebih dulu (`SELECT ... WHERE email = :email`), lalu nasabah hanya boleh mengisi **kotak isian**nya saja. Jika nasabah menulis `' OR '1'='1` di kotak email, petugas hanya mencari nasabah yang alamat emailnya benar-benar huruf `'` `O` `R` `'` `1`..., bukan mengubah aturan formulir!

| Bagian Analogi (Loket Bank) | Bagian Teknis Aslinya |
| :--- | :--- |
| Nasabah menulis perintah bebas | String concatenation: `"WHERE email = '$email'"` (**RENTAN!**) |
| Template formulir baku dicetak dulu | `$stmt = $pdo->prepare('SELECT ... WHERE email = :email')` |
| Kotak isian yang diisi data | **Placeholder** (`:email` atau `?`) |
| Mengisi kotak lalu memproses | `$stmt->execute(['email' => $email])` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Kebiasaan Lama (Berbahaya / Manual) | Cara Aman di PDO PostgreSQL | Status & Catatan |
| :--- | :--- | :--- |
| `$pdo->query("... '$input'")` | `$stmt = $pdo->prepare("... :input"); $stmt->execute(['input' => $input]);` | **WAJIB!** Kebal SQL Injection |
| `lastInsertId()` di DB lain | `INSERT ... RETURNING id` + `$stmt->fetchColumn()` | **LEBIH ANDAL DI POSTGRESQL** |
| Mengirim nama kolom ke `ORDER BY $sort` | **Whitelist** dengan `in_array()` atau `match` | **PENTING:** Placeholder tidak bisa untuk nama kolom/tabel! |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Perjalanan Sebuah Request (Pencarian / Login)

1. **Alur Sukses:** Browser mengirim `POST /login.php` (`email` & `password`) → PHP memanggil `$pdo->prepare('SELECT ... WHERE email = :email')` → PostgreSQL mengompilasi struktur SQL *sebelum* melihat data → `$stmt->execute(['email' => $email])` mengirim data terpisah → PostgreSQL mencari secara aman → PHP memverifikasi hasil dan merender halaman.
2. **Alur Serangan pada Kode Rentan:** Penyerang mengisi email `' OR '1'='1` → Kode rentan membentuk query `SELECT * FROM akun WHERE email = '' OR '1'='1' AND ...` → PostgreSQL menganggap kondisi selalu `true` → Penyerang berhasil masuk sebagai user pertama!

### B. Placeholder Posisi (`?`) vs Bernama (`:nama`)

Ada dua gaya menulis placeholder di PDO:

```php
// 1. Placeholder posisi (?) - cocok untuk query pendek atau daftar IN (...)
$stmt = $pdo->prepare('SELECT id, nama, harga FROM produk WHERE kategori = ? AND harga <= ?');
$stmt->execute(['Elektronik', 500000]);
$hasil = $stmt->fetchAll();

// 2. Placeholder bernama (:nama) - lebih mudah dibaca pada query panjang
$stmt = $pdo->prepare('SELECT id, nama, harga FROM produk WHERE kategori = :kat AND harga <= :maks');
$stmt->execute([
    'kat'  => 'Elektronik',
    'maks' => 500000,
]);
$hasil = $stmt->fetchAll();
```

### C. `bindValue()` dengan Tipe Eksplisit (Misal `LIMIT` / `OFFSET` / `BOOLEAN`)

Secara default, `execute([...])` mengirim parameter sebagai string. Untuk `LIMIT`, `OFFSET`, atau `INTEGER`/`BOOLEAN` ketat saat `EMULATE_PREPARES => false`, gunakan `bindValue()` dengan tipe `PDO::PARAM_INT` atau `PDO::PARAM_BOOL`:

```php
$stmt = $pdo->prepare('SELECT id, nama FROM produk ORDER BY id DESC LIMIT :limit OFFSET :offset');
$stmt->bindValue(':limit', 10, PDO::PARAM_INT);
$stmt->bindValue(':offset', 0, PDO::PARAM_INT);
$stmt->execute();
$produk = $stmt->fetchAll();
```

### D. `LIKE` / `ILIKE` dengan Parameter

**Jangan** menaruh tanda `%` di dalam string SQL (`WHERE nama ILIKE '%:cari%'` — itu error!). Taruh `%` di nilai PHP-nya:

```php
$kataKunci = trim($_GET['q'] ?? '');
$stmt = $pdo->prepare('SELECT id, nama, harga FROM produk WHERE nama ILIKE :cari');
$stmt->execute(['cari' => '%' . $kataKunci . '%']);
```

### E. `IN (...)` dengan Banyak Nilai Dinamis

Placeholder tunggal tidak bisa menampung array. Solusinya, buat tanda `?` sebanyak jumlah elemen array:

```php
$daftarId = [1, 3, 5]; // misalnya dari checkbox
if ($daftarId !== []) {
    $placeholders = implode(',', array_fill(0, count($daftarId), '?'));
    $stmt = $pdo->prepare("SELECT id, nama FROM produk WHERE id IN ($placeholders)");
    $stmt->execute(array_values($daftarId));
    $produkTerpilih = $stmt->fetchAll();
}
```
Penjelasan: `array_fill(0, 3, '?')` menghasilkan `['?', '?', '?']`, lalu `implode(',', ...)` menghasilkan `'?,?,?'`. Aman dari SQL injection karena `$placeholders` hanya berisi tanda tanya!

### F. Mendapatkan ID Baru di PostgreSQL (`RETURNING id` vs `lastInsertId()`)

Di PostgreSQL, cara paling bersih dan bebas masalah adalah memakai **`RETURNING id`**:

```php
$stmt = $pdo->prepare('INSERT INTO produk (nama, harga) VALUES (:nama, :harga) RETURNING id');
$stmt->execute(['nama' => 'Mouse Wireless', 'harga' => 150000]);
$idBaru = (int) $stmt->fetchColumn();
```
*(Alternatif: `$pdo->lastInsertId()` di PostgreSQL kadang membutuhkan nama sequence seperti `'produk_id_seq'`. Memakai `RETURNING id` + `fetchColumn()` jauh lebih eksplisit dan tahan banting!)*

### G. Kenapa Nama Kolom & Tabel TIDAK Bisa Jadi Parameter (`Whitelist`)

Placeholder hanya untuk **nilai data**, bukan nama tabel, nama kolom, atau `ASC`/`DESC`. Jika kamu butuh fitur *sort* dinamis dari URL (`?sort=harga&dir=asc`), gunakan **whitelist**:

```php
$kolomDiizinkan = ['nama', 'harga', 'dibuat_pada'];
$sort = in_array($_GET['sort'] ?? '', $kolomDiizinkan, true) ? $_GET['sort'] : 'id';

$arahDiizinkan = ['ASC', 'DESC'];
$dirInput = strtoupper($_GET['dir'] ?? 'DESC');
$dir = in_array($dirInput, $arahDiizinkan, true) ? $dirInput : 'DESC';

$sql = "SELECT id, nama, harga FROM produk ORDER BY {$sort} {$dir}";
$produk = $pdo->query($sql)->fetchAll();
```

---

## 5. Studi Kasus Utama: Demo SQL Injection & Perbaikannya

Kita akan menyiapkan tabel `akun` dan `produk` di database `toko_aman_db`, **memperagakan serangan SQL Injection `' OR '1'='1` terlebih dahulu** pada kode yang rentan, lalu memperbaikinya dengan Prepared Statements.

### Langkah 1: Setup Database (`fase4/46_setup.sql`)

```sql
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS akun;

CREATE TABLE akun (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    kata_sandi VARCHAR(100) NOT NULL, -- Catatan: di Fase 5 wajib pakai password_hash!
    peran VARCHAR(20) NOT NULL DEFAULT 'user'
);

CREATE TABLE produk (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(120) NOT NULL,
    harga INTEGER NOT NULL
);

INSERT INTO akun (email, kata_sandi, peran) VALUES
('admin@toko.id', 'rahasia-super-ketat', 'admin'),
('budi@toko.id', 'budi123', 'user');

INSERT INTO produk (nama, harga) VALUES
('Keyboard Mekanikal', 450000),
('Monitor 24 Inch', 1850000),
('Kabel HDMI', 65000);
```
Jalankan:
```powershell
psql -U postgres -c "CREATE DATABASE toko_aman_db;"
psql -U postgres -d toko_aman_db -f fase4/46_setup.sql
```

### Langkah 2: Peragaan Serangan — KODE RENTAN (`fase4/46_rentan.php`)

> [!WARNING]
> Kode di bawah ini **sengaja dibuat rentan** hanya untuk membuktikan bahaya SQL Injection di lingkungan belajarmu. Jangan pernah dipakai di proyek nyata!

```php
<?php
// File: fase4/46_rentan.php (HANYA UNTUK DEMO BAHAYA SQL INJECTION)
declare(strict_types=1);

$pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=toko_aman_db', 'postgres', 'postgres', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Simulasi input penyerang dari form login!
$inputEmail = "' OR '1'='1";
$inputSandi = "asal-asalan";

// BAHAYA: penggabungan string langsung!
$sql = "SELECT id, email, peran FROM akun WHERE email = '$inputEmail' AND kata_sandi = '$inputSandi'";
echo "Query yang terbentuk:\n$sql\n\n";

$user = $pdo->query($sql)->fetch();
var_dump($user);
```

Jalankan:
```powershell
php fase4/46_rentan.php
```

**Tebak dulu:**
Walaupun `$inputSandi` diisi `"asal-asalan"`, apakah `$user` berhasil login?

**Jawaban:**
**YA, BERHASIL LOGIN SEBAGAI ADMIN!** Karena `email = '' OR '1'='1' AND kata_sandi = 'asal-asalan'` dievaluasi sebagai `false OR true` (operator `AND` diikat lebih kuat ke kanan, dan `'1'='1'` selalu `true`), maka baris pertama (`admin@toko.id`) langsung keluar!

### Langkah 3: Perbaikan dengan Prepared Statements (`fase4/46_aman.php`)

```php
<?php
// File: fase4/46_aman.php
declare(strict_types=1);

$pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=toko_aman_db', 'postgres', 'postgres', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

// 1. Login aman terhadap input jahat yang sama!
$inputEmail = "' OR '1'='1";
$inputSandi = "asal-asalan";

$stmtLogin = $pdo->prepare('SELECT id, email, peran FROM akun WHERE email = :email AND kata_sandi = :sandi');
$stmtLogin->execute([
    'email' => $inputEmail,
    'sandi' => $inputSandi,
]);
$user = $stmtLogin->fetch();
echo "Hasil login dengan input jahat:\n";
var_dump($user); // bool(false) -> AMAN!

// 2. Pencarian produk aman dengan ILIKE
$cari = 'key';
$stmtCari = $pdo->prepare('SELECT id, nama, harga FROM produk WHERE nama ILIKE :cari ORDER BY id ASC');
$stmtCari->execute(['cari' => '%' . $cari . '%']);
echo "\nHasil pencarian 'key':\n";
print_r($stmtCari->fetchAll());

// 3. Insert produk baru + ambil ID via RETURNING
$stmtInsert = $pdo->prepare('INSERT INTO produk (nama, harga) VALUES (:nama, :harga) RETURNING id');
$stmtInsert->execute(['nama' => 'Webcam HD', 'harga' => 320000]);
$idBaru = (int) $stmtInsert->fetchColumn();
echo "\nProduk baru tersimpan dengan ID: {$idBaru}\n";
```

Jalankan:
```powershell
php fase4/46_aman.php
```

---

## 6. Cek di Terminal / Database

1. Jalankan `php fase4/46_rentan.php` dan amati bahwa `admin@toko.id` berhasil ditembus.
2. Jalankan `php fase4/46_aman.php` dan pastikan `var_dump($user)` mencetak `bool(false)` (serangan gagal total!), pencarian `'key'` menampilkan `Keyboard Mekanikal`, dan `Webcam HD` mendapat `ID: 4`.
3. Cek di `psql -U postgres -d toko_aman_db` dengan `SELECT * FROM produk;` untuk melihat `Webcam HD` benar-benar masuk.

---

## 7. Kesalahan Umum

### 1. Menaruh Tanda Kutip di Sekitar Placeholder
- **Kode salah:** `$pdo->prepare("SELECT * FROM akun WHERE email = ':email'");`
- **Gejala:** Parameter `:email` dianggap teks literal `':email'`, sehingga `execute(['email' => ...])` error *Invalid parameter number*.
- **Versi benar:** Jangan pernah membungkus placeholder dengan kutip: `WHERE email = :email`.

### 2. Menaruh `%` di Dalam SQL pada `LIKE`/`ILIKE`
- **Kode salah:** `$pdo->prepare("SELECT * FROM produk WHERE nama ILIKE '%:cari%'");`
- **Versi benar:** Tulis `WHERE nama ILIKE :cari`, lalu gabungkan `%` di PHP: `['cari' => '%' . $cari . '%']`.

### 3. Mencoba Memakai Placeholder untuk Nama Kolom di `ORDER BY`
- **Kode salah:** `$stmt = $pdo->prepare('SELECT * FROM produk ORDER BY :kolom'); $stmt->execute(['kolom' => 'harga']);`
- **Gejala:** Query berjalan, tapi urutan datanya **tidak berubah** (karena PostgreSQL mengurutkan berdasarkan string konstan `'harga'`, bukan kolom `harga`!).
- **Versi benar:** Gunakan **whitelist** (`in_array` / `match`) untuk memvalidasi nama kolom sebelum memasukkannya ke SQL.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Prepared Statements (`prepare()` + `execute()` dengan `EMULATE_PREPARES => false`) adalah **pertahanan standar emas melawan SQL Injection**. Catatan tambahan: di Studi Kasus di atas kita masih membandingkan `$kata_sandi` polos hanya demi demo SQLi; di **Fase 5 (Materi 52–53)**, password **wajib** di-hash dengan `password_hash()` dan diverifikasi dengan `password_verify()`!
- **Keterkaitan:**
  - Di **Materi 47 (Praktik)**, setiap query CRUD, pencarian, filter kategori, sort (whitelist), dan pagination akan memakai Prepared Statements.
  - Di **Fase 6–8 (Laravel)**, Eloquent ORM dan Query Builder otomatis memakai PDO Prepared Statements di balik layar—tetapi kamu tetap harus waspada saat menulis *raw query* atau `orderBy()` dari input pengguna (tetap wajib whitelist!).

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Pencarian & Manajemen Buku** (`buku` di `perpustakaan_db` atau tabel `produk` di `toko_aman_db`). Gunakan tabel `produk` di `toko_aman_db`.

### Level 1 (Mudah)
Buat skrip PHP `fase4/46_latihan1.php` yang mencari produk berdasarkan batas harga maksimal (`harga <= :maks`) menggunakan **named placeholder** (`:maks`), lalu cetak hasilnya.

### Level 2 (Sedang)
Buat skrip PHP `fase4/46_latihan2.php` yang menerima array ID produk `$ids = [1, 3]` dan mengambil seluruh produk yang ID-nya ada di dalam array tersebut menggunakan `IN (?, ?)` secara dinamis (aman meski panjang array berubah).

### Level 3 (Menantang)
Buat fungsi `cariProduk(PDO $pdo, string $keyword, string $sortKolom, int $limit, int $offset): array` yang:
1. Mencari `nama ILIKE :cari`.
2. Mengurutkan berdasarkan `$sortKolom` yang **di-whitelist** hanya boleh `'id'`, `'nama'`, atau `'harga'` (jika selain itu, fallback ke `'id'`).
3. Mengikat `:limit` dan `:offset` memakai `bindValue(..., PDO::PARAM_INT)`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `$stmt = $pdo->prepare('SELECT id, nama, harga FROM produk WHERE harga <= :maks');`
- Level 2: Pakai `implode(',', array_fill(0, count($ids), '?'))`.
- Level 3: Jika memakai `bindValue`, ikat juga `:cari` dengan `$stmt->bindValue(':cari', '%' . $keyword . '%', PDO::PARAM_STR);` lalu panggil `$stmt->execute()` tanpa argumen.

</details>

---

## 10. Cek Pemahaman

1. Mengapa penggabungan string `"SELECT * FROM akun WHERE email = '$email'"` berbahaya, dan bagaimana Prepared Statement menghentikannya?
2. Mengapa kita tidak boleh membungkus `:email` dengan tanda kutip tunggal di dalam string SQL `prepare()`?
3. Bagaimana cara aman mengimplementasikan `WHERE nama ILIKE ...` dengan Prepared Statement?
4. Mengapa kita menggunakan `RETURNING id` + `fetchColumn()` di PostgreSQL saat `INSERT`?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa nama kolom untuk `ORDER BY` tidak bisa dikirim lewat placeholder `:kolom`, dan bagaimana solusi amannya?

---

## 11. Ringkasan Cepat

1. **Jangan pernah** menggabungkan input pengguna langsung ke dalam string SQL (rawan **SQL Injection**).
2. Gunakan `$stmt = $pdo->prepare($sql)` lalu `$stmt->execute($params)`.
3. Gunakan placeholder posisi (`?`) atau bernama (`:nama`) tanpa tanda kutip.
4. Gunakan `bindValue(..., PDO::PARAM_INT)` untuk `LIMIT` dan `OFFSET`.
5. Untuk `ILIKE`, taruh `%` di nilai PHP (`'%' . $q . '%'`), bukan di string SQL.
6. Untuk `IN (...)`, buat placeholder `?` dinamis sebanyak elemen array.
7. Untuk `INSERT`, pakai `RETURNING id` + `fetchColumn()`; untuk nama kolom `ORDER BY`, wajib pakai **whitelist**.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
// Level 3 (sekaligus mencakup pola Level 1 & 2)
declare(strict_types=1);

function cariProduk(PDO $pdo, string $keyword, string $sortKolom, int $limit, int $offset): array
{
    $kolomSah = ['id', 'nama', 'harga'];
    $sort = in_array($sortKolom, $kolomSah, true) ? $sortKolom : 'id';

    $sql = "SELECT id, nama, harga FROM produk WHERE nama ILIKE :cari ORDER BY {$sort} ASC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':cari', '%' . trim($keyword) . '%', PDO::PARAM_STR);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}
```

</details>

---

**Materi berikutnya:** [47. PRAKTIK: Aplikasi CRUD Produk dengan PHP dan PostgreSQL](47-praktik-aplikasi-crud-produk-dengan-php-dan-postgresql.md)  
Kenapa urutannya begitu? Semua fondasi Fase 4 (DDL, SELECT, WHERE/ORDER BY, DML, FK/Relasi, JOIN, Index, PDO, dan Prepared Statements) plus OOP dari Fase 3 kini siap dirakit menjadi **satu aplikasi web CRUD produk utuh**!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 47!
