# 12. Ujian Fase 1: PHP Fundamental

> **Fase 1: PHP Fundamental**  
> **Standar Lulus:** Bisa menulis program PHP dasar tanpa *googling* tiap baris.  
> **Aturan main:** Kerjakan tanpa membuka catatan atau kunci jawaban terlebih dahulu. Gunakan `php -l` dan `php` di terminal untuk menguji kodemu sendiri.

---

## Bagian A: 8 Soal Campuran (Konsep, Output, & Cari Bug)

### Soal 1 (Cara Kerja PHP)
Temanmu mengirim file `profil.php` via WhatsApp. Kamu menyimpannya di folder `Downloads`, lalu mengklik dua kali file tersebut sehingga terbuka di Chrome dengan alamat `file:///C:/Users/kamu/Downloads/profil.php`. Kenapa kode `<?php echo "Halo"; ?>` tidak muncul sebagai `"Halo"`, melainkan hilang atau tampil mentah?

### Soal 2 (Syntax & Case Sensitivity)
Apa output dari kode berikut (atau error apa yang muncul)? Jelaskan!
```php
<?php
$Nama = "Rina";
ECHO "Halo $nama";
```

### Soal 3 (Tipe Data & Operator)
Apa hasil dari masing-masing `var_dump()` berikut di PHP 8?
```php
<?php
$a = "10" === 10;
$b = "10" == 10;
$c = null ?? "Cadangan";
$d = 0 ?: "Cadangan";
var_dump($a, $b, $c, $d);
```

### Soal 4 (Temukan Bug pada `switch`)
Mengapa kode di bawah selalu mencetak `Rp 30.000` meskipun `$ukuran` bernilai `'S'`? Perbaiki dengan `match`!
```php
<?php
$ukuran = 'S';
switch ($ukuran) {
    case 'S':
        $harga = 15000;
    case 'M':
        $harga = 20000;
    case 'L':
        $harga = 30000;
}
echo "Rp $harga";
```

### Soal 5 (Looping & Array)
Apa output dari kode berikut?
```php
<?php
$buah = ['Apel', 'Jeruk', 'Mangga', 'Pisang'];
foreach ($buah as $idx => $nama) {
    if ($idx === 1) {
        continue;
    }
    if ($idx === 3) {
        break;
    }
    echo "$idx:$nama ";
}
```

### Soal 6 (Array: Pass by Value)
Apa yang tercetak oleh `count($angka)` pada baris terakhir? Kenapa?
```php
<?php
function tambahAngka(array $list, int $baru): void
{
    $list[] = $baru;
}

$angka = [1, 2, 3];
tambahAngka($angka, 4);
echo count($angka);
```

### Soal 7 (Function & Strict Types)
Apa yang terjadi jika file ini dijalankan?
```php
<?php
declare(strict_types=1);

function kaliDua(int $n): int
{
    return $n * 2;
}

echo kaliDua("5");
```

### Soal 8 (String Manipulation)
Tuliskan 1–2 baris PHP untuk mengubah string `"  BELAJAR php DASAR  "` menjadi `"belajar-php-dasar"`.

---

## Bagian B: 2 Tantangan Kode (Tanpa Kerangka Kode!)

Buatlah program berikut dari halaman kosong. **Tidak ada kerangka kode**—rancang sendiri struktur, fungsi, dan variabelnya dengan rapi.

### Tantangan 1 (CLI): Sistem Kasir Tiket Kereta Api
Buat file `ujian_kereta.php` yang berjalan di terminal untuk menghitung total pembayaran tiket kereta:
1. Gunakan `declare(strict_types=1);`.
2. Buat fungsi `hitungHargaTiket(...)` yang menerima:
   - `kelas` (`'Ekonomi'`, `'Bisnis'`, atau `'Eksekutif'`) — tarif dasar masing-masing: `120000`, `250000`, `400000`.
   - `jumlahPenumpang` (`int`, minimal 1).
   - `isAnakAtauLansia` (`bool`, default `false`) — jika `true`, mendapat diskon `20%` dari total sebelum pajak/biaya admin.
   - `kodePromo` (`?string`, default `null`) — jika bernilai `'KERETAHEMAT'`, potongan langsung `30000` (pastikan total tidak minus!).
