<?php
// EKSPERIMEN 3: Menggabungkan $_POST + isset() + function (parameter & return)
// Buka: http://localhost:8000/latihan-03-function-dan-return.php

// ---------------------------------------------------------
// BAGIAN 1: MESIN FUNCTION (Persis pola di koneksi.php!)
// ---------------------------------------------------------
// Perhatikan: Di bawah kita memanggil cekKelulusan($_POST).
// Isi $_POST otomatis masuk ke parameter $data di dalam sini!
function cekKelulusan($data)
{
    $nama  = trim($data["nama"] ?? '');
    $nilai = (int) ($data["nilai"] ?? 0);

    if ($nama === '') {
        return "Nama tidak boleh kosong!";
    }

    if ($nilai >= 75) {
        return "$nama dinyatakan LULUS dengan nilai $nilai.";
    } else {
        return "$nama dinyatakan BELUM LULUS (nilai: $nilai).";
    }
}

// ---------------------------------------------------------
// BAGIAN 2: SATPAM isset() + PANGGIL FUNCTION
// ---------------------------------------------------------
if (isset($_POST["cek"])) {
    // 1. Kirim $_POST ke corong $data milik cekKelulusan()
    // 2. Tangkap hasil 'return'-nya ke variabel $hasilCek
    $hasilCek = cekKelulusan($_POST);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Latihan 3: $_POST + isset() + function</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto bg-white rounded-2xl shadow p-6 space-y-5 text-sm">
        <h1 class="text-xl font-bold text-slate-900">Latihan 3: <code>$_POST</code> + <code>isset()</code> + <code>function</code></h1>

        <form action="" method="post" class="space-y-3">
            <div>
                <label class="block font-medium mb-1">Nama Mahasiswa (<code>name="nama"</code>)</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($_POST["nama"] ?? '') ?>"
                    class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Nilai (<code>name="nilai"</code>)</label>
                <input type="number" name="nilai" value="<?= htmlspecialchars($_POST["nilai"] ?? '') ?>"
                    class="w-full border rounded-lg px-3 py-2">
            </div>
            <button type="submit" name="cek"
                class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-semibold cursor-pointer">
                Cek Kelulusan (name="cek")
            </button>
        </form>

        <!-- Kotak ini hanya tampil kalau $hasilCek sudah terisi dari return function -->
        <?php if (isset($hasilCek)): ?>
            <div class="bg-indigo-50 border border-indigo-200 text-indigo-900 p-4 rounded-xl font-semibold">
                <?= htmlspecialchars($hasilCek) ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
