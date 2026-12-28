# Panduan Sampai Paham: `$_POST`, `isset()`, dan `function`

> **Kenapa materi ini dibuat khusus?**  
> Di hampir semua file CRUD-mu (`login.php`, `tambah.php`, `ubah.php`, `dashboard.php`), **tiga hal ini selalu muncul bareng**:
> ```php
> if (isset($_POST["submit"])) {
>     $hasil = proses($_POST);
> }
> ```
> Kalau 3 konsep ini belum *klik* 100%, setiap bikin fitur baru pasti terasa seperti menghafal mantra. Di sini kita bedah pelan-pelan **tanpa database** dulu biar otakmu fokus 100% ke alurnya!

---

## Cara Menjalankan File Latihan di Folder `soal`

Buka terminal di folder `d:\backup\php\belajar\soal`:
```powershell
cd d:\backup\php\belajar\soal
php -S localhost:8000
```
Lalu buka satu per satu di browser:
1. `http://localhost:8000/latihan-01-isset.php`
2. `http://localhost:8000/latihan-02-post-dan-name.php`
3. `http://localhost:8000/latihan-03-function-dan-return.php`

---

# BAGIAN 1: Apa Itu `$_POST`?

## Analogi: Amplop Tertutup dari Browser ke PHP

Bayangkan browser itu **pembeli** dan PHP itu **penjual**.  
Saat pembeli mengisi `<form method="post">` lalu menekan tombol submit, browser memasukkan semua isi formulir ke dalam **1 amplop bernama `$_POST`**, lalu mengirimkannya ke PHP.

Di dalam amplop `$_POST`, datanya berbentuk **pasangan `label => isi`** (*associative array*).

**Dari mana asal label-nya?**  
**100% berasal dari atribut `name="..."` di HTML!**

Lihat contoh ini:
```html
<form action="" method="post">
    <input type="text" name="nama_pembeli">
    <input type="text" name="minuman">
    <button type="submit" name="tombol_pesan">Pesan</button>
</form>
```

Kalau user mengetik `"Bagas"` di kotak pertama dan `"Kopi"` di kotak kedua, lalu klik tombol **Pesan**, maka isi amplop `$_POST` yang diterima PHP adalah:

```php
$_POST = [
    "nama_pembeli" => "Bagas",
    "minuman"      => "Kopi",
    "tombol_pesan" => "",
];
```

### Aturan Emas `$_POST` (Wajib Hafal!):
1. **Nama di `$_POST["..."]` HARUS SAMA PERSIS dengan `name="..."` di HTML.**
   - Di HTML `name="keyword"` → di PHP `$_POST["keyword"]`.
   - Di HTML `name="cari"`, tapi di PHP kamu tulis `$_POST["keyword"]` → **ERROR `Undefined array key "keyword"`!** *(Ini persis error yang kemarin terjadi di `dashboard.php`!)*
2. **Kalau `<input>` tidak punya `name="..."`, browser TIDAK memasukkan isinya ke amplop `$_POST`.**
3. **Saat halaman baru pertama dibuka (belum klik submit), amplop `$_POST` isinya KOSONG `[]`!**

---

# BAGIAN 2: Apa Itu `isset()`?

## Analogi: Satpam Penanya "Apakah Barang Ini Sudah Ada?"

`isset($sesuatu)` adalah fungsi pertanyaan **Ya (`true`) / Tidak (`false`)**:
> **"Apakah variabel / isi amplop ini SUDAH ADA dan isinya BUKAN `null`?"**

### Kenapa Kita WAJIB Pakai `if (isset($_POST["tombol_pesan"]))`?

Ingat Aturan Emas nomor 3 tadi: **saat halaman baru dibuka pertama kali, `$_POST` masih kosong `[]`!**

Bayangkan kalau kamu menulis begini **TANPA `isset()`**:
```php
<?php
// BAHAYA! Langsung dijalankan saat halaman baru dibuka!
$nama = $_POST["nama_pembeli"]; // ERROR! Amplop $_POST masih kosong!
echo "Halo $nama";
?>
```
Baru buka halaman saja langsung muncul warning kuning `Undefined array key "nama_pembeli"` karena tombolnya belum diklik!

