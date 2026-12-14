# 13. Array Multidimensi

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> **Prasyarat dari Fase 1:** Sebelum masuk ke Fase 2, pastikan kamu sudah nyaman dengan sintaks dasar PHP, `declare(strict_types=1);`, `match`, `foreach ($arr as $key => $val)`, fungsi dengan type hint, serta perbedaan *indexed array* dan *associative array* (termasuk fakta bahwa array PHP disalin saat dioper).

---

## 1. Gambaran Besar

Di Fase 1, kita sempat menyentuh sedikit array di dalam array saat membuat tabel nilai. Di dunia nyata, hampir semua data penting—seperti jadwal kuliah mingguan, daftar produk beserta kategorinya, atau hasil baris dari database PostgreSQL—berbentuk **array di dalam array** (**array multidimensi**). Kalau kamu masih bingung cara membaca atau mengubah isi array yang bersarang 2–3 tingkat, kamu akan sering kena error `Undefined array key` atau salah menimpa seluruh data padahal cuma ingin mengganti satu nilai kecil.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **lemari arsip bertingkat**:
- Lemari utamanya berisi **laci berlabel hari** (`'Senin'`, `'Selasa'`, `'Rabu'`).
- Di dalam setiap laci hari, ada beberapa **map mata kuliah** (map 0, map 1, ...).
- Di dalam setiap map, ada **lembar rincian** (`'matkul'`, `'jam'`, `'ruang'`).

Untuk mengganti ruang kelas hari Selasa jam kedua, kamu tidak mengganti seluruh laci `'Selasa'`—kamu buka laci `'Selasa'`, ambil map indeks `1`, lalu ubah baris `'ruang'`-nya saja.

| Bagian Analogi (Lemari Arsip) | Bagian Teknis Aslinya |
| :--- | :--- |
| Lemari utama | **Array terluar** (`$jadwal`) |
| Laci berlabel `'Senin'`, `'Selasa'` | **Key tingkat 1** (`$jadwal['Senin']`) |
| Map ke-0, ke-1 di dalam laci | **Key tingkat 2** (`$jadwal['Senin'][0]`) |
| Lembar `'matkul'`, `'ruang'` di dalam map | **Key tingkat 3** (`$jadwal['Senin'][0]['ruang']`) |
| Membuka laci lalu membuka tiap map di dalamnya | **`foreach` bersarang** (*nested foreach*) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| Array of Objects: `[{ matkul: 'PBO', jam: '08:00' }]` | Array berisi Associative Array: `[['matkul' => 'PBO', 'jam' => '08:00']]` | **MIRIP konsepnya, beda sintaks** |
| Akses: `jadwal.Senin[0].ruang` | Akses: `$jadwal['Senin'][0]['ruang']` (semua pakai `['...']`) | **BERBEDA (PHP tidak pakai titik untuk array)** |
| `jadwal.Senin.forEach(kelas => ...)` | `foreach ($jadwal['Senin'] as $kelas) { ... }` | **MIRIP** |
| Mengubah `a[0].x = 1` juga mengubah salinan referensi lain | Di PHP, mengoper `$jadwal` ke fungsi akan menyalin seluruh isi bersarang (*by value*) | **BERBEDA (Ingat aturan Fase 1!)** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat Array di Dalam Array

Ada dua bentuk yang paling sering kamu temui:
1. **Tabel / Daftar Record (2 dimensi):** Indexed array yang tiap elemennya adalah associative array.
2. **Data Berkelompok (3 dimensi):** Associative array yang tiap key-nya berisi daftar record.

```php
<?php
declare(strict_types=1);

// Bentuk 1: Daftar 2 dimensi
$daftarTugas = [
    ['judul' => 'Makalah AI', 'deadline' => 'Senin'],
    ['judul' => 'CRUD PHP',   'deadline' => 'Rabu'],
];

echo $daftarTugas[0]['judul'] . "\n";    // Makalah AI
echo $daftarTugas[1]['deadline'] . "\n"; // Rabu
```

