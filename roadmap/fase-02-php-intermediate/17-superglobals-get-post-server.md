# 17. Superglobals: `$_GET`, `$_POST`, `$_SERVER`

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.variables.superglobals.php](https://www.php.net/manual/en/language.variables.superglobals.php)

---

## 1. Gambaran Besar

Sampai Materi 16, semua data di program kita masih ditulis mati di dalam kode (*hardcoded*). Padahal aplikasi web harus bisa menerima kata kunci pencarian dari URL, membaca data dari formulir yang dikirim pengguna, dan mengetahui metode HTTP apa yang sedang dipakai browser. PHP menyediakan variabel khusus bernama **Superglobals** (`$_GET`, `$_POST`, `$_SERVER`, dll.) yang otomatis terisi oleh web server pada setiap request dan bisa diakses dari mana saja—bahkan di dalam fungsi tanpa kata kunci `global`.

---

## 2. Analogi Dunia Nyata

Bayangkan **meja resepsionis kantor pos**:
- **`$_GET`**: **catatan terbuka di luar amplop** (semua orang bisa melihatnya di address bar URL, misal `?cari=laptop`).
- **`$_POST`**: **isi surat di dalam amplop tertutup** (dikirim lewat body request form, tidak tampil di URL).
- **`$_SERVER`**: **stempel resmi kantor pos** pada paket (mencatat jam tiba, metode pengiriman `GET`/`POST`, alamat tujuan, dan jenis kurir/browser).

| Bagian Analogi (Kantor Pos) | Bagian Teknis Aslinya |
| :--- | :--- |
| Catatan terbuka di luar amplop (URL) | `$_GET` (query string `?kunci=nilai`) |
| Isi surat di dalam amplop (Form body) | `$_POST` |
| Stempel & info teknis pengiriman | `$_SERVER` (`REQUEST_METHOD`, `REQUEST_URI`, dll.) |
| Kotak paket lampiran, kartu member, loker tamu | `$_FILES`, `$_COOKIE`, `$_SESSION` (dibahas di Fase 5) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / Browser / REST | Di PHP | Status |
| :--- | :--- | :--- |
| `new URLSearchParams(window.location.search).get('q')` | `$_GET['q'] ?? ''` | **Jauh lebih ringkas di PHP** |
| Membaca `req.body` di backend atau `FormData` | `$_POST['nama'] ?? ''` | **MIRIP konsepnya** |
| `req.method` / `window.location.pathname` | `$_SERVER['REQUEST_METHOD']` & `$_SERVER['REQUEST_URI']` | **MIRIP** |
| Tidak ada padanan langsung | `$_REQUEST` (gabungan GET+POST+COOKIE) -> **HINDARI!** | **Jebakan di PHP** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `$_GET` (Data dari URL Query String)

Ketika browser membuka `http://localhost:8000/katalog.php?cari=mouse&urut=murah`, PHP otomatis mengisi associative array `$_GET`:
- `$_GET['cari']` bernilai `'mouse'`
- `$_GET['urut']` bernilai `'murah'`

Selalu gunakan `??` saat membaca `$_GET` karena user bisa saja membuka URL tanpa parameter tersebut:

```php
<?php
$kataKunci = $_GET['cari'] ?? '';
```

### B. `$_POST` (Data dari Body Request Form)

Saat `<form method="POST">` dikirim, datanya tidak muncul di URL, melainkan masuk ke `$_POST`. Cara membacanya sama: `$_POST['nama'] ?? ''`. (Kita akan mempraktikkan form POST secara mendalam di Materi 18).

### C. `$_SERVER` (Informasi Request & Server)

`$_SERVER` berisi informasi teknis tentang request saat ini:
- `$_SERVER['REQUEST_METHOD']`: metode HTTP (`'GET'`, `'POST'`, dll.).
- `$_SERVER['REQUEST_URI']`: alamat path + query string yang diminta (misal `'/katalog.php?cari=mouse'`).
- `$_SERVER['HTTP_USER_AGENT']`: info browser/perangkat pengunjung.
- `$_SERVER['REMOTE_ADDR']`: alamat IP pengunjung.

### D. Pengenalan Singkat Superglobal Lainnya

- `$_FILES`: menampung file yang diunggah lewat form (Materi 55).
- `$_COOKIE`: data kecil yang tersimpan di browser pengunjung (Materi 51).
- `$_SESSION`: data pengguna yang tersimpan di server antar-halaman, seperti status login (Materi 51).

### E. Kenapa `$_REQUEST` Sebaiknya Dihindari?

`$_REQUEST` menggabungkan isi `$_GET`, `$_POST`, dan `$_COOKIE` menjadi satu array. Ini berbahaya karena **sumber datanya jadi ambigu**: kamu tidak tahu apakah `'id'` datang dari form POST atau disusupkan lewat URL `?id=999` atau cookie! Selalu baca `$_GET` atau `$_POST` secara eksplisit.

### F. Semua Isi Superglobal adalah Input Tidak Tepercaya!

> [!CAUTION]
> **Aturan Keamanan Mutlak:** Anggap **100% isi `$_GET`, `$_POST`, dan bagian `HTTP_*` di `$_SERVER`** bisa dipalsukan oleh penyerang! Jangan pernah mencetaknya langsung dengan `<?= $_GET['cari'] ?>` tanpa `htmlspecialchars()`, dan jangan pernah memakainya langsung di query database atau path file.

### G. Perjalanan Sebuah Request Pencarian (`GET`)

```text
[Browser: ketik "keyboard" & Enter]
   │
   ▼  GET /katalog.php?cari=keyboard
[Web Server] ──▶ [PHP: isi $_GET['cari'] = 'keyboard']
                       │
                       ├── Filter array produk dengan array_filter()
                       └── Escape hasil dengan htmlspecialchars() -> HTML
                       ▼
[Browser] ◀──(HTTP 200 OK: daftar produk cocok)─── [Web Server]
```

---

## 5. Studi Kasus Utama: Pencarian Katalog & Info Permintaan

Kamu membuat halaman **Pencarian Katalog Gadget** yang menerima kata kunci lewat URL (`$_GET['cari']`), menyaring daftar produk, dan menampilkan panel kecil **"Info Permintaan"** dari `$_SERVER`.

### Kode Lengkap (`fase2/17-katalog-pencarian/index.php`)

```php
<?php
declare(strict_types=1);

$katalog = [
    ['nama' => 'Keyboard Mekanik', 'kategori' => 'Aksesoris', 'harga' => 450_000],
    ['nama' => 'Mouse Wireless',   'kategori' => 'Aksesoris', 'harga' => 180_000],
    ['nama' => 'Monitor 24 Inch',  'kategori' => 'Layar',     'harga' => 1_850_000],
    ['nama' => 'Kabel HDMI 2m',    'kategori' => 'Kabel',     'harga' => 65_000],
];

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $hasil = array_values(array_filter(
        $katalog,
        fn(array $p): bool => str_contains(strtolower($p['nama']), strtolower($cari))
    ));
} else {
    $hasil = $katalog;
}

$metode = $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN';
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pencarian Katalog</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="bg-white rounded-2xl shadow p-6 space-y-4">
            <h1 class="text-xl font-bold text-slate-900">Katalog Gadget</h1>

            <form method="GET" action="" class="flex gap-2">
                <input
                    type="text"
                    name="cari"
                    value="<?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Cari nama produk..."
                    class="flex-1 border rounded-lg px-3 py-2 text-sm"
                >
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm font-semibold">
                    Cari
                </button>
                <?php if ($cari !== ''): ?>
                    <a href="index.php" class="border px-3 py-2 rounded-lg text-sm text-slate-600">Reset</a>
                <?php endif; ?>
            </form>

            <?php if ($cari !== ''): ?>
                <p class="text-sm text-slate-600">
                    Menampilkan hasil untuk: <strong><?= htmlspecialchars($cari, ENT_QUOTES, 'UTF-8') ?></strong>
                    (<?= count($hasil) ?> ditemukan)
                </p>
            <?php endif; ?>

            <ul class="divide-y">
                <?php if (count($hasil) === 0): ?>
                    <li class="py-4 text-center text-slate-500 text-sm">Produk tidak ditemukan.</li>
                <?php else: ?>
                    <?php foreach ($hasil as $produk): ?>
                        <li class="py-3 flex justify-between text-sm">
                            <span><?= htmlspecialchars($produk['nama']) ?> <em class="text-slate-400">(<?= $produk['kategori'] ?>)</em></span>
                            <strong>Rp <?= number_format($produk['harga'], 0, ',', '.') ?></strong>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <div class="bg-slate-800 text-slate-200 rounded-2xl p-5 text-xs font-mono space-y-1">
            <p class="text-amber-400 font-bold mb-2">Info Permintaan ($_SERVER)</p>
            <p>REQUEST_METHOD : <?= htmlspecialchars($metode) ?></p>
            <p>REQUEST_URI    : <?= htmlspecialchars($uri) ?></p>
            <p>USER_AGENT     : <?= htmlspecialchars($userAgent) ?></p>
        </div>
    </div>
</body>
</html>
```

Cara menjalankan: `php -S localhost:8000 -t fase2/17-katalog-pencarian`, lalu buka `http://localhost:8000` dan coba cari `"mouse"`.

**Tebak dulu:** Saat kamu mengetik `mouse` dan menekan **Cari**, apa yang berubah di address bar browser?

**Jawaban:** Address bar otomatis berubah menjadi `http://localhost:8000/?cari=mouse` karena form memakai `method="GET"`.

---

## 6. Cek di Browser / Terminal

- Buka DevTools (`F12`) -> tab **Network** -> cari kata `"kabel"` -> klik request `?cari=kabel` -> lihat bagian **Payload / Query String Parameters**. Kamu akan melihat `cari: kabel` dikirim sebagai query string.

---

## 7. Kesalahan Umum

### 1. Mengakses `$_GET['cari']` Tanpa `??`
- **Kode salah:** `$cari = $_GET['cari'];`
- **Gejala:** Saat halaman pertama dibuka tanpa `?cari=...`, muncul `Warning: Undefined array key "cari"`.
- **Versi benar:** `$cari = $_GET['cari'] ?? '';`

### 2. Mencetak `$_GET` Langsung Tanpa `htmlspecialchars()`
- **Kode salah:** `<p>Hasil untuk: <?= $_GET['cari'] ?? '' ?></p>`
- **Gejala:** Jika user membuka `?cari=<script>alert(1)</script>`, JavaScript berbahaya langsung jalan di browser (**XSS**)!
- **Versi benar:** Selalu bungkus dengan `htmlspecialchars($cari, ENT_QUOTES, 'UTF-8')`.

### 3. Memakai `$_REQUEST` untuk Data Sensitif
- **Penyebab:** Penyerang bisa menimpa nilai form POST lewat URL query string atau cookie tergantung konfigurasi `request_order` di `php.ini`.
- **Versi benar:** Pakai `$_GET` khusus untuk URL, `$_POST` khusus untuk form body.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Semua yang datang dari `$_GET`, `$_POST`, dan `$_SERVER['HTTP_*']` adalah **input tidak tepercaya**. Selalu escape sebelum tampil di HTML.
- **Keterkaitan:** Di Materi 18 (**Form Handling**), kita akan menggunakan `$_POST` dan `$_SERVER['REQUEST_METHOD']` untuk memproses formulir pemesanan dengan aman.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Halaman **filter daftar buku** berdasarkan kategori lewat URL (`?kategori=Fiksi`).

### Level 1 (Mudah)
Buat skrip yang membaca `$_GET['nama'] ?? 'Tamu'` dan menampilkannya dalam `<h1>Halo, ...</h1>` dengan `htmlspecialchars()`.

### Level 2 (Sedang)
Buat halaman dengan 3 link filter: `Semua` (`?kategori=`), `Teknologi` (`?kategori=Teknologi`), dan `Bisnis` (`?kategori=Bisnis`), lalu saring array buku sesuai `$_GET['kategori']`.

### Level 3 (Menantang)
Gabungkan filter `kategori` dengan input pencarian `q` di URL sekaligus (misal `?kategori=Teknologi&q=php`), dan tampilkan metode HTTP serta IP pengunjung (`REMOTE_ADDR`) di bagian bawah halaman.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: Jika `$kategori !== ''`, jalankan `array_filter(..., fn($b) => $b['kategori'] === $kategori)`.
- Level 3: Pastikan form atau link mempertahankan parameter lainnya, atau gunakan dua kondisi di dalam `array_filter`.

</details>

---

## 10. Cek Pemahaman

1. Kapan sebaiknya data dikirim lewat `$_GET` dan kapan lewat `$_POST`?
2. Mengapa membaca `$_GET['halaman']` secara langsung tanpa `??` bisa memicu warning?
3. Apa isi `$_SERVER['REQUEST_METHOD']` saat halaman dibuka biasa lewat klik link atau ketik URL?
4. Mengapa `$_REQUEST` sebaiknya dihindari?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa variabel superglobal disebut "tidak tepercaya" meskipun berasal dari form yang kita buat sendiri?

---

## 11. Ringkasan Cepat

1. Superglobal tersedia di seluruh scope tanpa kata kunci `global`.
2. `$_GET`: parameter di URL (`?a=1&b=2`), cocok untuk pencarian & filter.
3. `$_POST`: data tersembunyi di body request, cocok untuk simpan/ubah data.
4. `$_SERVER`: info teknis request (`REQUEST_METHOD`, `REQUEST_URI`, `REMOTE_ADDR`).
5. Hindari `$_REQUEST` karena mencampur sumber input.
6. Selalu gunakan `??` saat membaca key superglobal.
7. Selalu bungkus output dari superglobal dengan `htmlspecialchars()` sebelum dicetak ke HTML.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
$nama = $_GET['nama'] ?? 'Tamu';
?>
<h1>Halo, <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?></h1>
```

### Level 2 & 3
```php
<?php
declare(strict_types=1);

$buku = [
    ['judul' => 'Belajar PHP 8', 'kategori' => 'Teknologi'],
    ['judul' => 'Startup 101',   'kategori' => 'Bisnis'],
    ['judul' => 'PostgreSQL Pro','kategori' => 'Teknologi'],
];

$kategori = $_GET['kategori'] ?? '';
$q = trim($_GET['q'] ?? '');

$hasil = array_filter($buku, function (array $b) use ($kategori, $q): bool {
    $cocokKat = ($kategori === '') || ($b['kategori'] === $kategori);
    $cocokQ = ($q === '') || str_contains(strtolower($b['judul']), strtolower($q));
    return $cocokKat && $cocokQ;
});
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Filter Buku</title></head>
<body>
    <p>
        Filter: <a href="?">Semua</a> |
        <a href="?kategori=Teknologi">Teknologi</a> |
        <a href="?kategori=Bisnis">Bisnis</a>
    </p>
    <form method="GET">
        <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari judul...">
        <button type="submit">Cari</button>
    </form>
    <ul>
        <?php foreach ($hasil as $b): ?>
            <li><?= htmlspecialchars($b['judul']) ?> (<?= $b['kategori'] ?>)</li>
        <?php endforeach; ?>
    </ul>
    <small>Method: <?= $_SERVER['REQUEST_METHOD'] ?> | IP: <?= $_SERVER['REMOTE_ADDR'] ?? '-' ?></small>
</body>
</html>
```

</details>

---

**Materi berikutnya:** [18. Form Handling](18-form-handling.md)  
Kenapa urutannya begitu? Setelah mengenal `$_GET` dan `$_POST`, sekarang kita akan mempelajari teknik lengkap memproses formulir HTML (`POST`), mencegah kirim ulang saat refresh (PRG), dan memperagakan serta menangkal serangan XSS!
