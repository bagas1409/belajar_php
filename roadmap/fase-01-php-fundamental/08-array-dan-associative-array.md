# 8. Array dan Associative Array

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.types.array.php](https://www.php.net/manual/en/language.types.array.php)

---

## 1. Gambaran Besar

Di program nyata, kamu jarang mengolah satu barang atau satu nama saja—kamu pasti berurusan dengan puluhan barang di warung, daftar mahasiswa, atau hasil baris dari database. **Array** di PHP adalah satu tipe data serbaguna yang menggabungkan fungsi *Array* dan *Object* di JavaScript sekaligus. Kalau kamu tidak paham cara kerja array PHP—terutama fakta bahwa **array disalin saat dioper ke variabel lain atau fungsi** (kebalikan dari JavaScript)—kamu akan kaget kenapa perubahan di dalam fungsi tidak mengubah array aslimu.

---

## 2. Analogi Dunia Nyata

Bayangkan **rak barang di warung**:
- **Indexed Array (Array Terindeks)**: seperti **rak bernomor urut** (laci 0, laci 1, laci 2). Kamu mencari barang berdasarkan nomor urutnya.
- **Associative Array (Array Asosiatif)**: seperti **laci berlabel nama** (laci `'beras'`, laci `'minyak'`, laci `'gula'`). Kamu mencari barang langsung dari labelnya.

| Bagian Analogi (Rak Warung) | Bagian Teknis Aslinya |
| :--- | :--- |
| Rak bernomor urut `0, 1, 2...` | **Indexed Array** (`['Beras', 'Gula']`) |
| Laci berlabel nama khusus | **Associative Array** (`['beras' => 15, 'gula' => 8]`) |
| Menghitung jumlah laci yang terisi | `count($stok)` |
| Melihat semua label laci | `array_keys($stok)` |
| Melihat semua isi barang tanpa label | `array_values($stok)` |
| Mengosongkan satu laci | `unset($stok['gula'])` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| Array `['a', 'b']` dan Object `{ nama: 'Budi' }` adalah dua hal berbeda | Keduanya memakai **satu tipe yang sama: `array`**! | **BERBEDA (Sangat khas PHP)** |
| `arr.length` | `count($arr)` | **BERBEDA sintaks** |
| `arr.push('c')` | `$arr[] = 'c';` (cara paling cepat & umum) atau `array_push()` | **BERBEDA sintaks** |
| Mengoper array ke fungsi = **mengirim referensi** (diubah di fungsi -> luar ikut berubah) | Mengoper array = **disalin (by value)**! Mengubah salinan tidak mengubah aslinya | **BERBEDA (Sering bikin bingung!)** |
| `obj.nama` (pakai titik) | `$arr['nama']` (wajib kurung siku + kutip) | **BERBEDA** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Indexed Array (Kunci Angka Otomatis)

```php
<?php
$kategori = ['Sembako', 'Minuman', 'Jajanan'];

echo $kategori[0] . "\n"; // Sembako (indeks mulai dari 0)
$kategori[] = 'Sabun';    // Menambah di paling belakang
$kategori[1] = 'Kopi';    // Mengubah indeks 1

echo "Jumlah: " . count($kategori) . "\n"; // 4
```

### B. Associative Array (Kunci String / Label)

```php
<?php
$harga = [
    'beras' => 14_000,
    'gula'  => 16_000,
    'telur' => 28_000,
];

echo $harga['beras'] . "\n"; // 14000
$harga['minyak'] = 18_000;   // Menambah key baru
$harga['gula'] = 17_000;     // Mengubah nilai key yang sudah ada
```

### C. Menghapus Elemen (`unset`) dan Mengecek Key (`isset` / `array_key_exists`)

```php
<?php
unset($harga['telur']); // Menghapus elemen 'telur'

if (isset($harga['gula'])) {
    echo "Gula ada harganya!\n";
}

// Bedanya dengan array_key_exists:
// Jika nilai key-nya adalah null, isset() mengembalikan false,
// sedangkan array_key_exists() mengembalikan true.
```

*(Catatan: Saat menghapus elemen dari indexed array dengan `unset($arr[1])`, nomor indeksnya tidak otomatis bergeser—indeks `1` akan bolong! Gunakan `array_values($arr)` jika ingin merapikan ulang nomor indeks dari 0.)*

### D. `array_keys()`, `array_values()`, dan `foreach`

```php
<?php
$daftarNama = array_keys($harga);   // ['beras', 'gula', 'minyak']
$daftarHarga = array_values($harga); // [14000, 17000, 18000]

foreach ($harga as $barang => $nominal) {
    echo "$barang => Rp $nominal\n";
}
```

### E. Jebakan Terbesar: "Array Disalin Saat Dioper"

> [!IMPORTANT]
> **Bagian ini memang sering bikin bingung!**  
> Di JavaScript, kalau kamu menulis `const b = a; b.push(4);`, array `a` ikut berubah karena `b` menunjuk ke array yang sama.  
> Di PHP, **array dioper sebagai nilai (salinan)**:
> ```php
> <?php
> $a = [1, 2, 3];
> $b = $a;       // $b adalah salinan terpisah
> $b[] = 4;      // Hanya $b yang berubah
> print_r($a);   // Tetap [1, 2, 3]!
> ```
> Begitu juga saat kamu mengoper array ke dalam fungsi: fungsi hanya menerima salinannya, jadi ubahan di dalam fungsi tidak merusak array asli (kecuali kamu return array barunya atau memakai `&`).

---

## 5. Studi Kasus Utama: Stok Barang Warung

Kamu membantu pemilik **Warung Maju** mencatat stok barang harian, menambah barang masuk, mengecek barang yang stoknya menipis (`<= 5`), dan menampilkan laporannya di web.

### Tahap 1: Versi CLI (`fase1/08-stok-warung/cli.php`)

```php
<?php
declare(strict_types=1);

$stok = [
    'Beras 5kg'    => 12,
    'Minyak 1L'    => 4,
    'Gula 1kg'     => 8,
    'Telur 1kg'    => 3,
    'Kopi Sachet'  => 25,
];

// Tambah barang baru & kurangi stok beras
$stok['Mie Instan'] = 40;
$stok['Beras 5kg'] -= 3;

echo "=== STOK WARUNG MAJU ===\n";
echo "Total jenis barang: " . count($stok) . "\n\n";

foreach ($stok as $nama => $jumlah) {
    $peringatan = ($jumlah <= 5) ? " [STOK MENIPIS!]" : "";
    echo "- $nama: $jumlah pcs$peringatan\n";
}
```

**Tebak dulu:** Barang mana saja yang mendapat label `[STOK MENIPIS!]`?

**Jawaban:** `Minyak 1L` (4 pcs) dan `Telur 1kg` (3 pcs). `Beras 5kg` menjadi `9` (`12 - 3`), jadi aman.

### Tahap 2: Versi Web dengan Fungsi Pembantu (`fase1/08-stok-warung/index.php`)

```php
<?php
declare(strict_types=1);

$stok = [
    'Beras 5kg'   => 9,
    'Minyak 1L'   => 4,
    'Gula 1kg'    => 8,
    'Telur 1kg'   => 3,
    'Kopi Sachet' => 25,
];

function hitungTotalUnit(array $daftarStok): int
{
    $total = 0;
    foreach ($daftarStok as $qty) {
        $total += $qty;
    }
    return $total;
}

$totalUnit = hitungTotalUnit($stok);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Stok Warung Maju</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-lg mx-auto bg-white rounded-2xl shadow p-6 space-y-4">
        <div class="flex justify-between items-center">
            <h1 class="text-xl font-bold text-slate-900">Stok Warung Maju</h1>
            <span class="text-xs bg-slate-100 px-3 py-1 rounded-full font-medium">
                <?= count($stok) ?> jenis | <?= $totalUnit ?> unit
            </span>
        </div>

        <ul class="divide-y">
            <?php foreach ($stok as $barang => $qty): ?>
                <li class="py-3 flex justify-between items-center">
                    <span class="font-medium text-slate-800"><?= $barang ?></span>
                    <?php if ($qty <= 5): ?>
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                            Sisa <?= $qty ?> (Menipis)
                        </span>
                    <?php else: ?>
                        <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">
                            <?= $qty ?> tersedia
                        </span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</body>
</html>
```

---

## 6. Cek di Browser / Terminal

- Untuk mencetak isi array dengan rapi saat debugging di terminal atau web, gunakan `print_r($stok)` atau `var_dump($stok)` (jangan pakai `echo $stok;`, karena `echo` hanya untuk string/angka dan akan memicu warning `Array to string conversion`).

---

## 7. Kesalahan Umum

### 1. Memakai `echo` Langsung pada Array
- **Kode salah:** `echo $stok;`
- **Gejala:** Warning `Array to string conversion` dan hanya mencetak tulisan `Array`.
- **Versi benar:** Gunakan `foreach` untuk menampilkannya, atau `print_r($stok)` / `var_dump($stok)` untuk debug.

### 2. Lupa Tanda Kutip pada Key String
- **Kode salah:** `echo $stok[beras];`
- **Gejala:** Di PHP 8 langsung `Fatal error: Uncaught Error: Undefined constant "beras"`.
- **Versi benar:** `echo $stok['beras'];`

### 3. Mengakses Key yang Tidak Ada Tanpa Cek `isset()`
- **Kode salah:** `echo $stok['sirup'];`
- **Gejala:** `Warning: Undefined array key "sirup"`.
- **Versi benar:** Gunakan `$stok['sirup'] ?? 0` atau cek `if (isset($stok['sirup']))`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Nantinya data dari form (`$_POST`) dan URL (`$_GET`) semuanya berbentuk **associative array**! Membiasakan cek `isset()` atau `??` mencegah aplikasi crash saat user mengirim data yang tidak lengkap.
- **Keterkaitan:** Di Fase 2 kita akan belajar **Array Multidimensi** (array di dalam array) dan **Array Functions** (`array_map`, `array_filter`) yang mirip dengan JavaScript.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Daftar **menu dan harga Kafe Senja**.

### Level 1 (Mudah)
Buat indexed array `$minuman = ['Espresso', 'Latte', 'Matcha']`, tambahkan `'Americano'` di belakang, lalu cetak jumlah seluruh minuman dengan `count()`.

### Level 2 (Sedang)
Buat associative array `$menu = ['Espresso' => 18000, 'Latte' => 25000, 'Matcha' => 28000]`. Ubah harga `'Latte'` jadi `27000`, hapus `'Espresso'` dengan `unset()`, lalu tampilkan sisanya dengan `foreach`.

### Level 3 (Menantang)
Buat fungsi `cariTermahal(array $daftarMenu): string` yang mengembalikan nama menu paling mahal dari associative array `$menu`. Uji juga pengecekan `isset($menu['Teh'])` menggunakan `??` agar aman jika key tidak ada.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 3: Simpan variabel `$namaTermahal = '';` dan `$hargaTertinggi = 0;`, lalu loop `foreach ($daftarMenu as $nama => $harga)`. Jika `$harga > $hargaTertinggi`, perbarui keduanya.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan *indexed array* dan *associative array* di PHP?
2. Mengapa `echo $arr;` menghasilkan error/warning? Apa penggantinya untuk debug?
3. Apa yang terjadi pada `$a` jika kita menulis `$b = $a; $b['x'] = 10;`? Samakah dengan JavaScript?
4. Bagaimana cara aman membaca `$user['alamat']` jika belum tentu ada key `'alamat'`?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan `isset($arr['kunci'])` dan `array_key_exists('kunci', $arr)` memberikan hasil yang berbeda?

---

## 11. Ringkasan Cepat

1. PHP punya satu tipe `array` untuk daftar berurutan (*indexed*) dan pasangan kunci-nilai (*associative*).
2. Tambah elemen di ujung: `$arr[] = $nilai;`.
3. Hapus elemen: `unset($arr['kunci']);`.
4. Hitung panjang array: `count($arr)`.
5. Ambil semua kunci: `array_keys($arr)`; semua nilai: `array_values($arr)`.
6. Cek keberadaan kunci dengan aman: `isset($arr['k'])` atau `$arr['k'] ?? 'default'`.
7. **Ingat:** Array di PHP disalin saat dioper ke variabel/fungsi (*by value*).

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
$minuman = ['Espresso', 'Latte', 'Matcha'];
$minuman[] = 'Americano';
echo "Total menu: " . count($minuman) . "\n";
```

### Level 2
```php
<?php
$menu = ['Espresso' => 18000, 'Latte' => 25000, 'Matcha' => 28000];
$menu['Latte'] = 27000;
unset($menu['Espresso']);

foreach ($menu as $nama => $harga) {
    echo "$nama: Rp $harga\n";
}
```

### Level 3
```php
<?php
declare(strict_types=1);

function cariTermahal(array $daftarMenu): string
{
    $namaTermahal = '';
    $hargaTertinggi = -1;

    foreach ($daftarMenu as $nama => $harga) {
        if ($harga > $hargaTertinggi) {
            $hargaTertinggi = $harga;
            $namaTermahal = (string) $nama;
        }
    }

    return $namaTermahal;
}

$menu = ['Espresso' => 18000, 'Latte' => 27000, 'Matcha' => 28000];
echo "Menu termahal: " . cariTermahal($menu) . "\n";
echo "Harga Teh: " . ($menu['Teh'] ?? 'Belum tersedia') . "\n";
```

</details>

---

**Materi berikutnya:** [9. String Manipulation](09-string-manipulation.md)  
Kenapa urutannya begitu? Setelah bisa menyimpan daftar data di array, kita perlu mengolah teks secara rapi—seperti membersihkan spasi, memformat harga, memecah kalimat jadi array (`explode`), dan menggabungkannya kembali (`implode`).
