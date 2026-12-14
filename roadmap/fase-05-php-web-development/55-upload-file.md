# 55. Upload File

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Hampir setiap aplikasi web membutuhkan fitur unggah file: foto profil, bukti transfer, atau dokumen PDF pendukung. Namun, menerima file dari internet adalah salah satu pintu masuk serangan paling berbahaya. Jika kamu asal menyimpan file dengan nama aslinya di dalam folder `public/`, peretas bisa mengunggah file `shell.php` yang disamarkan sebagai gambar, lalu membukanya lewat browser untuk mengambil alih seluruh server!

Materi ini mengajarkan cara menerima unggahan lewat `$_FILES`, memeriksa tipe file **sebenarnya** menggunakan `finfo_file()`, mengganti nama file secara acak dengan `random_bytes()`, menyimpannya **di luar folder publik**, dan menyajikannya kembali dengan aman.

---

## 2. Analogi Dunia Nyata

Bayangkan **loket penerimaan paket di gedung kementerian**.

Pengirim bisa saja menempelkan stiker bertuliskan *"Isi: Foto KTP"* di luar kardus (`$_FILES['file']['type']` dan ekstensi `.jpg`). Petugas keamanan yang baik tidak pernah percaya stiker luar! Ia memindai isi paket dengan mesin X-ray (`finfo_file()`), menempelkan kode nomor acak baru (`random_bytes()`), lalu menyimpan paket itu di **gudang tertutup di belakang** (di luar folder publik), bukan di lobi depan yang bisa diakses siapa saja.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Truk pengangkut paket khusus barang | Form `<form enctype="multipart/form-data">` |
| Formulir serah terima paket | Superglobal `$_FILES` |
| Stiker luar kardus dari pengirim (bisa dipalsukan) | `$_FILES['file']['name']` dan `$_FILES['file']['type']` |
| Mesin pemindai X-ray isi asli paket | `finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmpPath)` |
| Memberi nomor resi acak baru | `bin2hex(random_bytes(16)) . '.' . $ext` |
| Gudang tertutup yang tidak boleh dimasuki tamu | Folder penyimpanan **di luar `public/`** (mis. `storage/uploads/`) |
| Petugas mengambilkan paket dari gudang saat diminta | Endpoint `download.php` memakai `readfile()` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / Browser | Di PHP Native (Fase 5) | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| `new FormData()` + `input type="file"` | `<form method="POST" enctype="multipart/form-data">` | **SAMA**: Tanpa `enctype="multipart/form-data"`, `$_FILES` akan kosong! |
| `file.type` & `file.size` di JS | `$_FILES['foto']['error']`, `['size']`, `['tmp_name']` | **MENJEBAK**: `$_FILES['foto']['type']` berasal dari browser (bisa dipalsukan!). Wajib cek ulang di PHP pakai `finfo_file()`. |
| File di-serve langsung dari folder `/uploads` | Simpan di luar `public/` + sajikan lewat `readfile()` | **BERBEDA**: Menyimpan di luar `public/` mencegah file eksekusi PHP dijalankan langsung oleh web server. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Perjalanan Sebuah Request Upload File

```text
[Browser]
   │  POST /upload.php
   │  Content-Type: multipart/form-data
   ▼
[PHP Engine]
   │  1. Menyimpan file sementara di folder tmp sistem ($_FILES['foto']['tmp_name'])
   │  2. Cek $_FILES['foto']['error'] === UPLOAD_ERR_OK
   │  3. Cek ukuran ($_FILES['foto']['size'] <= 2_000_000)
   │  4. Cek MIME asli dari isi byte file dengan finfo_file()
   │
   ├──► [Kasus Gagal: Bukan gambar / Terlalu besar / Error upload]
   │       Hentikan, tampilkan pesan error, file tmp otomatis dibersihkan PHP.
   │
   └──► [Kasus Sukses]
           Buat nama acak: bin2hex(random_bytes(16)) . '.jpg'
           Pindahkan dengan move_uploaded_file($tmp, $storageDir . '/' . $newName)
           Simpan nama file baru ke PostgreSQL & hapus file lama (unlink) jika ada.
```