Sekarang bandingkan **DENGAN `isset()`**:
```php
<?php
// Satpam bertanya dulu: "Apakah tombol 'tombol_pesan' sudah diklik?"
if (isset($_POST["tombol_pesan"])) {
    // Blok ini HANYA jalan SETELAH tombol diklik!
    $nama = $_POST["nama_pembeli"];
    echo "Halo $nama";
}
?>
```
- **Saat halaman baru dibuka:** `$_POST` kosong → `isset($_POST["tombol_pesan"])` bernilai **`false`** → blok `if` **dilewati**, halaman tampil bersih tanpa error!
- **Saat tombol diklik:** `"tombol_pesan"` masuk ke amplop `$_POST` → `isset($_POST["tombol_pesan"])` bernilai **`true`** → blok `if` **dijalankan**!

### Jebakan `isset()` yang Pernah Bikin Bingung di `hapus.php`!

Perhatikan bedanya dua baris ini:
```php
$sukses;        // SALAH! Variabel tidak diisi apa-apa -> isset($sukses) hasilnya FALSE!
$sukses = true; // BENAR! Variabel diisi nilai true    -> isset($sukses) hasilnya TRUE!
```
Kalau kamu mau memunculkan kotak hijau dengan `<?php if (isset($sukses)): ?>`, pastikan sebelumnya kamu menulis **`$sukses = true;`** (bukan cuma `$sukses;` saja).

### Cara Cek Cepat: `isset()` vs Nilai Cadangan `??`

| Kebutuhan | Cara Penulisan | Arti |
| :--- | :--- | :--- |
| Cek apakah tombol sudah diklik | `if (isset($_POST["submit"])) { ... }` | Jalankan blok ini hanya jika form sudah di-submit |
| Cek apakah ada pesan error/sukses | `<?php if (isset($error)): ?> ... <?php endif; ?>` | Tampilkan HTML ini hanya jika `$error` sudah diset |
| Ambil data aman tanpa warning | `$nama = $_POST["nama"] ?? "";` | Kalau `$_POST["nama"]` ada, ambil isinya; kalau belum ada, pakai `""` |

---

# BAGIAN 3: Apa Itu `function` (Parameter & `return`)?

## Analogi: Mesin Blender Jus

Bayangkan kamu punya **mesin blender** bernama `buatJus`:
- **Parameter** (di dalam kurung `function buatJus($buah)`): **corong atas blender** tempat kamu memasukkan bahan dari luar.
- **Isi `{ ... }`**: pisau blender yang mengolah bahan itu.
- **`return`**: **keran bawah blender** yang mengeluarkan segelas jus jadi ke orang yang memanggilnya!

```php
<?php
// 1. MEMBUAT MESIN (belum jalan sebelum dipanggil!)
function sapaOrang($nama)
{
    $kalimat = "Halo, selamat datang " . $nama . "!";
    return $kalimat; // Keluarkan hasilnya lewat keran return!
}

// 2. MEMANGGIL MESIN
$hasil = sapaOrang("Bagas"); // "Bagas" masuk ke corong $nama
echo $hasil;                 // "Halo, selamat datang Bagas!"
?>
```

### Kenapa Nama Variabel di Luar & di Dalam Fungsi Boleh Beda?

**Ini yang paling sering bikin bingung pemula!**  
Di `tambah.php`, kamu menulis:
```php
tambah($_POST);
```
Tapi di `koneksi.php`, kamu menulis:
```php
function tambah($data) {
    $nama = $data["nama"];
    ...
}
```
Banyak yang bingung: *"Lho, di luar namanya `$_POST`, kok di dalam tiba-tiba jadi `$data`?!"*

