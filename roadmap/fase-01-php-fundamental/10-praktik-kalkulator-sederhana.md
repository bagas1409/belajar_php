# 10. PRAKTIK: Kalkulator Sederhana

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6.  
> **Tipe Materi:** PRAKTIK (Kerjakan bertahap sesuai milestone & lengkapi bagian `TODO` sebelum melihat kunci jawaban di paling bawah!)

---

## 1. Gambaran Besar

Membaca teori tanpa menulis program utuh dari nol sering membuat kita merasa paham padahal masih bingung saat menghadapi layar kosong. Di praktik pertama ini, kamu akan menggabungkan **variabel, operator, `match`, fungsi, perulangan, array, dan format string** menjadi sebuah **Kalkulator Sederhana** yang punya fitur riwayat perhitungan. Kamu akan membuatnya dalam dua versi: versi **CLI** (membaca input langsung dari terminal) dan versi **Web** (menampilkan hasil dan riwayat di browser).

---

## 2. Analogi Dunia Nyata

Bayangkan **mesin kasir mini** yang punya dua bagian: **tombol hitung** (fungsi kalkulator) dan **kertas struk gulung** (array riwayat). Setiap kali kamu menekan tombol hitung, mesin mengecek dulu apakah operasinya masuk akal (misalnya tidak membagi dengan nol), lalu mencetak hasilnya dan mencatat baris baru ke kertas struk gulung.

---

## 3. Peta Konsep yang Dipakai

| Konsep Fase 1 | Dipakai untuk Apa di Proyek Ini |
| :--- | :--- |
| `declare(strict_types=1)` & Type Hint | Memastikan angka input benar-benar `float` |
| `match` | Memilih operasi `+`, `-`, `*`, `/` dengan aman |
| `function` & `?float` (nullable) | Membungkus fungsi `hitung()` yang mengembalikan `null` jika dibagi nol |
| `array` & `foreach` | Menyimpan dan menampilkan riwayat perhitungan |
| `number_format()` | Memformat angka agar rapi (tanpa `.00` berlebih jika bulat) |

---

## 4. Spesifikasi Proyek

### Daftar Fitur
1. Mendukung 4 operasi dasar: tambah (`+`), kurang (`-`), kali (`*`), bagi (`/`).
2. **Validasi pembagian dengan nol:** jika pembagi `0`, tampilkan pesan error yang ramah, jangan sampai program crash (*DivisionByZeroError*).
3. **Riwayat perhitungan:** menyimpan daftar operasi yang sudah dilakukan (misal `"10 + 5 = 15"`).
4. **Format angka:** angka diformat rapi (misal `1.500` atau `2,5`).
5. **Dua mode:**
   - Mode CLI (`cli.php`): membaca input berulang dari pengguna lewat terminal hingga mengetik `keluar`.
   - Mode Web (`index.php`): menampilkan form hitung sederhana + daftar riwayat di browser *(pratinjau singkat `$_POST` — dibahas lengkap di Fase 2)*.

### Rancangan Struktur Folder
```text
fase1/
└── 10-kalkulator/
    ├── kalkulator_helper.php   # Kumpulan fungsi murni (hitung, formatAngka)
    ├── cli.php                 # Aplikasi versi terminal
    └── index.php               # Aplikasi versi web
```

### Rancangan Alur (CLI)
```text
[Mulai] -> [Tampilkan menu] -> [Baca input angka1, operator, angka2]
   │
   ├─ Jika operator tidak valid / bagi nol -> [Tampilkan pesan error]
   └─ Jika valid -> [Hitung] -> [Simpan ke array $riwayat] -> [Tampilkan hasil]
   │
   └─ Tanya: hitung lagi? (y/n) -> Jika "n", tampilkan semua $riwayat & selesai.
```

---

## 5. Milestone & Kerangka Kode (`TODO`)

Kerjakan **satu milestone dalam satu waktu**. Jangan langsung melompat ke kunci jawaban!

### Milestone 1: Fungsi Inti (`fase1/10-kalkulator/kalkulator_helper.php`)
Lengkapi fungsi `hitung()` dan `formatAngka()`.

