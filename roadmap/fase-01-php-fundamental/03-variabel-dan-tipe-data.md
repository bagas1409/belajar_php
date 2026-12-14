# 3. Variabel dan Tipe Data

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6 (kompatibel penuh dengan PHP 8.2–8.5).  
> Dokumentasi resmi: [php.net/manual/en/language.variables.php](https://www.php.net/manual/en/language.variables.php)

---

## 1. Gambaran Besar

Program yang cuma mencetak teks mati seperti kartu nama statis tidak cukup untuk membuat aplikasi nyata. Kita butuh cara untuk menyimpan data yang bisa berubah-ubah—seperti nama pelanggan, total biaya, atau status pembayaran—lalu mengenal jenis datanya agar tidak salah hitung. Kalau kamu tidak paham cara kerja variabel dan tipe data di PHP (termasuk sifat PHP yang diam-diam mengubah tipe data secara otomatis), bug aneh seperti angka yang tiba-tiba berubah jadi `0` atau teks yang gagal dijumlahkan akan sering muncul.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **loker penitipan barang di mal**. Setiap loker punya **label nama** di pintunya (misal: `$platNomor`, `$durasiJam`), dan di dalamnya bisa diisi barang dengan jenis tertentu: catatan kertas (`string`), koin bulat (`int`), timbangan desimal (`float`), saklar lampu (`bool`), atau bahkan loker kosong tanpa isi (`null`).

Ada juga **brankas permanen** yang isinya tidak boleh diganti-ganti selama aplikasi berjalan (misal tarif parkir per jam)—itulah **konstanta**.

| Bagian Analogi (Loker) | Bagian Teknis Aslinya |
| :--- | :--- |
| Label nama di pintu loker (diawali tanda `$`) | Nama **variabel** (`$nama`, `$tarif`) |
| Jenis barang di dalam loker | **Tipe data** (`string`, `int`, `float`, `bool`, `null`, `array`) |
| Brankas yang isinya terkunci permanen | **Konstanta** (`const` atau `define`) |
| Membuka loker dan memeriksa isi + jenisnya | `var_dump()` / `gettype()` |
| Loker belum ada isinya atau belum dibuat | `null` / dicek dengan `isset()` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| `let nama = "Budi";` atau `const PI = 3.14;` | `$nama = "Budi";` (selalu diawali `$`) dan `const PI = 3.14;` | **BERBEDA (wajib `$` untuk variabel)** |
| Template literal: `` `Halo ${nama}` `` | Kutip ganda: `"Halo $nama"` atau `"Halo {$nama}"` | **BERBEDA (kutip tunggal `'...'` TIDAK memproses variabel!)** |
| `undefined` dan `null` adalah dua hal berbeda | PHP **hanya punya `null`** (variabel belum diisi juga dianggap `null` saat dicek) | **BERBEDA** |
| `typeof x` untuk cek tipe | `gettype($x)` atau `var_dump($x)` (menampilkan tipe + isi) | **MIRIP** |
| `Number("10")` untuk konversi tipe | Casting: `(int) "10"`, `(string) 10`, `(float) "3.5"` | **MIRIP** |
| `x ?? "default"` (Nullish coalescing) | `$x ?? "default"` (Null coalescing) | **SAMA!** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat Variabel (`$variabel`)

Semua variabel di PHP **wajib** diawali tanda dolar `$`, diikuti huruf atau garis bawah `_` (tidak boleh diawali angka), dan peka huruf besar-kecil (*case-sensitive*).

```php
<?php
$platNomor = "B 1234 XYZ";
$lamaParkir = 3;
echo $platNomor . "\n";
echo $lamaParkir;
```

Output:
```text
B 1234 XYZ
3
```

### B. Tipe Data Dasar di PHP

PHP memiliki beberapa tipe data utama:
1. **`string`**: teks (`"Motor"`, `'Mobil'`).
2. **`int`** (*integer*): bilangan bulat (`0`, `5`, `-12`).
3. **`float`**: bilangan desimal (`2.5`, `3.14`).
4. **`bool`** (*boolean*): hanya `true` atau `false`.
5. **`null`**: kosong / tidak memiliki nilai.
6. **`array`**: kumpulan beberapa nilai (`["Senin", "Selasa"]` — dibahas tuntas di Materi 8).

Untuk mengintip isi dan tipe data saat debugging, gunakan `var_dump()` atau `gettype()`:

```php
<?php
$merk = "Honda";
$jam = 2;
$diskon = 0.5;
$lunas = true;
$catatan = null;

var_dump($merk, $jam, $diskon, $lunas, $catatan);
```

Output:
```text
string(5) "Honda"
int(2)
float(0.5)
bool(true)
NULL
```

### C. Kutip Ganda (`"..."`) vs Kutip Tunggal (`'...'`)

Bagian ini sering bikin bingung:
- **Kutip ganda (`"..."`)** akan membaca variabel di dalamnya (**interpolasi**).
- **Kutip tunggal (`'...'`)** mencetak teks **apa adanya** secara harfiah.

```php
<?php
$kendaraan = "Mobil";
echo "Jenis: $kendaraan\n";   // Interpolasi jalan
echo 'Jenis: $kendaraan\n';   // Dicetak mentah, \n juga tidak jadi baris baru!
```

Output:
```text
Jenis: Mobil
Jenis: $kendaraan\n
```

Jika variabel menempel dengan teks lain, bungkus dengan kurung kurawal `{$variabel}`:

```php
<?php
$jam = 3;
echo "Total durasi: {$jam}jam\n"; // Tanpa {}, PHP mengira nama variabelnya $jamjam
```

### D. Konstanta (`const` dan `define`)

Konstanta adalah nilai tetap yang tidak boleh diubah setelah dibuat, dan penulisannya **tanpa tanda `$`** (konvensi huruf kapital semua).
- `const TARIF = 5000;` — lebih modern, cepat, dan bisa dipakai di dalam class nanti.
- `define('TARIF', 5000);` — cara lama/dinamis, berguna jika nama atau nilainya baru diketahui saat kode berjalan.

```php
<?php
const TARIF_JAM = 3000;
define('NAMA_MALL', 'Mall Sentosa');

echo NAMA_MALL . " - Tarif: Rp " . TARIF_JAM;
```

### E. Type Juggling, Casting, dan `declare(strict_types=1)`

PHP adalah bahasa *loosely typed*: tipe variabel bisa berubah otomatis tergantung konteks (**type juggling**). Misalnya `"10" + 5` otomatis menghasilkan `15` (integer).

Kadang ini membantu, tapi sering juga menjebak. Untuk memaksa konversi tipe secara sadar, gunakan **type casting**:

```php
<?php
$input = "4500";
$angka = (int) $input; // Ubah paksa menjadi integer
var_dump($angka);      // int(4500)
```

Mulai PHP 7+, kita bisa menambahkan `declare(strict_types=1);` di baris paling atas file. Ini memberi tahu PHP: **"Jangan mengubah tipe data diam-diam saat mengirim argumen ke fungsi!"** (Kita akan mempraktikkannya secara penuh saat belajar Function di Materi 7).

### F. Mengecek Nilai: `isset()`, `empty()`, `is_null()`, dan `??`

Sering kali kita ingin tahu apakah sebuah variabel sudah ada isinya:
- `isset($x)`: bernilai `true` jika variabel **sudah didefinisikan** dan nilainya **bukan `null`**.
- `is_null($x)`: bernilai `true` jika nilainya `null`.
- `empty($x)`: bernilai `true` jika variabel kosong (`""`, `0`, `"0"`, `null`, `false`, `[]`). Hati-hati: angka `0` dianggap `empty`!
- Operator **`??`** (*Null Coalescing*): cara modern memberi nilai cadangan jika variabel belum ada atau `null`.

```php
<?php
$promo = null;
$label = $promo ?? "Tanpa Promo";
echo $label; // Tanpa Promo
```

---

## 5. Studi Kasus Utama: Struk Parkir

Kamu membuat program pencetak **struk parkir otomatis** di pos keluar mal. Awalnya kita buat versi CLI dasar, lalu kita rapikan dengan konstanta, casting, dan tampilan HTML.

### Tahap 1: Versi Dasar CLI (`fase1/03-struk-parkir/cli.php`)

```php
<?php
$platNomor = "D 8812 AB";
$jenis = "Mobil";
$jamMasuk = 10;
$jamKeluar = 13;
$tarifPerJam = 5000;

$durasi = $jamKeluar - $jamMasuk;
$totalBayar = $durasi * $tarifPerJam;

echo "=== STRUK PARKIR ===\n";
echo "Plat  : $platNomor ($jenis)\n";
echo "Durasi: $durasi jam\n";
echo "Total : Rp $totalBayar\n";
```

Jalankan: `php fase1/03-struk-parkir/cli.php`

**Tebak dulu:** Jika `$platNomor` diganti memakai kutip tunggal pada baris `echo`, apa yang muncul di terminal?

**Jawaban:** Jika memakai `'Plat  : $platNomor ($jenis)\n'`, teks `$platNomor` akan tercetak mentah sebagai tulisan `$platNomor`, bukan `"D 8812 AB"`.

---

### Tahap 2: Versi Web yang Lebih Rapi (`fase1/03-struk-parkir/index.php`)

```php
<?php
declare(strict_types=1);

const NAMA_LOKASI = 'Parkir Plaza Nusantara';
const TARIF_PER_JAM = 5000;

$platNomor = 'B 4040 PHP';
$jamMasuk = 9;
$jamKeluar = 12;
$member = true;
$kodeVoucher = null; // Belum pakai voucher

$durasi = $jamKeluar - $jamMasuk;
$total = $durasi * TARIF_PER_JAM;
$infoVoucher = $kodeVoucher ?? 'Tidak ada';
$statusMember = $member ? 'Member Aktif' : 'Reguler';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Parkir</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-xs w-full rounded-xl shadow p-6 font-mono text-sm border border-dashed border-stone-400">
        <h1 class="text-center font-bold text-base mb-1"><?= NAMA_LOKASI ?></h1>
        <p class="text-center text-xs text-stone-500 mb-4"><?= date('d/m/Y H:i') ?></p>

        <div class="space-y-1 border-y border-dashed py-3 my-3">
            <div class="flex justify-between"><span>Plat</span><span><?= $platNomor ?></span></div>
            <div class="flex justify-between"><span>Status</span><span><?= $statusMember ?></span></div>
            <div class="flex justify-between"><span>Durasi</span><span><?= $durasi ?> jam</span></div>
            <div class="flex justify-between"><span>Voucher</span><span><?= $infoVoucher ?></span></div>
        </div>

        <div class="flex justify-between font-bold text-base">
            <span>TOTAL</span>
            <span>Rp <?= number_format($total, 0, ',', '.') ?></span>
        </div>
    </div>
</body>
</html>
```

Penjelasan:
- Baris 2: `declare(strict_types=1);` diletakkan paling atas sebelum kode lain.
- Baris 4–5: Konstanta untuk nama lokasi dan tarif per jam.
- Baris 15: Operator `??` memberi nilai cadangan `'Tidak ada'` karena `$kodeVoucher` bernilai `null`.
- Baris 19+: Semua variabel dicetak rapi ke HTML menggunakan `<?= ... ?>`.

Cara menjalankan: `cd fase1/03-struk-parkir` lalu `php -S localhost:8000`, buka `http://localhost:8000`.

---

## 6. Cek di Browser / Terminal

- **Debug variabel di terminal atau browser:** Tambahkan sementara `var_dump($total, $kodeVoucher);` untuk memastikan tipe datanya sesuai (`int` dan `NULL`), lalu hapus lagi sebelum selesai.
- **Cek tipe dengan `gettype()`:** Jika ingin mengecek tipe secara ringkas dalam string, `echo gettype($total);` akan mencetak `integer`.

---

## 7. Kesalahan Umum

### 1. Lupa Tanda `$` pada Variabel
- **Kode salah:**
  ```php
  <?php
  nama = "Siti";
  echo nama;
  ```
- **Gejala:** `Parse error: syntax error, unexpected token "="`
- **Penyebab:** Tanpa `$`, PHP mengira `nama` adalah konstanta, bukan variabel.
- **Versi benar:** `$nama = "Siti"; echo $nama;`

### 2. Memakai Kutip Tunggal untuk Interpolasi
- **Kode salah:**
  ```php
  <?php
  $tarif = 5000;
  echo 'Tarif: $tarif';
  ```
- **Gejala:** Layar mencetak `Tarif: $tarif` secara harfiah, bukan `5000`.
- **Versi benar:** Gunakan kutip ganda `"Tarif: $tarif"` atau gabungkan dengan titik `'Tarif: ' . $tarif`.

### 3. Menganggap Angka `0` Aman dari `empty()`
- **Kode salah:**
  ```php
  <?php
  $biayaParkir = 0; // Gratis
  if (empty($biayaParkir)) {
      echo "Data biaya belum diisi!";
  }
  ```
- **Gejala:** Biaya `0` (gratis) dianggap belum diisi.
- **Penyebab:** `empty(0)` bernilai `true` di PHP.
- **Versi benar:** Gunakan `isset($biayaParkir)` atau periksa eksplisit `$biayaParkir === null`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Jangan pernah mengandalkan *type juggling* PHP pada data sensitif (seperti ID atau jumlah uang). Biasakan memvalidasi atau meng-casting tipe data secara eksplisit (misal `(int)`) agar teks aneh tidak berubah jadi `0` diam-diam.
- **Keterkaitan:** Di materi berikutnya (**Operator**), kita akan mengolah variabel-variabel ini untuk menghitung diskon, pajak, dan perbandingan nilai.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Nota cucian **Laundry Kilat**.

### Level 1 (Mudah)
Buat file `laundry_cli.php` berisi variabel `$namaPelanggan` (string), `$beratKg` (float, misal `3.5`), dan konstanta `HARGA_PER_KG = 7000`. Cetak semuanya ke terminal menggunakan kutip ganda.

### Level 2 (Sedang)
Tambahkan variabel `$catatan = null` dan `$sudahLunas = false`. Gunakan operator `??` untuk menampilkan `"Tidak ada catatan"` jika `$catatan` bernilai `null`, lalu tampilkan semua variabel dengan `var_dump()` untuk memeriksa tipenya.

### Level 3 (Menantang)
Buat halaman web `nota_laundry.php` yang menghitung total harga dari `$beratKg = "4.5"` (sengaja berbentuk string dari input), lakukan casting ke `(float)` terlebih dahulu sebelum dikalikan `HARGA_PER_KG`, lalu tampilkan hasilnya sebagai kartu nota HTML yang rapi.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `const HARGA_PER_KG = 7000;` (tanpa `$`).
- Level 2: `$teksCatatan = $catatan ?? "Tidak ada catatan";`.
- Level 3: `(float) $beratKg * HARGA_PER_KG`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan hasil `echo "Halo $nama";` dan `echo 'Halo $nama';`?
2. Kapan `isset($x)` menghasilkan `false`?
3. Mengapa `empty(0)` menghasilkan `true` di PHP, dan kenapa ini bisa jadi bug di aplikasi kasir?
4. Apa fungsi `declare(strict_types=1);` di bagian paling atas file PHP?
5. **Jelaskan dengan kata-katamu sendiri:** Apa perbedaan variabel dan konstanta, dan kapan kamu memilih masing-masing?

---

## 11. Ringkasan Cepat

1. Variabel selalu diawali `$` dan bersifat *case-sensitive*.
2. Tipe dasar: `string`, `int`, `float`, `bool`, `null`, `array`.
3. Kutip ganda `"..."` memproses variabel; kutip tunggal `'...'` mencetak apa adanya.
4. Konstanta dibuat dengan `const NAMA = nilai;` (tanpa `$`).
5. Gunakan `var_dump()` untuk mengintip tipe + isi variabel saat debugging.
6. Casting `(int)`, `(float)`, `(string)` mengubah tipe data secara eksplisit.
7. Operator `??` memberi nilai cadangan jika variabel belum ada atau `null`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1 (`laundry_cli.php`)
```php
<?php
const HARGA_PER_KG = 7000;
$namaPelanggan = "Andi";
$beratKg = 3.5;

echo "Pelanggan: $namaPelanggan\n";
echo "Berat    : $beratKg kg\n";
echo "Tarif/kg : Rp " . HARGA_PER_KG . "\n";
```

### Level 2
```php
<?php
$catatan = null;
$sudahLunas = false;
$tampilCatatan = $catatan ?? "Tidak ada catatan";

echo $tampilCatatan . "\n";
var_dump($catatan, $sudahLunas);
```

### Level 3 (`nota_laundry.php`)
```php
<?php
const HARGA_PER_KG = 7000;
$namaPelanggan = "Dina";
$beratInput = "4.5";
$beratKg = (float) $beratInput;
$total = $beratKg * HARGA_PER_KG;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Laundry Kilat</title>
</head>
<body>
    <h2>Nota Laundry Kilat</h2>
    <p>Pelanggan: <?= $namaPelanggan ?></p>
    <p>Berat: <?= $beratKg ?> kg</p>
    <p><strong>Total: Rp <?= number_format($total, 0, ',', '.') ?></strong></p>
</body>
</html>
```

</details>

---

**Materi berikutnya:** [4. Operator](04-operator.md)  
Kenapa urutannya begitu? Sekarang kamu sudah bisa menyimpan berbagai jenis data di variabel. Di materi berikutnya kita akan memanipulasi dan membandingkan nilai-nilai tersebut menggunakan operator matematika, logika, dan perbandingan.
