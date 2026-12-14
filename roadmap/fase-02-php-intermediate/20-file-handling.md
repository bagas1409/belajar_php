# 20. File Handling (Membaca & Menulis File)

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/ref.filesystem.php](https://www.php.net/manual/en/ref.filesystem.php)

---

## 1. Gambaran Besar

Di materi sebelumnya, data form yang dikirim pengguna langsung menguap begitu halaman selesai dimuat. Sebelum kita masuk ke database PostgreSQL di Fase 4, PHP bisa menyimpan data ke dalam **file di server**—misalnya file JSON untuk menyimpan daftar buku tamu, atau file CSV agar admin bisa membukanya di Excel. Namun menulis file di web itu rawan masalah **konkurensi** (dua orang menekan submit bersamaan sehingga file rusak/tertimpa) dan **keamanan path** (penyerang mencoba membaca file rahasia server lewat nama file). Materi ini mengajarkan cara membaca, menulis, mengunci (`flock`), dan mengekspor file dengan aman.

---

## 2. Analogi Dunia Nyata

Bayangkan **buku tamu fisik yang ditaruh di meja resepsionis**:
- **`file_get_contents` / `file_put_contents`**: cara cepat memfotokopi seluruh isi buku sekaligus atau mengganti seluruh isinya.
- **`fopen` / `fwrite` / `fclose`**: membuka sampul buku, menulis baris baru dengan pulpen, lalu menutup buku kembali.
- **`flock` (file locking)**: saat tamu A sedang menulis di buku, satpam menahan tamu B sebentar sampai tamu A selesai menulis agar tulisan mereka tidak saling menimpa di baris yang sama!

| Bagian Analogi (Buku Tamu) | Bagian Teknis Aslinya |
| :--- | :--- |
| Membaca seluruh isi buku sekaligus | `file_get_contents($path)` |
| Menulis/menimpa isi buku sekaligus | `file_put_contents($path, $isi, LOCK_EX)` |
| Membuka, menulis baris, menutup | `fopen()`, `fwrite()`, `fputcsv()`, `fclose()` |
| Mengubah array <-> teks JSON | `json_encode()` & `json_decode($json, true)` |
| Mengunci buku saat sedang ditulis | `flock($handle, LOCK_EX)` & `LOCK_UN` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| `JSON.stringify(data, null, 2)` | `json_encode($data, JSON_PRETTY_PRINT)` | **SAMA konsepnya** |
| `JSON.parse(str)` | `json_decode($str, true)` (**wajib `true`** agar jadi associative array, bukan object!) | **BERBEDA (Jebakan!)** |
| Browser JS tidak bisa menulis ke file server langsung | PHP bisa membaca & menulis file di hardisk server langsung | **BERBEDA (Kekuatan server-side)** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Cek Folder & Buat Jika Belum Ada (`file_exists`, `mkdir`)

```php
<?php
declare(strict_types=1);

$folderData = __DIR__ . '/data';
if (!is_dir($folderData)) {
    mkdir($folderData, 0755, true); // true = buat folder bersarang jika perlu
}
```

### B. Cara Cepat: `file_get_contents` & `file_put_contents` + JSON

```php
<?php
declare(strict_types=1);

$file = __DIR__ . '/data/tamu.json';

// Membaca JSON dengan aman
$daftar = [];
if (file_exists($file)) {
    $isi = file_get_contents($file);
    $daftar = json_decode($isi ?: '[]', true) ?? [];
}

// Menambah data baru
$daftar[] = ['nama' => 'Budi', 'pesan' => 'Web-nya keren!'];

// Menulis kembali dengan LOCK_EX agar aman dari penulisan bersamaan
file_put_contents(
    $file,
    json_encode($daftar, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    LOCK_EX
);
```

### C. Mode File & `fopen` / `fgets` / `fwrite` / `fclose` + `flock`

Untuk file besar atau mengekspor CSV, kita memakai `fopen($path, $mode)`:
- `'r'`: baca saja (file harus sudah ada).
- `'w'`: tulis dari awal (**menghapus** seluruh isi lama, buat baru jika belum ada).
- `'a'`: *append* / tambah di paling bawah tanpa menghapus isi lama.
- `'c+'`: baca & tulis tanpa menghapus isi awal, kursor di awal (cocok dikombinasikan dengan `flock`).

```php
<?php
$handle = fopen(__DIR__ . '/data/log.txt', 'a');
if ($handle !== false) {
    if (flock($handle, LOCK_EX)) { // Kunci eksklusif
        fwrite($handle, date('Y-m-d H:i:s') . " - Akses tercatat\n");
        flock($handle, LOCK_UN);    // Buka kunci
    }
    fclose($handle);
}
```

### D. Ekspor ke CSV dengan `fputcsv()`

```php
<?php
$fp = fopen(__DIR__ . '/data/tamu.csv', 'w');
fputcsv($fp, ['Nama', 'Pesan']); // Header kolom CSV
foreach ($daftar as $row) {
    fputcsv($fp, [$row['nama'], $row['pesan']]);
}
fclose($fp);
```

### E. Keamanan Path (*Path Traversal*)

> [!CAUTION]
> **Jangan pernah** memakai input pengguna langsung sebagai nama file! Misalnya: `file_get_contents($_GET['file'])`. Penyerang bisa mengirim `?file=../../.env` dan mencuri password database-mu!  
> Jika terpaksa memilih file dari input user, gunakan `basename()` dan cocokkan dengan **whitelist** nama file yang diizinkan.

---

## 5. Studi Kasus Utama: Buku Tamu JSON & Ekspor CSV

Kamu membuat aplikasi **Buku Tamu Acara Kampus** yang:
1. Menyimpan setiap ucapan ke `data/buku_tamu.json` dengan validasi + PRG + `LOCK_EX`.
2. Menyediakan tombol **"Download CSV"** (`?export=csv`) agar panitia bisa mengunduh daftar tamu ke Excel.

### Kode Lengkap (`fase2/20-buku-tamu/index.php`)

```php
<?php
declare(strict_types=1);

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$folderData = __DIR__ . '/data';
$fileJson = $folderData . '/buku_tamu.json';

if (!is_dir($folderData)) {
    mkdir($folderData, 0755, true);
}

function bacaTamu(string $path): array
{
    if (!file_exists($path)) {
        return [];
    }
    $konten = file_get_contents($path);
    $data = json_decode($konten ?: '[]', true);
    return is_array($data) ? $data : [];
}

// Fitur Ekspor CSV
if (($_GET['export'] ?? '') === 'csv') {
    $semuaTamu = bacaTamu($fileJson);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="buku_tamu.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Waktu', 'Nama', 'Pesan']);
    foreach ($semuaTamu as $t) {
        fputcsv($out, [$t['waktu'], $t['nama'], $t['pesan']]);
    }
    fclose($out);
    exit;
}

$error = '';
$nama = '';
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $pesan = trim($_POST['pesan'] ?? '');

    if (mb_strlen($nama) < 2 || mb_strlen($pesan) < 5) {
        $error = 'Nama minimal 2 huruf dan pesan minimal 5 huruf.';
    } else {
        $fp = fopen($fileJson, 'c+');
        if ($fp !== false && flock($fp, LOCK_EX)) {
            $ukuran = filesize($fileJson);
            $isiLama = $ukuran > 0 ? fread($fp, $ukuran) : '[]';
            $daftar = json_decode($isiLama ?: '[]', true);
            if (!is_array($daftar)) {
                $daftar = [];
            }

            $daftar[] = [
                'waktu' => date('Y-m-d H:i:s'),
                'nama'  => $nama,
                'pesan' => $pesan,
            ];

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($daftar, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
        }

        header('Location: index.php?sukses=1');
        exit;
    }
}

$daftarTamu = array_reverse(bacaTamu($fileJson)); // Terbaru di atas
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Tamu JSON + CSV</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl shadow p-6 space-y-4">
            <div class="flex justify-between items-center">
                <h1 class="text-xl font-bold">Buku Tamu</h1>
                <a href="?export=csv" class="text-xs bg-emerald-600 text-white px-3 py-1.5 rounded-lg font-semibold">
                    Ekspor CSV
                </a>
            </div>

            <?php if (($_GET['sukses'] ?? '') === '1'): ?>
                <p class="bg-emerald-50 text-emerald-700 p-3 rounded-lg text-sm">Ucapanmu sudah tersimpan!</p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="bg-red-50 text-red-700 p-3 rounded-lg text-sm"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="POST" class="space-y-3 text-sm">
                <input type="text" name="nama" value="<?= e($nama) ?>" placeholder="Namamu" class="w-full border rounded-lg px-3 py-2">
                <textarea name="pesan" placeholder="Tulis ucapan..." class="w-full border rounded-lg px-3 py-2"><?= e($pesan) ?></textarea>
                <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-lg font-semibold">Kirim Ucapan</button>
            </form>
        </div>

        <div class="space-y-3">
            <?php foreach ($daftarTamu as $tamu): ?>
                <div class="bg-white rounded-xl shadow-sm p-4 text-sm">
                    <div class="flex justify-between text-xs text-slate-400 mb-1">
                        <strong class="text-slate-800 text-sm"><?= e($tamu['nama']) ?></strong>
                        <span><?= e($tamu['waktu']) ?></span>
                    </div>
                    <p class="text-slate-700"><?= e($tamu['pesan']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
```

**Tebak dulu:** Kenapa di `POST` di atas kita memakai `fopen(..., 'c+')` + `flock(..., LOCK_EX)` + `ftruncate()`, bukannya langsung `file_get_contents()` lalu `file_put_contents()`?

**Jawaban:** Karena jika memakai `file_get_contents()` lalu `file_put_contents()` terpisah, di jeda antara membaca dan menulis, user lain bisa ikut membaca isi lama sehingga salah satu data akan **tertimpa hilang**! Dengan `fopen('c+')` + `flock(LOCK_EX)`, seluruh siklus baca-tambah-tulis terkunci aman dalam satu genggaman.

---

## 6. Cek di Browser / Terminal

- Jalankan `php -S localhost:8000 -t fase2/20-buku-tamu`, kirim 2 ucapan, lalu buka file `fase2/20-buku-tamu/data/buku_tamu.json` di VS Code untuk melihat JSON-nya.
- Klik tombol **Ekspor CSV** dan cek file `buku_tamu.csv` yang terunduh.

---

## 7. Kesalahan Umum

### 1. Lupa Parameter `true` pada `json_decode($json, true)`
- **Gejala:** Hasilnya berupa `stdClass` object, sehingga `$tamu['nama']` error: `Cannot use object of type stdClass as array`.
- **Versi benar:** Selalu tulis `json_decode($json, true)`.

### 2. Memakai Mode `'w'` Saat Membaca-lalu-Menulis
- **Gejala:** Begitu `fopen($file, 'w')` dipanggil, seluruh isi file langsung terhapus kosong sebelum sempat dibaca!
- **Versi benar:** Gunakan `'c+'` (atau baca dulu jika tidak butuh kunci penuh, tapi `'c+'` + `flock` adalah standar aman).

### 3. Menggabungkan Input User ke Path File
- **Kode salah:** `$isi = file_get_contents(__DIR__ . '/artikel/' . $_GET['nama']);`
- **Gejala:** Celah keamanan *Path Traversal* (`?nama=../../.env`).
- **Versi benar:** Gunakan whitelist nama file atau simpan data di dalam satu file/database, bukan memilih path dari input user.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Selain mencegah *Path Traversal*, jangan simpan data sensitif (seperti `users.json` berisi password) di dalam folder `public/` yang bisa diakses browser langsung via URL `/data/users.json`!
- **Keterkaitan:** Di Materi 21 & 22 kita akan memakai teknik penyimpanan JSON ini untuk membangun aplikasi Registrasi dan CRUD lengkap—dan di akhir Materi 22 kamu akan merasakan sendiri keterbatasan file JSON yang menjadi alasan kita butuh **PostgreSQL** di Fase 4.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Pencatat **Pengeluaran Harian** ke file JSON & CSV.

### Level 1 (Mudah)
Buat skrip CLI yang menyimpan array `['item' => 'Kopi', 'nominal' => 15000]` ke file `pengeluaran.json` menggunakan `file_put_contents` dan `json_encode(..., JSON_PRETTY_PRINT)`.

### Level 2 (Sedang)
Ubah Level 1 agar membaca `pengeluaran.json` dulu jika sudah ada (`file_exists`), menambahkan item baru, lalu menyimpannya kembali dengan `LOCK_EX`.

### Level 3 (Menantang)
Tambahkan fitur ekspor daftar pengeluaran dari `pengeluaran.json` menjadi file `pengeluaran.csv` memakai `fopen(..., 'w')` dan `fputcsv()`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: `$data = file_exists($f) ? json_decode(file_get_contents($f), true) : [];`.
- Level 3: Baris pertama `fputcsv($fp, ['Item', 'Nominal']);`, lalu loop `$data`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan `json_decode($str)` tanpa parameter kedua dan `json_decode($str, true)`?
2. Apa fungsi `flock($fp, LOCK_EX)` saat menulis file di aplikasi web?
3. Apa perbedaan mode `'w'`, `'a'`, dan `'c+'` pada `fopen()`?
4. Mengapa berbahaya jika kita menulis `file_get_contents('folder/' . $_GET['file'])`?
5. **Jelaskan dengan kata-katamu sendiri:** Kenapa menyimpan file JSON di dalam folder `public/` berbahaya jika bisa diakses lewat URL?

---

## 11. Ringkasan Cepat

1. `file_get_contents()` & `file_put_contents(..., LOCK_EX)` untuk baca/tulis cepat.
2. `json_encode($arr, JSON_PRETTY_PRINT)` & `json_decode($str, true)` (wajib `true`!).
3. Gunakan `fopen('c+')` + `flock(LOCK_EX)` + `ftruncate()` + `rewind()` untuk update file aman dari race condition.
4. `fputcsv()` memudahkan ekspor array menjadi file CSV untuk Excel.
5. Buat folder otomatis dengan `if (!is_dir($dir)) mkdir($dir, 0755, true);`.
6. Jangan pernah menaruh input user langsung ke dalam path file.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1 & 2
```php
<?php
declare(strict_types=1);
$file = __DIR__ . '/pengeluaran.json';
$data = file_exists($file) ? (json_decode(file_get_contents($file) ?: '[]', true) ?? []) : [];
$data[] = ['item' => 'Makan Siang', 'nominal' => 25000];
file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
```

### Level 3
```php
<?php
$data = json_decode(file_get_contents(__DIR__ . '/pengeluaran.json'), true) ?? [];
$fp = fopen(__DIR__ . '/pengeluaran.csv', 'w');
fputcsv($fp, ['Item', 'Nominal']);
foreach ($data as $row) {
    fputcsv($fp, [$row['item'], $row['nominal']]);
}
fclose($fp);
```

</details>

---

**Materi berikutnya:** [21. PRAKTIK: Form Registrasi](21-praktik-form-registrasi.md)  
Kenapa urutannya begitu? Sekarang kamu sudah menguasai seluruh bahan Fase 2 (Form, Validasi, File JSON, Include). Saatnya menggabungkan semuanya dalam proyek praktik form registrasi!