Penjelasan baris per baris:
- `$daftarTugas[0]` mengambil elemen pertama (array `['judul' => 'Makalah AI', ...]`).
- `['judul']` di belakangnya langsung mengambil isi key `'judul'` dari array tersebut.

### B. Menambah dan Mengubah Elemen Bersarang

```php
<?php
declare(strict_types=1);

$daftarTugas = [
    ['judul' => 'Makalah AI', 'deadline' => 'Senin'],
];

// Mengubah elemen yang sudah ada
$daftarTugas[0]['deadline'] = 'Selasa';

// Menambah baris baru ke array terluar
$daftarTugas[] = ['judul' => 'Laporan Skripsi', 'deadline' => 'Jumat'];

// Menambah key baru ke salah satu baris
$daftarTugas[0]['selesai'] = true;

print_r($daftarTugas);
```

Output:
```text
Array
(
    [0] => Array
        (
            [judul] => Makalah AI
            [deadline] => Selasa
            [selesai] => 1
        )

    [1] => Array
        (
            [judul] => Laporan Skripsi
            [deadline] => Jumat
        )

)
```

### C. `foreach` Bersarang (*Nested Foreach*)

Jika strukturnya 3 tingkat (misal: Hari -> Daftar Kelas -> Rincian Kelas), kita memakai `foreach` di dalam `foreach`:

```php
<?php
declare(strict_types=1);

$kelas = [
    'Senin' => [
        ['matkul' => 'Basis Data', 'jam' => '08:00'],
        ['matkul' => 'Jaringan',   'jam' => '10:30'],
    ],
    'Selasa' => [
        ['matkul' => 'Pemrograman Web', 'jam' => '09:00'],
    ],
];

foreach ($kelas as $hari => $daftarMatkul) {
    echo "=== $hari ===\n";
    foreach ($daftarMatkul as $item) {
        echo "- {$item['jam']} : {$item['matkul']}\n";
    }
}
```

Output:
```text
=== Senin ===
- 08:00 : Basis Data
- 10:30 : Jaringan
=== Selasa ===
- 09:00 : Pemrograman Web
```

*(Perhatikan cara menyisipkan elemen array di dalam kutip ganda: wajib dibungkus kurung kurawal `{$item['jam']}`!)*

### D. Perjalanan Sebuah Request (Halaman Web Data Bersarang)

```text
[Browser] ──(GET /jadwal.php)──▶ [Web Server] ──▶ [PHP: $jadwal]
                                                       │
                                      [foreach luar (Hari) + foreach dalam (Matkul)]
                                                       │
                                      [Merakit kartu HTML per hari]
                                                       ▼
[Browser] ◀──(HTTP Response: HTML kartu jadwal)─── [Web Server]
```

Jika terjadi **kegagalan** karena salah menebak kedalaman array (misal menulis `$item['matkul']['jam']` padahal `'matkul'` itu string, bukan array), PHP 8 akan memunculkan `Warning: Trying to access array offset on value of type string` atau `TypeError`.

---

## 5. Studi Kasus Utama: Jadwal Kuliah Mingguan

Kamu membuat halaman **Jadwal Kuliah Mingguan** untuk mahasiswa semester 7. Awalnya datanya statis di CLI, lalu kita ubah ruang salah satu kelas (simulasi perubahan jadwal mendadak) dan menampilkannya sebagai **kartu-kartu HTML per hari** yang rapi.

### Tahap 1: Mengakses & Mengubah Jadwal di CLI (`fase2/13-jadwal-kuliah/cli.php`)

