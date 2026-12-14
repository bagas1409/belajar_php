# 14. Array Functions

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/ref.array.php](https://www.php.net/manual/en/ref.array.php)

---

## 1. Gambaran Besar

Di Fase 1 dan Materi 13, kita selalu menulis `foreach` manual untuk menyaring data, menjumlahkan total, atau mengubah bentuk array. Kalau datanya makin kompleks, `foreach` yang berulang-ulang membuat kode panjang dan susah dibaca. PHP punya puluhan **fungsi array bawaan** (`array_map`, `array_filter`, `array_reduce`, `array_column`, `usort`, dll.) yang cara kerjanya sangat mirip `.map()`, `.filter()`, dan `.reduce()` di JavaScript—namun punya beberapa jebakan khas PHP yang wajib kamu ketahui supaya tidak bingung saat hasilnya bolong atau error.

---

## 2. Analogi Dunia Nyata

Bayangkan **ban berjalan di pabrik pengemasan kopi**:
- **`array_filter`**: mesin penyortir yang membuang biji kopi cacat dan hanya meloloskan yang bagus.
- **`array_map`**: mesin pelabel yang menempelkan stiker harga baru ke setiap bungkus yang lewat.
- **`array_reduce`**: mesin timbangan akhir yang menggabungkan seluruh bungkus menjadi satu angka total berat.
- **`array_column`**: petugas yang hanya mengambil kolom "nama pembeli" dari tumpukan struk.

| Bagian Analogi (Pabrik) | Bagian Teknis Aslinya |
| :--- | :--- |
| Mesin penyortir | `array_filter($arr, $fn)` |
| Mesin pelabel/pengubah tiap item | `array_map($fn, $arr)` |
| Mesin penghitung satu total akhir | `array_reduce($arr, $fn, $awal)` |
| Mengambil satu kolom dari tabel | `array_column($arr, 'kolom')` |
| Menggabungkan dua tumpukan | `array_merge($a, $b)` atau `[...$a, ...$b]` |

---

## 3. Peta dari yang Sudah Kamu Tahu

> [!IMPORTANT]
> **Bagian ini memang sering bikin bingung!** Di JavaScript semua metode menempel di array (`arr.map(fn)`), sedangkan di PHP fungsi-fungsinya berdiri sendiri dan **urutan parameternya tidak konsisten**!

| Di JavaScript | Di PHP | Status & Catatan Jebakan |
| :--- | :--- | :--- |
| `arr.map(x => x * 2)` | `array_map(fn($x) => $x * 2, $arr)` | **BERBEDA URUTAN!** Di `array_map`, **fungsi dulu** baru array |
| `arr.filter(x => x > 5)` | `array_filter($arr, fn($x) => $x > 5)` | **BERBEDA URUTAN!** Di `array_filter`, **array dulu** baru fungsi! |
| `arr.reduce((acc, x) => acc + x, 0)` | `array_reduce($arr, fn($acc, $x) => $acc + $x, 0)` | **MIRIP** (array dulu, lalu callback, lalu nilai awal) |
| `[...a, ...b]` | `[...$a, ...$b]` atau `array_merge($a, $b)` | **SAMA** (spread operator didukung PHP 7.4+ & associative di PHP 8.1+) |
| `arr.includes('teh')` | `in_array('teh', $arr, true)` | **WAJIB `true`** di parameter ke-3 agar perbandingan pakai `===`! |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `array_map`, `array_filter`, dan Jebakan Indeks Bolong

```php
<?php
declare(strict_types=1);

$harga = [10_000, 25_000, 8_000, 40_000];

// 1. array_map: fungsi dulu, baru array
$denganPajak = array_map(fn(int $h): int => (int) ($h * 1.1), $harga);

// 2. array_filter: array dulu, baru fungsi
$mahal = array_filter($harga, fn(int $h): bool => $h >= 20_000);

print_r($mahal);
```

Output `print_r($mahal)`:
```text
Array
(
    [1] => 25000
    [3] => 40000
)
```

**Perhatikan!** Indeksnya menjadi `[1]` dan `[3]` (**kunci tidak berurutan dari 0**). Kalau nanti array ini diubah ke JSON (`json_encode($mahal)`), hasilnya berubah menjadi JSON Object `{"1": 25000, "3": 40000}`, bukan JSON Array `[25000, 40000]`!  
**Solusi:** Bungkus dengan `array_values($mahal)` untuk merapikan ulang indeksnya menjadi `[0, 1]`.

### B. `array_reduce`, `array_column`, dan `array_sum`

```php
<?php
declare(strict_types=1);

$transaksi = [
    ['menu' => 'Kopi Susu', 'total' => 36_000],
    ['menu' => 'Matcha',    'total' => 28_000],
    ['menu' => 'Roti Bakar','total' => 20_000],
];

// Ambil hanya kolom 'total' -> [36000, 28000, 20000]
$daftarTotal = array_column($transaksi, 'total');

// Jumlahkan dengan array_sum (paling cepat untuk angka)
$omzet = array_sum($daftarTotal); // 84000

// Atau dengan array_reduce (lebih fleksibel untuk logika khusus)
$omzetReduce = array_reduce(
    $transaksi,
    fn(int $akumulasi, array $item): int => $akumulasi + $item['total'],
    0
);
```

### C. `array_merge`, Spread (`...`), `array_slice`, dan `array_splice`

- `array_merge($a, $b)` / `[...$a, ...$b]`: menggabungkan dua array. (Pada associative array, key yang sama dari array kedua akan menimpa yang pertama.)
- `array_slice($arr, $mulai, $panjang)`: mengambil sebagian elemen **tanpa mengubah** array asli.
- `array_splice($arr, $mulai, $panjang)`: memotong/mengganti elemen **dan langsung mengubah** array asli.

### D. Pencarian & Unik: `in_array`, `array_search`, `array_unique`

- `in_array($cari, $arr, true)`: mengembalikan `true`/`false`. Selalu isi parameter ke-3 dengan `true` (*strict mode*) agar `'0'` tidak dianggap sama dengan `0` atau `false`.
- `array_search($cari, $arr, true)`: mengembalikan **kunci/indeksnya** jika ketemu, atau `false` jika tidak ada (cek dengan `!== false`).
- `array_unique($arr)`: membuang nilai duplikat (jangan lupa `array_values()` jika ingin indeks rapi lagi).

### E. Mengurutkan: `sort`, `usort`, `uasort`, `ksort`

Semua fungsi sort di PHP **mengubah array asli secara langsung** (mengembalikan `bool`, bukan array baru!):
- `sort($arr)`: mengurutkan nilai *indexed array* (indeks direset dari 0).
- `ksort($arr)`: mengurutkan *associative array* berdasarkan **key** (`k` = key).
- `usort($arr, fn($a, $b) => ...)`: mengurutkan *indexed array* / array multidimensi dengan aturan kustom (`<=>`), indeks direset.
- `uasort($arr, fn($a, $b) => ...)`: sama seperti `usort`, tapi **mempertahankan kunci asosiatifnya** (`a` = associative).

### F. `compact` dan `extract`

- `compact('nama', 'umur')`: membuat associative array `['nama' => $nama, 'umur' => $umur]` dari variabel yang ada.
- `extract($arr)`: kebalikannya—memecah key array menjadi variabel. **Peringatan keamanan:** jangan pernah memanggil `extract()` pada `$_POST` atau `$_GET`, karena penyerang bisa menimpa variabel penting di skripmu!

---

## 5. Studi Kasus Utama: Laporan Penjualan Kedai

Kamu membuat sistem laporan penjualan harian **Kedai Kopi Nusantara**. Dari data transaksi mentah, kita ingin:
1. Menyaring hanya transaksi yang statusnya `'selesai'` (membuang yang `'batal'`).
2. Mengurutkan dari nominal terbesar ke terkecil.
3. Menghitung total omzet dan daftar kategori unik yang terjual.
4. Menampilkan laporannya dalam bentuk halaman web rapi.

### Tahap 1: Versi CLI (`fase2/14-laporan-kedai/cli.php`)

```php
<?php
declare(strict_types=1);

$penjualan = [
    ['id' => 1, 'menu' => 'Es Kopi Susu', 'kategori' => 'Kopi',   'total' => 54_000, 'status' => 'selesai'],
    ['id' => 2, 'menu' => 'Teh Tarik',    'kategori' => 'Non-Kopi','total' => 20_000, 'status' => 'batal'],
    ['id' => 3, 'menu' => 'Americano',    'kategori' => 'Kopi',   'total' => 36_000, 'status' => 'selesai'],
    ['id' => 4, 'menu' => 'Croissant',    'kategori' => 'Makanan','total' => 75_000, 'status' => 'selesai'],
    ['id' => 5, 'menu' => 'Matcha Latte', 'kategori' => 'Non-Kopi','total' => 56_000, 'status' => 'selesai'],
];

// 1. Saring hanya yang selesai & rapikan indeksnya
$selesai = array_values(
    array_filter($penjualan, fn(array $t): bool => $t['status'] === 'selesai')
);

// 2. Urutkan dari total terbesar ke terkecil
usort($selesai, fn(array $a, array $b): int => $b['total'] <=> $a['total']);

// 3. Hitung total omzet & kategori unik
$totalOmzet = array_sum(array_column($selesai, 'total'));
$kategoriUnik = array_values(array_unique(array_column($selesai, 'kategori')));

echo "=== LAPORAN PENJUALAN SELESAI ===\n";
foreach ($selesai as $item) {
    echo "- {$item['menu']} ({$item['kategori']}): Rp " . number_format($item['total'], 0, ',', '.') . "\n";
}
echo "---------------------------------\n";
echo "Total Omzet : Rp " . number_format($totalOmzet, 0, ',', '.') . "\n";
echo "Kategori    : " . implode(', ', $kategoriUnik) . "\n";
```

**Tebak dulu:** Menu apa yang berada di urutan pertama setelah `usort`, dan berapa `$totalOmzet`?

**Jawaban:** Urutan pertama adalah **Croissant** (`75.000`), dan `$totalOmzet` = `75.000 + 56.000 + 54.000 + 36.000` = **Rp 221.000** (`Teh Tarik` tidak dihitung karena statusnya `'batal'`).

### Tahap 2: Versi Web dengan `array_map` + Top 3 (`fase2/14-laporan-kedai/index.php`)

```php
<?php
declare(strict_types=1);

$penjualan = [
    ['menu' => 'Es Kopi Susu', 'kategori' => 'Kopi',     'total' => 54_000, 'status' => 'selesai'],
    ['menu' => 'Teh Tarik',    'kategori' => 'Non-Kopi', 'total' => 20_000, 'status' => 'batal'],
    ['menu' => 'Americano',    'kategori' => 'Kopi',     'total' => 36_000, 'status' => 'selesai'],
    ['menu' => 'Croissant',    'kategori' => 'Makanan',  'total' => 75_000, 'status' => 'selesai'],
    ['menu' => 'Matcha Latte', 'kategori' => 'Non-Kopi', 'total' => 56_000, 'status' => 'selesai'],
];

$selesai = array_values(array_filter($penjualan, fn(array $t): bool => $t['status'] === 'selesai'));
usort($selesai, fn(array $a, array $b): int => $b['total'] <=> $a['total']);

// Ambil Top 3 saja dengan array_slice
$top3 = array_slice($selesai, 0, 3);

// Tambahkan format rupiah ke tiap item dengan array_map
$barisLaporan = array_map(fn(array $item): array => [
    ...$item,
    'total_rp' => 'Rp ' . number_format($item['total'], 0, ',', '.'),
], $top3);

$totalOmzet = array_sum(array_column($selesai, 'total'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kedai</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-2xl mx-auto bg-white rounded-2xl shadow p-6 space-y-5">
        <div class="flex justify-between items-center">
            <h1 class="text-xl font-bold text-slate-900">Top 3 Penjualan Kedai</h1>
            <span class="bg-emerald-100 text-emerald-800 px-3 py-1 rounded-full text-sm font-semibold">
                Omzet: Rp <?= number_format($totalOmzet, 0, ',', '.') ?>
            </span>
        </div>
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b">
                <tr>
                    <th class="py-2 px-3">Menu</th>
                    <th class="py-2 px-3">Kategori</th>
                    <th class="py-2 px-3 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php foreach ($barisLaporan as $row): ?>
                    <tr>
                        <td class="py-2.5 px-3 font-medium"><?= $row['menu'] ?></td>
                        <td class="py-2.5 px-3 text-slate-500"><?= $row['kategori'] ?></td>
                        <td class="py-2.5 px-3 text-right font-semibold"><?= $row['total_rp'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
```

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase2/14-laporan-kedai/cli.php` untuk melihat output terminal.
- Untuk melihat efek kunci bolong setelah `array_filter`, coba cetak `json_encode($hasilFilter)` sebelum dan sesudah dibungkus `array_values()`.

---

## 7. Kesalahan Umum

### 1. Menukar Urutan Argumen `array_map` dan `array_filter`
- **Kode salah:** `array_map($angka, fn($x) => $x * 2);`
- **Gejala:** `TypeError: array_map(): Argument #1 ($callback) must be a valid callback, array given`.
- **Versi benar:** `array_map(fn($x) => $x * 2, $angka);` (fungsi dulu, baru array).

### 2. Menampung Return `sort()` / `usort()` ke Variabel
- **Kode salah:** `$terurut = usort($data, fn($a, $b) => $a <=> $b);`
- **Gejala:** `$terurut` bernilai `true` (boolean!), bukan array yang sudah urut.
- **Versi benar:** Panggil `usort($data, ...);` di baris sendiri, lalu pakai `$data`.

### 3. Lupa Parameter Strict `true` pada `in_array()`
- **Kode salah:** `in_array(0, ['apel', 'jeruk']);` -> Di PHP versi lama bernilai `true`, dan `in_array('10', [10])` tetap `true`!
- **Versi benar:** Selalu tulis `in_array($cari, $daftar, true)`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Hindari `extract($_POST)` atau `extract($_GET)` karena bisa menimpa variabel internal aplikasi (seperti `$isAdmin = true`).
- **Keterkaitan:** Nanti di Fase 6 (Laravel), **Eloquent Collection** memakai konsep yang persis sama (`->map()`, `->filter()`, `->pluck()`, `->sum()`), hanya saja ditulis berantai seperti JavaScript!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Mengolah **daftar produk toko buku online**.

### Level 1 (Mudah)
Diberikan `$harga = [45000, 80000, 120000, 35000]`. Gunakan `array_filter` + `array_values` untuk mengambil harga `>= 50000`, lalu hitung totalnya dengan `array_sum`.

### Level 2 (Sedang)
Diberikan `$buku = [['judul' => 'PHP Dasar', 'stok' => 0], ['judul' => 'Laravel Pro', 'stok' => 5], ['judul' => 'SQL Kilat', 'stok' => 3]]`. Ambil judul buku yang stoknya `> 0` menggunakan `array_filter` lalu `array_column`.

### Level 3 (Menantang)
Dari array `$buku` di Level 2 (tambah kolom `'harga'`), saring buku yang stoknya `> 0`, urutkan dari harga termurah dengan `usort`, dan gunakan `array_reduce` untuk menghitung total nilai aset gudang (`stok * harga`).

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `array_values(array_filter($harga, fn($h) => $h >= 50000))`.
- Level 2: `array_column($tersedia, 'judul')`.
- Level 3: Di `array_reduce`, tambahkan `$acc + ($item['stok'] * $item['harga'])`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan urutan parameter `array_map` dan `array_filter`?
2. Mengapa setelah `array_filter` kita sering perlu memanggil `array_values()`?
3. Apa yang dikembalikan oleh fungsi `usort()`? Mengapa `$hasil = usort($arr, ...)` salah?
4. Mengapa parameter ke-3 `true` pada `in_array()` sangat disarankan?
5. **Jelaskan dengan kata-katamu sendiri:** Apa perbedaan `array_slice` dan `array_splice`?

---

## 11. Ringkasan Cepat

1. `array_map($fn, $arr)`: ubah tiap elemen (fungsi dulu!).
2. `array_filter($arr, $fn)`: saring elemen (array dulu!), rapikan indeks dengan `array_values()`.
3. `array_reduce($arr, $fn, $awal)` / `array_sum()`: ringkas array jadi satu nilai.
4. `array_column($arr, 'key')`: ambil satu kolom dari array multidimensi.
5. `in_array($x, $arr, true)`: selalu aktifkan strict `true`.
6. `usort()` / `ksort()` mengubah array asli secara langsung (*in-place*).
7. Jangan gunakan `extract()` pada input dari user.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
declare(strict_types=1);
$harga = [45000, 80000, 120000, 35000];
$mahal = array_values(array_filter($harga, fn(int $h): bool => $h >= 50000));
echo "Total: " . array_sum($mahal) . "\n"; // 200000
```

### Level 2
```php
<?php
declare(strict_types=1);
$buku = [
    ['judul' => 'PHP Dasar', 'stok' => 0],
    ['judul' => 'Laravel Pro', 'stok' => 5],
    ['judul' => 'SQL Kilat', 'stok' => 3],
];
$tersedia = array_filter($buku, fn(array $b): bool => $b['stok'] > 0);
$judulTersedia = array_column($tersedia, 'judul');
print_r($judulTersedia);
```

### Level 3
```php
<?php
declare(strict_types=1);
$buku = [
    ['judul' => 'PHP Dasar',   'stok' => 0, 'harga' => 50_000],
    ['judul' => 'Laravel Pro', 'stok' => 5, 'harga' => 120_000],
    ['judul' => 'SQL Kilat',   'stok' => 3, 'harga' => 85_000],
];

$tersedia = array_values(array_filter($buku, fn(array $b): bool => $b['stok'] > 0));
usort($tersedia, fn(array $a, array $b): int => $a['harga'] <=> $b['harga']);

$totalAset = array_reduce(
    $tersedia,
    fn(int $acc, array $b): int => $acc + ($b['stok'] * $b['harga']),
    0
);
echo "Total aset tersedia: Rp " . number_format($totalAset, 0, ',', '.') . "\n"; // 855.000
```

</details>

---

**Materi berikutnya:** [15. Scope](15-scope.md)  
Kenapa urutannya begitu? Saat memakai fungsi anonim di dalam `array_map` atau `array_filter`, kamu pasti akan bertanya: "Bagaimana caranya memakai variabel dari luar ke dalam fungsi?" Jawabannya ada di aturan **Scope**!
