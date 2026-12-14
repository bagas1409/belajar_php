# 22. PRAKTIK: Aplikasi CRUD Sederhana Tanpa Database

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> **Tipe Materi:** PRAKTIK (Kerjakan bertahap sesuai milestone & lengkapi bagian `TODO` sebelum melihat kunci jawaban di paling bawah!)

---

## 1. Gambaran Besar

Hampir setiap aplikasi web—toko online, sistem akademik, atau manajemen proyek—berputar di sekitar empat operasi inti bernama **CRUD**: **C**reate (tambah), **R**ead (lihat/cari), **U**pdate (ubah), dan **D**elete (hapus). Di praktik penutup Fase 2 ini, kamu akan membangun **Aplikasi Daftar Tugas Kuliah** lengkap dengan pencarian, layout bersama (`header`/`footer`), validasi, PRG, dan penyimpanan JSON. Di akhir praktik, kamu juga akan melihat langsung kenapa menyimpan data di file JSON punya keterbatasan besar—yang menjadi alasan utama kita belajar OOP (Fase 3) dan PostgreSQL (Fase 4).

---

## 2. Spesifikasi Proyek

### Daftar Fitur
1. **Read & Search:** Menampilkan seluruh tugas dari `data/tugas.json` dan menyaringnya lewat query string `?q=...`.
2. **Create:** Menambah tugas baru (`judul`, `matkul`, `status`: `Belum` / `Selesai`).
3. **Update:** Mengubah data tugas yang sudah ada berdasarkan `id` unik (`?edit=ID`).
4. **Delete:** Menghapus tugas lewat tombol POST (jangan pakai link GET untuk hapus data!).
5. **Pesan Sukses / Gagal:** Menampilkan banner notifikasi berdasarkan query string `?pesan=...`.

### Rancangan Struktur Folder
```text
fase2/22-crud-tugas/
├── data/
│   └── tugas.json
├── includes/
│   ├── storage.php      # Fungsi baca/tulis JSON + cari/ubah/hapus berdasarkan ID
│   ├── header.php       # Layout atas
│   └── footer.php       # Layout bawah
└── public/
    └── index.php        # Halaman utama CRUD + pencarian
```

---

## 3. Milestone & Kerangka Kode (`TODO`)

### Milestone 1: Penyimpanan JSON (`fase2/22-crud-tugas/includes/storage.php`)

```php
<?php
declare(strict_types=1);

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function bacaSemuaTugas(string $path): array
{
    // TODO 1: Kembalikan [] jika file belum ada, atau hasil json_decode(..., true)
}

function simpanSemuaTugas(string $path, array $daftar): void
{
    // TODO 2: Buat folder dirname($path) jika belum ada, lalu tulis JSON dengan LOCK_EX
    //         Pastikan pakai array_values($daftar) agar indeks JSON selalu rapi [0, 1, ...]
}

function cariTugasById(array $daftar, string $id): ?array
{
    // TODO 3: Loop $daftar, kembalikan item yang $item['id'] === $id, atau null jika tidak ada
}
```

### Milestone 2: Layout (`includes/header.php` & `includes/footer.php`)
Buat `header.php` (HTML pembuka + Tailwind CDN + `<main>`) dan `footer.php` (`</main></body></html>`).

### Milestone 3: Halaman CRUD (`fase2/22-crud-tugas/public/index.php`)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/storage.php';

$fileData = __DIR__ . '/../data/tugas.json';
$semuaTugas = bacaSemuaTugas($fileData);

$errors = [];
$editId = $_GET['edit'] ?? '';
$tugasDiedit = $editId !== '' ? cariTugasById($semuaTugas, $editId) : null;

$judul = $tugasDiedit['judul'] ?? '';
$matkul = $tugasDiedit['matkul'] ?? '';
$status = $tugasDiedit['status'] ?? 'Belum';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $idHapus = $_POST['id'] ?? '';
        // TODO 4: Saring $semuaTugas dengan array_filter untuk membuang item ber-id $idHapus,
        //         simpan kembali dengan simpanSemuaTugas(), lalu redirect ?pesan=dihapus & exit;
    }

    if ($aksi === 'simpan') {
        $idEdit = trim($_POST['id'] ?? '');
        $judul = trim($_POST['judul'] ?? '');
        $matkul = trim($_POST['matkul'] ?? '');
        $status = $_POST['status'] ?? 'Belum';

        // TODO 5: Validasi $judul (min 3 char), $matkul (wajib), $status (whitelist ['Belum', 'Selesai'])
        //         Jika valid:
        //         - Jika $idEdit !== '', perbarui item yang id-nya cocok di $semuaTugas
        //         - Jika $idEdit === '', tambah item baru dengan 'id' => bin2hex(random_bytes(4))
        //         - Simpan & redirect ?pesan=tersimpan & exit;
    }
}

