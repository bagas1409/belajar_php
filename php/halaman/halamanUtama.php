<!DOCTYPE html>
<html lang="en">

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

<body>
    <div class="flex flex-row gap-4 mt-10  justify-center items-center">
        <form class="flex flex-row gap-4 justify-center items-center" action="index.php" method="post">
            <div class="">
                <button class="bg-cyan-500 px-8 py-1 text-xl text-white rounded-lg  cursor-pointer">kirim</button>
            </div>
            <div class="bg-cyan-500 p-4 rounded-lg ">
                <input class="cursor-pointer" type="text" name="nama" placeholder="Masukan Nama">
            </div>
        </form>
    </div>
</body>

</html>