```php
<?php
declare(strict_types=1);

function hitung(float $a, string $operator, float $b): ?float
{
    // TODO 1: Jika $operator === '/' dan $b == 0.0, kembalikan null
    // TODO 2: Gunakan match ($operator) untuk '+', '-', '*', '/'
    //         Kembalikan null untuk operator selain keempat itu
}

function formatAngka(float $angka): string
{
    // TODO 3: Jika angka bulat (misal fmod($angka, 1.0) == 0.0), format 0 desimal.
    //         Jika ada desimal, format 2 desimal dengan pemisah ',' dan '.'
}
```

### Milestone 2: Versi CLI (`fase1/10-kalkulator/cli.php`)
Di PHP CLI, kita membaca ketikan user dengan `trim(fgets(STDIN))` (atau `readline()`).

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/kalkulator_helper.php'; // Memuat file fungsi (dibahas lengkap di Fase 2)

$riwayat = [];

while (true) {
    echo "\n=== KALKULATOR CLI ===\n";
    echo "Angka pertama (atau ketik 'keluar'): ";
    $input1 = trim(fgets(STDIN));
    if ($input1 === 'keluar') {
        break;
    }

    echo "Operator (+, -, *, /): ";
    $op = trim(fgets(STDIN));

    echo "Angka kedua: ";
    $input2 = trim(fgets(STDIN));

    // TODO 4: Validasi apakah $input1 dan $input2 numerik dengan is_numeric()
    //         Jika tidak numerik, tampilkan pesan error dan 'continue;'

    $a = (float) $input1;
    $b = (float) $input2;
    $hasil = hitung($a, $op, $b);

    // TODO 5: Jika $hasil === null, tampilkan pesan error (operator salah atau bagi nol)
    //         Jika berhasil, format catatan "$a $op $b = $hasil" dan masukkan ke $riwayat, lalu cetak
}

// TODO 6: Setelah keluar dari loop, cetak semua isi $riwayat dengan foreach
```

### Milestone 3: Versi Web Sederhana (`fase1/10-kalkulator/index.php`)
*(Pratinjau Fase 2: `$_POST` berisi data yang dikirim dari `<form method="POST">`, dan `htmlspecialchars()` mengamankan teks saat dicetak ke HTML.)*

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/kalkulator_helper.php';

$riwayatContoh = [
    '120 + 30 = 150',
    '500 / 4 = 125',
];

$hasilTeks = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = (float) ($_POST['angka1'] ?? 0);
    $op = $_POST['operator'] ?? '+';
    $b = (float) ($_POST['angka2'] ?? 0);

    // TODO 7: Panggil hitung($a, $op, $b).
    //         Jika null -> isi $error = 'Operasi tidak valid atau pembagian dengan nol!';
    //         Jika berhasil -> isi $hasilTeks dan tambahkan ke $riwayatContoh!
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kalkulator PHP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-md w-full rounded-2xl shadow p-6 space-y-5">
        <h1 class="text-xl font-bold text-slate-900">Kalkulator PHP</h1>

        <form method="POST" class="space-y-3">
            <div class="grid grid-cols-3 gap-2">
                <input type="number" step="any" name="angka1" required placeholder="Angka 1" class="border rounded-lg px-3 py-2">
                <select name="operator" class="border rounded-lg px-3 py-2">
                    <option value="+">+</option>
                    <option value="-">-</option>
                    <option value="*">×</option>
                    <option value="/">÷</option>
                </select>
                <input type="number" step="any" name="angka2" required placeholder="Angka 2" class="border rounded-lg px-3 py-2">
            </div>
            <button type="submit" class="w-full bg-indigo-600 text-white py-2 rounded-lg font-semibold">
                Hitung
            </button>
        </form>

        <!-- TODO 8: Tampilkan $error (kotak merah) jika ada, atau $hasilTeks (kotak hijau) jika ada -->

        <div>
            <h2 class="text-sm font-semibold text-slate-600 mb-2">Riwayat</h2>
            <ul class="text-sm space-y-1 text-slate-700">
                <?php foreach ($riwayatContoh as $baris): ?>
                    <li class="bg-slate-50 px-3 py-1.5 rounded"><?= htmlspecialchars($baris) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</body>
</html>
```

---

## 6. Cek di Browser / Terminal

1. Uji versi CLI: `php fase1/10-kalkulator/cli.php` — coba masukkan pembagian dengan `0`, huruf acak seperti `"abc"`, dan beberapa perhitungan normal lalu ketik `keluar`.
2. Uji versi Web: `php -S localhost:8000 -t fase1/10-kalkulator`, buka `http://localhost:8000`.

