# 53. Login dan Register

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Hampir semua aplikasi web modern—dari portal komunitas, toko online, sampai dashboard kampus—memiliki fitur pendaftaran (**Register**), masuk (**Login**), dan keluar (**Logout**). Meskipun terlihat sederhana dari sisi tampilan form, di balik layar fitur ini memadukan validasi input, query PostgreSQL yang aman, password hashing, serta manajemen session.

Kesalahan kecil di alur login bisa fatal: misalnya membocorkan apakah suatu email terdaftar atau tidak, lupa mengganti ID session setelah login, atau gagal menangani email duplikat. Materi ini merangkai semua fondasi sebelumnya menjadi sistem autentikasi yang bersih dan aman.

---

## 2. Analogi Dunia Nyata

Bayangkan **klub olahraga dengan loker dan kartu anggota**.

- **Register**: Kamu mengisi formulir pendaftaran di resepsionis. Petugas mengecek apakah emailmu sudah pernah terdaftar; jika belum, petugas mencatat namamu dan menyimpan sidik jarimu (hash password) di buku besar anggota.
- **Login**: Kamu datang ke klub, menyebutkan email dan menempelkan sidik jari. Jika cocok, petugas memberimu **gelang loker baru** (`session_regenerate_id(true)`) dan mencatat nomor anggotamu di buku loker (`$_SESSION['user_id']`).
- **Logout**: Kamu mengembalikan gelang loker dan petugas mengosongkan loker tersebut (`session_destroy()`).

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Buku besar anggota dengan email unik | Tabel `users` di PostgreSQL (`email VARCHAR(150) UNIQUE`) |
| Merekam sidik jari saat mendaftar | `password_hash($password, PASSWORD_DEFAULT)` |
| "Maaf, identitas atau sidik jari tidak cocok" | Pesan error seragam: `"Email atau password salah"` |
| Memberi gelang loker baru saat berhasil masuk | `session_regenerate_id(true)` |
| Menyimpan ID anggota di catatan loker | `$_SESSION['user_id'] = $user['id']` |
| Mengembalikan gelang & mengosongkan loker | Logout (`$_SESSION = []` + `session_destroy()`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / SPA + API | Di PHP Native (Fase 5) | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| `fetch('/api/login')` → simpan JWT di memori/cookie | Form `POST` → verifikasi → simpan `user_id` di `$_SESSION` | **BERBEDA**: Pada aplikasi web server-side PHP, identitas login disimpan di **Session** server, bukan JWT di `localStorage`. |
| Validasi form di React (`useState`) | Validasi di PHP sebelum query DB | **BERBEDA**: Validasi browser bisa dilewati; validasi di server PHP bersifat wajib. |
| Redirect pakai `navigate('/dashboard')` | `header('Location: /dashboard.php'); exit;` | **SAMA** tujuannya, tetapi di PHP harus diikuti `exit;`. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Perjalanan Sebuah Request (Alur Register & Login)

```text
[Alur Register]
POST /register.php (name, email, password)
   │
   ├──► Validasi kosong / format email / panjang password
   │       └── Gagal: kembalikan pesan error ke form
   ├──► Cek email sudah ada di PostgreSQL (SELECT id FROM users WHERE email = :email)
   │       └── Sudah ada: tampilkan error "Email sudah terdaftar"
   └──► Hash password -> INSERT INTO users (...) RETURNING id -> Redirect ke /login.php

[Alur Login]
POST /login.php (email, password)
   │
   ├──► Cari user di PostgreSQL berdasarkan email
   ├──► Verifikasi dengan password_verify($password, $user['password_hash'])
   │       └── Jika user tidak ada ATAU password salah:
   │           Tampilkan pesan SERAGAM: "Email atau password salah."
   └──► Cocok:
           session_regenerate_id(true);
           $_SESSION['user_id'] = $user['id'];
           Redirect ke /dashboard.php
```

### 4.2 Mengapa Pesan Error Login Harus Seragam?

Jangan pernah menulis:
- *"Email tidak ditemukan"* saat email salah, dan
- *"Password salah"* saat email benar tapi password salah.

Kenapa? Itu disebut **Account Enumeration**: penyerang bisa mencoba ribuan email untuk mengetahui mana saja email warga/pengguna yang terdaftar di aplikasimu. Selalu tampilkan pesan yang sama: **`"Email atau password salah."`**

### 4.3 Mengapa `session_regenerate_id(true)` Wajib Saat Login?

Sebelum login, pengunjung sudah memiliki `PHPSESSID` (sebagai tamu). Jika kita tidak mengganti ID session setelah login berhasil, penyerang yang sebelumnya menyisipkan ID session tertentu ke browser korban bisa ikut masuk memakai ID tersebut (**Session Fixation**). `session_regenerate_id(true)` membuat ID baru yang segar dan menghapus sesi lama di server.

### 4.4 Konsep "Ingat Saya" (*Remember Me*)

Sesi normal berakhir saat browser ditutup atau setelah batas waktu singkat (misalnya 24 menit). Fitur *"Ingat Saya"* bekerja secara konsep dengan:
1. Saat login dengan centang *Ingat Saya*, server membuat **token acak panjang** (`bin2hex(random_bytes(32))`), menyimpan **hash token** tersebut di tabel database (misal `remember_tokens`) beserta tanggal kedaluwarsanya (misal 30 hari).
2. Token aslinya dikirim ke browser dalam cookie `httponly` + `secure` + `samesite`.
3. Jika sesi habis, server memeriksa cookie tersebut, mencocokkan hash-nya dengan database, dan otomatis me-login-kan pengguna sambil merotasi token baru.

---

## 5. Studi Kasus Utama: Portal Komunitas (Register, Login, Dashboard, Logout)

Sebuah komunitas pembaca buku ingin membangun portal sederhana dengan PostgreSQL. Pengguna bisa mendaftar akun baru, login ke halaman profil, dan logout dengan aman.

Siapkan tabel PostgreSQL:
```sql
CREATE TABLE users (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

Buat struktur folder `fase5/53-login-register/`:
- `config.php` (koneksi PDO & helper session/flash)
- `register.php`
- `login.php`
- `dashboard.php`
- `logout.php`

### File 1: `fase5/53-login-register/config.php`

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

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getPdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'pgsql:host=127.0.0.1;port=5432;dbname=belajar_web',
            'postgres',
            'postgres',
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function setFlash(string $key, string $msg): void
{
    $_SESSION['_flash'][$key] = $msg;
}

function getFlash(string $key): ?string
{
    $msg = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $msg;
}
```

### File 2: `fase5/53-login-register/register.php`

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: /dashboard.php');
    exit;
}

