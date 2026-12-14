# 18. Form Handling

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/tutorial.forms.php](https://www.php.net/manual/en/tutorial.forms.php)

---

## 1. Gambaran Besar

Formulir HTML adalah pintu utama interaksi antara pengguna dan aplikasi web—mulai dari form pemesanan, login, sampai tambah data. Tapi memproses form tidak sesederhana membaca `$_POST`: kalau user salah isi, isian sebelumnya jangan sampai hilang (**sticky form**); kalau user menekan tombol *Refresh* setelah submit, pesanan tidak boleh terkirim dua kali (**Post/Redirect/Get**); dan kalau user mengetikkan kode `<script>` ke kolom nama, browser tidak boleh mengeksekusinya (**XSS**). Materi ini membahas seluruh pola standar industri untuk menangani form di PHP native.

---

## 2. Analogi Dunia Nyata

Bayangkan **formulir pemesanan katering di meja kasir**:
- **Sticky form**: kalau kamu lupa mengisi nomor HP di formulir kertas, kasir mengembalikan kertas yang sama dengan catatan merah—kamu tidak perlu menulis ulang nama dan alamat dari nol.
- **Post/Redirect/Get (PRG)**: setelah pesanan sah diterima kasir, kasir memindahkanmu ke ruang tunggu dengan struk "Pesanan Diterima". Jadi kalau kamu menekan tombol refresh, kamu hanya melihat ulang struknya, bukan memesan paket katering yang sama dua kali!

| Bagian Analogi (Katering) | Bagian Teknis Aslinya |
| :--- | :--- |
| Kertas form tidak dikosongkan saat salah | **Sticky form** (`value="<?= htmlspecialchars($nama) ?>"`) |
| Dipindah ke halaman struk setelah submit sukses | **Pola Post/Redirect/Get (PRG)** (`header('Location: ...'); exit;`) |
| Memeriksa tulisan aneh sebelum dipajang | **`htmlspecialchars()`** (anti-XSS) |
| Centang banyak lauk sekaligus | Checkbox array (`name="lauk[]"`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di React (SPA) | Di PHP (Server-Side) | Status |
| :--- | :--- | :--- |
| `onSubmit` + `e.preventDefault()` + `fetch()` | Form HTML langsung kirim ke server (`method="POST" action=""`), browser reload | **BERBEDA cara kerja** |
| State `useState` otomatis menjaga isi input | Harus isi atribut `value="..."`, `checked`, atau `selected` secara manual (**Sticky Form**) | **BERBEDA** |
| React `{teks}` otomatis meng-escape HTML | PHP `<?= $teks ?>` **TIDAK** otomatis escape! Wajib `htmlspecialchars()` | **BERBEDA (Sangat berbahaya jika lupa!)** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Atribut Form (`action`, `method`) & Pola Satu File

- `method="POST"` dipakai untuk mengirim data yang mengubah sesuatu (pesan, simpan, login). `method="GET"` untuk pencarian/filter.
- `action=""` (kosong) artinya form dikirim ke **file PHP yang sama**. Di dalam file itu kita cek `if ($_SERVER['REQUEST_METHOD'] === 'POST')` untuk membedakan apakah user baru membuka halaman (`GET`) atau baru menekan tombol Submit (`POST`).

### B. Sticky Form, Radio, Select, dan Checkbox Multiple

- **Text / Textarea:** isi `value="<?= htmlspecialchars($nama) ?>"`.
- **Radio / Checkbox tunggal:** tambahkan `checked` jika nilainya cocok: `<?= $paket === 'Hemat' ? 'checked' : '' ?>`.
- **Select:** tambahkan `selected` pada `<option>` yang cocok.
- **Checkbox multiple:** beri tanda `[]` pada atribut `name`, misalnya `name="tambahan[]"`. PHP otomatis menerimanya sebagai **array** di `$_POST['tambahan']`!

### C. Pola Post/Redirect/Get (PRG)

Jika setelah `POST` sukses kamu langsung menampilkan HTML, lalu user menekan `F5` (Refresh), browser akan memunculkan popup *"Confirm Form Resubmission"* dan mengirim ulang data `POST`-nya!

**Solusinya adalah pola PRG:**
1. Browser kirim **POST**.
2. PHP memproses & menyimpan data.
3. PHP mengirim **Redirect** (`header('Location: index.php?sukses=1'); exit;`).
4. Browser otomatis melakukan **GET** ke URL baru tersebut. Sekarang kalau user menekan `F5`, yang di-refresh hanya halaman `GET`!

*(Penting: Jangan lupa `exit;` setelah `header('Location: ...')`, dan jangan ada output HTML apa pun sebelum `header()`!)*

### D. Peragaan Serangan XSS & Pertahanannya (`htmlspecialchars`)

Misalkan seorang user iseng mengisi kolom **Nama Pemesan** dengan:
```html
<script>alert('Web kamu kena hack XSS!');</script>
```
Jika kamu mencetaknya langsung dengan `echo $_POST['nama'];`, browser mengira itu tag `<script>` sungguhan dan langsung mengeksekusinya! Penyerang bisa mencuri cookie sesi pengguna lain dengan cara ini.

**Pertahanannya:** Selalu bungkus setiap output data user dengan:
```php
htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')
```
Fungsi ini mengubah `<` menjadi `&lt;` dan `>` menjadi `&gt;`, sehingga browser menampilkannya sebagai teks biasa yang aman, bukan kode HTML/JavaScript.

---

## 5. Studi Kasus Utama: Formulir Pemesanan Katering

Kamu membuat formulir pemesanan **Katering Berkah** dalam satu file (`fase2/18-form-katering/index.php`) yang mendukung:
- Input nama & catatan (sticky form + aman XSS).
- Pilihan paket (`radio`: Reguler / VIP).
- Pilihan jenis nasi (`select`).
- Pilihan lauk tambahan (`checkbox` multiple `lauk[]`).
- Pola **PRG** saat pesanan valid.

### Kode Lengkap (`fase2/18-form-katering/index.php`)

```php
<?php
declare(strict_types=1);

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

$nama = '';
$paket = 'Reguler';
$nasi = 'Nasi Putih';
$lauk = [];
$error = '';
$sukses = isset($_GET['sukses']) && $_GET['sukses'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $paket = $_POST['paket'] ?? 'Reguler';
    $nasi = $_POST['nasi'] ?? 'Nasi Putih';
    $lauk = $_POST['lauk'] ?? [];

    if ($nama === '') {
        $error = 'Nama pemesan wajib diisi.';
    } else {
        // Di Fase 4-5 data ini akan disimpan ke PostgreSQL.
        // Untuk sekarang, kita kirim via query string sebagai demo PRG.
        $ringkasan = urlencode("$nama - Paket $paket ($nasi)");
        header("Location: index.php?sukses=1&info=$ringkasan");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pemesanan Katering</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-md w-full rounded-2xl shadow p-6 space-y-5">
        <h1 class="text-xl font-bold text-slate-900">Form Pemesanan Katering</h1>

        <?php if ($sukses): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-xl text-sm">
                <strong>Pesanan Diterima!</strong><br>
                <?= e($_GET['info'] ?? '') ?>
                <p class="text-xs text-emerald-600 mt-1">Coba tekan F5 — pesanan tidak akan terkirim ulang (PRG aktif!).</p>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-xl text-sm">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4 text-sm">
            <div>
                <label class="block font-medium mb-1">Nama Pemesan</label>
                <input type="text" name="nama" value="<?= e($nama) ?>" class="w-full border rounded-lg px-3 py-2">
            </div>

            <div>
                <label class="block font-medium mb-1">Paket</label>
                <div class="flex gap-4">
                    <label><input type="radio" name="paket" value="Reguler" <?= $paket === 'Reguler' ? 'checked' : '' ?>> Reguler</label>
                    <label><input type="radio" name="paket" value="VIP" <?= $paket === 'VIP' ? 'checked' : '' ?>> VIP</label>
                </div>
            </div>

            <div>
                <label class="block font-medium mb-1">Pilihan Nasi</label>
                <select name="nasi" class="w-full border rounded-lg px-3 py-2">
                    <?php foreach (['Nasi Putih', 'Nasi Uduk', 'Nasi Merah'] as $opsi): ?>
                        <option value="<?= $opsi ?>" <?= $nasi === $opsi ? 'selected' : '' ?>><?= $opsi ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-medium mb-1">Lauk Tambahan</label>
                <div class="flex flex-wrap gap-3">
                    <?php foreach (['Ayam Goreng', 'Telur Balado', 'Tempe Orek'] as $item): ?>
                        <label>
                            <input type="checkbox" name="lauk[]" value="<?= $item ?>" <?= in_array($item, $lauk, true) ? 'checked' : '' ?>>
                            <?= $item ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2.5 rounded-lg font-semibold">
                Kirim Pesanan
            </button>
        </form>
    </div>
</body>
</html>
```

**Tebak dulu:** Jika kamu membiarkan Nama kosong, memilih Paket `VIP`, lalu klik **Kirim Pesanan**, apakah pilihan `VIP`-mu ter-reset kembali ke `Reguler`?

**Jawaban:** **Tidak!** Karena kita sudah memasang logika *sticky form* (`$paket === 'VIP' ? 'checked' : ''`), pilihan `VIP` tetap terjaga.

---

## 6. Cek di Browser / Terminal

- Jalankan `php -S localhost:8000 -t fase2/18-form-katering`, buka `http://localhost:8000`.
- Coba ketik `<script>alert('XSS')</script>` di kolom Nama lalu kirim: kamu akan melihat teks tersebut tampil aman sebagai tulisan biasa, tanpa popup alert!
- Buka DevTools **Network** -> centang **Preserve log** -> kirim form yang valid. Kamu akan melihat 2 request berurutan: `POST index.php` (Status `302 Found`), diikuti `GET index.php?sukses=1...` (Status `200 OK`). Itulah bukti pola PRG bekerja!

---

## 7. Kesalahan Umum

### 1. Output HTML Sebelum `header('Location: ...')`
- **Gejala:** `Warning: Cannot modify header information - headers already sent`.
- **Penyebab:** Sudah ada `echo` atau spasi/HTML di atas sebelum memanggil `header()`.
- **Versi benar:** Pastikan semua logika `POST` + `header()` berada di bagian paling atas file sebelum `<!DOCTYPE html>`.

### 2. Lupa `exit;` Setelah `header('Location: ...')`
- **Gejala:** Script PHP di bawah `header()` tetap dieksekusi di server (bisa membocorkan data atau menjalankan kode yang tidak seharusnya).
- **Versi benar:** Selalu tulis `exit;` tepat di baris setelah `header('Location: ...')`.

### 3. Lupa `[]` pada Nama Checkbox Multiple
- **Kode salah:** `<input type="checkbox" name="lauk" value="Ayam">`
- **Gejala:** Jika user mencentang 3 lauk, `$_POST['lauk']` hanya berisi 1 lauk terakhir saja.
- **Versi benar:** Gunakan `name="lauk[]"`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Membuat fungsi helper singkat `e(string $teks)` untuk `htmlspecialchars()` adalah kebiasaan sangat baik—di Laravel nanti, sintaks Blade `{{ $teks }}` melakukan hal yang persis sama secara otomatis!
- **Keterkaitan:** Di Materi 19 (**Validasi Input**), kita akan melengkapi form ini dengan aturan validasi yang ketat (email, angka, panjang teks, whitelist) dan pesan error per kolom.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Formulir **Ulasan Film**.

### Level 1 (Mudah)
Buat form POST sederhana dengan input `judul_film` dan `komentar`, lalu tampilkan hasilnya di bawah form dengan aman menggunakan `htmlspecialchars()`.

### Level 2 (Sedang)
Tambahkan `<select name="rating">` (1 sampai 5) dan jadikan seluruh form bersifat **sticky** jika `komentar` kosong (tampilkan pesan error).

### Level 3 (Menantang)
Terapkan pola **Post/Redirect/Get (PRG)** saat ulasan valid dikirim, dan tambahkan `checkbox` multiple `tag[]` (`Seru`, `Sedih`, `Lucu`) yang juga bersifat sticky saat error.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: Gunakan `for ($i = 1; $i <= 5; $i++)` untuk `<option>` dan cek `$rating === (string) $i ? 'selected' : ''`.
- Level 3: Letakkan blok `if ($_SERVER['REQUEST_METHOD'] === 'POST')` di paling atas sebelum HTML, dan akhiri redirect dengan `exit;`.

</details>

---

## 10. Cek Pemahaman

1. Apa tujuan pola **Post/Redirect/Get (PRG)**?
2. Mengapa `exit;` wajib ditulis tepat setelah `header('Location: ...')`?
3. Apa yang terjadi jika kamu mencetak `$_POST['komentar']` langsung tanpa `htmlspecialchars()`?
4. Bagaimana cara agar PHP menerima beberapa nilai checkbox yang dicentang sekaligus sebagai array?
5. **Jelaskan dengan kata-katamu sendiri:** Apa itu *sticky form* dan kenapa penting untuk pengalaman pengguna?

---

## 11. Ringkasan Cepat

1. Pakai `method="POST"` untuk aksi kirim/simpan data.
2. Cek `$_SERVER['REQUEST_METHOD'] === 'POST'` untuk memproses form di file yang sama.
3. Jaga isian user saat error dengan **sticky form** (`value`, `checked`, `selected`).
4. Checkbox banyak pilihan wajib pakai `name="opsi[]"`.
5. Gunakan pola **PRG** (`header('Location: ...'); exit;`) agar refresh tidak mengirim ulang form.
6. Selalu proses `header()` sebelum ada output HTML apa pun.
7. Lindungi output dari **XSS** dengan `htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1, 2, & 3 (Gabungan Lengkap)
```php
<?php
declare(strict_types=1);

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$judul = '';
$rating = '5';
$tags = [];
$komentar = '';
$error = '';
$sukses = ($_GET['ok'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul = trim($_POST['judul_film'] ?? '');
    $rating = $_POST['rating'] ?? '5';
    $tags = $_POST['tag'] ?? [];
    $komentar = trim($_POST['komentar'] ?? '');

    if ($judul === '' || $komentar === '') {
        $error = 'Judul dan komentar wajib diisi.';
    } else {
        header('Location: ?ok=1&film=' . urlencode($judul));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title>Ulasan Film</title></head><body>
    <?php if ($sukses): ?>
        <p style="color:green">Ulasan untuk <?= e($_GET['film'] ?? '') ?> tersimpan!</p>
    <?php endif; ?>
    <?php if ($error !== ''): ?><p style="color:red"><?= e($error) ?></p><?php endif; ?>

    <form method="POST">
        <input type="text" name="judul_film" value="<?= e($judul) ?>" placeholder="Judul Film"><br><br>
        <select name="rating">
            <?php for ($i = 1; $i <= 5; $i++): ?>
                <option value="<?= $i ?>" <?= $rating === (string) $i ? 'selected' : '' ?>><?= $i ?> Bintang</option>
            <?php endfor; ?>
        </select><br><br>
        <?php foreach (['Seru', 'Sedih', 'Lucu'] as $t): ?>
            <label><input type="checkbox" name="tag[]" value="<?= $t ?>" <?= in_array($t, $tags, true) ? 'checked' : '' ?>> <?= $t ?></label>
        <?php endforeach; ?><br><br>
        <textarea name="komentar" placeholder="Komentar"><?= e($komentar) ?></textarea><br><br>
        <button type="submit">Kirim</button>
    </form>
</body></html>
```

</details>

---

**Materi berikutnya:** [19. Validasi Input](19-validasi-input.md)  
Kenapa urutannya begitu? Di Materi 18 kita baru mengecek apakah kolom kosong atau tidak. Sekarang kita perlu membangun sistem **validasi server** yang kuat untuk email, angka, panjang teks, dan pilihan whitelist!