$q = trim($_GET['q'] ?? '');
// TODO 6: Jika $q !== '', filter $semuaTugas berdasarkan judul atau matkul (case-insensitive)

require __DIR__ . '/../includes/header.php';
?>
<!-- TODO 7: Tampilkan banner pesan sukses jika $_GET['pesan'] ada -->
<!-- TODO 8: Form Tambah / Ubah (sertakan <input type="hidden" name="aksi" value="simpan">
             dan <input type="hidden" name="id" value="<?= e($tugasDiedit['id'] ?? '') ?>">) -->
<!-- TODO 9: Form Pencarian GET + Tabel daftar tugas dengan tombol Edit (?edit=ID) & form Hapus (POST) -->
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

---

## 4. Cek di Browser / Terminal

- Jalankan `php -S localhost:8000 -t fase2/22-crud-tugas/public`.
- Uji seluruh alur: Tambah 3 tugas -> Cari kata kunci -> Edit salah satu tugas -> Hapus salah satu tugas -> Cek isi `data/tugas.json`.

---

## 5. Keterbatasan File JSON sebagai "Database" (Motivasi Fase 4)

Setelah membangun CRUD tanpa database, kamu mulai merasakan sendiri batasannya:
1. **Konkurensi terbatas:** Jika 100 pengguna menulis bersamaan, semuanya harus mengantre di satu kunci `flock()`, membuat website melambat.
2. **Pencarian & filter lambat:** Untuk mencari 1 data dari 50.000 tugas, PHP harus membaca dan membongkar (*parse*) **seluruh** isi file JSON ke memori RAM.
3. **Tanpa relasi & integritas data:** Sulit menghubungkan tabel `tugas` dengan `mahasiswa` atau `mata_kuliah` secara konsisten tanpa duplikasi data.

Masalah-masalah inilah yang diselesaikan dengan rapi oleh **PostgreSQL** di Fase 4!

---

## 6. Jawaban Lengkap (Buka Setelah Mencoba!)

<details>
<summary>🔑 Kunci Jawaban Lengkap</summary>

### `includes/storage.php`
```php
<?php
declare(strict_types=1);

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function bacaSemuaTugas(string $path): array
{
    if (!file_exists($path)) {
        return [];
    }
    $isi = file_get_contents($path);
    $data = json_decode($isi ?: '[]', true);
    return is_array($data) ? $data : [];
}

function simpanSemuaTugas(string $path, array $daftar): void
{
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents(
        $path,
        json_encode(array_values($daftar), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );
}

function cariTugasById(array $daftar, string $id): ?array
{
    foreach ($daftar as $item) {
        if (($item['id'] ?? '') === $id) {
            return $item;
        }
    }
    return null;
}
```

### `includes/header.php` & `includes/footer.php`
`header.php`:
```php
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>CRUD Tugas Kuliah</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-100 min-h-screen p-8"><main class="max-w-2xl mx-auto space-y-6">
```
`footer.php`:
```php
</main></body></html>
```

### `public/index.php`
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/storage.php';

$fileData = __DIR__ . '/../data/tugas.json';
$semuaTugas = bacaSemuaTugas($fileData);

$errors = [];
$editId = $_GET['edit'] ?? '';
$tugasDiedit = $editId !== '' ? cariTugasById($semuaTugas, $editId) : null;

$judul = $tugasDiedit['judul'] ?? '';
$matkul = $tugasDiedit['matkul'] ?? '';
$status = $tugasDiedit['status'] ?? 'Belum';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $idHapus = $_POST['id'] ?? '';
        $semuaTugas = array_filter($semuaTugas, fn(array $t): bool => $t['id'] !== $idHapus);
        simpanSemuaTugas($fileData, $semuaTugas);
        header('Location: index.php?pesan=dihapus');
        exit;
    }

    if ($aksi === 'simpan') {
        $idEdit = trim($_POST['id'] ?? '');
        $judul = trim($_POST['judul'] ?? '');
        $matkul = trim($_POST['matkul'] ?? '');
        $status = $_POST['status'] ?? 'Belum';

        if (mb_strlen($judul) < 3) {
            $errors['judul'] = 'Judul minimal 3 karakter.';
        }
        if ($matkul === '') {
            $errors['matkul'] = 'Mata kuliah wajib diisi.';
        }
        if (!in_array($status, ['Belum', 'Selesai'], true)) {
            $errors['status'] = 'Status tidak valid.';
        }

        if (count($errors) === 0) {
            if ($idEdit !== '') {
                $semuaTugas = array_map(function (array $t) use ($idEdit, $judul, $matkul, $status): array {
                    if ($t['id'] === $idEdit) {
                        return ['id' => $idEdit, 'judul' => $judul, 'matkul' => $matkul, 'status' => $status];
                    }
                    return $t;
                }, $semuaTugas);
            } else {
                $semuaTugas[] = [
                    'id'     => bin2hex(random_bytes(4)),
                    'judul'  => $judul,
                    'matkul' => $matkul,
                    'status' => $status,
                ];
            }

            simpanSemuaTugas($fileData, $semuaTugas);
            header('Location: index.php?pesan=tersimpan');
            exit;
        }
    }
}

