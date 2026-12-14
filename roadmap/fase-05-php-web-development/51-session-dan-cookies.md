# 51. Session dan Cookies

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Protokol HTTP itu bersifat **stateless** (pelupa): begitu server selesai mengirim halaman HTML, server langsung melupakan siapa kamu. Akibatnya, saat kamu pindah dari halaman katalog ke halaman keranjang belanja, server tidak tahu bahwa kamu orang yang sama.

Untuk mengatasi sifat pelupa HTTP ini, web menggunakan **Cookies** dan **Session**. Kalau kamu tidak paham cara kerja serta pengaturan keamanannya (`httponly`, `secure`, `samesite`, dan regenerasi ID), aplikasi webmu tidak hanya gagal menyimpan status login atau keranjang belanja, tetapi juga rentan terhadap pencurian sesi oleh penyerang.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu berkunjung ke **wahana taman bermain dengan loker penitipan**.

- **Cookie** seperti **catatan kecil di saku celanamu sendiri** (misalnya catatan "Saya suka kursi warna gelap"). Kamu yang membawanya ke mana-mana, dan kamu bisa membukanya atau mengubahnya sendiri.
- **Session** seperti **gelang nomor loker** (misalnya `PHPSESSID=abc123`). Barang-barang berhargamu (keranjang belanja, status login) disimpan aman di dalam **loker di server**, sementara browsermu hanya memegang gelang nomor lokernya saja.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Catatan kecil di saku pengunjung | **Cookie** (disimpan di browser, mudah dilihat/diubah user) |
| Isi loker di dalam gedung | **Data `$_SESSION`** (disimpan aman di server) |
| Gelang nomor loker (`#8842`) | **Session ID** (`PHPSESSID` yang dikirim lewat cookie) |
| Penjaga mengecek gelang lalu membuka loker | `session_start()` |
| Menukar gelang lama dengan gelang baru saat masuk area VIP | `session_regenerate_id(true)` |
| Mengosongkan loker dan membuang gelang | `session_destroy()` |
| Kertas pengumuman sekali baca lalu disobek | **Flash Message** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / Browser | Di PHP Native (Fase 5) | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| `localStorage.setItem('tema', 'dark')` | `setcookie('tema', 'dark', [...])` | **BERBEDA**: `localStorage` hanya dibaca JS di browser; **Cookie** otomatis ikut terkirim ke server di setiap HTTP Request! |
| `document.cookie` | `$_COOKIE['tema']` | **SAMA** objeknya, tetapi cookie yang diberi flag `httponly: true` **tidak bisa dibaca** oleh `document.cookie` di JS (ini bagus untuk keamanan!). |
| State global di React (hilang saat refresh) | `$_SESSION['keranjang']` | **BERBEDA**: `$_SESSION` bertahan antar-halaman dan antar-refresh karena disimpan di server. |

> [!NOTE]
> **Bagian ini memang sering bikin bingung:** Cookie dan Session itu bekerja sama! Secara default, PHP memakai sebuah cookie bernama `PHPSESSID` hanya untuk menyimpan **ID sesi**, sedangkan seluruh datanya tetap tinggal di server.

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Perjalanan Sebuah Request dengan Cookie & Session

```text
[Request 1: Browser belum punya gelang]
Browser ──(GET /toko.php)──► PHP: session_start()
                             (Buat file sesi baru di server, ID = xyz999)
Browser ◄──(Set-Cookie: PHPSESSID=xyz999; HttpOnly; SameSite=Lax)── PHP

[Request 2: Browser pindah halaman]
Browser ──(GET /keranjang.php + Cookie: PHPSESSID=xyz999)──► PHP: session_start()
                                                            (Baca file sesi xyz999 di server!)
Browser ◄──(200 OK berisi isi keranjang)───────────────────── PHP

[Kasus Gagal: Cookie kadaluwarsa atau dihapus user]
Browser ──(GET /keranjang.php tanpa PHPSESSID)──► PHP: session_start()
                                                  (Buat sesi baru yang kosong)
```

### 4.2 `setcookie()` dan Atribut Keamanan (`httponly`, `secure`, `samesite`)