**Jawabannya:** Parameter `$data` itu hanyalah **nama wadah di dalam mesin**!
- Ketika kamu memanggil `tambah($_POST)`, isi seluruh amplop `$_POST` **disalin masuk ke corong `$data`**.
- Jadi di dalam `function tambah($data)`, `$data["nama"]` isinya **sama persis** dengan `$_POST["nama"]`!
- Mau kamu namai `function tambah($input)` atau `function tambah($isiForm)` pun hasilnya 100% sama—yang penting di dalam fungsi kamu memakai nama yang sama dengan nama parameternya.

### Beda `echo` vs `return` di Dalam `function` (Sangat Penting!)

```php
// SALAH kalau hasilnya mau dicek pakai if (...)
function hitungSalah($a, $b) {
    echo $a + $b; // Cuma mencetak ke layar, TIDAK mengeluarkan angka ke pemanggil!
}

// BENAR
function hitungBenar($a, $b) {
    return $a + $b; // Mengeluarkan angka ke pemanggil, bisa disimpan atau dicek if!
}

$total = hitungBenar(3, 4); // $total berisi 7
if ($total > 5) {
    echo "Lebih dari 5!";
}
```
Ingat kasus `hapus($id)` kemarin? Di `hapus.php` kamu menulis `if (hapus($id) > 0)`.  
Supaya `hapus($id)` bisa dibandingkan dengan `> 0`, fungsi `hapus()` **WAJIB memakai `return`** angka (misal `return 1;` atau `return 0;`)! Kalau lupa `return`, fungsi mengembalikan `null` dan `null > 0` selalu `false`.

---

# BAGIAN 4: Menggabungkan Ketiganya (`$_POST` + `isset` + `function`)

Sekarang lihat pola utuh yang kamu pakai di `login.php`, `tambah.php`, `ubah.php`, dan `dashboard.php`—sekarang pasti langsung masuk akal:

```php
<?php
// Mesin pengolah (boleh di file yang sama atau di file lain lewat require)
function hitungDiskon($dataForm)
{
    $harga  = (int) $dataForm["harga"];
    $diskon = (int) $dataForm["diskon"];

    if ($harga <= 0) {
        return 0; // Pengaman kalau harga tidak valid
    }

    return $harga - ($harga * $diskon / 100); // Kembalikan angka akhir
}

// Satpam cek: apakah tombol 'hitung' sudah diklik?
if (isset($_POST["hitung"])) {
    // Lempar amplop $_POST ke mesin hitungDiskon(), tangkap hasil return-nya ke $hargaAkhir
    $hargaAkhir = hitungDiskon($_POST);
}
?>

<form action="" method="post">
    <input type="number" name="harga" placeholder="Harga">
    <input type="number" name="diskon" placeholder="Diskon (%)">
    <button type="submit" name="hitung">Hitung</button>
</form>

<!-- Tampilkan hasil HANYA jika $hargaAkhir sudah ada -->
<?php if (isset($hargaAkhir)): ?>
    <p>Harga setelah diskon: Rp <?= number_format($hargaAkhir, 0, ',', '.') ?></p>
<?php endif; ?>
```

Trace pelan-pelan:
1. Halaman dibuka → `isset($_POST["hitung"])` = `false` → `$hargaAkhir` belum ada → `isset($hargaAkhir)` = `false` → form tampil bersih.
2. User isi `harga = 100000`, `diskon = 20`, klik **Hitung** (`name="hitung"`).
3. Amplop `$_POST` terisi `['harga' => '100000', 'diskon' => '20', 'hitung' => '']`.
4. `isset($_POST["hitung"])` = **`true`**!
5. `hitungDiskon($_POST)` dipanggil → `$_POST` masuk ke `$dataForm` → menghitung `80000` → di-`return` ke `$hargaAkhir`.
6. Di HTML, `isset($hargaAkhir)` sekarang **`true`** → muncul `Harga setelah diskon: Rp 80.000`!

---

Sekarang buka dan coba langsung 3 file eksperimen di folder ini, lalu kerjakan [soal-latihan.md](soal-latihan.md)!