```php
<?php
declare(strict_types=1);

$jadwal = [
    'Senin' => [
        ['matkul' => 'Pemrograman Web', 'jam' => '08:00 - 10:30', 'ruang' => 'Lab 1', 'sks' => 3],
        ['matkul' => 'Sistem Basis Data', 'jam' => '13:00 - 15:30', 'ruang' => 'R.302', 'sks' => 3],
    ],
    'Rabu' => [
        ['matkul' => 'Metodologi Penelitian', 'jam' => '09:00 - 11:00', 'ruang' => 'R.201', 'sks' => 2],
    ],
    'Jumat' => [
        ['matkul' => 'Keamanan Informasi', 'jam' => '10:00 - 12:00', 'ruang' => 'Lab 2', 'sks' => 2],
    ],
];

// Perubahan mendadak: Pemrograman Web pindah dari Lab 1 ke Lab 3
$jadwal['Senin'][0]['ruang'] = 'Lab 3';

// Tambah mata kuliah baru di hari Rabu
$jadwal['Rabu'][] = [
    'matkul' => 'Kapita Selekta',
    'jam'    => '13:30 - 15:30',
    'ruang'  => 'Aula B',
    'sks'    => 2,
];

foreach ($jadwal as $hari => $daftarKelas) {
    echo "[$hari]\n";
    foreach ($daftarKelas as $kelas) {
        echo "  * {$kelas['matkul']} ({$kelas['sks']} SKS) | {$kelas['jam']} @ {$kelas['ruang']}\n";
    }
}
```

**Tebak dulu:**
1. Setelah kode di atas dijalankan, ada berapa mata kuliah di hari **Rabu**?
2. Ruang kelas apa yang tampil untuk **Pemrograman Web** di hari Senin?

**Jawaban:**
1. Ada **2 mata kuliah** di hari Rabu (`Metodologi Penelitian` dan `Kapita Selekta` yang baru ditambahkan via `$jadwal['Rabu'][]`).
2. **Lab 3**, karena `$jadwal['Senin'][0]['ruang']` sudah diperbarui.

### Tahap 2: Versi Web Kartu per Hari (`fase2/13-jadwal-kuliah/index.php`)

```php
<?php
declare(strict_types=1);

$jadwal = [
    'Senin' => [
        ['matkul' => 'Pemrograman Web', 'jam' => '08:00 - 10:30', 'ruang' => 'Lab 3', 'sks' => 3],
        ['matkul' => 'Sistem Basis Data', 'jam' => '13:00 - 15:30', 'ruang' => 'R.302', 'sks' => 3],
    ],
    'Rabu' => [
        ['matkul' => 'Metodologi Penelitian', 'jam' => '09:00 - 11:00', 'ruang' => 'R.201', 'sks' => 2],
        ['matkul' => 'Kapita Selekta', 'jam' => '13:30 - 15:30', 'ruang' => 'Aula B', 'sks' => 2],
    ],
    'Jumat' => [
        ['matkul' => 'Keamanan Informasi', 'jam' => '10:00 - 12:00', 'ruang' => 'Lab 2', 'sks' => 2],
    ],
];

function hitungTotalSks(array $jadwalMingguan): int
{
    $total = 0;
    foreach ($jadwalMingguan as $daftarKelas) {
        foreach ($daftarKelas as $kelas) {
            $total += $kelas['sks'];
        }
    }
    return $total;
}

$totalSks = hitungTotalSks($jadwal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Kuliah Mingguan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-slate-900">Jadwal Kuliah Mingguan</h1>
            <span class="bg-indigo-600 text-white text-sm font-semibold px-4 py-1.5 rounded-full">
                Total: <?= $totalSks ?> SKS
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <?php foreach ($jadwal as $hari => $daftarKelas): ?>
                <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="bg-slate-800 text-white px-5 py-3 flex justify-between items-center">
                        <h2 class="font-bold"><?= $hari ?></h2>
                        <span class="text-xs text-slate-300"><?= count($daftarKelas) ?> matkul</span>
                    </div>
                    <div class="p-4 space-y-3">
                        <?php foreach ($daftarKelas as $kelas): ?>
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                                <p class="font-semibold text-slate-900"><?= $kelas['matkul'] ?></p>
                                <p class="text-xs text-slate-500 mt-1">
                                    <?= $kelas['jam'] ?> &bull; <?= $kelas['ruang'] ?>
                                </p>
                                <span class="inline-block mt-2 text-[11px] font-medium bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded">
                                    <?= $kelas['sks'] ?> SKS
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
```

Cara menjalankan: `php -S localhost:8000 -t fase2/13-jadwal-kuliah`, lalu buka `http://localhost:8000`.

