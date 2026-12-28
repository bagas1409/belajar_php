<?php


require __DIR__ . '/koneksi.php';
$mahasiswa = query("SELECT * FROM mahasiswa");

if (isset($_POST["cari"])) {
    $mahasiswa = cari($_POST["keyword"]);
}
?>


<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa</title>

    <!-- Tailwind CSS v4 Play CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-5xl mx-auto bg-white rounded-xl shadow border border-slate-200 overflow-hidden">
        <div class="flex flex-row justify-between">
            <div class="p-2 items-center py-3">
                <a href="tambah.php"
                    class="rounded-lg  text-[#EEEEEE] font-bold cursor-pointer capitalize py-2 px-4 bg-[#FF5722]">Tambah
                    data</a>
            </div>

            <div class="p-2 items-center py-3">
                <form action="" method="post">
                    <input type="text" name="keyword" placeholder="masukan disini"
                        class="border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <button
                        class="bg-[#FF5722] px-3 justify-center items-center rounded-lg font-medium capitalize py-2 text-white"
                        type="submit" name="cari">cari</button>
                </form>
            </div>
        </div>
        <!-- Tabel Sederhana -->
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-800 text-white text-sm uppercase">
                <tr>
                    <th class="px-4 py-3">No</th>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">NPM</th>
                    <th class="px-4 py-3">Prodi</th>
                    <th class="px-4 py-3">Fakultas</th>
                    <th class="px-4 py-3">Aksi</th>
                </tr>

            </thead>
            <tbody class="divide-y divide-slate-200 text-sm text-slate-700">

                <?php $i = 1; ?>
                <?php
                foreach ($mahasiswa as $tabel) : ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3"><?= $i; ?></td>
                        <td class="px-4 py-3 font-medium"><?= $tabel["nama"] ?></td>
                        <td class="px-4 py-3"><?= $tabel["npm"] ?></td>
                        <td class="px-4 py-3"><?= $tabel["prodi"] ?></td>
                        <td class="px-4 py-3"><?= $tabel["fakultas"] ?></td>
                        <td class="px-4 py-3 flex gap-2">
                            <a href="ubah.php?id=<?= $tabel["id"]; ?>"
                                class="text-indigo-600 hover:underline font-medium">Ubah</a>
                            <a onclick=" return confirm ('yakin?')" ; href="hapus.php?id=<?= $tabel["id"];  ?>"
                                class="text-red-600 hover:underline font-medium">Hapus</a>
                        </td>
                    </tr>
                    <?php $i++ ?>
                <?php endforeach ?>

            </tbody>
        </table>
    </div>
</body>

</html>