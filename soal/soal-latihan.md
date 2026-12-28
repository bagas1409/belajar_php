# 6 Soal Praktik Bertingkat: `$_POST`, `isset()`, dan `function`

> **Cara mengerjakan:** Buat file baru di folder `d:\backup\php\belajar\soal\` (misal `jawab-01.php`, `jawab-02.php`, dst.), jalankan lewat `php -S localhost:8000`, dan coba sendiri **sebelum** membuka kunci jawaban di bagian bawah!

---

## Soal 1 (Level 1 — Cari Bug `Undefined array key`)
Lihat kode ini. Saat tombol diklik, muncul error `Warning: Undefined array key "kota"`. **Ada 2 kesalahan di sini—temukan dan perbaiki!**

```php
<?php
if (isset($_POST["kirim"])) {
    $kota = $_POST["kota"];
    echo "Kamu tinggal di $kota";
}
?>
<form action="" method="post">
    <input type="text" name="alamat" placeholder="Masukkan kota">
    <button type="submit">Kirim</button>
</form>
```

---

## Soal 2 (Level 2 — Cari Bug `isset()` Tidak Pernah Muncul)
Kenapa kotak `"Selamat datang!"` di bawah **tidak pernah muncul** meskipun username yang dimasukkan sudah `"bagas"`?

```php
<?php
if (isset($_POST["masuk"])) {
    if ($_POST["user"] === "bagas") {
        $berhasil;
    }
}
?>
<form action="" method="post">
    <input type="text" name="user">
    <button type="submit" name="masuk">Masuk</button>
</form>

<?php if (isset($berhasil)): ?>
    <p>Selamat datang!</p>
<?php endif; ?>
```

---

## Soal 3 (Level 3 — Beda `echo` vs `return` di `function`)
Buat file `jawab-03.php`:
1. Buat fungsi `kaliDua($angka)` yang **me-`return`** `$angka * 2` (BUKAN `echo`!).
2. Buat form POST dengan 1 input `name="angka"` dan tombol `name="hitung"`.
3. Pakai `if (isset($_POST["hitung"]))`, panggil `$hasil = kaliDua((int) $_POST["angka"]);`.
4. Tampilkan `$hasil` di bawah form hanya jika `isset($hasil)` bernilai `true`.

---

## Soal 4 (Level 4 — Mengirim Seluruh `$_POST` ke `function($data)`)
*(Ini persis pola `tambah($_POST)` di proyek CRUD-mu!)*  
Buat file `jawab-04.php` untuk **Kasir Parkir Sederhana**:
1. Buat form POST berisi:
   - `name="plat"` (teks plat nomor)
   - `name="jam"` (angka lama parkir dalam jam)
   - tombol `name="proses"`
2. Buat fungsi `hitungParkir($data)` yang membaca `$data["jam"]`, lalu me-`return` total bayar (`$jam * 5000`). Jika `$jam <= 0`, `return 0;`.
3. Saat tombol `proses` diklik (`if (isset($_POST["proses"]))`), panggil `$total = hitungParkir($_POST);`.
4. Jika `$total > 0`, tampilkan `"Total bayar untuk plat ... adalah Rp ..."`. Jika `0`, tampilkan `"Jam parkir harus lebih dari 0!"`.

---

## Soal 5 (Level 5 — Validasi Login Mini dengan `function`)
Buat file `jawab-05.php`:
1. Buat fungsi `cekLogin($data)` yang menerima `$_POST`, mengecek apakah `$data["username"] === "admin"` **dan** `$data["password"] === "rahasia"`.
   - Jika cocok → `return true;`
   - Jika salah → `return false;`
2. Di luar fungsi, saat tombol `name="login"` diklik:
   - Jika `cekLogin($_POST)` bernilai `true` → set `$pesanSukses = true;`
   - Jika `false` → set `$pesanError = true;`
3. Tampilkan kotak hijau jika `isset($pesanSukses)` atau kotak merah jika `isset($pesanError)`.

---

## Soal 6 (Level 6 — Pencarian Array dengan `$_POST` + `function cari($keyword)`)
*(Ini persis pola pencarian di `dashboard.php`-mu, tapi tanpa database dulu!)*  
Buat file `jawab-06.php`:
1. Siapkan array `$daftarNama = ["Bagas Permana", "Siti Aisyah", "Andi Saputra", "Siti Rahma"];`.
2. Buat fungsi `cariNama($daftar, $keyword)` yang mengembalikan array berisi nama-nama yang mengandung `$keyword` (tidak peduli huruf besar/kecil, gunakan `stripos($nama, $keyword) !== false`).
3. Buat form pencarian POST dengan `<input name="keyword">` dan `<button name="cari">`.
4. Jika `isset($_POST["cari"])`, ganti `$hasilTampil = cariNama($daftarNama, $_POST["keyword"] ?? "");`. Jika belum mencari, `$hasilTampil = $daftarNama;`.
5. Tampilkan `$hasilTampil` dengan `foreach`.

---

## Kunci Jawaban (Buka Hanya Setelah Mencoba!)

<details>
<summary>🔑 Kunci Jawaban Soal 1–6</summary>

### Kunci Soal 1
Ada 2 bug:
1. `<input>` memakai `name="alamat"`, padahal PHP membaca `$_POST["kota"]` → ubah jadi `name="kota"`.
2. `<button type="submit">` belum punya `name="kirim"`, padahal PHP mengecek `isset($_POST["kirim"])` → tambah `name="kirim"`.

### Kunci Soal 2
Baris `$berhasil;` tidak diberi `= true;`! Ubah menjadi **`$berhasil = true;`**.

### Kunci Soal 3 (`jawab-03.php`)
```php
<?php
function kaliDua($angka) {
    return $angka * 2;
}