### 4.2 Memeriksa Error Upload & Ukuran

Jangan langsung mengakses `$_FILES['foto']['tmp_name']` sebelum mengecek `error`:

```php
<?php

declare(strict_types=1);

$file = $_FILES['foto'] ?? null;

if ($file === null || $file['error'] !== UPLOAD_ERR_OK) {
    // UPLOAD_ERR_NO_FILE (4) = user tidak memilih file
    // UPLOAD_ERR_INI_SIZE (1) = melebihi upload_max_filesize di php.ini
    throw new RuntimeException('Gagal mengunggah file (kode error: ' . ($file['error'] ?? -1) . ').');
}

$maxBytes = 2 * 1024 * 1024; // 2 MB
if ($file['size'] > $maxBytes) {
    throw new RuntimeException('Ukuran file maksimal 2 MB.');
}
```

### 4.3 Validasi Tipe File Sebenarnya (`finfo_file`), Bukan MIME Client

Penyerang bisa mengubah nama `exploit.php` menjadi `foto.jpg` atau mengubah header `Content-Type` di request menjadi `image/jpeg`. Untuk memeriksa isi byte file yang sebenarnya, gunakan **Fileinfo (`finfo`)**:

```php
<?php

declare(strict_types=1);

$finfo = new finfo(FILEINFO_MIME_TYPE);
$realMime = $finfo->file($file['tmp_name']);

// Whitelist MIME -> Ekstensi yang aman (kita yang menentukan ekstensinya!)
$allowedMimes = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
    'application/pdf' => 'pdf',
];

if (!isset($allowedMimes[$realMime])) {
    throw new RuntimeException('Tipe file tidak diizinkan.');
}

$extension = $allowedMimes[$realMime];
$safeName = bin2hex(random_bytes(16)) . '.' . $extension;
```

Penjelasan:
- `new finfo(FILEINFO_MIME_TYPE)` membaca *magic bytes* di awal file. File PHP yang diawali `<?php` akan terdeteksi sebagai `text/x-php` atau `text/plain`, bukan `image/jpeg`, meskipun ekstensinya `.jpg`!
- Ekstensi file akhir **tidak diambil dari nama asli user**, melainkan dari peta `$allowedMimes[$realMime]`.
- Nama file diacak dengan `bin2hex(random_bytes(16))` sehingga tidak ada bentrok nama, tidak ada spasi/karakter aneh, dan tidak bisa ditebak.

### 4.4 Simpan di Luar Folder Publik & Sajikan dengan Aman

Struktur folder yang aman:
```text
proyek-upload/
├── public/              <-- Document root (php -S localhost:8000 -t public)
│   ├── index.php
│   └── file.php         <-- Pengantar file yang terkontrol
└── storage/
    └── uploads/         <-- DI LUAR public/, tidak bisa diakses langsung lewat URL!
```

Untuk menampilkan gambar/dokumen dari `storage/uploads/` lewat `public/file.php`:
- Gunakan `basename()` agar tidak ada serangan *Path Traversal* (`../../config.php`).
- Set `Content-Type` sesuai file dan `X-Content-Type-Options: nosniff`.
- Untuk dokumen PDF atau lampiran, bisa tambahkan `Content-Disposition: inline` atau `attachment`.

---

## 5. Studi Kasus Utama: Foto Profil & Dokumen Pendukung

Sebuah aplikasi portal pelamar kerja (PostgreSQL) memungkinkan kandidat mengunggah **foto profil** (JPG/PNG/WebP maks 2 MB) dan **dokumen CV** (PDF maks 5 MB), mengganti file lama (menghapus file fisik lama agar disk tidak penuh), serta menampilkannya lewat endpoint terkontrol.

