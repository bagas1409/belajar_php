# 23. Ujian Fase 2: PHP Intermediate

> **Fase 2: PHP Intermediate**  
> **Standar Lulus:** Bisa membangun aplikasi web multi-halaman dengan form, validasi server, proteksi XSS, pola PRG, dan penyimpanan JSON secara mandiri.

---

## Bagian A: 8 Soal Campuran (Konsep, Bug, & Keamanan)

### Soal 1 (Array Multidimensi)
Mengapa kode berikut menghasilkan *Parse error*, dan bagaimana memperbaikinya?
```php
$user = ['nama' => 'Sari'];
echo "Halo $user['nama']";
```

### Soal 2 (Array Functions)
Apa masalah pada hasil `$genap` jika langsung di-`json_encode($genap)`? Bagaimana cara memperbaikinya?
```php
$angka = [1, 2, 3, 4];
$genap = array_filter($angka, fn($n) => $n % 2 === 0);
echo json_encode($genap);
```

### Soal 3 (Scope)
Apa output dari kode berikut? Kenapa?
```php
$diskon = 5000;
$hitung = function (int $harga) {
    return $harga - $diskon;
};
echo $hitung(20000);
```

### Soal 4 (`include` vs `require`)
Kamu meletakkan file fungsi `helpers.php` di folder `includes/` dan memanggilnya dari `public/index.php`. Mengapa `require_once __DIR__ . '/../includes/helpers.php';` jauh lebih aman daripada `include '../includes/helpers.php';`?

### Soal 5 (Superglobals & XSS)
Temanmu menulis kode berikut di halaman pencarian:
```php
<p>Hasil pencarian: <?= $_GET['q'] ?? '' ?></p>
```
Jelaskan serangan apa yang bisa terjadi dan tuliskan perbaikannya!

### Soal 6 (PRG & Header)
Mengapa kode berikut memicu error *"Cannot modify header information - headers already sent"*?
```php
<!DOCTYPE html>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Location: sukses.php');
    exit;
}
```

### Soal 7 (Validasi vs Sanitasi vs Escaping)
Cocokkan masing-masing fungsi berikut ke kategori **Validasi**, **Sanitasi**, atau **Escaping**:
- `trim($_POST['nama'])`
- `filter_var($email, FILTER_VALIDATE_EMAIL)`
- `htmlspecialchars($nama, ENT_QUOTES, 'UTF-8')`

### Soal 8 (File Handling & Keamanan Path)
Mengapa `file_get_contents(__DIR__ . '/dokumen/' . $_GET['file']);` sangat berbahaya? Apa nama celah keamanannya?

---

## Bagian B: 2 Tantangan Kode (Tanpa Kerangka Kode!)

Buatlah aplikasi berikut dari nol menggunakan standar PHP 8.6 (`declare(strict_types=1);`, validasi server, `htmlspecialchars`, PRG, dan `LOCK_EX`).

### Tantangan 1: Sistem Polling / Voting Kampus
Buat aplikasi satu atau dua file (`ujian_voting.php`) dengan kebutuhan:
1. Ada 3 kandidat pilihan (`'Kandidat A'`, `'Kandidat B'`, `'Kandidat C'`) yang ditampilkan sebagai radio button dalam form `POST`.
2. Validasi server wajib mengecek nama pemilih (min 3 karakter) dan memastikan pilihan kandidat lolos **whitelist** (tidak bisa dipalsukan lewat DevTools).
3. Simpan suara ke `data/voting.json` dengan `flock(LOCK_EX)` dan terapkan pola **PRG** setelah vote berhasil.
4. Di bawah form, tampilkan **rekap perolehan suara** masing-masing kandidat beserta persentasenya.

### Tantangan 2: Pencatat Inventaris Barang + Ekspor CSV
Buat aplikasi manajemen inventaris sederhana (`ujian_inventaris.php`) dengan kebutuhan:
1. Form tambah barang (`kode`, `nama`, `jumlah` minimal 1) dengan validasi per kolom dan *sticky form*.
2. Simpan ke `data/inventaris.json` dan dukung pencarian lewat `$_GET['q']` serta hapus item lewat `POST`.
3. Sediakan tombol **Ekspor CSV** (`?export=csv`) yang mengunduh seluruh isi inventaris sebagai file `inventaris.csv`.