if (isset($_POST["hitung"])) {
    $hasil = kaliDua((int) ($_POST["angka"] ?? 0));
}
?>
<form action="" method="post">
    <input type="number" name="angka" required>
    <button type="submit" name="hitung">Hitung</button>
</form>
<?php if (isset($hasil)): ?>
    <p>Hasil: <?= $hasil ?></p>
<?php endif; ?>
```

### Kunci Soal 4 (`jawab-04.php`)
```php
<?php
function hitungParkir($data) {
    $jam = (int) ($data["jam"] ?? 0);
    if ($jam <= 0) {
        return 0;
    }
    return $jam * 5000;
}

if (isset($_POST["proses"])) {
    $total = hitungParkir($_POST);
    $plat = htmlspecialchars($_POST["plat"] ?? '');
}
?>
<form action="" method="post">
    <input type="text" name="plat" placeholder="Plat Nomor" required>
    <input type="number" name="jam" placeholder="Lama (jam)" required>
    <button type="submit" name="proses">Hitung</button>
</form>
<?php if (isset($total)): ?>
    <?php if ($total > 0): ?>
        <p>Total bayar untuk <?= $plat ?>: Rp <?= number_format($total, 0, ',', '.') ?></p>
    <?php else: ?>
        <p style="color:red">Jam parkir harus lebih dari 0!</p>
    <?php endif; ?>
<?php endif; ?>
```

### Kunci Soal 5 (`jawab-05.php`)
```php
<?php
function cekLogin($data) {
    $user = $data["username"] ?? '';
    $pass = $data["password"] ?? '';
    return ($user === "admin" && $pass === "rahasia");
}

if (isset($_POST["login"])) {
    if (cekLogin($_POST)) {
        $pesanSukses = true;
    } else {
        $pesanError = true;
    }
}
?>
<form action="" method="post">
    <input type="text" name="username" placeholder="Username">
    <input type="password" name="password" placeholder="Password">
    <button type="submit" name="login">Login</button>
</form>
<?php if (isset($pesanSukses)): ?><p style="color:green">Login berhasil!</p><?php endif; ?>
<?php if (isset($pesanError)): ?><p style="color:red">Username/password salah!</p><?php endif; ?>
```

### Kunci Soal 6 (`jawab-06.php`)
```php
<?php
$daftarNama = ["Bagas Permana", "Siti Aisyah", "Andi Saputra", "Siti Rahma"];

function cariNama($daftar, $keyword) {
    $ketemu = [];
    foreach ($daftar as $nama) {
        if ($keyword === '' || stripos($nama, $keyword) !== false) {
            $ketemu[] = $nama;
        }
    }
    return $ketemu;
}

$hasilTampil = $daftarNama;
if (isset($_POST["cari"])) {
    $hasilTampil = cariNama($daftarNama, trim($_POST["keyword"] ?? ''));
}
?>
<form action="" method="post">
    <input type="text" name="keyword" value="<?= htmlspecialchars($_POST["keyword"] ?? '') ?>" placeholder="Cari nama...">
    <button type="submit" name="cari">Cari</button>
</form>
<ul>
    <?php foreach ($hasilTampil as $n): ?>
        <li><?= htmlspecialchars($n) ?></li>
    <?php endforeach; ?>
</ul>
```

</details>
