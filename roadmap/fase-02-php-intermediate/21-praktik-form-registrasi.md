# 21. PRAKTIK: Form Registrasi

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> **Tipe Materi:** PRAKTIK (Lengkapi milestone & bagian `TODO` terlebih dahulu sebelum membuka kunci jawaban di akhir!)

---

## 1. Gambaran Besar

Di praktik ini, kamu akan membangun **Form Registrasi Anggota Komunitas** yang menggabungkan hampir semua materi Fase 2:
- Memisahkan file fungsi (`includes/helpers.php`) dari file publik (`public/index.php`).
- Validasi input lengkap di server dengan pesan error per kolom.
- **Sticky form** agar user tidak perlu mengetik ulang saat ada satu kolom yang salah.
- **Post/Redirect/Get (PRG)** agar refresh browser tidak mendaftarkan ulang akun yang sama.
- Menyimpan pendaftar ke file JSON dengan `flock()` (di luar folder `public/`!) dan mengecek duplikasi email.

*(Catatan jujur: Di praktik ini kita belum menyimpan password sungguhan karena **Password Hashing** baru dipelajari di Fase 5; jadi kita fokus pada nama, email, peran/divisi, dan tahun masuk.)*

---

## 2. Spesifikasi Proyek

### Daftar Fitur
1. Kolom input:
   - `nama`: wajib, 3–60 karakter.
   - `email`: wajib, format email valid, **tidak boleh duplikat** dengan yang sudah terdaftar di JSON.
   - `divisi`: pilihan select (`Backend`, `Frontend`, `UI/UX`), divalidasi dengan whitelist.
   - `setuju`: checkbox syarat & ketentuan (wajib dicentang).
2. Pesan error per kolom + *sticky form*.
3. Pola PRG saat registrasi berhasil.
4. Daftar anggota yang sudah terdaftar ditampilkan di bawah form dalam tabel rapi (aman XSS dengan `htmlspecialchars`).

### Rancangan Struktur Folder
```text
fase2/21-form-registrasi/
├── data/
│   └── anggota.json          # Otomatis dibuat di luar public/
├── includes/
│   └── helpers.php           # Fungsi validasi, baca JSON, simpan JSON, helper e()
└── public/
    └── index.php             # Form registrasi & daftar anggota
```

---

## 3. Milestone & Kerangka Kode (`TODO`)

### Milestone 1: File Helper (`fase2/21-form-registrasi/includes/helpers.php`)

```php
<?php
declare(strict_types=1);

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function bacaAnggota(string $path): array
{
    // TODO 1: Jika !file_exists($path), kembalikan [].
    //         Baca dengan file_get_contents dan json_decode(..., true).
}

function emailSudahTerdaftar(array $daftarAnggota, string $email): bool
{
    // TODO 2: Cek apakah $email (case-insensitive, strtolower) sudah ada di $daftarAnggota.
    //         Boleh pakai array_column + in_array atau foreach.
}

function validasiRegistrasi(array $input, array $daftarAnggota): array
{
    $errors = [];
    $data = [
        'nama'   => trim((string) ($input['nama'] ?? '')),
        'email'  => strtolower(trim((string) ($input['email'] ?? ''))),
        'divisi' => (string) ($input['divisi'] ?? ''),
        'setuju' => isset($input['setuju']),
    ];

    // TODO 3: Validasi 'nama' (3-60 karakter)
    // TODO 4: Validasi 'email' (filter_var FILTER_VALIDATE_EMAIL & cek emailSudahTerdaftar)
    // TODO 5: Validasi 'divisi' dengan whitelist ['Backend', 'Frontend', 'UI/UX']
    // TODO 6: Validasi 'setuju' harus true

    return ['data' => $data, 'errors' => $errors];
}

function simpanAnggota(string $path, array $anggotaBaru): void
{
    // TODO 7: Pastikan folder dirname($path) ada (mkdir jika belum).
    //         Buka dengan fopen($path, 'c+'), kunci flock($fp, LOCK_EX),
    //         baca JSON lama, tambahkan $anggotaBaru, ftruncate, rewind, fwrite, LOCK_UN, fclose.
}
```

