<?php
if (isset($_POST["submit"])) {
    if ($_POST["username"] == "admin" && $_POST["password"] == "1234") {
        header("Location: dashboard.php");
        exit;
    } else {
        $error = true;
    }
}
?>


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




<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <form class="bg-white w-full max-w-md p-8 rounded-2xl shadow-lg border border-slate-200 flex flex-col gap-5"
        action="" method="post">
        <div class="text-center space-y-1">
            <h1 class="text-2xl font-bold text-slate-900">Masuk ke Akun</h1>
            <p class="text-sm text-slate-500">Silakan masukkan username dan password Anda</p>
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="username" class="text-sm font-semibold text-slate-700">Username</label>
            <input id="username" name="username" type="text" required placeholder="Masukkan username"
                class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="password" class="text-sm font-semibold text-slate-700">Password</label>
            <input id="password" name="password" type="password" required placeholder="Masukkan password"
                class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
        </div>

        <button name="submit" type="submit"
            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-lg transition cursor-pointer">
            Masuk
        </button>
        <?php if (isset($error)): ?>
            <p class="text-2xl text-red-700">username salah</p>
        <?php endif ?>
    </form>


</body>

</html>