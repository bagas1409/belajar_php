# 5. If, Else, Switch, dan Match

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6 (`match` tersedia sejak PHP 8.0).  
> Dokumentasi resmi: [php.net/manual/en/language.control-structures.php](https://www.php.net/manual/en/language.control-structures.php)

---

## 1. Gambaran Besar

Program yang selalu berjalan lurus dari atas ke bawah tidak akan bisa menangani aturan bisnis nyata—seperti membedakan harga tiket anak-anak dan dewasa, atau memberi tarif khusus di akhir pekan. Kita butuh **percabangan** (*conditional*) agar PHP bisa memilih jalur eksekusi yang tepat sesuai kondisi. Di materi ini, selain `if`/`elseif`/`else` dan `switch` yang mungkin sudah akrab dari JavaScript, kamu akan mengenal **`match`**—fitur modern PHP 8 yang jauh lebih rapi dan aman dari jebakan lupa `break`.

---

## 2. Analogi Dunia Nyata

Bayangkan **loket tiket bioskop**. Kasir memeriksa kartu identitas atau pilihan studionya: "Kalau umur di bawah 12 tahun, harga anak-anak; kalau hari Sabtu/Minggu, pakai tarif akhir pekan; selain itu tarif biasa."

`if/elseif/else` seperti kasir yang mengecek aturan **satu per satu dari atas ke bawah**. `switch` seperti **papan tombol pilihan studio** (tombol 1 = Reguler, tombol 2 = IMAX). Sedangkan `match` seperti **mesin pencocok otomatis modern** yang langsung mengembalikan harga pas tanpa risiko tombolnya nyangkut ke pilihan di bawahnya.

| Bagian Analogi (Loket Bioskop) | Bagian Teknis Aslinya |
| :--- | :--- |
| Daftar syarat berurutan (jika... jika tidak...) | `if` / `elseif` / `else` |
| Papan pilihan dengan banyak cabang | `switch` |
| Mesin pencocok nilai modern yang langsung keluar hasilnya | `match` (PHP 8+) |
| Harga cadangan kalau tidak ada yang cocok | `else` atau `default` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| `if (...) { ... } else if (...) { ... }` | `if (...) { ... } elseif (...) { ... }` (digabung `elseif` sesuai PSR-12) | **MIRIP** |
| `switch (x) { case 1: ... break; }` | Sama persis: `switch ($x) { case 1: ... break; }` (pakai `==`) | **SAMA (termasuk jebakan lupa `break`)** |
| Tidak ada `match` bawaan di JS | `match ($x) { 1 => ..., default => ... };` (pakai `===`, tanpa `break`) | **BARU & LEBIH AMAN di PHP 8** |
| `kondisi ? a : b` | `$kondisi ? $a : $b` | **SAMA** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `if`, `elseif`, dan `else`

```php
<?php
$usia = 10;

if ($usia < 12) {
    echo "Tiket Anak-anak";
} elseif ($usia >= 60) {
    echo "Tiket Lansia";
} else {
    echo "Tiket Dewasa";
}
```

Output: `Tiket Anak-anak`

Aturan penting:
- PHP mengecek dari atas ke bawah. Begitu satu kondisi `true`, blok di bawahnya **tidak dicek lagi**.
- Di standar penulisan PHP (PSR-12), tulis **`elseif`** (satu kata), bukan `else if`.

### B. Ternary Singkat

Untuk pilihan dua arah yang sederhana, ternary membuat kode lebih ringkas:

```php
<?php
$hari = "Sabtu";
$isWeekend = ($hari === "Sabtu" || $hari === "Minggu");
$label = $isWeekend ? "Akhir Pekan" : "Hari Kerja";
```

### C. `switch` dan Jebakan Lupa `break`

`switch` cocok untuk membandingkan **satu variabel** terhadap banyak nilai tetap. **Hati-hati:** jika lupa menulis `break;`, eksekusi akan terus jatuh (*fall-through*) ke `case` di bawahnya! Selain itu, `switch` membandingkan dengan `==` (longgar).

```php
<?php
$studio = "IMAX";

switch ($studio) {
    case "Reguler":
        $biayaTambahan = 0;
        break;
    case "IMAX":
        $biayaTambahan = 35000;
        break;
    case "Premiere":
        $biayaTambahan = 60000;
        break;
    default:
        $biayaTambahan = 0;
}
echo $biayaTambahan; // 35000
```

### D. `match` (PHP 8+) — Pengganti `switch` yang Modern

`match` menyelesaikan semua kelemahan `switch`:
1. **Mengembalikan nilai langsung** (bisa disimpan ke variabel).
2. **Tidak butuh `break`** (tidak pernah *fall-through*).
3. **Perbandingan ketat (`===`)**, bukan `==`.
4. Bisa menggabungkan beberapa nilai dengan koma (misal `'Sabtu', 'Minggu' => ...`).
5. **Wajib ditutup titik koma `;`** di akhir kurung kurawal karena ini sebuah ekspresi.

```php
<?php
$studio = "IMAX";

$biayaTambahan = match ($studio) {
    'Reguler' => 0,
    'IMAX' => 35_000,
    'Premiere' => 60_000,
    default => 0,
};

echo $biayaTambahan; // 35000
```

> [!NOTE]
> Jika nilai `$studio` tidak cocok dengan satu pun cabang dan tidak ada `default`, `match` akan melempar error `UnhandledMatchError`—ini bagus karena bug langsung ketahuan, bukan diam-diam lolos!

---

## 5. Studi Kasus Utama: Harga Tiket Bioskop

Kamu membuat sistem penentu harga tiket bioskop dengan aturan:
- Harga dasar hari kerja (Senin–Jumat): Rp 40.000; akhir pekan (Sabtu–Minggu): Rp 55.000.
- Anak-anak (usia `< 12`) mendapat diskon Rp 10.000.
- Tambahan studio: `Reguler` (+0), `IMAX` (+35.000), `Premiere` (+60.000).

### Tahap 1: Versi CLI (`fase1/05-tiket-bioskop/cli.php`)

```php
<?php
declare(strict_types=1);

$hari = 'Sabtu';
$usia = 10;
$studio = 'IMAX';

$hargaDasar = match ($hari) {
    'Sabtu', 'Minggu' => 55_000,
    default => 40_000,
};

if ($usia < 12) {
    $diskonUsia = 10_000;
} elseif ($usia >= 60) {
    $diskonUsia = 5_000;
} else {
    $diskonUsia = 0;
}

$tambahanStudio = match ($studio) {
    'Reguler' => 0,
    'IMAX' => 35_000,
    'Premiere' => 60_000,
    default => 0,
};

$totalHarga = $hargaDasar - $diskonUsia + $tambahanStudio;

echo "Hari    : $hari\n";
echo "Usia    : $usia tahun\n";
echo "Studio  : $studio\n";
echo "Total   : Rp " . number_format($totalHarga, 0, ',', '.') . "\n";
```

**Tebak dulu:** Dengan `$hari = 'Sabtu'`, `$usia = 10`, dan `$studio = 'IMAX'`, berapa total harga tiketnya?

**Jawaban:** `55.000 - 10.000 + 35.000` = **Rp 80.000**.

### Tahap 2: Versi Web (`fase1/05-tiket-bioskop/index.php`)

```php
<?php
declare(strict_types=1);

$hari = 'Minggu';
$usia = 22;
$studio = 'Premiere';

$hargaDasar = match ($hari) {
    'Sabtu', 'Minggu' => 55_000,
    default => 40_000,
};

$kategoriUsia = match (true) {
    $usia < 12 => 'Anak-anak (Diskon Rp 10.000)',
    $usia >= 60 => 'Lansia (Diskon Rp 5.000)',
    default => 'Dewasa (Normal)',
};

$diskon = match (true) {
    $usia < 12 => 10_000,
    $usia >= 60 => 5_000,
    default => 0,
};

$biayaStudio = match ($studio) {
    'Reguler' => 0,
    'IMAX' => 35_000,
    'Premiere' => 60_000,
    default => 0,
};

$total = $hargaDasar - $diskon + $biayaStudio;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tiket Bioskop</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-zinc-900 text-zinc-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-zinc-800 max-w-sm w-full rounded-2xl p-6 border border-zinc-700 space-y-4">
        <h1 class="text-xl font-bold text-amber-400">Tiket Bioskop</h1>
        <div class="text-sm space-y-2 border-y border-zinc-700 py-4">
            <div class="flex justify-between"><span>Hari</span><span><?= $hari ?></span></div>
            <div class="flex justify-between"><span>Kategori</span><span><?= $kategoriUsia ?></span></div>
            <div class="flex justify-between"><span>Studio</span><span><?= $studio ?></span></div>
        </div>
        <div class="flex justify-between text-lg font-bold">
            <span>Total Bayar</span>
            <span class="text-amber-400">Rp <?= number_format($total, 0, ',', '.') ?></span>
        </div>
    </div>
</body>
</html>
```

*(Bonus trik keren: `match (true)` bisa dipakai untuk mencocokkan kondisi boolean seperti `$usia < 12`!)*

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase1/05-tiket-bioskop/cli.php` untuk cek cepat di terminal.
- Jalankan `php -S localhost:8000 -t fase1/05-tiket-bioskop`, lalu ubah-ubah `$hari`, `$usia`, dan `$studio` untuk menguji semua cabang kondisi.

---

## 7. Kesalahan Umum

### 1. Lupa `break;` pada `switch`
- **Kode salah:**
  ```php
  <?php
  $paket = "A";
  switch ($paket) {
      case "A":
          $harga = 10000;
      case "B":
          $harga = 20000;
  }
  echo $harga; // 20000! Padahal $paket adalah "A"
  ```
- **Gejala:** Nilai tertimpa oleh `case` di bawahnya.
- **Versi benar:** Tambahkan `break;` di setiap akhir `case`, atau ganti dengan `match`.

### 2. Lupa Titik Koma `;` Setelah Blok `match`
- **Kode salah:**
  ```php
  <?php
  $hasil = match ($kode) {
      1 => 'Satu',
      default => 'Lainnya'
  }
  echo $hasil;
  ```
- **Gejala:** `Parse error: syntax error, unexpected token "echo"`.
- **Penyebab:** `match` adalah ekspresi yang ditugaskan ke `$hasil`, sehingga wajib ditutup `;`.
- **Versi benar:** Tutup dengan `};`.

### 3. Urutan `if/elseif` Terbalik pada Rentang Angka
- **Kode salah:**
  ```php
  <?php
  $nilai = 95;
  if ($nilai >= 60) {
      echo "C";
  } elseif ($nilai >= 90) {
      echo "A"; // Tidak akan pernah tercapai!
  }
  ```
- **Gejala:** Nilai `95` malah dapat `C`.
- **Versi benar:** Selalu cek kondisi paling ketat/tinggi lebih dulu (`>= 90` baru `>= 60`).

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** `match` memakai perbandingan ketat (`===`), sehingga jauh lebih aman dari serangan *type juggling* dibanding `switch` yang memakai `==`.
- **Keterkaitan:** Di Materi 6 (**Looping**), kita akan menggabungkan `if`/`match` di dalam perulangan untuk memfilter atau mewarnai baris data secara otomatis.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Menentukan **tarif ongkos kirim ojek online** berdasarkan jarak (`$jarakKm`) dan kondisi cuaca (`$hujan` boolean).

### Level 1 (Mudah)
Buat `if/elseif/else`: jika `$jarakKm <= 3` tarif `10000`, jika `<= 7` tarif `18000`, selain itu `25000`. Cetak ke terminal.

### Level 2 (Sedang)
Tambahkan aturan: jika `$hujan === true`, tarif ditambah biaya ekstra `5000`. Tentukan label cuaca menggunakan `match` (`true => 'Hujan (+Rp 5.000)'`, `false => 'Cerah'`).

### Level 3 (Menantang)
Buat skrip yang menentukan **zona layanan** menggunakan `match` dari kode kota (`'JKT'`, `'BDG'`, `'SBY'`, lainnya `'Luar Jangkauan'`), lalu jika masih dalam jangkauan, hitung ongkirnya dengan aturan jarak + cuaca.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: Urutkan pengecekan dari `<= 3`, lalu `<= 7`, lalu `else`.
- Level 2: `$total = $tarif + ($hujan ? 5000 : 0);`.
- Level 3: Cek dulu apakah `$zona === 'Luar Jangkauan'`, kalau tidak baru hitung tarif.

</details>

---

## 10. Cek Pemahaman

1. Apa 3 perbedaan utama antara `switch` dan `match` di PHP 8?
2. Apa yang terjadi jika tidak ada `default` pada `match` dan tidak ada nilai yang cocok?
3. Kenapa `switch` bisa berbahaya jika membandingkan string `"0"` dengan angka `0`?
4. Mengapa urutan `if ($skor >= 50) ... elseif ($skor >= 80)` salah untuk penilaian?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan kamu lebih memilih `match` daripada `if/elseif`?

---

## 11. Ringkasan Cepat

1. `if / elseif / else` dipakai untuk kondisi kompleks atau rentang (`>`, `<`, `&&`).
2. Standar PSR-12 menulis `elseif` digabung (tanpa spasi).
3. `switch` butuh `break;` di tiap `case` agar tidak bocor ke bawah, dan memakai `==`.
4. `match` (PHP 8+) lebih ringkas, aman (`===`), tidak perlu `break`, dan mengembalikan nilai.
5. Jangan lupa `;` setelah kurung tutup `match { ... };`.
6. Selalu urutkan pengecekan rentang dari yang paling spesifik/tinggi.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
$jarakKm = 5;
if ($jarakKm <= 3) {
    $tarif = 10_000;
} elseif ($jarakKm <= 7) {
    $tarif = 18_000;
} else {
    $tarif = 25_000;
}
echo "Tarif: Rp $tarif\n";
```