### Milestone 2: Halaman Utama (`fase2/21-form-registrasi/public/index.php`)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';

$fileData = __DIR__ . '/../data/anggota.json';
$daftarAnggota = bacaAnggota($fileData);

$data = ['nama' => '', 'email' => '', 'divisi' => 'Backend', 'setuju' => false];
$errors = [];
$sukses = ($_GET['sukses'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // TODO 8: Panggil validasiRegistrasi($_POST, $daftarAnggota).
    //         Jika count($errors) === 0:
    //         - Panggil simpanAnggota() dengan id unik (uniqid('agt_')) + nama + email + divisi + waktu
    //         - Redirect ke index.php?sukses=1 dan exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Registrasi Komunitas</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl shadow p-6 space-y-4">
            <h1 class="text-xl font-bold">Form Registrasi Komunitas</h1>

            <?php if ($sukses): ?>
                <div class="bg-emerald-50 text-emerald-700 p-3 rounded-lg text-sm">Pendaftaran berhasil disimpan!</div>
            <?php endif; ?>

            <form method="POST" novalidate class="space-y-4 text-sm">
                <!-- TODO 9: Buat input nama, email, select divisi, dan checkbox setuju
                     lengkap dengan sticky value/selected/checked serta pesan error di bawah tiap field -->
                <button type="submit" class="w-full bg-indigo-600 text-white py-2.5 rounded-lg font-semibold">
                    Daftar Sekarang
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow p-6">
            <h2 class="font-bold mb-3">Anggota Terdaftar (<?= count($daftarAnggota) ?>)</h2>
            <!-- TODO 10: Tampilkan daftar anggota dalam tabel atau list menggunakan e() -->
        </div>
    </div>
</body>
</html>
```

---

## 4. Cek di Browser / Terminal

- Jalankan `php -S localhost:8000 -t fase2/21-form-registrasi/public`.
- Uji daftar dengan email yang sama dua kali: percobaan kedua harus ditolak dengan pesan error *"Email sudah terdaftar"*.
- Uji refresh (`F5`) setelah berhasil mendaftar: data tidak boleh bertambah ganda.

---

## 5. Jawaban Lengkap (Buka Setelah Mencoba!)

<details>
<summary>🔑 Kunci Jawaban Lengkap (Milestone 1–2)</summary>

### `includes/helpers.php`
```php
<?php
declare(strict_types=1);

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function bacaAnggota(string $path): array
{
    if (!file_exists($path)) {
        return [];
    }
    $isi = file_get_contents($path);
    $data = json_decode($isi ?: '[]', true);
    return is_array($data) ? $data : [];
}

function emailSudahTerdaftar(array $daftarAnggota, string $email): bool
{
    $emails = array_map('strtolower', array_column($daftarAnggota, 'email'));
    return in_array(strtolower($email), $emails, true);
}

function validasiRegistrasi(array $input, array $daftarAnggota): array
{
    $errors = [];
    $data = [
        'nama'   => trim((string) ($input['nama'] ?? '')),
        'email'  => strtolower(trim((string) ($input['email'] ?? ''))),
        'divisi' => (string) ($input['divisi'] ?? ''),
        'setuju' => isset($input['setuju']),
    ];

    if (mb_strlen($data['nama']) < 3 || mb_strlen($data['nama']) > 60) {
        $errors['nama'] = 'Nama wajib 3–60 karakter.';
    }

    if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Format email tidak valid.';
    } elseif (emailSudahTerdaftar($daftarAnggota, $data['email'])) {
        $errors['email'] = 'Email ini sudah terdaftar.';
    }

    if (!in_array($data['divisi'], ['Backend', 'Frontend', 'UI/UX'], true)) {
        $errors['divisi'] = 'Pilihan divisi tidak valid.';
    }

    if (!$data['setuju']) {
        $errors['setuju'] = 'Kamu wajib menyetujui syarat & ketentuan.';
    }

    return ['data' => $data, 'errors' => $errors];
}

function simpanAnggota(string $path, array $anggotaBaru): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $fp = fopen($path, 'c+');
    if ($fp !== false && flock($fp, LOCK_EX)) {
        $size = filesize($path);
        $isi = $size > 0 ? fread($fp, $size) : '[]';
        $daftar = json_decode($isi ?: '[]', true);
        if (!is_array($daftar)) {
            $daftar = [];
        }
        $daftar[] = $anggotaBaru;

        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($daftar, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}
```

### `public/index.php`
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';

$fileData = __DIR__ . '/../data/anggota.json';
$daftarAnggota = bacaAnggota($fileData);

$data = ['nama' => '', 'email' => '', 'divisi' => 'Backend', 'setuju' => false];
$errors = [];
$sukses = ($_GET['sukses'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hasil = validasiRegistrasi($_POST, $daftarAnggota);
    $data = $hasil['data'];
    $errors = $hasil['errors'];

    if (count($errors) === 0) {
        simpanAnggota($fileData, [
            'id'     => uniqid('agt_'),
            'nama'   => $data['nama'],
            'email'  => $data['email'],
            'divisi' => $data['divisi'],
            'waktu'  => date('Y-m-d H:i:s'),
        ]);
        header('Location: index.php?sukses=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Registrasi Komunitas</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl shadow p-6 space-y-4">
            <h1 class="text-xl font-bold">Form Registrasi Komunitas</h1>

            <?php if ($sukses): ?>
                <div class="bg-emerald-50 text-emerald-700 p-3 rounded-lg text-sm">Pendaftaran berhasil disimpan!</div>
            <?php endif; ?>

            <form method="POST" novalidate class="space-y-4 text-sm">
                <div>
                    <label class="block font-medium mb-1">Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= e($data['nama']) ?>" class="w-full border rounded-lg px-3 py-2">
                    <?php if (isset($errors['nama'])): ?><p class="text-red-600 text-xs mt-1"><?= e($errors['nama']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label class="block font-medium mb-1">Email</label>
                    <input type="email" name="email" value="<?= e($data['email']) ?>" class="w-full border rounded-lg px-3 py-2">
                    <?php if (isset($errors['email'])): ?><p class="text-red-600 text-xs mt-1"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label class="block font-medium mb-1">Divisi</label>
                    <select name="divisi" class="w-full border rounded-lg px-3 py-2">
                        <?php foreach (['Backend', 'Frontend', 'UI/UX'] as $div): ?>
                            <option value="<?= $div ?>" <?= $data['divisi'] === $div ? 'selected' : '' ?>><?= $div ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['divisi'])): ?><p class="text-red-600 text-xs mt-1"><?= e($errors['divisi']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="setuju" <?= $data['setuju'] ? 'checked' : '' ?>>
                        <span>Saya menyetujui aturan komunitas</span>
                    </label>
                    <?php if (isset($errors['setuju'])): ?><p class="text-red-600 text-xs mt-1"><?= e($errors['setuju']) ?></p><?php endif; ?>
                </div>
                <button type="submit" class="w-full bg-indigo-600 text-white py-2.5 rounded-lg font-semibold">
                    Daftar Sekarang
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow p-6">
            <h2 class="font-bold mb-3">Anggota Terdaftar (<?= count($daftarAnggota) ?>)</h2>
            <ul class="divide-y text-sm">
                <?php foreach ($daftarAnggota as $a): ?>
                    <li class="py-2 flex justify-between">
                        <span><strong><?= e($a['nama']) ?></strong> (<?= e($a['email']) ?>)</span>
                        <span class="text-xs bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded"><?= e($a['divisi']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</body>
</html>
```

</details>

---

**Materi berikutnya:** [22. PRAKTIK: Aplikasi CRUD Sederhana Tanpa Database](22-praktik-aplikasi-crud-sederhana-tanpa-database.md)  
Kenapa urutannya begitu? Setelah bisa menambah dan membaca data registrasi, sekarang kita lengkapi siklus **Create, Read, Update, Delete (CRUD)** sekaligus pencarian!