Siapkan tabel PostgreSQL:
```sql
CREATE TABLE applicant_profiles (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    photo_filename VARCHAR(100),
    cv_filename VARCHAR(100)
);

INSERT INTO applicant_profiles (full_name) VALUES ('Rina Wijaya');
```

Buat struktur folder:
- `fase5/55-upload/storage/uploads/` (pastikan folder ini ada / dibuat otomatis)
- `fase5/55-upload/public/index.php`
- `fase5/55-upload/public/view-file.php`

### File 1: `fase5/55-upload/public/index.php`

```php
<?php

declare(strict_types=1);

$pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=belajar_web', 'postgres', 'postgres', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

$storageDir = dirname(__DIR__) . '/storage/uploads';
if (!is_dir($storageDir)) {
    mkdir($storageDir, 0755, true);
}

/**
 * Validasi dan simpan satu file upload secara aman.
 * @param array<string, string> $allowedMimes
 */
function handleUpload(array $file, array $allowedMimes, int $maxBytes, string $storageDir): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Terjadi kesalahan saat mengunggah file.');
    }
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('Ukuran file melebihi batas maksimal.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if ($mime === false || !isset($allowedMimes[$mime])) {
        throw new RuntimeException('Format file tidak valid atau tidak diizinkan.');
    }

    $newName = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
    $destination = $storageDir . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Gagal menyimpan file ke server.');
    }

    return $newName;
}

$applicantId = 1; // Contoh profil pelamar #1
$stmt = $pdo->prepare('SELECT * FROM applicant_profiles WHERE id = :id');
$stmt->execute(['id' => $applicantId]);
$profile = $stmt->fetch();

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPhoto = $profile['photo_filename'];
    $newCv = $profile['cv_filename'];

    try {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $newPhoto = handleUpload(
                $_FILES['photo'],
                ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
                2 * 1024 * 1024,
                $storageDir
            );
            // Hapus foto lama jika ada
            if (!empty($profile['photo_filename'])) {
                $oldPath = $storageDir . DIRECTORY_SEPARATOR . basename($profile['photo_filename']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
        }

        if (isset($_FILES['cv']) && $_FILES['cv']['error'] !== UPLOAD_ERR_NO_FILE) {
            $newCv = handleUpload(
                $_FILES['cv'],
                ['application/pdf' => 'pdf'],
                5 * 1024 * 1024,
                $storageDir
            );
            if (!empty($profile['cv_filename'])) {
                $oldCv = $storageDir . DIRECTORY_SEPARATOR . basename($profile['cv_filename']);
                if (is_file($oldCv)) {
                    unlink($oldCv);
                }
            }
        }

        $upd = $pdo->prepare(
            'UPDATE applicant_profiles SET photo_filename = :photo, cv_filename = :cv WHERE id = :id'
        );
        $upd->execute(['photo' => $newPhoto, 'cv' => $newCv, 'id' => $applicantId]);

        header('Location: /index.php?ok=1');
        exit;
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Upload Profil & CV</title></head>
<body>
    <h1>Profil: <?= htmlspecialchars($profile['full_name'], ENT_QUOTES, 'UTF-8') ?></h1>

    <?php if (isset($_GET['ok'])): ?>
        <p style="color: green;">Berkas berhasil diperbarui!</p>
    <?php endif; ?>
    <?php foreach ($errors as $err): ?>
        <p style="color: red;"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>

    <?php if (!empty($profile['photo_filename'])): ?>
        <p><img src="/view-file.php?file=<?= urlencode($profile['photo_filename']) ?>" alt="Foto Profil" width="140"></p>
    <?php endif; ?>
    <?php if (!empty($profile['cv_filename'])): ?>
        <p><a href="/view-file.php?file=<?= urlencode($profile['cv_filename']) ?>" target="_blank">Lihat Dokumen CV (PDF)</a></p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div>
            <label>Foto Profil (JPG/PNG/WebP, maks 2MB):</label><br>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        </div><br>
        <div>
            <label>Dokumen CV (PDF, maks 5MB):</label><br>
            <input type="file" name="cv" accept="application/pdf">
        </div><br>
        <button type="submit">Unggah Berkas</button>
    </form>
</body>
</html>
```

