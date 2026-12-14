# 4. Operator

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6 (kompatibel penuh dengan PHP 8.2–8.5).  
> Dokumentasi resmi: [php.net/manual/en/language.operators.php](https://www.php.net/manual/en/language.operators.php)

---

## 1. Gambaran Besar

Menyimpan harga barang dan persentase diskon di variabel saja belum berguna kalau kita belum bisa menghitung, membandingkan, dan menggabungkannya. **Operator** adalah simbol-simbol yang menyuruh PHP melakukan operasi—mulai dari menghitung total belanja, mengecek apakah syarat promo terpenuhi, sampai menyambung teks. Di PHP, ada beberapa operator yang sangat mirip dengan JavaScript, tetapi ada juga jebakan klasik seperti perbandingan longgar (`==` vs `===`) dan penggabungan teks pakai titik (`.`) alih-alih `+`.

---

## 2. Analogi Dunia Nyata

Bayangkan seorang **kasir toko elektronik** dengan kalkulator dan daftar aturan promo di mejanya.

Operator aritmatika adalah **tombol `+`, `-`, `×`, `÷`** di kalkulatornya. Operator perbandingan adalah **timbangan & alat ukur** untuk mengecek apakah total belanja sudah mencapai syarat minimal promo. Sementara operator logika adalah **aturan gabungan**, misalnya: "Diskon berlaku JIKA member **DAN** belanja di atas 1 juta."

| Bagian Analogi (Kasir) | Bagian Teknis Aslinya |
| :--- | :--- |
| Tombol hitung di kalkulator | Operator aritmatika (`+`, `-`, `*`, `/`, `%`, `**`) |
| Menambah isi struk bertahap | Operator penugasan (`+=`, `-=`, `.=`) |
| Mengecek syarat angka/nilai | Operator perbandingan (`===`, `!==`, `>`, `<`, `<=>`) |
| Menggabungkan beberapa syarat | Operator logika (`&&`, `||`, `!`) |
| Menempelkan dua potongan teks | Operator string (`.`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| `"Halo " + "Dunia"` untuk gabung string | `"Halo " . "Dunia"` (pakai **titik `.`**) | **BERBEDA (Jebakan!)** |
| `==` vs `===` | `==` vs `===` (selalu biasakan `===`!) | **SAMA konsepnya, tapi lihat aturan PHP 8** |
| `a += 5` | `$a += 5` (ditambah `$a .= "teks"` untuk string) | **SAMA** |
| `&&`, `\|\|`, `!` | `&&`, `\|\|`, `!` (hindari `and`/`or` karena jebakan prioritas) | **SAMA** |
| `kondisi ? a : b` | `$kondisi ? $a : $b` (plus `?:` Elvis operator) | **SAMA** |
| Tidak ada operator spaceship | `$a <=> $b` (mengembalikan `-1`, `0`, atau `1`) | **BARU di PHP** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Operator Aritmatika

- `+` (tambah), `-` (kurang), `*` (kali), `/` (bagi)
- `%` (modulo / sisa bagi — misal `10 % 3` hasilnya `1`)
- `**` (pangkat — misal `2 ** 3` hasilnya `8`)

```php
<?php
$harga = 1000000;
$diskon = $harga * 0.10; // 10%
$setelahDiskon = $harga - $diskon;
echo $setelahDiskon; // 900000
```

### B. Operator Penugasan (`=`, `+=`, `.=`)

Untuk menyingkat penulisan saat memperbarui nilai variabel yang sama:

```php
<?php
$total = 100000;
$total += 25000; // Sama dengan: $total = $total + 25000;

$teks = "Total: ";
$teks .= "Rp " . $total; // Menggabungkan teks ke $teks
echo $teks; // Total: Rp 125000
```

### C. Operator Perbandingan (`==` vs `===` dan `<=>`)

> [!IMPORTANT]
> **Catatan Jujur:** Perbandingan longgar (`==`) di PHP bisa menghasilkan hasil yang mengejutkan karena **type juggling** (PHP mencoba menyamakan tipe data sebelum membandingkan).  
> Di **PHP 8**, perilaku `==` sudah diperbaiki dibanding PHP 7 (misalnya `0 == "abc"` sekarang bernilai `false`, bukan `true`). **Namun**, `"10" == 10` dan `0 == ""`? Tunggu: `0 == ""` di PHP 8 adalah `false`, tetapi `"" == false` tetap `true` dan `"10" == 10` tetap `true`!  
> **Aturan emas:** Selalu pakai **`===`** (identik: nilai **dan** tipe harus sama) dan **`!==`**, kecuali kamu memang sengaja ingin menyamakan tipe.

```php
<?php
var_dump("10" == 10);   // bool(true)  -> bahaya kalau tidak sengaja
var_dump("10" === 10);  // bool(false) -> aman dan akurat!
var_dump(5 <=> 10);     // int(-1) (kiri lebih kecil)
var_dump(10 <=> 10);    // int(0)  (sama)
var_dump(15 <=> 10);    // int(1)  (kiri lebih besar)
```

Operator `<=>` (*spaceship*) sangat berguna nanti saat kita mengurutkan data!

### D. Operator Logika (`&&`, `||`, `!` vs `and`, `or`)

Gunakan `&&` (DAN), `||` (ATAU), dan `!` (TIDAK), sama seperti di JavaScript.

**Jebakan:** PHP juga punya kata kunci `and` dan `or`, tetapi prioritas eksekusinya **lebih rendah daripada `=`**!

```php
<?php
$hasil = false || true; // $hasil = true
$jebakan = false or true; // PHP membaca: ($jebakan = false) or true -> $jebakan jadi false!
var_dump($hasil, $jebakan);
```

Jadi **selalu gunakan `&&` dan `||`**, jangan `and`/`or`.

### E. Penggabungan String (`.`) & Increment (`++` / `--`)

- Di PHP, `+` **khusus untuk angka**. Jika kamu menulis `"10" + "20"`, PHP mengubahnya jadi angka dan menghasilkan `30`, bukan `"1020"`. Untuk menyambung teks, selalu pakai titik `.`.
- `++$i` menambah nilai dulu baru mengembalikan nilai; `$i++` mengembalikan nilai dulu baru menambah.

### F. Operator Ternary (`?:`), Elvis (`?:`), dan Null Coalescing (`??`)

```php
<?php
$umur = 20;
$status = ($umur >= 17) ? "Dewasa" : "Anak";

$namaInput = "";
$namaElvis = $namaInput ?: "Anonim"; // Jika kosong/falsy, pakai "Anonim"

$diskon = null;
$pakaiDiskon = $diskon ?? 0; // Jika null/belum ada, pakai 0
```

Perbedaan penting: `?:` mengecek apakah nilainya *falsy* (`""`, `0`, `null`, `false`), sedangkan `??` **hanya** mengecek apakah nilainya `null` atau belum didefinisikan.

---

## 5. Studi Kasus Utama: Promo Toko Elektronik

Sebuah toko elektronik mengadakan promo akhir tahun untuk pembelian laptop: harga awal Rp 8.000.000, diskon member 10%, ditambah PPN 11%, dan bisa dicicil 12 bulan. Pembeli berhak mendapat **bonus tas** jika member **dan** belanja setelah diskon minimal Rp 5.000.000.

### Tahap 1: Versi CLI (`fase1/04-promo-elektronik/cli.php`)

```php
<?php
declare(strict_types=1);

$hargaAwal = 8_000_000; // PHP mendukung garis bawah pemisah ribuan agar mudah dibaca
$isMember = true;
$persenDiskon = $isMember ? 10 : 0;

$nilaiDiskon = $hargaAwal * ($persenDiskon / 100);
$hargaSetelahDiskon = $hargaAwal - $nilaiDiskon;
$pajak = $hargaSetelahDiskon * 0.11;
$totalBayar = $hargaSetelahDiskon + $pajak;
$cicilanPerBulan = $totalBayar / 12;

$dapatBonusTas = $isMember && ($hargaSetelahDiskon >= 5_000_000);

echo "Harga Awal    : Rp " . number_format($hargaAwal, 0, ',', '.') . "\n";
echo "Diskon ($persenDiskon%)  : Rp " . number_format($nilaiDiskon, 0, ',', '.') . "\n";
echo "PPN (11%)     : Rp " . number_format($pajak, 0, ',', '.') . "\n";
echo "Total Bayar   : Rp " . number_format($totalBayar, 0, ',', '.') . "\n";
echo "Cicilan 12x   : Rp " . number_format($cicilanPerBulan, 0, ',', '.') . "/bln\n";
echo "Bonus Tas     : " . ($dapatBonusTas ? "Ya" : "Tidak") . "\n";
```

Jalankan: `php fase1/04-promo-elektronik/cli.php`

**Tebak dulu:** Berapa nilai `$totalBayar` dan apakah pembeli mendapat bonus tas?

**Jawaban:** Harga setelah diskon 10% = Rp 7.200.000. Ditambah PPN 11% (Rp 792.000) = **Rp 7.992.000**. Karena member `true` dan `7.200.000 >= 5.000.000`, pembeli **mendapat bonus tas (`Ya`)**.

### Tahap 2: Versi Web (`fase1/04-promo-elektronik/index.php`)

```php
<?php
declare(strict_types=1);

$produk = "Laptop Pro 14";
$hargaAwal = 8_000_000;
$isMember = true;
$voucherTambahan = null;

$diskonMember = $isMember ? ($hargaAwal * 0.10) : 0;
$potonganVoucher = $voucherTambahan ?? 0;

$subtotal = $hargaAwal - $diskonMember - $potonganVoucher;
$ppn = $subtotal * 0.11;
$grandTotal = $subtotal + $ppn;
$cicilan12 = $grandTotal / 12;
$bonusTas = $isMember && ($subtotal >= 5_000_000);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Promo Toko Elektronik</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-md w-full rounded-2xl shadow p-6 space-y-4">
        <h1 class="text-xl font-bold text-slate-900">Rincian Promo: <?= $produk ?></h1>
        <div class="text-sm space-y-2 border-y py-4">
            <div class="flex justify-between"><span>Harga Normal</span><span>Rp <?= number_format($hargaAwal, 0, ',', '.') ?></span></div>
            <div class="flex justify-between text-emerald-600"><span>Diskon Member (10%)</span><span>- Rp <?= number_format($diskonMember, 0, ',', '.') ?></span></div>
            <div class="flex justify-between"><span>PPN (11%)</span><span>Rp <?= number_format($ppn, 0, ',', '.') ?></span></div>
            <div class="flex justify-between font-bold text-base pt-2 border-t">
                <span>Total Bayar</span>
                <span>Rp <?= number_format($grandTotal, 0, ',', '.') ?></span>
            </div>
            <div class="flex justify-between text-slate-500">
                <span>Simulasi Cicilan 12x</span>
                <span>Rp <?= number_format($cicilan12, 0, ',', '.') ?> / bulan</span>
            </div>
        </div>
        <p class="text-sm font-medium <?= $bonusTas ? 'text-indigo-600' : 'text-slate-500' ?>">
            Status Bonus Tas: <?= $bonusTas ? 'Selamat! Anda dapat Tas Laptop Gratis' : 'Belum memenuhi syarat' ?>
        </p>
    </div>
</body>
</html>
```

---

## 6. Cek di Browser / Terminal

- Jalankan `php -S localhost:8000` di folder `fase1/04-promo-elektronik`, buka `http://localhost:8000`.
- Coba ubah `$isMember = false;` di kode, simpan, lalu refresh browser untuk melihat perubahan diskon, cicilan, dan status bonus tas secara langsung.

---

## 7. Kesalahan Umum

### 1. Memakai `+` untuk Menggabungkan String
- **Kode salah:**
  ```php
  <?php
  $a = "Rp ";
  $b = "5000";
  echo $a + $b;
  ```
- **Gejala:** Di PHP 8 muncul `Fatal error: Uncaught TypeError: Unsupported operand types: string + string`.
- **Versi benar:** `echo $a . $b;`

### 2. Memakai `=` (Penugasan) di Dalam Kondisi, Bukan `===`
- **Kode salah:**
  ```php
  <?php
  $status = "batal";
  var_dump($status = "lunas"); // Ini malah MENGGANTI isi $status jadi "lunas"!
  ```
- **Gejala:** Nilai variabel berubah tanpa disadari dan kondisinya selalu dianggap benar.
- **Versi benar:** `var_dump($status === "lunas");`

### 3. Mengandalkan `==` untuk Cek Angka dan String
- **Kode salah:**
  ```php
  <?php
  $kode = "007";
  var_dump($kode == 7); // true! Padahal "007" !== 7
  ```
- **Gejala:** String `"007"` dianggap sama dengan angka `7`.
- **Versi benar:** Gunakan `$kode === "007"`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Di dunia nyata (misalnya validasi token, PIN, atau role), memakai `==` bisa membuka celah logika (*type juggling attack*). Selalu gunakan `===`.
- **Keterkaitan:** Operator perbandingan dan logika dari materi ini adalah "bahan bakar" utama untuk membuat percabangan `if / else / match` di Materi 5.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Pembagian **patungan tagihan makan** di restoran.

### Level 1 (Mudah)
Hitung patungan makan untuk 4 orang dengan total tagihan `240000` dan biaya layanan `10%`, lalu cetak hasil per orang di terminal.

### Level 2 (Sedang)
Tambahkan aturan: jika jumlah orang `>= 5` **dan** total tagihan `>= 300000`, beri diskon `50000` sebelum dibagi rata. Gunakan operator ternary untuk menentukan apakah dapat diskon atau tidak.

### Level 3 (Menantang)
Buat skrip yang menerima variabel `$totalMakan`, `$jumlahOrang`, `$pakaiTip` (`bool`), dan `$kodePromo` (`string|null`). Jika `$kodePromo` adalah `null`, potongan `0` (pakai `??`). Jika `$pakaiTip` bernilai `true`, tambah 5% dari total. Tampilkan rincian lengkap beserta sisa pembagian (modulo) jika dibulatkan ke ribuan terdekat.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `$total = 240000 * 1.10; $perOrang = $total / 4;`.
- Level 2: `$diskon = ($orang >= 5 && $tagihan >= 300000) ? 50000 : 0;`.
- Level 3: Gunakan `??` untuk `$kodePromo`, dan `%` untuk sisa bagi.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan hasil `"10" + "20"` di JavaScript dan di PHP?
2. Mengapa `$x = false or true;` menghasilkan `$x` bernilai `false`, bukan `true`?
3. Kapan sebaiknya memakai `===` dibanding `==`?
4. Apa perbedaan `?:` dan `??`?
5. **Jelaskan dengan kata-katamu sendiri:** Apa fungsi operator modulo (`%`) dan berikan satu contoh kegunaannya sehari-hari.

---

## 11. Ringkasan Cepat

1. Gabung string pakai titik (`.`), bukan `+`.
2. Tambah/gabung ke variabel sendiri: `+=`, `-=`, `.=`.
3. **Selalu pakai `===` dan `!==`** untuk menghindari jebakan *type juggling*.
4. Gunakan `&&`, `||`, `!` (jangan `and`/`or`).
5. `$a <=> $b` menghasilkan `-1`, `0`, atau `1`.
6. Ternary `$kondisi ? $a : $b` untuk kondisi singkat; `??` untuk nilai cadangan jika `null`.
7. Pemisah angka `1_000_000` boleh dipakai agar angka besar mudah dibaca.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
$tagihan = 240_000;
$layanan = $tagihan * 0.10;
$total = $tagihan + $layanan;
$perOrang = $total / 4;
echo "Per orang: Rp " . number_format($perOrang, 0, ',', '.') . "\n";
```

### Level 2
```php
<?php
$orang = 5;
$tagihan = 350_000;
$diskon = ($orang >= 5 && $tagihan >= 300_000) ? 50_000 : 0;
$perOrang = ($tagihan - $diskon) / $orang;
echo "Diskon: Rp $diskon | Bayar/orang: Rp $perOrang\n";
```

### Level 3
```php
<?php
$totalMakan = 415_000;
$jumlahOrang = 4;
$pakaiTip = true;
$kodePromo = null;

$potongan = ($kodePromo ?? '') === 'HEMAT' ? 25_000 : 0;
$tip = $pakaiTip ? ($totalMakan * 0.05) : 0;
$grandTotal = $totalMakan - $potongan + $tip;
$perOrang = (int) ($grandTotal / $jumlahOrang);
$sisa = (int) $grandTotal % $jumlahOrang;

echo "Grand Total: Rp $grandTotal\n";
echo "Per Orang  : Rp $perOrang (sisa pembulatan: Rp $sisa)\n";
```

</details>

---

**Materi berikutnya:** [5. If, Else, Switch, dan Match](05-if-else-switch-dan-match.md)  
Kenapa urutannya begitu? Setelah bisa membandingkan kondisi dengan operator, sekarang kita akan mengarahkan alur program agar bisa mengambil keputusan yang berbeda-beda tergantung situasi.
