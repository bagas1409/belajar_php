# 11. PRAKTIK: Program Pengelolaan Nilai

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6.  
> **Tipe Materi:** PRAKTIK (Kerjakan bertahap sesuai milestone & lengkapi bagian `TODO` sebelum melihat kunci jawaban di paling bawah!)

---

## 1. Gambaran Besar

Di dunia nyata, aplikasi hampir selalu menampilkan **daftar data** dalam bentuk tabel atau ringkasan statistik—seperti rekap nilai mahasiswa, laporan penjualan, atau daftar karyawan. Di praktik kedua ini, kamu akan mengolah daftar data mahasiswa menggunakan **array asosiatif**, menghitung rata-rata kelas, mencari nilai tertinggi & terendah, menentukan grade (`A`–`E`) dan status kelulusan, mengurutkan ranking, lalu menampilkannya dalam tabel HTML yang rapi.

---

## 2. Analogi Dunia Nyata

Bayangkan seorang **dosen wali** yang punya map berisi kartu nilai tiap mahasiswa (`['nama' => ..., 'nilai' => ...]`). Pertama-tama dosen mengurutkan map dari nilai tertinggi ke terendah (**ranking**), lalu mencatat siapa juara kelas dan siapa yang nilainya paling rendah, dan akhirnya menempelkan rekapannya di papan pengumuman (**tabel HTML**).

---

## 3. Spesifikasi Proyek

### Daftar Fitur
1. Data mahasiswa disimpan dalam array berisi array asosiatif (`nama`, `nim`, `nilai`).
2. Fungsi menentukan **Grade** (`A` >= 85, `B` >= 75, `C` >= 65, `D` >= 50, `E` < 50).
3. Fungsi menentukan **Status Lulus** (`Lulus` jika nilai >= 65, selain itu `Tidak Lulus`).
4. Statistik kelas: **rata-rata nilai**, **nilai tertinggi** (+ nama mahasiswanya), **nilai terendah** (+ nama mahasiswanya), dan **jumlah yang lulus**.
5. **Ranking:** mengurutkan daftar mahasiswa dari nilai tertinggi ke terendah.
6. Tampilan **tabel HTML** lengkap dengan kartu ringkasan statistik di atasnya.

### Rancangan Struktur Folder
```text
fase1/
└── 11-pengelolaan-nilai/
    ├── nilai_helper.php   # Fungsi grade, status lulus, statistik, dan sorting
    └── index.php          # Halaman tabel HTML + ringkasan
```

---

## 4. Milestone & Kerangka Kode (`TODO`)

### Milestone 1: Fungsi Penilaian (`fase1/11-pengelolaan-nilai/nilai_helper.php`)

```php
<?php
declare(strict_types=1);

function tentukanGrade(int $nilai): string
{
    // TODO 1: Gunakan match (true) untuk mengembalikan 'A', 'B', 'C', 'D', atau 'E'
}

function statusLulus(int $nilai): string
{
    // TODO 2: Kembalikan 'Lulus' jika $nilai >= 65, selain itu 'Tidak Lulus'
}

function hitungRataRata(array $daftarMahasiswa): float
{
    // TODO 3: Jika kosong kembalikan 0.0.
    //         Jumlahkan semua 'nilai' dengan foreach lalu bagi count($daftarMahasiswa)
}

function cariStatistikEkstrem(array $daftarMahasiswa): array
{
    // TODO 4: Cari mahasiswa dengan nilai tertinggi dan terendah.
    //         Kembalikan ['tertinggi' => $mhsMax, 'terendah' => $mhsMin]
}

function urutkanRanking(array $daftarMahasiswa): array
{
    // TODO 5: Urutkan dari nilai tertinggi ke terendah.
    //         Gunakan usort($daftarMahasiswa, fn($a, $b) => $b['nilai'] <=> $a['nilai']);
    //         Lalu kembalikan $daftarMahasiswa
}
```

### Milestone 2: Halaman Web Tabel Nilai (`fase1/11-pengelolaan-nilai/index.php`)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/nilai_helper.php';