### File 2: `fase5/55-upload/public/view-file.php`

```php
<?php

declare(strict_types=1);

$requested = (string) ($_GET['file'] ?? '');
// basename() membuang "../" untuk mencegah Path Traversal
$safeName = basename($requested);

if ($safeName === '' || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|pdf)$/', $safeName)) {
    http_response_code(400);
    exit('Nama file tidak valid.');
}

$fullPath = dirname(__DIR__) . '/storage/uploads/' . $safeName;
if (!is_file($fullPath)) {
    http_response_code(404);
    exit('File tidak ditemukan.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($fullPath) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . $safeName . '"');

readfile($fullPath);
exit;
```

Jalankan server (perhatikan `-t ...public` menjadikan folder `public/` sebagai root web):
```powershell
php -S localhost:8000 -t fase5/55-upload/public
```

> **Tebak dulu:**
> 1. Apa yang terjadi jika seseorang membuat file `hack.php` berisi `<?php phpinfo(); ?>`, me-rename-nya menjadi `hack.jpg`, lalu mencoba mengunggahnya?
> 2. Bisakah seseorang mengakses `http://localhost:8000/storage/uploads/namafile.jpg` secara langsung?
>
> **Jawaban:**
> 1. `finfo_file()` membaca isi byte `<?php ...` dan mendeteksinya sebagai `text/x-php`, bukan `image/jpeg`, sehingga langsung ditolak dengan pesan `"Format file tidak valid atau tidak diizinkan."`.
> 2. Tidak bisa! Karena document root server adalah `public/`, folder `storage/` di luarnya tidak bisa diakses langsung lewat URL; hanya bisa lewat `view-file.php` yang sudah divalidasi.

---

## 6. Cek di Browser / Terminal / Database

1. Unggah satu foto JPG dan satu file PDF melalui `http://localhost:8000/index.php`.
2. Periksa folder `fase5/55-upload/storage/uploads/`: pastikan nama file berubah menjadi string hex acak sepanjang 32 karakter (misalnya `9f2a...jpg`), bukan nama asli dari komputer.
3. Unggah foto kedua: pastikan foto pertama di `storage/uploads/` otomatis terhapus (`unlink`).
4. Cek PostgreSQL:
   ```sql
   SELECT id, full_name, photo_filename, cv_filename FROM applicant_profiles;
   ```

---

## 7. Kesalahan Umum

### 1. Lupa Menulis `enctype="multipart/form-data"` di Tag `<form>`
- **Gejala:** Saat form dikirim, array `$_FILES` selalu kosong `[]`.
- **Penyebab:** Default `<form>` adalah `application/x-www-form-urlencoded` yang hanya mengirim teks, bukan biner file.
- **Versi Benar:** `<form method="POST" enctype="multipart/form-data">`.

### 2. Memakai `$_FILES['foto']['type']` untuk Validasi Tipe File
```php
// SALAH & BERBAHAYA
if ($_FILES['foto']['type'] === 'image/jpeg') { ... }
```
- **Gejala:** Penyerang tetap bisa mengunggah skrip berbahaya karena nilai `['type']` diambil mentah dari header yang dikirim browser/Postman.
- **Versi Benar:** Selalu periksa isi asli file di server memakai `finfo_file()`.

### 3. Menyimpan dengan Nama Asli di Folder `public/`
```php
// SALAH & BERBAHAYA
move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/uploads/' . $_FILES['foto']['name']);
```
- **Gejala:** Rawan eksekusi file PHP berbahaya, bentrok nama file antar-user, dan serangan *path traversal* (`../../index.php`).
- **Versi Benar:** Simpan di luar `public/` dengan nama acak `bin2hex(random_bytes(16))`.

---

## 8. Keamanan dan Keterkaitan