3. Tambahkan biaya admin flat `Rp 7.500` per transaksi.
4. Buat minimal 3 contoh pemanggilan (termasuk memakai *named arguments*) dan cetak rincian struk rapi menggunakan `number_format()`.

### Tantangan 2 (Web HTML + PHP): Rekap Tagihan Listrik Kos
Buat file `ujian_kos.php` yang dijalankan lewat `php -S localhost:8000` untuk menampilkan laporan tagihan listrik penghuni kos:
1. Siapkan minimal 5 data kamar dalam array asosiatif bersarang, masing-masing berisi: `kamar` (misal `'A1'`), `penghuni` (string), `kwh` (int/float), dan `telat` (bool).
2. Buat fungsi-fungsi pembantu:
   - Menghitung biaya listrik: tarif Rp `1.500` per kWh.
   - Jika `telat === true`, tambah denda Rp `25.000`.
   - Format rupiah (`Rp ...`).
3. Tampilkan dalam **tabel HTML** yang rapi (boleh pakai Tailwind CDN): No Kamar, Nama Penghuni, Pemakaian (kWh), Status (Tepat Waktu / Telat dengan warna berbeda), dan Total Tagihan.
4. Di atas atau bawah tabel, tampilkan ringkasan: **Total Pemasukan Kos** dan **Kamar dengan Pemakaian Tertinggi**.

---

## Rubrik Penilaian Mandiri

| Kriteria | Bobot | Indikator Lulus |
| :--- | :---: | :--- |
| **Kebenaran Logika & Output** | 35% | Semua perhitungan diskon, denda, dan total akurat; tidak ada pembagian nol atau hasil minus. |
| **Kualitas Kode PHP Modern** | 25% | Memakai `declare(strict_types=1);`, type hint & return type jelas, memakai `===` dan `match`. |
| **Struktur & Fungsi** | 20% | Logika dipecah menjadi fungsi yang jelas (tidak menumpuk semua di satu blok). |
| **Kerapian & Standar (PSR-12)** | 20% | Penamaan variabel/fungsi jelas, indentasi 4 spasi, file PHP murni tanpa `?>`, bebas *warning/notice*. |

**Skor minimal lulus:** 75% (dan semua soal Bagian A terjawab benar minimal 6 dari 8).

---

## Kunci Jawaban & Contoh Solusi Pembanding

<details>
<summary>🔑 Kunci Jawaban Bagian A (Soal 1–8)</summary>

1. **Soal 1:** Karena file `.php` dibuka langsung dari hardisk (`file:///`) tanpa melewati web server dan mesin PHP. PHP harus dijalankan lewat `php -S localhost:8000` agar diproses menjadi HTML.
2. **Soal 2:** `ECHO` tetap jalan (tidak *case-sensitive*), tetapi `$nama` memicu `Warning: Undefined variable $nama` karena variabel bersifat *case-sensitive* (`$Nama` ≠ `$nama`).
3. **Soal 3:** `$a` = `false` (beda tipe), `$b` = `true` (longgar), `$c` = `"Cadangan"` (karena `null`), `$d` = `"Cadangan"` (karena `0` dianggap *falsy* oleh `?:`).
4. **Soal 4:** Lupa `break;` di tiap `case`, sehingga eksekusi jatuh sampai `case 'L'`. Perbaikan:
   ```php
   $harga = match ($ukuran) {
       'S' => 15000,
       'M' => 20000,
       'L' => 30000,
       default => 0,
   };
   ```
5. **Soal 5:** `0:Apel 2:Mangga ` (indeks 1 dilewati oleh `continue`, indeks 3 menghentikan loop dengan `break`).
6. **Soal 6:** `3`. Karena array di PHP dikirim *by value* (disalin), jadi `$list[] = 4` hanya mengubah salinan di dalam fungsi, tidak mengubah `$angka` di luar.
7. **Soal 7:** `Fatal error: Uncaught TypeError` karena `strict_types=1` aktif dan `"5"` adalah `string`, bukan `int`.
8. **Soal 8:**
   ```php
   $hasil = str_replace(' ', '-', strtolower(trim("  BELAJAR php DASAR  ")));
   ```