### Level 2
```php
<?php
$jarakKm = 5;
$hujan = true;

$tarif = ($jarakKm <= 3) ? 10_000 : (($jarakKm <= 7) ? 18_000 : 25_000);
$ekstra = $hujan ? 5_000 : 0;
$labelCuaca = match ($hujan) {
    true => 'Hujan (+Rp 5.000)',
    false => 'Cerah',
};
echo "Cuaca: $labelCuaca | Total: Rp " . ($tarif + $ekstra) . "\n";
```

### Level 3
```php
<?php
$kota = 'BDG';
$jarakKm = 6;
$hujan = false;

$zona = match ($kota) {
    'JKT' => 'Jabodetabek',
    'BDG' => 'Bandung Raya',
    'SBY' => 'Surabaya',
    default => 'Luar Jangkauan',
};

if ($zona === 'Luar Jangkauan') {
    echo "Maaf, area belum terlayani.\n";
} else {
    $tarif = $jarakKm <= 3 ? 10_000 : ($jarakKm <= 7 ? 18_000 : 25_000);
    $total = $tarif + ($hujan ? 5_000 : 0);
    echo "Zona: $zona | Total Ongkir: Rp $total\n";
}
```

</details>

---

**Materi berikutnya:** [6. Looping](06-looping.md)  
Kenapa urutannya begitu? Setelah program bisa mengambil keputusan untuk satu data, sekarang kita belajar mengulang proses secara otomatis untuk puluhan hingga ribuan data sekaligus.