---

## Rubrik Penilaian Mandiri

| Kriteria | Bobot | Indikator Lulus |
| :--- | :---: | :--- |
| **Keamanan (XSS, Whitelist, Path)** | 30% | Semua output memakai `htmlspecialchars`, pilihan radio/select divalidasi whitelist, data JSON di luar/aman. |
| **Alur Form (Sticky + PRG)** | 25% | Isian tidak hilang saat error, tidak ada *resubmission* saat refresh setelah sukses (`header` + `exit`). |
| **Penyimpanan JSON Aman** | 25% | Memakai `LOCK_EX`, `json_decode(..., true)`, dan struktur array tetap rapi (`array_values`). |
| **Kualitas & Kerapian Kode** | 20% | `declare(strict_types=1);`, fungsi terpisah rapi, bebas *Undefined array key*. |

**Skor minimal lulus:** 75% (dan Bagian A minimal benar 6 dari 8).

---

## Kunci Jawaban & Solusi Pembanding

<details>
<summary>🔑 Kunci Jawaban Bagian A (Soal 1–8)</summary>

1. Di dalam kutip ganda, akses key array harus dibungkus `{}`: `echo "Halo {$user['nama']}";`.
2. `array_filter` mempertahankan indeks asli `[1 => 2, 3 => 4]`, sehingga `json_encode` menghasilkan JSON Object `{"1":2,"3":4}`, bukan array `[2,4]`. Solusi: `array_values($genap)`.
3. Error `Undefined variable $diskon`! Closure `function ()` butuh `use ($diskon)` agar bisa membaca variabel luar.
4. `require_once` menghentikan skrip jika file hilang dan mencegah file dimuat 2x; `__DIR__` menjamin path selalu tepat tidak peduli dari folder mana skrip dijalankan.
5. **XSS (Cross-Site Scripting)**: penyerang bisa menyisipkan `<script>...</script>` di URL `?q=`. Perbaikan: `htmlspecialchars($_GET['q'] ?? '', ENT_QUOTES, 'UTF-8')`.
6. Karena `<!DOCTYPE html>` sudah dikirim sebagai output sebelum `header('Location: ...')` dipanggil. Logika `POST` + `header()` wajib diletakkan paling atas sebelum HTML apa pun.
7. `trim()` = **Sanitasi**; `filter_var(..., FILTER_VALIDATE_EMAIL)` = **Validasi**; `htmlspecialchars()` = **Escaping**.
8. **Path Traversal (LFI)**: penyerang bisa mengirim `?file=../../.env` untuk membaca file rahasia di luar folder `dokumen/`.

</details>

<details>
<summary>🔑 Contoh Solusi Pembanding Bagian B (Tantangan 1)</summary>

```php
<?php
declare(strict_types=1);

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$kandidatSah = ['Kandidat A', 'Kandidat B', 'Kandidat C'];
$file = __DIR__ . '/data/voting.json';
if (!is_dir(dirname($file))) {
    mkdir(dirname($file), 0755, true);
}

$suara = file_exists($file) ? (json_decode(file_get_contents($file) ?: '[]', true) ?? []) : [];
$nama = '';
$pilihan = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $pilihan = $_POST['kandidat'] ?? '';

    if (mb_strlen($nama) < 3) {
        $errors['nama'] = 'Nama pemilih minimal 3 karakter.';
    }
    if (!in_array($pilihan, $kandidatSah, true)) {
        $errors['kandidat'] = 'Pilihan kandidat tidak valid.';
    }

    if (count($errors) === 0) {
        $suara[] = ['nama' => $nama, 'kandidat' => $pilihan, 'waktu' => date('c')];
        file_put_contents($file, json_encode($suara, JSON_PRETTY_PRINT), LOCK_EX);
        header('Location: ?voted=1');
        exit;
    }
}

$totalSuara = count($suara);
$hitungPerKandidat = array_count_values(array_column($suara, 'kandidat'));
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Polling Kampus</title></head><body>
    <h1>Polling Ketua Himpunan</h1>
    <?php if (isset($_GET['voted'])): ?><p style="color:green">Terima kasih, suaramu tercatat!</p><?php endif; ?>
    <form method="POST">
        <input type="text" name="nama" value="<?= e($nama) ?>" placeholder="Nama Pemilih"><br>
        <small style="color:red"><?= e($errors['nama'] ?? '') ?></small><br>
        <?php foreach ($kandidatSah as $k): ?>
            <label><input type="radio" name="kandidat" value="<?= $k ?>" <?= $pilihan === $k ? 'checked' : '' ?>> <?= $k ?></label><br>
        <?php endforeach; ?>
        <small style="color:red"><?= e($errors['kandidat'] ?? '') ?></small><br>
        <button type="submit">Vote</button>
    </form>
    <h2>Hasil Sementara (Total: <?= $totalSuara ?>)</h2>
    <ul>
        <?php foreach ($kandidatSah as $k):
            $jml = $hitungPerKandidat[$k] ?? 0;
            $persen = $totalSuara > 0 ? round(($jml / $totalSuara) * 100, 1) : 0;
        ?>
            <li><?= $k ?>: <?= $jml ?> suara (<?= $persen ?>%)</li>
        <?php endforeach; ?>
    </ul>
</body></html>
```