Karena `setcookie()` mengirim header `Set-Cookie`, ia harus dipanggil **sebelum** ada output HTML apa pun. Di PHP modern, gunakan parameter array opsi:

```php
<?php

declare(strict_types=1);

setcookie('tema', 'dark', [
    'expires'  => time() + (30 * 24 * 60 * 60), // Berlaku 30 hari dari sekarang
    'path'     => '/',                          // Berlaku di seluruh URL website
    'secure'   => false,                        // Set TRUE jika sudah pakai HTTPS di produksi!
    'httponly' => true,                         // Tidak bisa diakses via JavaScript (document.cookie)
    'samesite' => 'Lax',                        // Melindungi dari serangan CSRF lintas situs
]);
```

Penjelasan atribut penting:
- **`expires`**: Waktu kedaluwarsa dalam Unix timestamp (`time() + detik`). Jika `0` atau dihilangkan, cookie menjadi *session cookie* yang hilang saat browser ditutup. Untuk menghapus cookie, set `expires` ke masa lalu (`time() - 3600`).
- **`httponly: true`**: Mencegah JavaScript (`document.cookie`) membaca cookie ini, sehingga pencurian cookie lewat serangan XSS jauh lebih sulit.
- **`secure: true`**: Browser hanya mau mengirim cookie ini lewat koneksi terenkripsi **HTTPS**. Saat belajar lokal di `http://localhost`, kita set `false` (atau cek otomatis apakah sedang HTTPS).
- **`samesite: 'Lax'` (atau `'Strict'`)**: Mengatur apakah cookie ikut terkirim saat request berasal dari situs lain (sangat efektif menahan serangan CSRF).

### 4.3 `session_start()`, `$_SESSION`, `session_regenerate_id()`, dan `session_destroy()`

Sebelum membaca atau menulis `$_SESSION`, **wajib** memanggil `session_start()`. Sebaiknya atur parameter cookie sesi terlebih dahulu dengan `session_set_cookie_params()`:

```php
<?php

declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

// Menulis ke session
$_SESSION['keranjang'][] = 'Buku PHP';

// Mengganti ID session (wajib saat login / perubahan hak akses)
// Parameter true akan menghapus file session lama di server
session_regenerate_id(true);
```

Untuk **menghapus seluruh sesi** (misalnya saat logout):

```php
<?php

declare(strict_types=1);

session_start();

// 1. Kosongkan semua variabel $_SESSION
$_SESSION = [];

// 2. Hapus cookie PHPSESSID di browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 3. Hancurkan data sesi di server
session_destroy();
```

### 4.4 Flash Message (Pesan Sekali Tampil)

Flash message adalah pesan yang disimpan di `$_SESSION` sebelum redirect, lalu **langsung dihapus** setelah ditampilkan satu kali agar tidak muncul terus saat halaman di-refresh.

```php
<?php

declare(strict_types=1);

function setFlash(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}

function getFlash(string $key): ?string
{
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }
    $msg = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]); // Langsung hapus setelah dibaca!
    return $msg;
}
```

---

## 5. Studi Kasus Utama: Preferensi Tema (Cookie) & Keranjang Tamu (Session)

Sebuah toko buku online ingin pengunjung yang **belum login** tetap bisa:
1. Memilih tema tampilan (`terang` atau `gelap`) yang diingat selama 30 hari menggunakan **Cookie**.
2. Menambah dan mengosongkan buku di keranjang belanja menggunakan **Session**, lengkap dengan **Flash Message** setiap kali barang ditambahkan.

### Versi Dasar (Simpan Tema di Cookie)

Simpan di `fase5/51-session-cookies/tema.php`:

```php
<?php

declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pilihan = ($_POST['tema'] ?? 'terang') === 'gelap' ? 'gelap' : 'terang';
    setcookie('tema', $pilihan, [
        'expires'  => time() + 86400 * 30,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    header('Location: /tema.php');
    exit;
}

$tema = ($_COOKIE['tema'] ?? 'terang') === 'gelap' ? 'gelap' : 'terang';
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Tema Cookie</title></head>
<body style="background: <?= $tema === 'gelap' ? '#1e293b; color: #f8fafc' : '#ffffff; color: #0f172a' ?>;">
    <h1>Tema Saat Ini: <?= htmlspecialchars($tema, ENT_QUOTES, 'UTF-8') ?></h1>
    <form method="POST">
        <button type="submit" name="tema" value="terang">Mode Terang</button>
        <button type="submit" name="tema" value="gelap">Mode Gelap</button>
    </form>
</body>
</html>
```