</details>

<details>
<summary>🔑 Contoh Solusi Pembanding Bagian B (Tantangan 1 & 2)</summary>

### Solusi Tantangan 1 (`ujian_kereta.php`)
```php
<?php
declare(strict_types=1);

function formatRupiah(int|float $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

function hitungHargaTiket(
    string $kelas,
    int $jumlahPenumpang = 1,
    bool $isAnakAtauLansia = false,
    ?string $kodePromo = null
): int {
    $tarif = match ($kelas) {
        'Ekonomi'   => 120_000,
        'Bisnis'    => 250_000,
        'Eksekutif' => 400_000,
        default     => 120_000,
    };

    $subtotal = $tarif * max(1, $jumlahPenumpang);

    if ($isAnakAtauLansia) {
        $subtotal = (int) ($subtotal * 0.8); // Diskon 20%
    }

    if ($kodePromo === 'KERETAHEMAT') {
        $subtotal = max(0, $subtotal - 30_000);
    }

    return $subtotal + 7_500; // Biaya admin
}

echo "1. Ekonomi (2 org)               : " . formatRupiah(hitungHargaTiket('Ekonomi', 2)) . "\n";
echo "2. Bisnis (1 org, Lansia)        : " . formatRupiah(hitungHargaTiket(kelas: 'Bisnis', isAnakAtauLansia: true)) . "\n";
echo "3. Eksekutif (2 org + Promo)     : " . formatRupiah(hitungHargaTiket(kelas: 'Eksekutif', jumlahPenumpang: 2, kodePromo: 'KERETAHEMAT')) . "\n";
```

### Solusi Tantangan 2 (`ujian_kos.php`)
```php
<?php
declare(strict_types=1);

const TARIF_PER_KWH = 1_500;
const DENDA_TELAT = 25_000;

$daftarKamar = [
    ['kamar' => 'A1', 'penghuni' => 'Bagas',  'kwh' => 110, 'telat' => false],
    ['kamar' => 'A2', 'penghuni' => 'Sinta',  'kwh' => 145, 'telat' => true],
    ['kamar' => 'B1', 'penghuni' => 'Doni',   'kwh' => 85,  'telat' => false],
    ['kamar' => 'B2', 'penghuni' => 'Maya',   'kwh' => 160, 'telat' => false],
    ['kamar' => 'C1', 'penghuni' => 'Reza',   'kwh' => 95,  'telat' => true],
];

function hitungTagihan(int|float $kwh, bool $telat): int
{
    $dasar = (int) ($kwh * TARIF_PER_KWH);
    return $telat ? $dasar + DENDA_TELAT : $dasar;
}

function rupiah(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

$totalPemasukan = 0;
$kamarBoros = $daftarKamar[0];

foreach ($daftarKamar as $item) {
    $totalPemasukan += hitungTagihan($item['kwh'], $item['telat']);
    if ($item['kwh'] > $kamarBoros['kwh']) {
        $kamarBoros = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Tagihan Listrik Kos</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-3xl mx-auto space-y-6">
        <h1 class="text-2xl font-bold text-slate-900">Rekap Tagihan Listrik Kos</h1>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-xs text-slate-500">Total Pemasukan Kos</p>
                <p class="text-2xl font-bold text-indigo-600"><?= rupiah($totalPemasukan) ?></p>
            </div>
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-xs text-slate-500">Pemakaian Tertinggi</p>
                <p class="text-lg font-bold text-slate-900">
                    Kamar <?= $kamarBoros['kamar'] ?> (<?= $kamarBoros['penghuni'] ?>) — <?= $kamarBoros['kwh'] ?> kWh
                </p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-800 text-white">
                    <tr>
                        <th class="px-4 py-3">Kamar</th>
                        <th class="px-4 py-3">Penghuni</th>
                        <th class="px-4 py-3">Pemakaian</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Total Tagihan</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($daftarKamar as $item): ?>
                        <?php $tagihan = hitungTagihan($item['kwh'], $item['telat']); ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold"><?= $item['kamar'] ?></td>
                            <td class="px-4 py-3"><?= $item['penghuni'] ?></td>
                            <td class="px-4 py-3"><?= $item['kwh'] ?> kWh</td>
                            <td class="px-4 py-3">
                                <?php if ($item['telat']): ?>
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-red-100 text-red-700 font-semibold">Telat (+Denda)</span>
                                <?php else: ?>
                                    <span class="px-2 py-0.5 text-xs rounded-full bg-emerald-100 text-emerald-700 font-semibold">Tepat Waktu</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-semibold"><?= rupiah($tagihan) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
```