</details>

---

# Penutup Fase 2: PHP Intermediate

Selamat! Kamu telah menuntaskan **Fase 2** dan sekarang sudah mampu membangun aplikasi web PHP yang interaktif, terstruktur, dan aman dari celah dasar.

## Rangkuman Fase 2
- Mengolah data bersarang (**array multidimensi**) serta fungsi array modern (`array_map`, `array_filter`, `array_reduce`, `array_column`, `usort`).
- Memahami **scope** variabel di PHP (`local`, `static`, closure `use`, arrow function) dan memecah layout dengan `require_once __DIR__ . '/...'`.
- Menangani input dari URL (`$_GET`), form (`$_POST`), dan info server (`$_SERVER`), lengkap dengan **sticky form**, **PRG**, validasi server + whitelist, serta pertahanan **XSS** (`htmlspecialchars`).
- Menyimpan data ke JSON secara aman dengan `flock(LOCK_EX)` dan mengekspornya ke CSV.

## Daftar Periksa "Standar Lulus" Fase 2
- [ ] Ingat perbedaan urutan argumen `array_map` vs `array_filter` dan selalu merapikan indeks dengan `array_values()`.
- [ ] Selalu memakai `__DIR__` pada `require`/`require_once`.
- [ ] Tidak pernah mencetak `$_GET`/`$_POST` ke HTML tanpa `htmlspecialchars()`.
- [ ] Terbiasa membedakan validasi, sanitasi, dan escaping, serta selalu memvalidasi di server.
- [ ] Menerapkan pola **Post/Redirect/Get (`header` + `exit`)** pada setiap form yang menyimpan data.
- [ ] Mengerti kenapa file JSON tidak cocok untuk aplikasi skala besar.

## Kesalahan yang Paling Sering Terjadi di Fase 2
1. Lupa `htmlspecialchars()` saat mencetak input user (celah XSS).
2. Menulis HTML sebelum `header('Location: ...')` atau lupa `exit;` sesudahnya.
3. Lupa `true` pada `json_decode($str, true)` dan `in_array($val, $list, true)`.
4. Memakai `$_REQUEST` atau mempercayai input `<select>`/`<input type="radio">` tanpa whitelist.

## Apa yang Akan Dipelajari di Fase 3 (PHP OOP)?
Kode prosedural dengan fungsi-fungsi lepas mulai terasa penuh jika proyek makin besar. Di **Fase 3: PHP OOP (Object-Oriented Programming)**, kamu akan belajar menyusun kode secara profesional seperti yang dipakai **Laravel**:
- **Class & Object**, **Property & Method**, **Constructor Promotion (PHP 8)**, dan **Encapsulation** (`public`/`protected`/`private`).
- **Inheritance**, **Polymorphism**, **Abstract Class**, **Interface** (kontrak & *Dependency Injection*), **Traits**, serta **Namespace & PSR-4 Autoload lewat Composer**!

---

Ketik **"lanjut"** atau **"lanjut fase 3"** jika kamu siap memasuki **Fase 3: PHP OOP**!