> **Tebak dulu:**
> 1. Mengapa di dalam blok `POST` kita perlu `header('Location: /tema.php')` sebelum membaca `$_COOKIE['tema']`?
> 2. Apa jadinya kalau kita langsung membaca `$_COOKIE['tema']` di request yang sama saat `setcookie()` dipanggil?
>
> **Jawaban:**
> 1. `setcookie()` hanya mengirim instruksi `Set-Cookie` ke browser. Nilai baru baru akan masuk ke `$_COOKIE` pada **request berikutnya** setelah browser menyimpannya.
> 2. Di request yang sama, `$_COOKIE['tema']` masih berisi nilai lama (atau belum ada).

### Versi Lebih Rapi (Tema Cookie + Keranjang Session + Flash Message + Regenerate/Destroy)

Simpan di `fase5/51-session-cookies/toko.php`:

```php
<?php

declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function setFlash(string $type, string $message): void
{
    $_SESSION['_flash'][$type] = $message;
}

function getFlash(string $type): ?string
{
    $msg = $_SESSION['_flash'][$type] ?? null;
    unset($_SESSION['_flash'][$type]);
    return $msg;
}

$katalog = [
    1 => ['nama' => 'Belajar PHP 8.6', 'harga' => 85000],
    2 => ['nama' => 'PostgreSQL Praktis', 'harga' => 95000],
    3 => ['nama' => 'Arsitektur Web Modern', 'harga' => 110000],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'ganti_tema') {
        $temaBaru = ($_POST['tema'] ?? 'terang') === 'gelap' ? 'gelap' : 'terang';
        setcookie('tema', $temaBaru, [
            'expires'  => time() + (30 * 24 * 60 * 60),
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        setFlash('sukses', 'Preferensi tema diubah ke mode ' . $temaBaru . '.');
        header('Location: /toko.php');
        exit;
    }

    if ($aksi === 'tambah_keranjang') {
        $id = (int) ($_POST['produk_id'] ?? 0);
        if (isset($katalog[$id])) {
            $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + 1;
            setFlash('sukses', $katalog[$id]['nama'] . ' ditambahkan ke keranjang.');
        }
        header('Location: /toko.php');
        exit;
    }

    if ($aksi === 'kosongkan') {
        unset($_SESSION['cart']);
        session_regenerate_id(true); // Contoh regenerasi ID sesi bersih
        setFlash('sukses', 'Keranjang berhasil dikosongkan.');
        header('Location: /toko.php');
        exit;
    }
}

$tema = ($_COOKIE['tema'] ?? 'terang') === 'gelap' ? 'gelap' : 'terang';
$cart = $_SESSION['cart'] ?? [];
$flashSukses = getFlash('sukses');
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Toko Buku Tamu</title></head>
<body style="font-family: sans-serif; background: <?= $tema === 'gelap' ? '#0f172a; color: #f1f5f9' : '#fff; color: #111' ?>;">
    <h1>Toko Buku (Mode <?= htmlspecialchars($tema, ENT_QUOTES, 'UTF-8') ?>)</h1>

    <?php if ($flashSukses !== null): ?>
        <p style="padding: 8px; background: #16a34a; color: white;"><?= htmlspecialchars($flashSukses, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST" style="margin-bottom: 16px;">
        <input type="hidden" name="aksi" value="ganti_tema">
        <button type="submit" name="tema" value="terang">Terang</button>
        <button type="submit" name="tema" value="gelap">Gelap</button>
    </form>

    <h2>Katalog</h2>
    <ul>
        <?php foreach ($katalog as $id => $produk): ?>
            <li>
                <?= htmlspecialchars($produk['nama'], ENT_QUOTES, 'UTF-8') ?> - Rp <?= number_format($produk['harga'], 0, ',', '.') ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="aksi" value="tambah_keranjang">
                    <input type="hidden" name="produk_id" value="<?= $id ?>">
                    <button type="submit">+ Keranjang</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>

    <h2>Keranjang Anda</h2>
    <?php if ($cart === []): ?>
        <p>Keranjang masih kosong.</p>
    <?php else: ?>
        <ul>
            <?php $total = 0; ?>
            <?php foreach ($cart as $id => $qty): ?>
                <?php $subtotal = $katalog[$id]['harga'] * $qty; $total += $subtotal; ?>
                <li><?= htmlspecialchars($katalog[$id]['nama'], ENT_QUOTES, 'UTF-8') ?> x <?= (int) $qty ?> = Rp <?= number_format($subtotal, 0, ',', '.') ?></li>
            <?php endforeach; ?>
        </ul>
        <p><strong>Total: Rp <?= number_format($total, 0, ',', '.') ?></strong></p>
        <form method="POST">
            <input type="hidden" name="aksi" value="kosongkan">
            <button type="submit">Kosongkan Keranjang</button>
        </form>
    <?php endif; ?>
</body>
</html>
```

