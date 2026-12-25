<?php

require __DIR__ . '/koneksi.php';
// $conn = pg_connect("host=localhost port=5432 dbname=students user=postgres password=bagas");
$id = $_GET["id"];


$mhs = query("SELECT * FROM  mahasiswa WHERE id = $id")[0];

if (isset($_POST["submit"])) {
    if (ubah($_POST) > 0) {
        $lanjut = true;
        $mhs = query("SELECT * FROM mahasiswa WHERE id = " . (int) $id)[0];
    } else {
        echo "gagal ubah data";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <!-- Tailwind CSS v4 Play CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="">

    <div class="flex flex-col items-center justify-center mt-10 static ">
        <?php if (isset($lanjut)):  ?>
            <div class="bg-[#123B36] flex flex-row gap-3 absolute top-0 right-0 mt-3 mr-4 rounded-lg px-3 py-2">
                <a href="dashboard.php" class="text-white font-medium capitalize">berhasil ubah </a>
            </div>
        <?php endif ?>
        <!-- batas -->

        <p class="uppercase font-bold">ubah data</p>
        <form action="" method="post"
            class="items-center justify-center bg-slate-300 rounded-lg p-4 gap-3 shadow-lg border-2 border-amber-500">
            <input type="hidden" name="id" value="<?= $mhs["id"]; ?>">
            <div class="flex flex-row gap-4 capitalize">
                <p>nama : </p>
                <input type="text" name="nama" placeholder="masukan nama...." required value="<?= $mhs["nama"]; ?>">
            </div>
            <div class="flex flex-row gap-4 capitalize">
                <p>NPM : </p>
                <input type="text" name="npm" placeholder="masukan nama...." required value="<?= $mhs["npm"]; ?>">

            </div>
            <div class="flex flex-row gap-4 capitalize">
                <p>Prodi : </p>
                <input type="text" name="prodi" placeholder="masukan nama...." required value="<?= $mhs["prodi"]; ?>">
            </div>
            <div class="flex flex-row gap-4 capitalize">
                <p>Fakultas : </p>
                <input type="text" name="fakultas" placeholder="masukan nama...." required
                    value="<?= $mhs["fakultas"]; ?>">
            </div>
            <div class=" items-center justify-center mt-2">
                <button type="submit" name="submit"
                    class="rounded-lg cursor-pointer font-bold capitalize py-2 px-6 bg-[#1F3123] text-white">ubah</button>
            </div>
        </form>
    </div>
</body>

</html>