$errors = [];
$oldName = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    $oldName = $name;
    $oldEmail = $email;

    if ($name === '' || mb_strlen($name) < 3) {
        $errors[] = 'Nama minimal 3 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if ($errors === []) {
        $pdo = getPdo();

        // Cek duplikat email
        $check = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $check->execute(['email' => $email]);

        if ($check->fetch() !== false) {
            $errors[] = 'Email sudah terdaftar. Silakan login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :hash) RETURNING id'
            );
            $insert->execute([
                'name'  => $name,
                'email' => $email,
                'hash'  => $hash,
            ]);

            setFlash('sukses', 'Registrasi berhasil! Silakan login.');
            header('Location: /login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Daftar - Portal Komunitas</title></head>
<body>
    <h1>Daftar Akun Komunitas</h1>
    <?php foreach ($errors as $err): ?>
        <p style="color: red;"><?= e($err) ?></p>
    <?php endforeach; ?>

    <form method="POST" action="/register.php">
        <div>
            <label>Nama:</label><br>
            <input type="text" name="name" value="<?= e($oldName) ?>" required>
        </div>
        <div>
            <label>Email:</label><br>
            <input type="email" name="email" value="<?= e($oldEmail) ?>" required>
        </div>
        <div>
            <label>Password (min 8 karakter):</label><br>
            <input type="password" name="password" required>
        </div>
        <div>
            <label>Ulangi Password:</label><br>
            <input type="password" name="password_confirmation" required>
        </div>
        <button type="submit">Daftar</button>
    </form>
    <p>Sudah punya akun? <a href="/login.php">Login di sini</a></p>
</body>
</html>
```

### File 3: `fase5/53-login-register/login.php`

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (isset($_SESSION['user_id'])) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
$oldEmail = '';
$flashSukses = getFlash('sukses');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $oldEmail = $email;

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $pdo = getPdo();
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // Pesan error SERAGAM baik email tidak ketemu maupun password salah!
        if ($user === false || !password_verify($password, $user['password_hash'])) {
            $error = 'Email atau password salah.';
        } else {
            // Wajib regenerasi session ID saat login berhasil
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['user_name'] = $user['name'];

            header('Location: /dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Login - Portal Komunitas</title></head>
<body>
    <h1>Masuk ke Portal Komunitas</h1>
    <?php if ($flashSukses !== null): ?>
        <p style="color: green;"><?= e($flashSukses) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="/login.php">
        <div>
            <label>Email:</label><br>
            <input type="email" name="email" value="<?= e($oldEmail) ?>" required>
        </div>
        <div>
            <label>Password:</label><br>
            <input type="password" name="password" required>
        </div>
        <button type="submit">Masuk</button>
    </form>
    <p>Belum punya akun? <a href="/register.php">Daftar di sini</a></p>
</body>
</html>
```

> **Tebak dulu:**
> 1. Jika kamu mencoba login dengan email yang tidak ada di database, pesan apa yang muncul? Bagaimana jika email ada tapi password salah?
> 2. Apa yang terjadi jika kamu membuka `http://localhost:8000/login.php` padahal sudah login?
>
> **Jawaban:**
> 1. Keduanya menampilkan pesan yang persis sama: `"Email atau password salah."`.
> 2. Kamu langsung diarahkan (*redirect*) ke `/dashboard.php`.

### File 4: `fase5/53-login-register/dashboard.php` & `logout.php`

`dashboard.php`:
```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (!isset($_SESSION['user_id'])) {
    setFlash('sukses', 'Silakan login terlebih dahulu.');
    header('Location: /login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Dashboard</title></head>
<body>
    <h1>Selamat Datang, <?= e((string) $_SESSION['user_name']) ?>!</h1>
    <p>Kamu berhasil masuk ke Portal Komunitas.</p>
    <form method="POST" action="/logout.php">
        <button type="submit">Logout</button>
    </form>
</body>
</html>
```

`logout.php`:
```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /dashboard.php');
    exit;
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: /login.php');
exit;
```

Jalankan server:
```powershell
php -S localhost:8000 -t fase5/53-login-register
```

---

## 6. Cek di Browser / Terminal / Database

1. Buka `http://localhost:8000/register.php`, daftarkan akun baru.
2. Cek PostgreSQL:
   ```sql
   SELECT id, name, email, left(password_hash, 15) AS hash_awal, created_at FROM users;
   ```
3. Buka DevTools → Application → Cookies: perhatikan nilai `PHPSESSID` **sebelum** klik tombol Masuk, lalu bandingkan **sesudah** berhasil masuk ke `/dashboard.php`—nilainya pasti berubah karena `session_regenerate_id(true)`.

---

## 7. Kesalahan Umum

### 1. Tidak Menormalkan Email (`trim` dan `mb_strtolower`)
- **Gejala:** User mendaftar dengan `Budi@Email.com`, lalu gagal login saat mengetik `budi@email.com` karena PostgreSQL membedakan huruf besar-kecil pada perbandingan `=`.
- **Penyebab:** Tidak menyeragamkan huruf kecil sebelum menyimpan dan mencari.
- **Versi Benar:** Selalu `mb_strtolower(trim($email))` saat register maupun login.

### 2. Logout Menggunakan Link `GET` (`<a href="/logout.php">`)
- **Gejala:** Pengguna bisa ter-logout paksa hanya karena membuka halaman lain yang menyisipkan `<img src="http://localhost:8000/logout.php">`.
- **Penyebab:** Logout mengubah state server, sehingga tidak boleh memakai `GET`.
- **Versi Benar:** Gunakan form `POST` untuk logout (dan lengkapi dengan token CSRF di materi 54).

### 3. Lupa `exit;` di Penjaga Dashboard
```php
// SALAH
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
    // Lupa exit; -> HTML dashboard tetap terkirim!
}
```
- **Gejala:** Isi dashboard bisa diintip lewat `curl` tanpa login.
- **Versi Benar:** Selalu tulis `exit;` tepat setelah redirect.

---

## 8. Keamanan dan Keterkaitan

- **SQL Injection:** Selalu gunakan prepared statement saat mencari email di login/register, karena kolom email sering jadi sasaran serangan `' OR '1'='1`.
- **Duplicate Race Condition:** Meskipun kita sudah mengecek duplikat email dengan `SELECT`, di aplikasi nyata dua request bersamaan bisa lolos cek bersamaan. Kolom `email UNIQUE` di PostgreSQL menjadi benteng terakhir yang menjamin tidak ada dua user dengan email sama.
- **Keterkaitan:** Di materi berikutnya (**54. Authentication dan Authorization**), kita akan menambahkan pemeriksaan hak akses (*role*), pencegahan IDOR, dan token CSRF pada form login/logout/aksi lainnya.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Portal alumni kampus (gunakan tabel `alumni_users` atau `users`).

1. **Level 1 (Mudah):** Tambahkan pengecekan pada `register.php` agar jika `name` lebih dari 100 karakter, tampil pesan error validasi.
2. **Level 2 (Sedang):** Tambahkan kolom `last_login_at TIMESTAMP NULL` di tabel `users` PostgreSQL, lalu perbarui kolom tersebut setiap kali user berhasil login.
3. **Level 3 (Menantang):** Buat halaman `ganti-password.php` khusus user yang sudah login: minta `password_lama`, `password_baru`, dan `konfirmasi`. Verifikasi `password_lama` dengan `password_verify()`, hash `password_baru`, simpan ke PostgreSQL, lalu panggil `session_regenerate_id(true)` dan tampilkan flash message sukses.

<details>
<summary>Petunjuk (Hint)</summary>

- Di PostgreSQL, gunakan `CURRENT_TIMESTAMP` atau `NOW()` pada query `UPDATE users SET last_login_at = NOW() WHERE id = :id`.
- Di `ganti-password.php`, pastikan mengambil `password_hash` user yang sedang login berdasarkan `$_SESSION['user_id']`.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

Cuplikan logika `ganti-password.php`:
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = (string) ($_POST['password_lama'] ?? '');
    $new = (string) ($_POST['password_baru'] ?? '');
    $conf = (string) ($_POST['konfirmasi'] ?? '');

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if ($row === false || !password_verify($old, $row['password_hash'])) {
        $error = 'Password lama tidak sesuai.';
    } elseif (mb_strlen($new) < 8 || $new !== $conf) {
        $error = 'Password baru minimal 8 karakter dan harus cocok dengan konfirmasi.';
    } else {
        $upd = $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $upd->execute([
            'h'  => password_hash($new, PASSWORD_DEFAULT),
            'id' => $_SESSION['user_id'],
        ]);
        session_regenerate_id(true);
        setFlash('sukses', 'Password berhasil diperbarui.');
        header('Location: /dashboard.php');
        exit;
    }
}
```

</details>

---

## 10. Cek Pemahaman

1. Mengapa pesan error saat login gagal harus sama (`"Email atau password salah"`) untuk kasus email tidak ditemukan dan password salah?
2. Apa fungsi `session_regenerate_id(true)` saat login berhasil, dan apa risiko jika tidak dipanggil?
3. Mengapa tombol Logout sebaiknya menggunakan `<form method="POST">` daripada `<a href="/logout.php">`?
4. Mengapa kita tetap perlu constraint `UNIQUE` pada kolom `email` di PostgreSQL meskipun sudah melakukan `SELECT` cek duplikat di PHP?
5. **Jelaskan dengan kata-katamu sendiri:** Ceritakan urutan langkah dari awal hingga akhir ketika seorang pengguna mengisi form Login sampai akhirnya tampil di halaman Dashboard.

---

## 11. Ringkasan Cepat

- Alur **Register**: validasi input → normalisasi email → cek duplikat → `password_hash()` → `INSERT` dengan prepared statement.
- Alur **Login**: cari user by email → `password_verify()` → pesan error seragam jika gagal → `session_regenerate_id(true)` → simpan `user_id` di `$_SESSION`.
- Simpan hanya data minimal di `$_SESSION` (seperti `user_id` dan `user_name`), jangan pernah simpan password atau hash.
- Selalu akhiri blok penjaga halaman yang belum login dengan `header('Location: ...'); exit;`.
- Logout wajib membersihkan `$_SESSION`, menghapus cookie sesi, dan memanggil `session_destroy()` lewat `POST`.

---

**Materi berikutnya:** [54. Authentication dan Authorization](54-authentication-dan-authorization.md) — setelah user bisa login, kita harus mengatur siapa boleh mengakses apa, mencegah user melihat data milik user lain (IDOR), dan melindungi form dengan CSRF token.