Jalankan dengan:
```powershell
php -S localhost:8000 -t fase5/51-session-cookies
```

---

## 6. Cek di Browser / Terminal / Database

1. **Chrome DevTools → Tab Application → Storage → Cookies:**
   - Buka `http://localhost:8000/toko.php`.
   - Lihat daftar cookie: akan ada `PHPSESSID` (berisi string acak) dengan kolom **HttpOnly** tercentang (`✓`) dan **SameSite** bernilai `Lax`.
   - Klik tombol **Gelap**: cookie `tema` akan muncul dengan tanggal *Expires* 30 hari ke depan.
2. **Cek Flash Message:**
   - Tambahkan buku ke keranjang → muncul kotak hijau.
   - Tekan `F5` (Refresh) → kotak hijau hilang karena sudah di-`unset` oleh `getFlash()`, tetapi isi keranjang tetap ada!

---

## 7. Kesalahan Umum

### 1. Lupa Memanggil `session_start()`
```php
// SALAH
$_SESSION['user_id'] = 10; // Warning: Undefined global variable $_SESSION
```
- **Gejala:** Data di `$_SESSION` hilang saat pindah halaman atau muncul warning `Undefined variable $_SESSION`.
- **Penyebab:** PHP tidak otomatis memuat file sesi di setiap halaman.
- **Versi Benar:** Panggil `session_start()` di baris paling atas setiap halaman yang membutuhkan sesi.

### 2. Output Sebelum `session_start()` atau `setcookie()`
- **Gejala:** `Warning: session_start(): Session cannot be started after headers have already been sent`.
- **Penyebab:** Ada spasi, teks, atau `echo` sebelum `session_start()`.
- **Versi Benar:** Letakkan `session_start()` dan `setcookie()` sebelum tag `<!DOCTYPE html>` atau `echo` pertama.

### 3. Menyimpan Data Rahasia/Otorisasi di Cookie Biasa
```php
// SALAH & BERBAHAYA!
setcookie('role', 'user');
// Lalu di halaman admin: if ($_COOKIE['role'] === 'admin') { ... }
```
- **Gejala:** Siapa pun bisa membuka DevTools → Application → Cookies, mengubah nilai `role` dari `user` menjadi `admin`, lalu langsung masuk halaman admin!
- **Penyebab:** Cookie disimpan di sisi client dan dapat dimodifikasi bebas oleh pengguna.
- **Versi Benar:** Simpan `role` dan `user_id` di `$_SESSION` (di server), bukan di cookie biasa.

---

## 8. Keamanan dan Keterkaitan