$mahasiswa = [
    ['nim' => '230101', 'nama' => 'Alya Putri',    'nilai' => 88],
    ['nim' => '230102', 'nama' => 'Bima Sakti',    'nilai' => 58],
    ['nim' => '230103', 'nama' => 'Citra Lestari', 'nilai' => 94],
    ['nim' => '230104', 'nama' => 'Dimas Pratama', 'nilai' => 72],
    ['nim' => '230105', 'nama' => 'Eka Wijaya',    'nilai' => 45],
    ['nim' => '230106', 'nama' => 'Fajar Nugroho', 'nilai' => 81],
];

// TODO 6: Panggil urutkanRanking(), hitungRataRata(), dan cariStatistikEkstrem()
// TODO 7: Hitung berapa mahasiswa yang lulus (boleh pakai foreach)
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Nilai Mahasiswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-3xl mx-auto space-y-6">
        <h1 class="text-2xl font-bold text-slate-900">Rekap Nilai Pemrograman Web</h1>

        <!-- TODO 8: Tampilkan 3 kartu statistik: Rata-rata, Nilai Tertinggi, Nilai Terendah -->

        <div class="bg-white rounded-2xl shadow overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-800 text-white">
                    <tr>
                        <th class="px-4 py-3">Rank</th>
                        <th class="px-4 py-3">NIM</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Nilai</th>
                        <th class="px-4 py-3">Grade</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <!-- TODO 9: Loop $ranking dengan foreach ($ranking as $idx => $mhs):
                         - Rank = $idx + 1
                         - Panggil tentukanGrade($mhs['nilai']) dan statusLulus($mhs['nilai'])
                         - Beri warna hijau untuk Lulus dan merah untuk Tidak Lulus -->
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
```

---

## 5. Cek di Browser / Terminal

- Jalankan `php -S localhost:8000 -t fase1/11-pengelolaan-nilai` dan buka `http://localhost:8000`.
- Pastikan peringkat #1 adalah **Citra Lestari (94, Grade A)** dan peringkat terakhir adalah **Eka Wijaya (45, Grade E, Tidak Lulus)**.

---

## 6. Kesalahan Umum Saat Praktik

1. **Lupa bahwa `usort()` mengembalikan `bool`, bukan array baru:** `usort()` mengubah array yang dikirim langsung, jadi jangan tulis `$hasil = usort(...)`—panggil `usort(...)` dulu, baru `return $daftarMahasiswa;`.
2. **Kebalik arah `<=>` saat mengurutkan:** `$a['nilai'] <=> $b['nilai']` mengurutkan dari terkecil ke terbesar (*ascending*), sedangkan `$b['nilai'] <=> $a['nilai']` dari terbesar ke terkecil (*descending*).

---

## 7. Jawaban Lengkap (Buka Setelah Mencoba!)

<details>
<summary>🔑 Kunci Jawaban Lengkap (Milestone 1–2)</summary>

### `nilai_helper.php`
```php
<?php
declare(strict_types=1);

function tentukanGrade(int $nilai): string
{
    return match (true) {
        $nilai >= 85 => 'A',
        $nilai >= 75 => 'B',
        $nilai >= 65 => 'C',
        $nilai >= 50 => 'D',
        default      => 'E',
    };
}

function statusLulus(int $nilai): string
{
    return $nilai >= 65 ? 'Lulus' : 'Tidak Lulus';
}

function hitungRataRata(array $daftarMahasiswa): float
{
    $jumlah = count($daftarMahasiswa);
    if ($jumlah === 0) {
        return 0.0;
    }

    $total = 0;
    foreach ($daftarMahasiswa as $mhs) {
        $total += $mhs['nilai'];
    }

    return round($total / $jumlah, 1);
}

function cariStatistikEkstrem(array $daftarMahasiswa): array
{
    $tertinggi = $daftarMahasiswa[0];
    $terendah = $daftarMahasiswa[0];

    foreach ($daftarMahasiswa as $mhs) {
        if ($mhs['nilai'] > $tertinggi['nilai']) {
            $tertinggi = $mhs;
        }
        if ($mhs['nilai'] < $terendah['nilai']) {
            $terendah = $mhs;
        }
    }

    return [
        'tertinggi' => $tertinggi,
        'terendah'  => $terendah,
    ];
}

function urutkanRanking(array $daftarMahasiswa): array
{
    usort($daftarMahasiswa, fn(array $a, array $b): int => $b['nilai'] <=> $a['nilai']);
    return $daftarMahasiswa;
}
```

