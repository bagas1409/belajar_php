# 9. String Manipulation (Pengolahan Teks)

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6 (`str_contains`, `str_starts_with`, `str_ends_with` tersedia sejak PHP 8.0).  
> Dokumentasi resmi: [php.net/manual/en/ref.strings.php](https://www.php.net/manual/en/ref.strings.php)

---

## 1. Gambaran Besar

Hampir semua input dari pengguna—nama lengkap, judul artikel, alamat email, nomor telepon—datang dalam bentuk **teks (string)** yang sering kali berantakan (ada spasi berlebih, huruf campur besar-kecil, atau karakter aneh). Tanpa menguasai fungsi pengolahan string di PHP, kamu akan kesulitan membuat URL yang rapi (*slug*), memformat nominal rupiah, atau mengecek kata tertentu di dalam kalimat. Di materi ini kita juga akan mengenal fungsi `mb_*` agar huruf beraksen atau emoji (seperti nama pengguna dengan emoji) tidak rusak saat dipotong.

---

## 2. Analogi Dunia Nyata

Bayangkan seorang **editor koran** di ruang redaksi. Sebelum berita dicetak, naskah mentah dari wartawan harus dirapikan: ujung-ujungnya dipangkas jika kepanjangan (`trim`, `substr`), huruf awalnya dibuat kapital (`ucwords`), kata yang salah diganti (`str_replace`), dan daftar kata dipisah-pisahkan dengan gunting (`explode`) lalu ditempel ulang (`implode`).

| Bagian Analogi (Editor) | Bagian Teknis Aslinya |
| :--- | :--- |
| Menghitung panjang naskah | `strlen()` / `mb_strlen()` |
| Memotong kelebihan spasi di pinggir | `trim()` |
| Mengambil sebagian cuplikan teks | `substr()` / `mb_substr()` |
| Mencari apakah suatu kata ada di naskah | `str_contains()` / `strpos()` |
| Mengganti kata tertentu | `str_replace()` |
| Menggunting kalimat jadi daftar kata (array) | `explode()` |
| Menempelkan daftar kata jadi satu kalimat | `implode()` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| `str.trim()` | `trim($str)` | **SAMA** |
| `str.toLowerCase()` | `strtolower($str)` / `mb_strtolower($str)` | **MIRIP** |
| `str.includes("php")` | `str_contains($str, "php")` (PHP 8+) | **MIRIP (dulu pakai `strpos !== false`)** |
| `str.replaceAll(" ", "-")` | `str_replace(" ", "-", $str)` (di PHP otomatis mengganti semua!) | **BERBEDA (di PHP `str_replace` ganti semua)** |
| `str.split(" ")` | `explode(" ", $str)` | **BERBEDA nama** |
| `arr.join("-")` | `implode("-", $arr)` | **BERBEDA nama** |
| `str.length` | `strlen($str)` (hitung byte) atau `mb_strlen($str)` (hitung karakter asli) | **BERBEDA (Hati-hati emoji/Unicode!)** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membersihkan & Mengubah Huruf (`trim`, `strtolower`, `ucwords`)

```php
<?php
$namaKotor = "   budi santoso  ";
$namaBersih = trim($namaKotor);        // "budi santoso"
$hurufKecil = strtolower($namaBersih); // "budi santoso"
$hurufJudul = ucwords($hurufKecil);    // "Budi Santoso"
echo $hurufJudul;
```

### B. Panjang & Memotong Teks (`strlen` vs `mb_strlen`, `substr` vs `mb_substr`)

- `strlen()` menghitung jumlah **byte**, bukan jumlah huruf. Untuk huruf Inggris/Indonesia standar aman (1 huruf = 1 byte), **tetapi** untuk emoji atau huruf aksen (seperti `é`, `🔥`), 1 karakter bisa memakan 2–4 byte!
- Gunakan **`mb_strlen()`** dan **`mb_substr()`** (*multibyte*) agar pemotongan karakter non-ASCII tidak rusak/pecah.

```php
<?php
$teks = "Kopi 🔥";
echo strlen($teks) . "\n";    // 9 byte!
echo mb_strlen($teks) . "\n"; // 6 karakter asli!
echo mb_substr($teks, 0, 4);  // "Kopi"
```

### C. Mencari & Mengganti (`str_contains`, `strpos`, `str_replace`)

```php
<?php
$judul = "Belajar PHP 8 di Tahun 2026";

var_dump(str_contains($judul, "PHP")); // true (case-sensitive!)
var_dump(strpos($judul, "PHP"));       // 8 (posisi indeks, mulai dari 0)

$baru = str_replace(" ", "-", strtolower($judul));
echo $baru; // "belajar-php-8-di-tahun-2026"
```

*(Catatan: Jika memakai `strpos()`, selalu cek dengan `!== false`, karena jika kata ditemukan di indeks `0`, `0 == false` bisa menipumu! Di PHP 8, cukup pakai `str_contains()` jika hanya ingin tahu ada/tidaknya.)*

### D. Memecah & Menggabungkan (`explode` & `implode`)

```php
<?php
$tagString = "php, laravel, postgres";
$tagArray = explode(", ", $tagString); // ['php', 'laravel', 'postgres']

$gabungLagi = implode(" | ", $tagArray); // "php | laravel | postgres"
```

### E. Format Teks & Angka (`sprintf`, `printf`, `number_format`)

- `sprintf()` mengembalikan string terformat (mirip template rapi).
- `printf()` langsung mencetaknya.
- `number_format($angka, $desimal, $pemisahDesimal, $pemisahRibuan)` untuk format uang Indonesia.

```php
<?php
$kode = sprintf("INV-%04d", 7); // "INV-0007" (4 digit dengan nol di depan)
$harga = number_format(1500000, 0, ',', '.'); // "1.500.000"
```

### F. Perbandingan String

Gunakan `===` untuk perbandingan persis, atau `strcasecmp($a, $b) === 0` jika ingin membandingkan tanpa mempedulikan huruf besar/kecil.

---

## 5. Studi Kasus Utama: Generator Username & Slug Artikel

Kamu membangun alat bantu untuk sistem blog kampus:
1. Dari nama lengkap user (misal `"  Raka Pratama Wijaya  "`), hasilkan username unik huruf kecil tanpa spasi + angka acak (misal `raka.pratama.42`).
2. Dari judul artikel (misal `"  Tips Lulus Skripsi Cepat & Santai!  "`), hasilkan **slug URL** yang bersih (`tips-lulus-skripsi-cepat-santai`).

### Tahap 1: Versi CLI (`fase1/09-string-slug/cli.php`)

```php
<?php
declare(strict_types=1);

$namaLengkap = "  Raka Pratama Wijaya  ";
$judulArtikel = "  Tips Lulus Skripsi Cepat & Santai!  ";

// 1. Generator Username
$namaBersih = strtolower(trim($namaLengkap));
$kataNama = explode(" ", $namaBersih);
$username = $kataNama[0] . "." . ($kataNama[1] ?? 'user') . ".42";

// 2. Generator Slug Sederhana
$slug = strtolower(trim($judulArtikel));
$slug = str_replace(['&', '!', '?', ',', '.'], '', $slug);
$slug = str_replace(' ', '-', $slug);
// Hilangkan tanda strip ganda "--" jika ada
while (str_contains($slug, '--')) {
    $slug = str_replace('--', '-', $slug);
}

echo "Username: $username\n";
echo "Slug URL: $slug\n";
```

**Tebak dulu:** Apa hasil `$username` dan `$slug` dari kode di atas?

**Jawaban:**
- `$username`: `raka.pratama.42`
- `$slug`: `tips-lulus-skripsi-cepat-santai` (perhatikan `&` dihapus sehingga sempat muncul dua spasi yang menjadi `--`, lalu dirapikan oleh loop `while` menjadi satu `-`).

### Tahap 2: Versi Fungsi Reusable + Web (`fase1/09-string-slug/index.php`)

```php
<?php
declare(strict_types=1);

function buatUsername(string $namaLengkap, int $nomorUrut): string
{
    $bersih = mb_strtolower(trim($namaLengkap));
    $bagian = explode(' ', $bersih);
    $depan = $bagian[0] ?? 'user';
    return sprintf('%s-%03d', $depan, $nomorUrut);
}

function buatSlug(string $judul): string
{
    $teks = mb_strtolower(trim($judul));
    $teks = str_replace(['&', '!', '?', ',', '.', ':', ';'], '', $teks);
    $teks = str_replace(' ', '-', $teks);
    while (str_contains($teks, '--')) {
        $teks = str_replace('--', '-', $teks);
    }
    return trim($teks, '-');
}

$contohNama = "  Siti Nurhaliza  ";
$contohJudul = " Panduan Lengkap: Belajar PHP 8 & PostgreSQL! ";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Generator Username & Slug</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-lg w-full rounded-2xl shadow p-6 space-y-4">
        <h1 class="text-xl font-bold">Generator Username & Slug</h1>
        <div class="p-4 bg-slate-50 rounded-xl space-y-1 text-sm">
            <p class="text-slate-500">Input Nama: <?= trim($contohNama) ?></p>
            <p class="font-mono font-bold text-indigo-600">Username: <?= buatUsername($contohNama, 7) ?></p>
        </div>
        <div class="p-4 bg-slate-50 rounded-xl space-y-1 text-sm">
            <p class="text-slate-500">Input Judul: <?= trim($contohJudul) ?></p>
            <p class="font-mono font-bold text-emerald-600">Slug: /artikel/<?= buatSlug($contohJudul) ?></p>
        </div>
    </div>
</body>
</html>
```

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase1/09-string-slug/cli.php` dan `php -S localhost:8000 -t fase1/09-string-slug`.
- Cek bahwa `sprintf('%s-%03d', 'siti', 7)` menghasilkan `siti-007`.

---

## 7. Kesalahan Umum

### 1. Mengecek `strpos()` dengan `== false` atau `!strpos()`
- **Kode salah:**
  ```php
  <?php
  $kalimat = "PHP itu seru";
  if (strpos($kalimat, "PHP") == false) { // strpos mengembalikan 0, dan 0 == false adalah TRUE!
      echo "Tidak ketemu!";
  }
  ```
- **Versi benar:** Gunakan `str_contains($kalimat, "PHP")` (PHP 8+) atau `strpos($kalimat, "PHP") === false`.

### 2. Memakai `strlen()` untuk Teks Berisi Emoji / Non-ASCII
- **Gejala:** `strlen("🔥")` menghasilkan `4`, dan `substr("Halo 🔥", 0, 6)` menghasilkan karakter rusak ``.
- **Versi benar:** Gunakan `mb_strlen()` dan `mb_substr()` (pastikan ekstensi `mbstring` aktif di `php -m`).

### 3. Lupa Menampung Hasil Fungsi String
- **Kode salah:**
  ```php
  <?php
  $nama = "  ani  ";
  trim($nama); // Hasilnya tidak disimpan!
  echo $nama;  // Masih ada spasi
  ```
- **Versi benar:** `$nama = trim($nama);`

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** `trim()` dan pembersihan string sangat penting sebelum memvalidasi input (misalnya mencegah user mendaftar dengan nama hanya berisi spasi `"   "`).
- **Keterkaitan:** Di Materi 10 & 11 (Praktik) kita akan menggabungkan seluruh ilmu Fase 1, dan di Fase 2 (`Validasi Input`) fungsi string ini dipakai hampir di setiap kolom form.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Pembersih **nomor HP** dan **pemformat nama KTP**.

### Level 1 (Mudah)
Diberikan `$nama = "  diana puspita  ";`. Bersihkan spasinya lalu ubah setiap awal kata menjadi huruf kapital (`Diana Puspita`).

### Level 2 (Sedang)
Diberikan `$noHp = "0812-3456-7890"`. Hapus semua tanda `-` menggunakan `str_replace()`, lalu cek dengan `str_starts_with()` apakah nomor diawali `'08'`. Jika ya, ganti `'0'` di depan menjadi `'+62'`.

### Level 3 (Menantang)
Buat fungsi `sensorEmail(string $email): string` yang memecah email berdasarkan `'@'` (`explode`), lalu menyensor bagian nama depan sehingga hanya menyisakan 2 huruf pertama diikuti `***` (misal `bagas.pratama@mail.com` menjadi `ba***@mail.com`).

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `ucwords(strtolower(trim($nama)))`.
- Level 2: `if (str_starts_with($hp, '08')) { $hp = '+62' . substr($hp, 1); }`.
- Level 3: `$bagian = explode('@', $email);` lalu ambil `mb_substr($bagian[0], 0, 2) . '***@' . $bagian[1]`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa `str_contains()` lebih disarankan daripada `strpos()` jika hanya ingin mengecek ada/tidaknya kata di PHP 8?
2. Apa bedanya `strlen()` dan `mb_strlen()`?
3. Apa fungsi `explode()` dan `implode()`? Mana yang mengubah string jadi array?
4. Mengapa `trim($teks);` tanpa `=` tidak mengubah isi `$teks`?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara membuat format nomor invoice seperti `INV-0012` dari angka `12`?

---

## 11. Ringkasan Cepat

1. `trim()` buang spasi di awal & akhir; `strtolower()` / `ucwords()` atur huruf.
2. `mb_strlen()` & `mb_substr()` aman untuk emoji dan karakter non-ASCII.
3. `str_contains()`, `str_starts_with()`, `str_ends_with()` adalah cara modern PHP 8 mengecek isi teks.
4. `str_replace($cari, $ganti, $teks)` mengganti semua kemunculan kata.
5. `explode()` memecah string -> array; `implode()` menggabungkan array -> string.
6. `sprintf()` memformat string rapi; `number_format()` memformat angka/uang.
7. Fungsi string tidak mengubah variabel asli—selalu simpan hasilnya ke variabel.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
$nama = "  diana puspita  ";
echo ucwords(strtolower(trim($nama))) . "\n";
```

### Level 2
```php
<?php
$noHp = "0812-3456-7890";
$bersih = str_replace('-', '', trim($noHp));
if (str_starts_with($bersih, '08')) {
    $bersih = '+62' . substr($bersih, 1);
}
echo $bersih . "\n"; // +6281234567890
```

### Level 3
```php
<?php
declare(strict_types=1);

function sensorEmail(string $email): string
{
    if (!str_contains($email, '@')) {
        return $email;
    }
    [$nama, $domain] = explode('@', $email, 2);
    return mb_substr($nama, 0, 2) . '***@' . $domain;
}

echo sensorEmail('bagas.pratama@mail.com') . "\n"; // ba***@mail.com
```

</details>

---

**Materi berikutnya:** [10. PRAKTIK: Kalkulator Sederhana](10-praktik-kalkulator-sederhana.md)  
Kenapa urutannya begitu? Semua materi dasar (syntax, variabel, operator, kondisi, loop, fungsi, array, string) sudah lengkap! Sekarang saatnya menggabungkannya dalam proyek praktik nyata pertama.