$q = trim($_GET['q'] ?? '');
$tugasTampil = $q === '' ? $semuaTugas : array_values(array_filter(
    $semuaTugas,
    fn(array $t): bool => str_contains(strtolower($t['judul'] . ' ' . $t['matkul']), strtolower($q))
));

require __DIR__ . '/../includes/header.php';
?>
<h1 class="text-2xl font-bold text-slate-900">Daftar Tugas Kuliah</h1>

<?php if (isset($_GET['pesan'])): ?>
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl text-sm">
        Data berhasil <?= e($_GET['pesan']) ?>!
    </div>
<?php endif; ?>

<form method="POST" class="bg-white p-6 rounded-2xl shadow space-y-3 text-sm">
    <h2 class="font-bold text-base"><?= $tugasDiedit ? 'Edit Tugas' : 'Tambah Tugas Baru' ?></h2>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= e($tugasDiedit['id'] ?? '') ?>">

    <div>
        <input type="text" name="judul" value="<?= e($judul) ?>" placeholder="Judul tugas" class="w-full border rounded-lg px-3 py-2">
        <?php if (isset($errors['judul'])): ?><p class="text-red-600 text-xs mt-1"><?= e($errors['judul']) ?></p><?php endif; ?>
    </div>
    <div class="grid grid-cols-2 gap-3">
        <div>
            <input type="text" name="matkul" value="<?= e($matkul) ?>" placeholder="Mata kuliah" class="w-full border rounded-lg px-3 py-2">
            <?php if (isset($errors['matkul'])): ?><p class="text-red-600 text-xs mt-1"><?= e($errors['matkul']) ?></p><?php endif; ?>
        </div>
        <select name="status" class="w-full border rounded-lg px-3 py-2">
            <option value="Belum" <?= $status === 'Belum' ? 'selected' : '' ?>>Belum</option>
            <option value="Selesai" <?= $status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
        </select>
    </div>
    <div class="flex gap-2">
        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg font-semibold">
            <?= $tugasDiedit ? 'Simpan Perubahan' : 'Tambah Tugas' ?>
        </button>
        <?php if ($tugasDiedit): ?>
            <a href="index.php" class="border px-4 py-2 rounded-lg text-slate-600">Batal</a>
        <?php endif; ?>
    </div>
</form>

<div class="bg-white p-6 rounded-2xl shadow space-y-4">
    <form method="GET" class="flex gap-2 text-sm">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari tugas atau matkul..." class="flex-1 border rounded-lg px-3 py-2">
        <button type="submit" class="bg-slate-800 text-white px-4 py-2 rounded-lg">Cari</button>
    </form>

    <ul class="divide-y text-sm">
        <?php foreach ($tugasTampil as $t): ?>
            <li class="py-3 flex justify-between items-center">
                <div>
                    <p class="font-semibold <?= $t['status'] === 'Selesai' ? 'line-through text-slate-400' : '' ?>"><?= e($t['judul']) ?></p>
                    <p class="text-xs text-slate-500"><?= e($t['matkul']) ?> &bull; <?= e($t['status']) ?></p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="?edit=<?= urlencode($t['id']) ?>" class="text-indigo-600 text-xs font-semibold">Edit</a>
                    <form method="POST" onsubmit="return confirm('Hapus tugas ini?')">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= e($t['id']) ?>">
                        <button type="submit" class="text-red-600 text-xs font-semibold">Hapus</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

</details>

---

**Materi berikutnya:** [23. Ujian Fase 2](23-ujian-fase-2.md)  
Kenapa urutannya begitu? Semua keterampilan web prosedural di Fase 2 sudah lengkap—sekarang saatnya membuktikan penguasaanmu di Ujian Fase 2!