</details>

---

# Penutup Fase 1: PHP Fundamental

Selamat! Kamu baru saja menyelesaikan seluruh materi, praktik, dan ujian **Fase 1**.

## Rangkuman Fase 1
Di Fase 1, kamu sudah membangun fondasi terpenting sebagai programmer PHP:
- Memahami cara kerja PHP sebagai bahasa **sisi server** (request -> server -> PHP -> HTML -> browser) serta menjalankannya di CLI maupun `php -S`.
- Menguasai sintaks dasar (`<?php`, `echo`, `<?= ?>`, `;`), variabel (`$`), tipe data, konstanta, dan `declare(strict_types=1)`.
- Menggunakan operator secara aman (`===` dibanding `==`, `.` untuk string, `??` untuk nilai cadangan).
- Mengatur alur program dengan `if/elseif/else`, `match`, `for`, `while`, dan `foreach`.
- Membungkus logika ke dalam **function** modern (type hint, default, named arguments, arrow function) serta mengolah **array** dan **string** (`mb_*`, `explode`/`implode`, `str_contains`).

## Daftar Periksa "Standar Lulus" Fase 1
Centang semua poin di bawah sebelum lanjut ke Fase 2:
- [ ] Bisa menjalankan skrip PHP di terminal (`php file.php`) dan web (`php -S localhost:8000`) tanpa bingung lagi soal klik dua kali.
- [ ] Terbiasa menulis `;`, `$variabel`, dan tidak menutup file PHP murni dengan `?>`.
- [ ] Otomatis memakai `===` dan `!==` alih-alih `==`.
- [ ] Bisa membuat `match` tanpa lupa `;` dan tahu kenapa `match` lebih aman dari `switch`.
- [ ] Lancar menulis `foreach ($arr as $key => $val)` dan menghasilkan tabel HTML darinya.
- [ ] Paham bahwa array di PHP disalin saat dioper (*by value*).
- [ ] Bisa membuat fungsi dengan `declare(strict_types=1);`, type hint, dan return type tanpa *googling* setiap baris.

## Kesalahan yang Paling Sering Terjadi di Fase 1
1. Membuka file `.php` langsung lewat `file:///` sehingga kode PHP tidak dieksekusi.
2. Lupa tanda `$` pada variabel atau lupa `;` di akhir baris.
3. Memakai `+` untuk menggabungkan string (padahal harus `.`).
4. Memakai `==` yang memicu jebakan *type juggling*.
5. Mengira array di PHP bersifat *pass by reference* seperti JavaScript.

## Apa yang Akan Dipelajari di Fase 2 (PHP Intermediate)?
Di **Fase 2**, kita mulai membuat aplikasi web yang benar-benar **interaktif** dan **modular**:
- **Array Multidimensi** dan **Array Functions** (`array_map`, `array_filter`, `array_reduce`).
- **Scope**, `include`/`require` (memecah header/footer ke file terpisah).
- **Superglobals** (`$_GET`, `$_POST`, `$_SERVER`), **Form Handling** (sticky form, PRG, dan proteksi **XSS** dengan `htmlspecialchars`).
- **Validasi Input** di server dan **File Handling** (menyimpan & membaca data JSON/CSV) sampai membangun **aplikasi CRUD pertama tanpa database**.

---

Ketik **"lanjut"** atau **"lanjut fase 2"** jika kamu sudah siap masuk ke **Fase 2: PHP Intermediate**!