---

## 6. Cek di Browser / Terminal

- Jika kamu bingung melihat struktur array yang dalam, gunakan tag `<pre>` di HTML saat debugging:
  ```php
  echo '<pre>';
  print_r($jadwal);
  echo '</pre>';
  ```
  Tag `<pre>` menjaga indentasi dan baris baru dari `print_r()` sehingga struktur bersarangnya sangat mudah dibaca di browser.

---

## 7. Kesalahan Umum

### 1. Lupa Kurung Kurawal `{}` Saat Interpolasi Array di Kutip Ganda
- **Kode salah:**
  ```php
  <?php
  echo "Ruang: $kelas['ruang']"; // Parse error: syntax error, unexpected string content
  ```
- **Gejala:** *Parse error* langsung saat file dijalankan.
- **Versi benar:** Bungkus dengan kurung kurawal: `echo "Ruang: {$kelas['ruang']}";`

### 2. Menimpa Seluruh Sub-Array Saat Ingin Menambah Item
- **Kode salah:**
  ```php
  <?php
  $jadwal['Rabu'] = ['matkul' => 'Baru']; // Ini MENGHAPUS semua matkul Rabu sebelumnya!
  ```
- **Gejala:** Data lama di hari Rabu hilang.
- **Versi benar:** Tambahkan `[]` setelah key hari: `$jadwal['Rabu'][] = ['matkul' => 'Baru'];`

### 3. Salah Kedalaman `foreach`
- **Kode salah:**
  ```php
  <?php
  foreach ($jadwal as $hari => $kelas) {
      echo $kelas['matkul']; // Warning: Undefined array key "matkul"!
  }
  ```
- **Penyebab:** `$jadwal['Senin']` masih berupa daftar berisi indeks `0, 1`, belum langsung ke `'matkul'`.
- **Versi benar:** Butuh satu `foreach` lagi di dalamnya untuk membuka setiap `$kelas`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Nantinya saat data multidimensi berasal dari input user atau database (misalnya daftar komentar atau nama matkul), biasakan membungkus output dengan `htmlspecialchars()` saat dicetak ke HTML agar terhindar dari XSS (dibahas tuntas di Materi 18).
- **Keterkaitan:** Di Materi 14 (**Array Functions**), kita akan mengolah array multidimensi seperti ini secara elegan menggunakan `array_map`, `array_filter`, `array_column`, dan `array_reduce` tanpa perlu menulis banyak `foreach` manual.

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Jadwal Pertandingan Turnamen Futsal** antar fakultas.

### Level 1 (Mudah)
Buat array 2 dimensi `$pertandingan` berisi 3 jadwal (masing-masing punya key `'tim_a'`, `'tim_b'`, `'jam'`). Cetak tim yang bertanding pada jadwal kedua (`indeks 1`) di terminal.

### Level 2 (Sedang)
Ubah `'jam'` pada pertandingan pertama menjadi `'16:00'`, tambahkan 1 pertandingan baru di akhir array, lalu tampilkan semua pertandingan menggunakan `foreach`.

### Level 3 (Menantang)
Buat array 3 dimensi `$turnamen` yang dikelompokkan berdasarkan grup (`'Grup A'` dan `'Grup B'`), di mana setiap grup berisi daftar tim dengan key `'nama'` dan `'poin'`. Tampilkan sebagai **kartu HTML per grup** (mirip studi kasus utama) dan cetak juga total poin seluruh tim di setiap grup.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `$pertandingan[1]['tim_a']` dan `$pertandingan[1]['tim_b']`.
- Level 2: `$pertandingan[0]['jam'] = '16:00';` dan `$pertandingan[] = [...];`.
- Level 3: Loop luar `foreach ($turnamen as $namaGrup => $daftarTim)`, hitung `$totalPoinGrup = 0;` di dalam loop luar sebelum loop dalam.

</details>

---

## 10. Cek Pemahaman

