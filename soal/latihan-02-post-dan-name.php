<?php
// EKSPERIMEN 2: Mengintip isi amplop $_POST secara langsung!
// Buka: http://localhost:8000/latihan-02-post-dan-name.php

$pesan = null;

if (isset($_POST["kirim_form"])) {
    // Perhatikan: key di dalam $_POST HARUS sama persis dengan name="..." di HTML!
    $nama    = $_POST["nama_kamu"] ?? '';
    $hobi    = $_POST["hobi_kamu"] ?? '';
    $pesan   = "Halo $nama, hobimu adalah $hobi!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Latihan 2: Mengintip $_POST</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto bg-white rounded-2xl shadow p-6 space-y-5 text-sm">
        <h1 class="text-xl font-bold text-slate-900">Latihan 2: Mengintip Amplop <code>$_POST</code></h1>
        <p class="text-slate-600">
            Coba isi form di bawah lalu klik Kirim. Lihat kotak hitam di bawah untuk melihat isi asli <code>$_POST</code>!
            Perhatikan juga kotak ke-3 yang <strong>tidak punya atribut <code>name</code></strong> — isinya TIDAK ikut masuk ke <code>$_POST</code>!
        </p>

        <form action="" method="post" class="space-y-3">
            <div>
                <label class="block font-medium mb-1">Nama (<code>name="nama_kamu"</code>)</label>
                <input type="text" name="nama_kamu" placeholder="Ketik namamu..."
                    class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Hobi (<code>name="hobi_kamu"</code>)</label>
                <input type="text" name="hobi_kamu" placeholder="Ketik hobimu..."
                    class="w-full border rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1 text-red-600">Kotak Tanpa Atribut <code>name</code> (Coba isi!)</label>
                <input type="text" placeholder="Isi ini tidak akan masuk $_POST!"
                    class="w-full border border-red-300 rounded-lg px-3 py-2">
            </div>
            <button type="submit" name="kirim_form"
                class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-semibold cursor-pointer">
                Kirim (name="kirim_form")
            </button>
        </form>

        <?php if (isset($pesan)): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl font-semibold">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <div class="bg-slate-900 text-emerald-300 rounded-xl p-4 font-mono text-xs overflow-x-auto">
            <p class="text-slate-400 mb-2">// Isi asli $_POST saat ini (hasil print_r($_POST)):</p>
            <pre><?php print_r($_POST); ?></pre>
        </div>
    </div>
</body>
</html>