- **Serangan File PHP Berkedok Gambar (*Polyglot / Extension Spoofing*):** Jika seseorang menyelipkan `<?php system($_GET['cmd']); ?>` di metadata komentar gambar atau me-rename file `.php` menjadi `.jpg` atau `.php.jpg`, beberapa konfigurasi server lama bisa mengeksekusinya. Dengan kombinasi: (1) cek `finfo_file()`, (2) tentukan ekstensi sendiri dari whitelist, (3) simpan di luar `public/`, dan (4) kirim header `X-Content-Type-Options: nosniff` saat menyajikan, serangan ini tertutup rapat.
- **Keterkaitan:** Di **Laravel (Fase 6–7)**, pola penyimpanan di luar `public/` ini diterapkan di folder `storage/app/private` dan `storage/app/public` lewat `$request->file('foto')->store('avatars')`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Fitur unggah bukti pembayaran (JPG/PNG/PDF, maks 1 MB) pada sistem pemesanan tiket.

1. **Level 1 (Mudah):** Buat form HTML dengan `enctype="multipart/form-data"` dan skrip PHP yang memeriksa `$_FILES['bukti']['error'] === UPLOAD_ERR_OK` serta ukuran `<= 1048576` byte.
2. **Level 2 (Sedang):** Tambahkan validasi `finfo_file()` agar hanya menerima `image/jpeg`, `image/png`, dan `application/pdf`, lalu simpan ke folder `../storage/payments/` dengan nama acak `bin2hex(random_bytes(16))`.
3. **Level 3 (Menantang):** Buat endpoint `download-bukti.php?file=...` yang mengecek `basename()` + regex nama file yang valid, lalu menyajikan file dengan `readfile()` dan header `Content-Disposition: attachment` agar browser langsung mengunduhnya.

<details>
<summary>Petunjuk (Hint)</summary>

- Untuk memaksa unduhan (bukan tampil di tab), ubah `Content-Disposition: inline` menjadi `Content-Disposition: attachment; filename="..."`.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

Cuplikan `download-bukti.php`:
```php
<?php

declare(strict_types=1);

$name = basename((string) ($_GET['file'] ?? ''));
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|pdf)$/', $name)) {
    http_response_code(400);
    exit('Parameter file tidak valid.');
}

$path = dirname(__DIR__) . '/storage/payments/' . $name;
if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="bukti-' . $name . '"');
readfile($path);
exit;
```

</details>

---

## 10. Cek Pemahaman

1. Mengapa `$_FILES['berkas']['type']` tidak boleh dipercaya sebagai penentu keamanan jenis file?
2. Apa fungsi `bin2hex(random_bytes(16))` saat menyimpan file unggahan?
3. Mengapa folder penyimpanan file unggahan sebaiknya diletakkan **di luar** folder `public/`?
4. Apa gunanya fungsi `basename()` dan regex nama file di `view-file.php`?
5. **Jelaskan dengan kata-katamu sendiri:** Langkah-langkah apa saja yang harus dilalui sebuah file sejak dipilih user di form sampai aman tersimpan di server?

---

## 11. Ringkasan Cepat

- Wajib pakai `<form method="POST" enctype="multipart/form-data">` untuk upload.
- Selalu cek `$_FILES['x']['error'] === UPLOAD_ERR_OK` dan batas ukuran sebelum memproses.
- Validasi tipe asli file dengan `finfo_file()` (jangan percaya ekstensi atau `$_FILES['x']['type']`).
- Ganti nama file secara acak dengan `bin2hex(random_bytes(16))` + ekstensi dari whitelist MIME.
- Simpan file di luar `public/`, hapus file lama dengan `unlink()`, dan sajikan lewat `readfile()` + `basename()`.

---

**Materi berikutnya:** [56. Error Handling](56-error-handling.md) — saat memproses upload atau transaksi database, error bisa terjadi kapan saja; mari belajar menanganinya dengan elegan tanpa membocorkan rahasia server ke pengguna.
