<?php
require __DIR__ . "/koneksi.php";


$id = $_GET["id"];


if (hapus($id) > 0) {
    $lanjut = true;
} else {
    $noo = true;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">


        <!-- Tailwind CSS v4 Play CDN -->
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

        <!-- Opsional: Kustomisasi tema ala Tailwind v4 -->
        <style type="text/tailwindcss">
            @theme {
            --color-kopi: #6f4e37;
        }
    </style>
    </head>

</head>

<body>
    <?php if (isset($lanjut)):  ?>
        <div class="bg-[#123B36] flex flex-row gap-3 absolute top-0 right-0 mt-3 mr-4 rounded-lg px-3 py-2">
            <a href="dashboard.php" class="text-white font-medium capitalize">berhasil ditambah </a>
        </div>
    <?php endif ?>

    <?php if (isset($noo)):  ?>
        <div class="bg-[#123B36] flex flex-row gap-3 absolute top-0 right-0 mt-3 mr-4 rounded-lg px-3 py-2">
            <a href="dashboard.php" class="text-white font-medium capitalize">gagal </a>
        </div>
    <?php endif ?>
</body>

</html>