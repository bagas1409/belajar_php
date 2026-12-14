# 6. Looping (Perulangan)

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.control-structures.php](https://www.php.net/manual/en/language.control-structures.php)

---

## 1. Gambaran Besar

Bayangkan kamu harus mencetak daftar absensi 30 hari atau 50 baris tabel jadwal kuliah. Tidak mungkin kamu menulis `<tr><td>...</td></tr>` sebanyak 50 kali secara manual. **Looping** (perulangan) menyuruh PHP mengulang satu blok kode berkali-kali secara otomatis selama syaratnya masih terpenuhi. Kalau kamu tidak menguasai perulangan—terutama `foreach` dan cara menghentikannya dengan `break`/`continue`—programmu tidak akan bisa mengolah daftar data dari array maupun database nantinya.

---

## 2. Analogi Dunia Nyata

Bayangkan **petugas absen yang mengecek daftar nama siswa di kelas**:
- **`for`**: petugas tahu persis jumlah kursinya (dari nomor 1 sampai 30).
- **`while`**: petugas terus memanggil selama antrean di luar masih ada.
- **`do-while`**: petugas memanggil minimal satu kali dulu, baru mengecek apakah masih ada sisa antrean.
- **`foreach`**: petugas langsung membaca kartu nama yang ada di tumpukan satu per satu tanpa perlu menghitung nomor urut manual.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Menghitung dari kursi 1 sampai 30 | `for ($i = 1; $i <= 30; $i++)` |
| Mengulang selama syarat masih benar | `while ($kondisi)` |
| Jalankan dulu 1x, baru cek syarat | `do { ... } while ($kondisi);` |
| Membaca isi daftar/array satu per satu | `foreach ($daftar as $item)` |
| Berhenti total keluar dari kelas | `break;` |
| Lewati siswa ini, lanjut ke berikutnya | `continue;` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| `for (let i = 0; i < 5; i++)` | `for ($i = 0; $i < 5; $i++)` | **SAMA persis** (tinggal pakai `$`) |
| `while (...)` & `do { ... } while (...)` | `while (...)` & `do { ... } while (...)` | **SAMA** |
| `for (const item of arr)` | `foreach ($arr as $item)` | **BERBEDA sintaks** (di PHP pakai `foreach`) |
| `arr.forEach((val, idx) => ...)` | `foreach ($arr as $idx => $val)` | **BERBEDA urutan!** Di PHP `$kunci => $nilai` |
| JSX: `items.map(item => <li>{item}</li>)` | Di HTML PHP: `<?php foreach ($items as $item): ?> <li><?= $item ?></li> <?php endforeach; ?>` | **BERBEDA** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `for` Loop

Dipakai ketika kamu sudah tahu pasti berapa kali ingin mengulang.

```php
<?php
for ($hari = 1; $hari <= 5; $hari++) {
    echo "Hari ke-$hari\n";
}
```

Output:
```text
Hari ke-1
Hari ke-2
Hari ke-3
Hari ke-4
Hari ke-5
```

### B. `while` dan `do-while`

- `while`: mengecek syarat **sebelum** menjalankan isi loop.
- `do-while`: menjalankan isi loop **minimal 1 kali**, baru mengecek syarat.

```php
<?php
$stok = 3;
while ($stok > 0) {
    echo "Jual 1, sisa: " . ($stok - 1) . "\n";
    $stok--; // Wajib diubah agar tidak infinite loop!
}
```

### C. `foreach` (Paling Sering Dipakai di PHP)

Ada dua bentuk `foreach`:
1. **Mengambil nilai saja:** `foreach ($daftar as $nilai)`
2. **Mengambil kunci dan nilai:** `foreach ($daftar as $kunci => $nilai)`

```php
<?php
$absen = [
    'Senin' => 'Hadir',
    'Selasa' => 'Izin',
    'Rabu' => 'Hadir',
];

foreach ($absen as $hari => $status) {
    echo "$hari: $status\n";
}
```

Output:
```text
Senin: Hadir
Selasa: Izin
Rabu: Hadir
```

### D. `break` dan `continue`

- `break`: menghentikan seluruh perulangan seketika.
- `continue`: melewati iterasi saat ini dan langsung lanjut ke putaran berikutnya.

```php
<?php
for ($tgl = 1; $tgl <= 7; $tgl++) {
    if ($tgl === 6) {
        continue; // Lewati tanggal 6 (libur)
    }
    if ($tgl > 6) {
        break; // Berhenti di tanggal 7
    }
    echo "Masuk tanggal $tgl\n";
}
```

### E. Loop Bersarang (*Nested Loop*)

Loop di dalam loop—berguna untuk membuat tabel (baris x kolom) atau jadwal mingguan.

```php
<?php
for ($minggu = 1; $minggu <= 2; $minggu++) {
    echo "Minggu $minggu: ";
    for ($hari = 1; $hari <= 3; $hari++) {
        echo "H$hari ";
    }
    echo "\n";
}
```

Output:
```text
Minggu 1: H1 H2 H3 
Minggu 2: H1 H2 H3 
```

### F. Menghasilkan Tabel HTML dengan Sintaks Alternatif (`foreach ... endforeach`)

Saat mencampur loop dengan HTML, menulis `{` dan `}` sering membingungkan. PHP menyediakan sintaks alternatif `foreach (...):` yang ditutup dengan `endforeach;` (begitu juga `for ... endfor;` dan `if ... endif;`) agar HTML tetap bersih.

---

## 5. Studi Kasus Utama: Rekap Absensi Sebulan & Tabel Jadwal

Kamu diminta membuat dua tampilan:
1. Rekap absensi 1 bulan (30 hari) di terminal, menghitung total hadir dan melewati hari Minggu.
2. Tabel jadwal piket mingguan dalam bentuk tabel HTML yang rapi.

### Tahap 1: Rekap Absensi Sebulan (`fase1/06-absensi-jadwal/cli.php`)

```php
<?php
declare(strict_types=1);

$totalHadir = 0;

for ($tanggal = 1; $tanggal <= 30; $tanggal++) {
    // Anggap kelipatan 7 adalah hari Minggu (libur)
    if ($tanggal % 7 === 0) {
        echo "Tanggal $tanggal: LIBUR (Minggu)\n";
        continue;
    }

    $totalHadir++;
    echo "Tanggal $tanggal: Hadir\n";
}

echo "-----------------------------\n";
echo "Total hari hadir: $totalHadir hari\n";
```

**Tebak dulu:** Dari 30 hari, tanggal berapa saja yang dilewati (`continue`) dan berapa `$totalHadir` akhirnya?

**Jawaban:** Kelipatan 7 yang `<= 30` adalah tanggal **7, 14, 21, 28** (4 hari libur). Jadi `$totalHadir` = `30 - 4` = **26 hari**.

### Tahap 2: Tabel Jadwal Piket HTML (`fase1/06-absensi-jadwal/index.php`)

```php
<?php
declare(strict_types=1);

$jadwalPiket = [
    'Senin'  => ['Pagi' => 'Andi', 'Siang' => 'Budi'],
    'Selasa' => ['Pagi' => 'Citra', 'Siang' => 'Dina'],
    'Rabu'   => ['Pagi' => 'Eko', 'Siang' => 'Fajar'],
    'Kamis'  => ['Pagi' => 'Gita', 'Siang' => 'Hadi'],
    'Jumat'  => ['Pagi' => 'Indra', 'Siang' => 'Joko'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tabel Jadwal Piket</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto bg-white rounded-2xl shadow overflow-hidden">
        <div class="bg-indigo-600 text-white px-6 py-4">
            <h1 class="text-lg font-bold">Jadwal Piket Mingguan</h1>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-slate-600 border-b">
                <tr>
                    <th class="px-6 py-3">Hari</th>
                    <th class="px-6 py-3">Shift Pagi</th>
                    <th class="px-6 py-3">Shift Siang</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($jadwalPiket as $hari => $petugas): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-3 font-semibold"><?= $hari ?></td>
                        <td class="px-6 py-3"><?= $petugas['Pagi'] ?></td>
                        <td class="px-6 py-3"><?= $petugas['Siang'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
```

Cara menjalankan: `php -S localhost:8000 -t fase1/06-absensi-jadwal`, buka `http://localhost:8000`.

---

## 6. Cek di Browser / Terminal

- Buka *View Page Source* (`Ctrl+U`) pada halaman tabel jadwal: kamu akan melihat tag `<tr>` berulang 5 kali secara otomatis sebagai HTML murni!

---

## 7. Kesalahan Umum

### 1. *Infinite Loop* pada `while`
- **Kode salah:**
  ```php
  <?php
  $i = 1;
  while ($i <= 5) {
      echo $i; // Lupa $i++!
  }
  ```
- **Gejala:** Terminal macet terus-menerus atau browser loading tanpa henti sampai timeout.
- **Versi benar:** Selalu pastikan ada perubahan kondisi (`$i++`) di dalam `while`.

### 2. Salah Urutan `$kunci => $nilai` pada `foreach`
- **Kode salah:**
  ```php
  <?php
  $buah = ['apel' => 5000];
  foreach ($buah as $harga => $nama) { // Kebalik!
      echo "$nama harganya $harga";
  }
  ```
- **Gejala:** Output menjadi `5000 harganya apel`.
- **Versi benar:** Di PHP selalu `foreach ($array as $kunci => $nilai)`.

### 3. Lupa Menutup `endforeach;` saat Pakai Titik Dua `:`
- **Kode salah:**
  ```php
  <?php foreach ($list as $item): ?>
      <li><?= $item ?></li>
  <?php } ?>
  ```
- **Gejala:** `Parse error: syntax error, unexpected token "}"`.
- **Versi benar:** Jika dibuka dengan `:`, tutup dengan `endforeach;`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Hati-hati terhadap *infinite loop* saat menerima batas perulangan dari input pengguna (jangan biarkan user mengirim angka `1000000000` untuk di-loop di server karena bisa membuat server hang).
- **Keterkaitan:** Di Materi 8 (**Array**) kita akan mendalami struktur data yang paling sering dipasangkan dengan `foreach`, dan di Fase 7 (Laravel Blade) pola `foreach ... endforeach` ini berubah menjadi `@foreach ... @endforeach`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Daftar **nomor antrean klinik** dan **tabel perkalian**.

### Level 1 (Mudah)
Gunakan `for` untuk mencetak nomor antrean `Antrean #1` sampai `Antrean #10` di terminal.

### Level 2 (Sedang)
Gunakan `for` dari `1` sampai `15`, lewati angka kelipatan 5 menggunakan `continue`, dan hentikan loop jika mencapai angka `13` menggunakan `break`.

### Level 3 (Menantang)
Buat halaman HTML berisi tabel perkalian 1 sampai 5 (5 baris × 5 kolom) menggunakan **nested `for` loop** dengan sintaks `for (...): ... endfor;`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: Urutkan pengecekan `if ($i === 13) break;` dan `if ($i % 5 === 0) continue;`.
- Level 3: Loop luar untuk `<tr>`, loop dalam untuk `<td><?= $baris * $kolom ?></td>`.

</details>

---

## 10. Cek Pemahaman

1. Kapan kamu memilih `foreach` dibanding `for`?
2. Apa bedanya `while` dan `do-while` jika kondisinya sejak awal sudah `false`?
3. Apa perbedaan `break` dan `continue`?
4. Mengapa sintaks `foreach ($a as $b): ... endforeach;` sering dipakai di file HTML?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara kerja *nested loop* saat membuat tabel HTML?

---

## 11. Ringkasan Cepat

1. `for` untuk jumlah perulangan yang sudah diketahui pasti.
2. `while` cek kondisi dulu baru jalan; `do-while` jalan minimal 1x baru cek kondisi.
3. `foreach ($arr as $val)` atau `foreach ($arr as $key => $val)` wajib dikuasai untuk array.
4. `break` menghentikan loop; `continue` melompati ke putaran berikutnya.
5. Jangan lupa ubah variabel penghitung di `while` agar tidak *infinite loop*.
6. Gunakan `foreach (...): ... endforeach;` agar kode PHP di dalam HTML lebih rapi.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
for ($i = 1; $i <= 10; $i++) {
    echo "Antrean #$i\n";
}
```

### Level 2
```php
<?php
for ($i = 1; $i <= 15; $i++) {
    if ($i === 13) {
        break;
    }
    if ($i % 5 === 0) {
        continue;
    }
    echo "$i\n";
}
```

### Level 3
```php
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Tabel Perkalian</title></head>
<body>
    <table border="1" cellpadding="8">
        <?php for ($baris = 1; $baris <= 5; $baris++): ?>
            <tr>
                <?php for ($kolom = 1; $kolom <= 5; $kolom++): ?>
                    <td><?= $baris * $kolom ?></td>
                <?php endfor; ?>
            </tr>
        <?php endfor; ?>
    </table>
</body>
</html>
```

</details>

---

**Materi berikutnya:** [7. Function](07-function.md)  
Kenapa urutannya begitu? Setelah bisa mengulang proses, kita perlu membungkus logika yang sering dipakai ke dalam **function** agar kode tidak copy-paste di mana-mana dan lebih mudah dirawat.