1. Bagaimana cara mengakses nilai `'Lab 1'` dari `$jadwal['Senin'][0]['ruang']` jika dijabarkan langkah per langkah?
2. Apa perbedaan `$jadwal['Rabu'] = $itemBaru;` dengan `$jadwal['Rabu'][] = $itemBaru;`?
3. Mengapa `echo "Matkul: $kelas['matkul']";` menghasilkan *Parse error*, dan bagaimana cara menulisnya yang benar?
4. Mengapa tag `<pre>` sangat membantu saat memakai `print_r()` di browser?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan kamu butuh *nested foreach* (perulangan bersarang) untuk mengolah array?

---

## 11. Ringkasan Cepat

1. Array multidimensi adalah array yang elemennya berisi array lagi.
2. Akses elemen bersarang dengan kurung siku berantai: `$data['kunci1'][0]['kunci2']`.
3. Untuk menambah item ke dalam sub-array, pakai `[]`: `$data['Grup'][] = $item;`.
4. Di dalam kutip ganda, wajib bungkus dengan `{}`: `"{$item['nama']}"`.
5. Gunakan *nested `foreach`* untuk menampilkan data 2–3 tingkat sebagai kartu atau tabel HTML.
6. Gunakan `<pre><?php print_r($arr); ?></pre>` untuk mengecek struktur bersarang saat debug.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
declare(strict_types=1);

$pertandingan = [
    ['tim_a' => 'Teknik', 'tim_b' => 'Ekonomi', 'jam' => '14:00'],
    ['tim_a' => 'Hukum',  'tim_b' => 'FISIP',   'jam' => '15:30'],
    ['tim_a' => 'MIPA',   'tim_b' => 'Kedokteran', 'jam' => '17:00'],
];

echo "Jadwal 2: {$pertandingan[1]['tim_a']} vs {$pertandingan[1]['tim_b']} ({$pertandingan[1]['jam']})\n";
```

### Level 2
```php
<?php
declare(strict_types=1);

$pertandingan = [
    ['tim_a' => 'Teknik', 'tim_b' => 'Ekonomi', 'jam' => '14:00'],
    ['tim_a' => 'Hukum',  'tim_b' => 'FISIP',   'jam' => '15:30'],
];

$pertandingan[0]['jam'] = '16:00';
$pertandingan[] = ['tim_a' => 'Sastra', 'tim_b' => 'Pertanian', 'jam' => '19:00'];

foreach ($pertandingan as $i => $match) {
    echo ($i + 1) . ". {$match['tim_a']} vs {$match['tim_b']} - {$match['jam']}\n";
}
```

### Level 3
```php
<?php
declare(strict_types=1);

$turnamen = [
    'Grup A' => [
        ['nama' => 'FC Teknik', 'poin' => 9],
        ['nama' => 'FC Hukum',  'poin' => 6],
    ],
    'Grup B' => [
        ['nama' => 'FC MIPA',   'poin' => 7],
        ['nama' => 'FC Ekonomi','poin' => 4],
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Klasemen Futsal</title></head>
<body>
    <h1>Klasemen Turnamen Futsal</h1>
    <?php foreach ($turnamen as $grup => $timList): ?>
        <?php
            $totalPoin = 0;
            foreach ($timList as $t) {
                $totalPoin += $t['poin'];
            }
        ?>
        <section style="border:1px solid #ccc; padding:12px; margin-bottom:12px;">
            <h2><?= $grup ?> (Total Poin: <?= $totalPoin ?>)</h2>
            <ul>
                <?php foreach ($timList as $tim): ?>
                    <li><?= $tim['nama'] ?> — <?= $tim['poin'] ?> poin</li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</body>
</html>
```

</details>

---

**Materi berikutnya:** [14. Array Functions](14-array-functions.md)  
Kenapa urutannya begitu? Setelah bisa menyusun dan menelusuri array multidimensi dengan `foreach`, sekarang kita akan belajar fungsi-fungsi bawaan PHP (`array_map`, `array_filter`, `array_reduce`, `array_column`, `usort`) untuk menyaring, mengubah, dan meringkas data jauh lebih cepat—sama seperti `.map()` dan `.filter()` di JavaScript!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 14!
