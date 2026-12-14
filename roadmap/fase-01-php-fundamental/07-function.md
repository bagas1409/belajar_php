# 7. Function (Fungsi)

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.functions.php](https://www.php.net/manual/en/language.functions.php)

---

## 1. Gambaran Besar

Semakin besar programmu, semakin sering kamu menulis rumus atau logika yang sama berulang-ulang—misalnya menghitung ongkos kirim di halaman keranjang, halaman checkout, dan halaman struk. Kalau nanti tarif ongkir berubah, kamu harus mengeditnya di semua tempat itu. **Function** memungkinkan kita membungkus satu tugas spesifik ke dalam blok kode bernama yang bisa dipanggil berkali-kali dari mana saja. Di PHP modern (PHP 8+), fungsi juga dilengkapi *type hint*, *named arguments*, dan *arrow function* yang membuat kode jauh lebih aman dari bug.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **mesin pembuat kopi otomatis**. Kamu memasukkan **bahan** (parameter: jenis biji kopi, ukuran gelas), mesin memprosesnya di dalam, lalu mengeluarkan **segelas kopi jadi** (`return` value).

Kamu tidak perlu merakit ulang mesinnya setiap kali ada pelanggan pesan. Cukup tekan tombol panggil fungsi tersebut dengan bahan yang berbeda-beda!

| Bagian Analogi (Mesin Kopi) | Bagian Teknis Aslinya |
| :--- | :--- |
| Nama mesin (misal `hitungOngkir`) | Nama **function** |
| Bahan yang dimasukkan ke mesin | **Parameter / Argumen** (`$beratKg`, `$tujuan`) |
| Takaran bawaan jika tidak diisi | **Default parameter** (`$asuransi = false`) |
| Segelas kopi yang keluar dari mesin | **`return`** value |
| Label aturan: "Hanya terima angka!" | **Type hint & Return type** (`float`, `: int`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| `function sapa(nama = "Tamu") { return ... }` | `function sapa(string $nama = "Tamu"): string { return ... }` | **MIRIP (PHP punya type hint bawaan)** |
| Tidak ada *named arguments* (biasa pakai object `{ a, b }`) | Bisa panggil dengan nama parameter: `kirim(tujuan: 'BDG', berat: 2)` | **BARU & SANGAT BERGUNA di PHP 8** |
| Rest parameter: `function sum(...nums)` | Variadic: `function sum(int ...$nums)` | **SAMA** |
| Arrow function: `const kali = (x) => x * 2` | `$kali = fn(int $x): int => $x * 2;` (wajib `fn`, hanya 1 ekspresi) | **MIRIP, ada batasan 1 baris** |
| Variabel luar otomatis terbaca di dalam fungsi | Fungsi **TIDAK bisa** melihat variabel luar secara otomatis (kecuali `fn() =>` atau `use`) | **BERBEDA (Penting!)** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat Fungsi, Parameter, Nilai Default, dan `return`

```php
<?php
declare(strict_types=1);

function sapa(string $nama = 'Pengunjung'): string
{
    return "Halo, $nama!";
}

echo sapa('Budi') . "\n"; // Halo, Budi!
echo sapa() . "\n";       // Halo, Pengunjung!
```

Penjelasan:
- `declare(strict_types=1);` memastikan kalau kita mengirim angka ke parameter `string`, PHP langsung menolak dengan error (bukan mengubahnya diam-diam).
- `string $nama = 'Pengunjung'`: parameter bertipe `string` dengan nilai bawaan `'Pengunjung'`.
- `: string` setelah kurung tutup: **return type**, menjamin fungsi ini pasti mengembalikan `string` (jika fungsi tidak mengembalikan apa-apa, gunakan `: void`).

### B. Nullable Type (`?string`) dan Union Type

Jika sebuah parameter atau hasil `return` boleh bernilai `null`:

```php
<?php
function formatCatatan(?string $catatan): string
{
    return $catatan ?? 'Tidak ada catatan';
}
```
Tanda `?string` artinya: boleh `string`, boleh juga `null`.

### C. Named Arguments (PHP 8+)

Saat fungsi punya banyak parameter opsional, kita bisa memanggilnya dengan menyebut nama parameternya sehingga urutan tidak masalah dan kode lebih mudah dibaca:

```php
<?php
function kirimPaket(string $kota, int $beratKg = 1, bool $express = false): int
{
    $dasar = $beratKg * 10_000;
    return $express ? $dasar + 15_000 : $dasar;
}

// Langsung isi $kota dan $express tanpa harus mengisi $beratKg!
echo kirimPaket(kota: 'Surabaya', express: true); // 25000
```

### D. Variadic Parameter (`...$args`)

Untuk menerima jumlah argumen yang tidak terbatas:

```php
<?php
function totalBerat(float ...$daftarBerat): float
{
    $total = 0.0;
    foreach ($daftarBerat as $berat) {
        $total += $berat;
    }
    return $total;
}

echo totalBerat(1.5, 2.0, 0.5); // 4
```

### E. Passing by Value vs by Reference (`&$x`)

Secara default, PHP mengirim **salinan nilai** (*by value*) ke dalam fungsi—mengubah parameter di dalam fungsi **tidak** mengubah variabel asli di luar. Jika kamu memang sengaja ingin mengubah variabel aslinya, tambahkan `&` di depan parameter (*by reference*).

```php
<?php
function tambahSatu(int &$angka): void
{
    $angka++;
}

$nilai = 10;
tambahSatu($nilai);
echo $nilai; // 11 (variabel asli ikut berubah)
```
*(Tips: Jarang dipakai di kode modern kecuali benar-benar perlu; lebih bersih mengembalikan nilai baru lewat `return`.)*

### F. Fungsi Anonim dan Arrow Function

- **Fungsi anonim** (tanpa nama): sering dipakai sebagai *callback*. Jika butuh variabel dari luar, harus pakai `use ($var)`.
- **Arrow function (`fn`)**: ringkas untuk 1 ekspresi saja, dan **otomatis** menangkap variabel dari luar.

```php
<?php
$pajak = 0.11;

$hitungPajak = fn(int $harga): float => $harga * $pajak;
echo $hitungPajak(100_000); // 11000
```

---

## 5. Studi Kasus Utama: Kalkulator Ongkos Kirim

Kamu membuat modul kalkulator ongkos kirim yang bisa dipakai ulang untuk beberapa jenis layanan (`reguler`, `express`, `kargo`) dan mendukung diskon member.

### Tahap 1: Versi Dasar CLI (`fase1/07-kalkulator-ongkir/cli.php`)

```php
<?php
declare(strict_types=1);

function hitungOngkir(float $beratKg, string $layanan = 'reguler', bool $asuransi = false): int
{
    $tarifPerKg = match ($layanan) {
        'reguler' => 10_000,
        'express' => 18_000,
        'kargo'   => 6_000,
        default   => 10_000,
    };

    $beratBulat = (int) ceil($beratKg); // Pembulatan ke atas per kg
    $biaya = $beratBulat * $tarifPerKg;

    if ($asuransi) {
        $biaya += 5_000;
    }

    return $biaya;
}

echo "Reguler 1.2 kg          : Rp " . number_format(hitungOngkir(1.2), 0, ',', '.') . "\n";
echo "Express 2 kg + Asuransi : Rp " . number_format(hitungOngkir(beratKg: 2.0, layanan: 'express', asuransi: true), 0, ',', '.') . "\n";
```

**Tebak dulu:** Berapa ongkir untuk `hitungOngkir(1.2)` (reguler, tanpa asuransi)?

**Jawaban:** `ceil(1.2)` membulatkan ke atas menjadi `2` kg. `2 * 10.000` = **Rp 20.000**.

### Tahap 2: Versi Rapi + Fungsi Helper Format Rupiah (`fase1/07-kalkulator-ongkir/index.php`)

```php
<?php
declare(strict_types=1);

function formatRupiah(int|float $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

function hitungOngkir(
    float $beratKg,
    string $layanan = 'reguler',
    bool $asuransi = false,
    ?string $kodePromo = null
): int {
    $tarifPerKg = match ($layanan) {
        'reguler' => 10_000,
        'express' => 18_000,
        'kargo'   => 6_000,
        default   => 10_000,
    };

    $biaya = (int) ceil($beratKg) * $tarifPerKg;
    if ($asuransi) {
        $biaya += 5_000;
    }

    if ($kodePromo === 'ONGKIRHEMAT') {
        $biaya = max(0, $biaya - 10_000); // Pastikan tidak minus
    }

    return $biaya;
}

$ongkir1 = hitungOngkir(beratKg: 2.3, layanan: 'express', asuransi: true);
$ongkir2 = hitungOngkir(beratKg: 5.0, layanan: 'kargo', kodePromo: 'ONGKIRHEMAT');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kalkulator Ongkir</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-md w-full rounded-2xl shadow p-6 space-y-3">
        <h1 class="text-xl font-bold text-slate-900">Simulasi Ongkos Kirim</h1>
        <div class="p-4 bg-slate-50 rounded-xl flex justify-between">
            <span>Paket 1 (2.3 kg, Express + Asuransi)</span>
            <strong><?= formatRupiah($ongkir1) ?></strong>
        </div>
        <div class="p-4 bg-slate-50 rounded-xl flex justify-between">
            <span>Paket 2 (5 kg, Kargo + Promo)</span>
            <strong><?= formatRupiah($ongkir2) ?></strong>
        </div>
    </div>
</body>
</html>
```

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase1/07-kalkulator-ongkir/cli.php` dan `php -S localhost:8000 -t fase1/07-kalkulator-ongkir`.
- Coba kirim string `"2.5"` ke `hitungOngkir("2.5")` saat `declare(strict_types=1);` aktif—perhatikan PHP langsung memberi `TypeError` yang jelas sehingga bug tipe data langsung ketahuan!

---

## 7. Kesalahan Umum

### 1. Memakai `echo` di Dalam Fungsi Padahal Bermaksud `return`
- **Kode salah:**
  ```php
  <?php
  function tambah(int $a, int $b) {
      echo $a + $b;
  }
  $hasil = tambah(2, 3) * 10; // Hasilnya jadi 0! Karena fungsi tidak me-return angka
  ```
- **Versi benar:** Gunakan `return $a + $b;`, lalu `echo` di luar saat ingin menampilkan.

### 2. Lupa Menambahkan `strict_types=1` Saat Mengandalkan Type Hint
- **Gejala:** Tanpa `declare(strict_types=1);`, mengirim `"5"` ke parameter `int` tidak akan error, sehingga bug tipe data tersembunyi.
- **Versi benar:** Letakkan `declare(strict_types=1);` di baris pertama setiap file PHP yang punya fungsi.

### 3. Mengira Variabel Luar Otomatis Bisa Dibaca di Dalam Fungsi
- **Kode salah:**
  ```php
  <?php
  $diskon = 5000;
  function potong(int $harga): int {
      return $harga - $diskon; // Warning: Undefined variable $diskon!
  }
  ```
- **Versi benar:** Kirim `$diskon` lewat parameter fungsi: `function potong(int $harga, int $diskon): int`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Type hint + `strict_types=1` mencegah data bertipe salah masuk ke perhitungan sensitif (seperti harga atau saldo).
- **Keterkaitan:** Fungsi yang bisa dipakai ulang (`formatRupiah`, `hitungOngkir`) ini nanti akan dikelompokkan menjadi **Method** di dalam Class saat Fase 3 (OOP), dan helper di Laravel.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Kalkulator **konversi suhu & indeks massa tubuh (BMI)**.

### Level 1 (Mudah)
Buat fungsi `celciusKeFahrenheit(float $celcius): float` dengan rumus `($celcius * 9 / 5) + 32`, lalu cetak hasilnya untuk suhu `30`.

### Level 2 (Sedang)
Buat fungsi `hitungBmi(float $beratKg, float $tinggiCm): float` (ubah tinggi ke meter dulu: `$tinggiCm / 100`, rumus `berat / (tinggiM ** 2)`), lalu bulatkan 1 angka di belakang koma dengan `round(..., 1)`.

### Level 3 (Menantang)
Gabungkan dengan Materi 5: buat fungsi `kategoriBmi(float $bmi): string` memakai `match (true)`, serta fungsi variadic `rataRataSuhu(float ...$suhu): float` yang menghitung rata-rata dari berapa pun jumlah suhu yang dikirim.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: `return round($beratKg / ($tinggiM ** 2), 1);`.
- Level 3: Untuk `rataRataSuhu`, gunakan `count($suhu)` untuk pembaginya (cek jika `count($suhu) === 0` kembalikan `0.0`).

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan `echo` dan `return` di dalam sebuah fungsi?
2. Apa fungsi tanda tanya pada `?string` di parameter fungsi?
3. Apa keuntungan memakai *named arguments* saat memanggil fungsi yang punya banyak parameter?
4. Mengapa di PHP variabel di luar fungsi tidak otomatis bisa diakses di dalam `function nama() { ... }`?
5. **Jelaskan dengan kata-katamu sendiri:** Apa beda *passing by value* dan *passing by reference*?

---

## 11. Ringkasan Cepat

1. `function nama(Tipe $param = default): TipeReturn { return ...; }`
2. Selalu pasang `declare(strict_types=1);` agar type hint benar-benar ketat.
3. Gunakan `?Tipe` jika parameter atau return boleh `null`.
4. *Named arguments* memungkinkan mengisi parameter berdasarkan namanya.
5. Variadic `...$items` menerima argumen dalam jumlah tak terbatas sebagai array.
6. Arrow function `fn($x) => $x * 2` hanya 1 ekspresi dan otomatis menangkap variabel luar.
7. Fungsi yang baik menerima input lewat parameter dan mengembalikan hasil lewat `return`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
declare(strict_types=1);

function celciusKeFahrenheit(float $celcius): float
{
    return ($celcius * 9 / 5) + 32;
}

echo celciusKeFahrenheit(30) . " F\n"; // 86 F
```

### Level 2
```php
<?php
declare(strict_types=1);

function hitungBmi(float $beratKg, float $tinggiCm): float
{
    $tinggiM = $tinggiCm / 100;
    return round($beratKg / ($tinggiM ** 2), 1);
}

echo "BMI: " . hitungBmi(beratKg: 65, tinggiCm: 170) . "\n"; // 22.5
```

### Level 3
```php
<?php
declare(strict_types=1);

function kategoriBmi(float $bmi): string
{
    return match (true) {
        $bmi < 18.5 => 'Kurus',
        $bmi < 25.0 => 'Normal',
        $bmi < 30.0 => 'Berlebih',
        default     => 'Obesitas',
    };
}

function rataRataSuhu(float ...$suhu): float
{
    if (count($suhu) === 0) {
        return 0.0;
    }
    $total = 0.0;
    foreach ($suhu as $s) {
        $total += $s;
    }
    return round($total / count($suhu), 1);
}

echo kategoriBmi(22.5) . "\n";
echo "Rata-rata suhu: " . rataRataSuhu(28.5, 30.0, 31.5) . " C\n";
```

</details>

---

**Materi berikutnya:** [8. Array dan Associative Array](08-array-dan-associative-array.md)  
Kenapa urutannya begitu? Setelah tahu cara membuat fungsi untuk mengolah data, sekarang kita butuh wadah yang bisa menyimpan banyak data sekaligus—bukan hanya satu nilai per variabel.