### `index.php`
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/nilai_helper.php';

$mahasiswa = [
    ['nim' => '230101', 'nama' => 'Alya Putri',    'nilai' => 88],
    ['nim' => '230102', 'nama' => 'Bima Sakti',    'nilai' => 58],
    ['nim' => '230103', 'nama' => 'Citra Lestari', 'nilai' => 94],
    ['nim' => '230104', 'nama' => 'Dimas Pratama', 'nilai' => 72],
    ['nim' => '230105', 'nama' => 'Eka Wijaya',    'nilai' => 45],
    ['nim' => '230106', 'nama' => 'Fajar Nugroho', 'nilai' => 81],
];

$ranking = urutkanRanking($mahasiswa);
$rataRata = hitungRataRata($mahasiswa);
$ekstrem = cariStatistikEkstrem($mahasiswa);

$jumlahLulus = 0;
foreach ($mahasiswa as $mhs) {
    if (statusLulus($mhs['nilai']) === 'Lulus') {
        $jumlahLulus++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Nilai Mahasiswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex justify-between items-center">
            <h1 class="text-2xl font-bold text-slate-900">Rekap Nilai Pemrograman Web</h1>
            <span class="text-sm bg-indigo-100 text-indigo-800 px-3 py-1 rounded-full font-medium">
                Lulus: <?= $jumlahLulus ?> / <?= count($mahasiswa) ?>
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-xs text-slate-500">Rata-rata Kelas</p>
                <p class="text-2xl font-bold text-slate-900"><?= $rataRata ?></p>
            </div>
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-xs text-slate-500">Nilai Tertinggi</p>
                <p class="text-2xl font-bold text-emerald-600"><?= $ekstrem['tertinggi']['nilai'] ?></p>
                <p class="text-xs text-slate-600"><?= $ekstrem['tertinggi']['nama'] ?></p>
            </div>
            <div class="bg-white p-4 rounded-xl shadow">
                <p class="text-xs text-slate-500">Nilai Terendah</p>
                <p class="text-2xl font-bold text-red-600"><?= $ekstrem['terendah']['nilai'] ?></p>
                <p class="text-xs text-slate-600"><?= $ekstrem['terendah']['nama'] ?></p>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow overflow-hidden">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-800 text-white">
                    <tr>
                        <th class="px-4 py-3">Rank</th>
                        <th class="px-4 py-3">NIM</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Nilai</th>
                        <th class="px-4 py-3">Grade</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($ranking as $idx => $mhs): ?>
                        <?php
                            $grade = tentukanGrade($mhs['nilai']);
                            $status = statusLulus($mhs['nilai']);
                            $lulus = $status === 'Lulus';
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold">#<?= $idx + 1 ?></td>
                            <td class="px-4 py-3 font-mono"><?= $mhs['nim'] ?></td>
                            <td class="px-4 py-3 font-medium"><?= $mhs['nama'] ?></td>
                            <td class="px-4 py-3"><?= $mhs['nilai'] ?></td>
                            <td class="px-4 py-3 font-bold"><?= $grade ?></td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $lulus ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' ?>">
                                    <?= $status ?>
                                </span>
                            </td>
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

**Materi berikutnya:** [12. Ujian Fase 1](12-ujian-fase-1-standar-lulus-bisa-menulis-program-php-dasar-tanpa-googling-tiap-baris.md)  
Kenapa urutannya begitu? Semua materi dan praktik Fase 1 sudah selesai. Saatnya menguji kemampuanmu tanpa melihat catatan!