- **Session Hijacking & XSS:** Tanpa `httponly: true`, skrip JavaScript jahat (XSS) bisa mencuri `PHPSESSID` lewat `document.cookie` lalu menyamar menjadi korban.
- **Session Fixation:** Jika ID sesi tidak diganti saat login, penyerang bisa memaksa korban memakai ID sesi yang sudah diketahui penyerang. Solusinya: panggil `session_regenerate_id(true)` setiap kali status autentikasi berubah (akan dipraktikkan di materi 53 & 54).
- **Keterkaitan:** Di **Laravel (Fase 6)**, flash message menjadi `redirect()->with('sukses', '...')`, dan pengaturan cookie sesi (`http_only`, `same_site`, `secure`) dikelola otomatis lewat `config/session.php`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Fitur "Bahasa Pilihan (`id`/`en`) & Riwayat Terakhir Dilihat" pada situs berita.

1. **Level 1 (Mudah):** Buat halaman yang menyimpan pilihan bahasa (`id` atau `en`) ke dalam cookie selama 7 hari dengan atribut `httponly` dan `samesite: Lax`.
2. **Level 2 (Sedang):** Tambahkan `$_SESSION['terakhir_dilihat']` yang mencatat maksimal 3 judul artikel terakhir yang dikunjungi user.
3. **Level 3 (Menantang):** Tambahkan tombol "Reset Riwayat" yang menghapus `$_SESSION['terakhir_dilihat']`, memanggil `session_regenerate_id(true)`, dan menampilkan flash message `"Riwayat kunjungan berhasil dihapus."` setelah redirect.

<details>
<summary>Petunjuk (Hint)</summary>

- Gunakan `array_unshift()` untuk menaruh judul artikel terbaru di depan, lalu `array_slice($list, 0, 3)` agar maksimal 3 item.
- Gunakan `array_unique()` agar judul yang sama tidak tercatat ganda.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

```php
<?php

declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['lang'])) {
        $lang = $_POST['lang'] === 'en' ? 'en' : 'id';
        setcookie('lang', $lang, [
            'expires'  => time() + 7 * 86400,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } elseif (isset($_POST['reset'])) {
        unset($_SESSION['terakhir_dilihat']);
        session_regenerate_id(true);
        $_SESSION['flash'] = 'Riwayat kunjungan berhasil dihapus.';
    }
    header('Location: /berita.php');
    exit;
}

if (isset($_GET['baca']) && trim($_GET['baca']) !== '') {
    $judul = trim((string) $_GET['baca']);
    $list = $_SESSION['terakhir_dilihat'] ?? [];
    array_unshift($list, $judul);
    $_SESSION['terakhir_dilihat'] = array_slice(array_values(array_unique($list)), 0, 3);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
```

</details>

---

## 10. Cek Pemahaman

1. Di mana data `$_SESSION` disimpan secara fisik, dan apa sebenarnya isi cookie `PHPSESSID` di browser?
2. Jelaskan fungsi masing-masing atribut cookie berikut: `httponly`, `secure`, dan `samesite`.
3. Mengapa `role` atau `is_admin` tidak boleh disimpan langsung di `setcookie()`?
4. Bagaimana cara kerja **flash message** agar hanya tampil satu kali lalu hilang saat di-refresh?
5. **Jelaskan dengan kata-katamu sendiri:** Apa perbedaan utama antara Cookie dan Session, dan kapan kita memakai masing-masing?

---

## 11. Ringkasan Cepat

- HTTP bersifat *stateless*; Cookie dan Session menjaga state antar-request.
- **Cookie** disimpan di browser (cocok untuk preferensi non-sensitif seperti tema/bahasa).
- **Session** menyimpan data di server, browser hanya menyimpan ID sesi (`PHPSESSID`).
- Selalu panggil `session_start()` sebelum mengakses `$_SESSION`, dan sebelum ada output HTML.
- Aktifkan `httponly: true`, `samesite: 'Lax'`, dan `secure: true` (di HTTPS) untuk cookie sensitif.
- Gunakan `session_regenerate_id(true)` saat pergantian hak akses dan `session_destroy()` saat logout.
- **Flash message** = simpan ke `$_SESSION` → redirect → baca lalu `unset()`.

---

**Materi berikutnya:** [52. Password Hashing](52-password-hashing.md) — sebelum membangun fitur login dan register yang memakai session, kita harus tahu cara menyimpan password pengguna dengan aman di database.