---

## 7. Kesalahan Umum Saat Praktik

1. **Lupa mengecek `0` sebelum membagi:** Di PHP 8, `10 / 0` langsung melempar `Fatal error: Uncaught DivisionByZeroError`.
2. **Memakai `== 0` vs `== 0.0` pada `float`:** Gunakan `abs($b) < 0.0000001` atau `$b == 0.0` setelah memastikan tipenya `float`.
3. **Riwayat web hilang saat refresh:** Di versi web ini riwayat baru disimpan di array sementara (belum pakai `$_SESSION` atau database—itu akan kita pelajari di Fase 4 & 5!).

---

## 8. Jawaban Lengkap (Buka Setelah Mencoba!)

<details>
<summary>🔑 Kunci Jawaban Lengkap (Milestone 1–3)</summary>

### `kalkulator_helper.php`
```php
<?php
declare(strict_types=1);

function hitung(float $a, string $operator, float $b): ?float
{
    if ($operator === '/' && $b == 0.0) {
        return null;
    }

    return match ($operator) {
        '+' => $a + $b,
        '-' => $a - $b,
        '*' => $a * $b,
        '/' => $a / $b,
        default => null,
    };
}

function formatAngka(float $angka): string
{
    if (fmod($angka, 1.0) == 0.0) {
        return number_format($angka, 0, ',', '.');
    }
    return number_format($angka, 2, ',', '.');
}
```

### `cli.php`
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/kalkulator_helper.php';

$riwayat = [];

while (true) {
    echo "\n=== KALKULATOR CLI ===\n";
    echo "Angka pertama (atau ketik 'keluar'): ";
    $input1 = trim(fgets(STDIN));
    if ($input1 === 'keluar') {
        break;
    }

    echo "Operator (+, -, *, /): ";
    $op = trim(fgets(STDIN));

    echo "Angka kedua: ";
    $input2 = trim(fgets(STDIN));

    if (!is_numeric($input1) || !is_numeric($input2)) {
        echo "Error: Masukkan angka yang valid!\n";
        continue;
    }

    $a = (float) $input1;
    $b = (float) $input2;
    $hasil = hitung($a, $op, $b);

    if ($hasil === null) {
        echo "Error: Operator tidak dikenal atau pembagian dengan nol!\n";
        continue;
    }

    $catatan = formatAngka($a) . " $op " . formatAngka($b) . " = " . formatAngka($hasil);
    $riwayat[] = $catatan;
    echo "Hasil: $catatan\n";
}

echo "\n=== RIWAYAT PERHITUNGAN ===\n";
if (count($riwayat) === 0) {
    echo "(Belum ada perhitungan)\n";
} else {
    foreach ($riwayat as $i => $item) {
        echo ($i + 1) . ". $item\n";
    }
}
```

### `index.php` (Bagian yang dilengkapi)
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = (float) ($_POST['angka1'] ?? 0);
    $op = $_POST['operator'] ?? '+';
    $b = (float) ($_POST['angka2'] ?? 0);

    $hasil = hitung($a, $op, $b);
    if ($hasil === null) {
        $error = 'Operasi tidak valid atau pembagian dengan nol!';
    } else {
        $hasilTeks = formatAngka($a) . " $op " . formatAngka($b) . ' = ' . formatAngka($hasil);
        $riwayatContoh[] = $hasilTeks;
    }
}
```
Dan di HTML:
```php
<?php if ($error !== null): ?>
    <div class="bg-red-50 text-red-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($error) ?></div>
<?php elseif ($hasilTeks !== null): ?>
    <div class="bg-emerald-50 text-emerald-700 p-3 rounded-lg text-base font-bold"><?= htmlspecialchars($hasilTeks) ?></div>
<?php endif; ?>
```

</details>

---

**Materi berikutnya:** [11. PRAKTIK: Program Pengelolaan Nilai](11-praktik-program-pengelolaan-nilai.md)  
Kenapa urutannya begitu? Setelah melatih logika input dan perhitungan sederhana, di praktik kedua kita akan mengolah **kumpulan data mahasiswa** (array asosiatif bersarang, statistik, ranking, dan tabel HTML).
