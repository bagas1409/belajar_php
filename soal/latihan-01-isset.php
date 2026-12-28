<?php
// EKSPERIMEN 1: Melihat langsung cara kerja isset()
// Jalankan: cd d:\backup\php\belajar\soal -> php -S localhost:8000
// Buka: http://localhost:8000/latihan-01-isset.php

$variabelKosong = null;
$variabelIsi = "Halo";
$variabelSalah; // Tidak diisi apa-apa! (sengaja untuk eksperimen)

// Cek tombol: apakah $_POST["kirim"] sudah ada?
$tombolSudahDiklik = isset($_POST["kirim"]);

if ($tombolSudahDiklik) {
    $status = true; // Karena diisi true, isset($status) nanti jadi TRUE!
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Latihan 1: Memahami isset()</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto bg-white rounded-2xl shadow p-6 space-y-5 text-sm">
        <h1 class="text-xl font-bold text-slate-900">Latihan 1: Melihat Cara Kerja <code>isset()</code></h1>

        <div class="bg-slate-50 border rounded-xl p-4 space-y-1 font-mono text-xs">
            <p class="font-bold text-slate-700 mb-2">1. Hasil pengecekan variabel biasa:</p>
            <p>isset($variabelKosong) [isinya null]  => <strong><?= isset($variabelKosong) ? 'TRUE' : 'FALSE' ?></strong></p>
            <p>isset($variabelIsi)    [isinya "Halo"]=> <strong><?= isset($variabelIsi) ? 'TRUE' : 'FALSE' ?></strong></p>
            <p>isset($variabelSalah)  [tanpa = ...]  => <strong><?= isset($variabelSalah) ? 'TRUE' : 'FALSE' ?></strong></p>
            <p>isset($tidakPernahAda) [belum dibuat] => <strong><?= isset($tidakPernahAda) ? 'TRUE' : 'FALSE' ?></strong></p>
        </div>

        <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 space-y-1 font-mono text-xs">
            <p class="font-bold text-amber-900 mb-2">2. Status tombol saat ini:</p>
            <p>isset($_POST["kirim"]) => <strong><?= $tombolSudahDiklik ? 'TRUE (Tombol BARU SAJA diklik!)' : 'FALSE (Halaman baru dibuka / GET)' ?></strong></p>
            <p>isset($status)         => <strong><?= isset($status) ? 'TRUE' : 'FALSE' ?></strong></p>
        </div>

        <form action="" method="post" class="flex gap-3">
            <button type="submit" name="kirim"
                class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-semibold cursor-pointer">
                Klik Tombol Ini (name="kirim")
            </button>
            <a href="latihan-01-isset.php" class="border px-4 py-2 rounded-lg text-slate-600">
                Reset (Buka Ulang GET)
            </a>
        </form>

        <?php if (isset($status)): ?>
            <div class="bg-emerald-100 text-emerald-800 p-3 rounded-xl font-semibold">
                Kotak ini HANYA muncul karena tombol diklik dan $status = true dijalankan!
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
