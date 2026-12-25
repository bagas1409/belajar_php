<!DOCTYPE html>
<html>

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

<body>



    <?php
    // for($i = 0; $i < 5; $i++ ){
    // echo 'Hello World!<br>' ;
    // }

    // $x = 5 * 2;
    // echo $x;

    // $i = 0;
    // while ($i < 8){
    //     echo"bagas ganteng <br>";
    // $i++;
    //     }
    ?>
    <!-- <div class="bg-emerald-700 flex flex-row gap-2">
    <p>bagas</p> -->
    <?php
    // $bagas = 0;
    // while ($bagas < 8){
    //       echo '<p class="text-sm">Bagas ke-'  . $bagas .'</p>';
    // $bagas++;
    // }

    ?>
    <?php

    // $absen = 90;
    // $nilai = 90;
    // if ($absen >= 100 && $nilai >= 100){
    //     echo"kamu lulus dan masuk universitas kosuke";
    // }else if($nilai >=80 && $absen >= 80){
    // echo"kamu lulus dengan baik";
    // }else if($nilai >=75 && $absen >= 75){
    //     echo"kamu lulus";
    // }else{
    //     echo"kamu gak lulus";
    // }
    ?>
    <?php $students = [
        [
            "nama" => "Bagas Permana",
            "npm" => "231001001",
            "prodi" => "Rekayasa Perangkat Lunak",
            "fakultas" => "Teknik",
            "email" => "bagas@gmail.com",
            "status" => "Tidak lulus"
        ],
        [
            "nama" => "Andi Saputra",
            "npm" => "231001002",
            "prodi" => "Informatika",
            "fakultas" => "Teknik",
            "email" => "andi@gmail.com",
            "status" => "lulus"
        ],
        [
            "nama" => "Siti Aisyah",
            "npm" => "231001003",
            "prodi" => "Sistem Informasi",
            "fakultas" => "Teknik",
            "email" => "siti@gmail.com",
            "status" => "lulus"
        ],
        [
            "nama" => "Rizky Pratama",
            "npm" => "231001004",
            "prodi" => "Rekayasa Perangkat Lunak",
            "fakultas" => "Teknik",
            "email" => "rizky@gmail.com",
            "status" => "Tidak lulus"
        ],
        [
            "nama" => "Dinda Putri",
            "npm" => "231001005",
            "prodi" => "Manajemen",
            "fakultas" => "Ekonomi",
            "email" => "dinda@gmail.com",
            "status" => "lulus"
        ],
        [
            "nama" => "Fajar Ramadhan",
            "npm" => "231001006",
            "prodi" => "Akuntansi",
            "fakultas" => "Ekonomi",
            "email" => "fajar@gmail.com",
            "status" => "lulus"
        ],
        [
            "nama" => "Nadia Safitri",
            "npm" => "231001007",
            "prodi" => "Pendidikan Bahasa Inggris",
            "fakultas" => "Keguruan",
            "email" => "nadia@gmail.com",
            "status" => "lulus"
        ],
        [
            "nama" => "Dimas Arya",
            "npm" => "231001008",
            "prodi" => "Informatika",
            "fakultas" => "Teknik",
            "email" => "dimas@gmail.com",
            "status" => "lulus"
        ],
        [
            "nama" => "Putri Amelia",
            "npm" => "231001009",
            "prodi" => "Manajemen",
            "fakultas" => "Ekonomi",
            "email" => "putri@gmail.com",
            "status" => "lulus"
        ],
        [
            "nama" => "Reza Maulana",
            "npm" => "231001010",
            "prodi" => "Sistem Informasi",
            "fakultas" => "Teknik",
            "email" => "reza@gmail.com",
            "status" => "lulus"
        ]

    ];
    ?>
    <!-- </div> -->
    <div class="bg-[#123B36] h-full p-10">
        <div class=" flex flex-col mx-20 justify-center items-center ">
            <div class="mb-2 mt-2 ">
                <h1 class="uppercase bg-white p-3 rounded-md font-bold text-2xl">Selamat datang <?= $_POST["nama"]; ?>
                </h1>
            </div>
            <div
                class="bg-[#E4EEEA] h-[200px] w-full p-6 justify-center items-center flex flex-col rounded-lg  border-2 border-[#8E1523]">

                <?php
                $nilai = 90;
                $absen = 10;
                if ($nilai >= 90 && $absen >= 90) {
                    echo '<p class="text-2xl capitalize font-bold ">mahasisa lulusan terbaik</p>' . PHP_EOL;
                } else if ($nilai >= 80 && $absen >= 80) {
                    echo '<p class="text-2xl capitalize font-bold">mahasisa lulus</p>' . PHP_EOL;
                } else {
                    echo '<p class="text-2xl capitalize font-bold">mahasiswa tidak lulus</p>' . PHP_EOL;
                }
                ?>
            </div>
            <div class="mt-2  grid grid-cols-4 gap-3">
                <?php foreach ($students as $student): ?>
                    <?php if ($student["status"] === "lulus"): ?>
                        <div class="flex flex-col bg-black px-2 py-4 items-start gap-2 rounded-xl">
                            <p class="text-2xl text-white capitalize font-bold ">
                                nama: <?= $student["nama"] ?>
                            </p>
                            <p class="text-2xl text-white capitalize font-bold ">
                                npm: <?= $student["npm"] ?>
                            </p>
                            <p class="text-2xl text-white capitalize font-bold ">
                                prodi: <?= $student["prodi"] ?>
                            </p>
                            <p class="text-2xl text-white capitalize font-bold ">
                                fakultas: <?= $student["fakultas"] ?>
                            </p>
                            <p class="text-2xl text-white capitalize font-bold ">
                                email: <?= $student["email"] ?>
                            </p>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="mt-3 items-center justify-center gap-3 flex flex-row">
                <button class=" text-2xl text-white bg-green-700 px-4 py-2  font-bold rounded-lg">
                    lulus
                </button>
                <button class=" text-2xl text-white bg-red-700 px-4 py-2  font-bold rounded-lg">
                    Tidak lulus
                </button>
            </div>
            <!-- batas akhri -->
        </div>
    </div>


</body>

</html>