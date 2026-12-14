# 59. Ujian Fase 5 (Termasuk Audit Keamanan)

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19  
> Kerjakan semua bagian di bawah ini **tanpa melihat kunci jawaban** terlebih dahulu.

---

## Bagian A: Audit Keamanan Kode (Temukan & Perbaiki Celah!)

Kamu diminta mengaudit dua skrip PHP peninggalan developer lama sebelum aplikasi dirilis ke server produksi. **Temukan minimal 10 celah keamanan** pada kode di bawah ini, jelaskan dampaknya, lalu tulis ulang versi perbaikannya.

### Skrip 1: `legacy_auth_profile.php`
```php
<?php
ini_set('display_errors', '1');
session_start();

$pdo = new PDO('pgsql:host=127.0.0.1;dbname=app_db', 'postgres', 'rahasia123');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'];
    $pw = md5($_POST['password']);

    $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$pw'";
    $user = $pdo->query($sql)->fetch();

    if (!$user) {
        die("Login gagal: email atau password salah untuk query $sql");
    }

    $_SESSION['user_id'] = $user['id'];
    setcookie('role', $user['role'], time() + 3600, '/');
    header('Location: /dashboard.php');
}

if (isset($_GET['profile_id'])) {
    $id = $_GET['profile_id'];
    $row = $pdo->query("SELECT * FROM profiles WHERE id = $id")->fetch();
    echo "<h1>Profil " . $row['bio'] . "</h1>";
}
```

### Skrip 2: `legacy_upload_delete.php`
```php
<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: /login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['dokumen'])) {
    $mime = $_FILES['dokumen']['type'];
    if ($mime === 'image/jpeg' || $mime === 'image/png') {
        $target = __DIR__ . '/public/uploads/' . $_FILES['dokumen']['name'];
        move_uploaded_file($_FILES['dokumen']['tmp_name'], $target);
        echo "Upload sukses!";
    }
}

if (isset($_GET['hapus_catatan'])) {
    $noteId = $_GET['hapus_catatan'];
    $pdo->prepare("DELETE FROM notes WHERE id = ?")->execute([$noteId]);
    header('Location: /notes.php');
    exit;
}
```

---

## Bagian B: 3 Tantangan Kode (Tanpa Kerangka)

### Tantangan 1: Endpoint JSON & HTML "Cek Kupon Diskon"
Bangun endpoint `/kupon.php` terhubung ke tabel PostgreSQL `coupons (id, code, discount_percent, is_active)`:
- Jika diakses via `GET ?code=HEMAT20`: tampilkan status kupon dalam HTML (escaped).
- Jika diakses via `POST` dengan JSON body (`{"code": "HEMAT20"}`) atau `?format=json`: baca `php://input`, kembalikan JSON dengan `Content-Type: application/json` dan status code `200` (valid), `404` (tidak ada), atau `410` (tidak aktif).
- Wajib pakai `declare(strict_types=1);` dan prepared statements.

### Tantangan 2: Sistem Tiket Bantuan (*Helpdesk*) Anti-IDOR & Anti-CSRF
Bangun fitur sederhana dengan PostgreSQL (`tickets`: `id`, `user_id`, `subject`, `status`):
- User dengan role `member` hanya boleh melihat dan menutup (`POST` + `_method=PATCH`) tiket miliknya sendiri.
- User dengan role `admin` boleh melihat dan menutup semua tiket.
- Semua form `POST` wajib dilindungi token CSRF buatan sendiri (`random_bytes` + `hash_equals`), dan pesan sukses/gagal memakai Flash Message + PRG.

### Tantangan 3: Mini MVC "Galeri Sertifikat" dengan Upload Aman
Bangun mini-MVC (`public/index.php`, `Router`, `Controller`, `Model`, `View`) untuk menyimpan dan menampilkan sertifikat PDF/PNG:
- Validasi tipe file asli memakai `finfo_file()` (hanya `application/pdf` dan `image/png`, maks 3 MB).
- Simpan dengan nama acak `bin2hex(random_bytes(16))` di folder `storage/certificates/` (di luar `public/`).
- Sajikan file hanya lewat rute `/certificates/view?file=...` memakai `basename()` + regex + `readfile()`, dan tangani error global dengan `display_errors=0` serta `error_log()`.

---

## Bagian C: Rubrik Penilaian

| Kriteria | Bobot | Indikator Lulus |
| :--- | :---: | :--- |
| **Audit Keamanan (Bagian A)** | 30% | Menemukan minimal 8 dari 11 celah dan menulis perbaikan yang tepat tanpa celah baru. |
| **Fungsionalitas & PostgreSQL PDO** | 25% | Query PostgreSQL berjalan, memakai `ERRMODE_EXCEPTION` & `EMULATE_PREPARES => false`. |
| **Keamanan Praktis (Auth, IDOR, CSRF, Upload)** | 30% | Tidak ada SQLi, XSS, IDOR, CSRF, atau penyimpanan upload di folder `public/`. |
| **Struktur Kode (PHP 8.6, Strict, PSR-12, MVC)** | 15% | Menggunakan `declare(strict_types=1);`, pemisahan MVC jelas, dan `exit;` setelah redirect. |

**Standar Lulus:** Total skor minimal **75 / 100**, dan **nol** celah keamanan kritis (SQLi, password polos/MD5, eksekusi upload di `public/`).

---

## Kunci Jawaban & Solusi Pembanding

<details>
<summary>Klik untuk membuka Kunci Audit Keamanan & Solusi Pembanding Tantangan 1–3</summary>

### Kunci Audit Keamanan (Bagian A)

**Celah yang ditemukan pada Skrip 1 & Skrip 2:**
1. **`display_errors = 1` & `die("... $sql")`:** Membocorkan query SQL, struktur tabel, dan error internal ke layar pengguna.
2. **Hashing memakai `md5()`:** Sangat rentan *brute-force* dan *rainbow table*; harus pakai `password_hash()` dan `password_verify()`.
3. **SQL Injection:** Menggabungkan `$email`, `$pw`, dan `$id` langsung ke string SQL; wajib pakai prepared statement.
4. **Lupa `session_regenerate_id(true)`:** Rentan *Session Fixation* saat login berhasil.
5. **Menyimpan `role` di cookie biasa (`setcookie('role', ...)`):** User bisa memalsukan cookie menjadi `admin` lewat DevTools; role harus disimpan di `$_SESSION` dan cookie sesi harus `httponly` + `samesite`.
6. **Lupa `exit;` setelah `header('Location: ...')`:** Pada login dan penjaga halaman di skrip 2, kode di bawahnya tetap dieksekusi!
7. **IDOR pada `profile_id`:** Siapa pun bisa melihat profil orang lain hanya dengan mengganti `?profile_id=`.
8. **XSS pada `echo $row['bio']`:** Tidak dibungkus `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
9. **Upload percaya `$_FILES['dokumen']['type']`:** MIME client mudah dipalsukan; wajib pakai `finfo_file()`.
10. **Upload pakai nama asli di `public/uploads/`:** Rawan eksekusi file `.php` berkedok gambar dan *path traversal*; wajib nama acak `random_bytes()` di luar `public/`.
11. **Hapus data pakai `GET` (`?hapus_catatan=...`) + tanpa CSRF + tanpa cek kepemilikan (IDOR):** Aksi destruktif wajib `POST` + CSRF token + `WHERE id = :id AND user_id = :uid`.

**Contoh Perbaikan Ringkas Skrip 1 (Login & Profil Aman):**
```php
<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
session_start();

$pdo = new PDO('pgsql:host=127.0.0.1;dbname=app_db', 'postgres', 'rahasia123', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT id, password_hash, role FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user === false || !password_verify($password, $user['password_hash'])) {
        exit('Email atau password salah.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
    header('Location: /dashboard.php');
    exit;
}

if (isset($_SESSION['user_id']) && isset($_GET['profile_id'])) {
    $id = (int) $_GET['profile_id'];
    if ($id !== (int) $_SESSION['user_id'] && ($_SESSION['user_role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('403 Forbidden');
    }
    $stmt = $pdo->prepare('SELECT bio FROM profiles WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    if ($row !== false) {
        echo '<h1>Profil ' . htmlspecialchars($row['bio'], ENT_QUOTES, 'UTF-8') . '</h1>';
    }
}
```

---

### Solusi Pembanding Tantangan 1 (`kupon.php`)
```php
<?php

declare(strict_types=1);

$pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=belajar_web', 'postgres', 'postgres', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$isJson = ($_GET['format'] ?? '') === 'json' || $_SERVER['REQUEST_METHOD'] === 'POST';
$code = (string) ($_GET['code'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input') ?: '{}', true);
    $code = is_array($body) ? (string) ($body['code'] ?? '') : '';
}

$code = strtoupper(trim($code));
$stmt = $pdo->prepare('SELECT code, discount_percent, is_active FROM coupons WHERE code = :code');
$stmt->execute(['code' => $code]);
$coupon = $stmt->fetch();

if ($coupon === false) {
    http_response_code(404);
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Kupon tidak ditemukan'], JSON_THROW_ON_ERROR);
        exit;
    }
    exit('<h1>404 - Kupon tidak ditemukan</h1>');
}

if (!$coupon['is_active']) {
    http_response_code(410);
    if ($isJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Kupon sudah tidak aktif'], JSON_THROW_ON_ERROR);
        exit;
    }
    exit('<h1>410 - Kupon sudah tidak aktif</h1>');
}

http_response_code(200);
if ($isJson) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($coupon, JSON_THROW_ON_ERROR);
    exit;
}

echo '<h1>Kupon ' . htmlspecialchars($coupon['code'], ENT_QUOTES, 'UTF-8') . ': Diskon ' . (int) $coupon['discount_percent'] . '%</h1>';
```

### Solusi Pembanding Tantangan 2 (Inti Anti-IDOR + CSRF di `tickets.php`)
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'PATCH') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('CSRF tidak valid');
    }
    $ticketId = (int) ($_POST['id'] ?? 0);
    if ($_SESSION['user_role'] === 'admin') {
        $stmt = $pdo->prepare("UPDATE tickets SET status = 'closed' WHERE id = :id");
        $stmt->execute(['id' => $ticketId]);
    } else {
        $stmt = $pdo->prepare("UPDATE tickets SET status = 'closed' WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $ticketId, 'uid' => $_SESSION['user_id']]);
    }
    $_SESSION['_flash']['ok'] = 'Status tiket diperbarui.';
    header('Location: /tickets.php');
    exit;
}
```

### Solusi Pembanding Tantangan 3 (Inti Upload & Serve Sertifikat Aman)
- Gunakan struktur `public/index.php`, `core/Router.php`, `app/Controllers/CertificateController.php`, `app/Models/CertificateModel.php`.
- Validasi upload: `(new finfo(FILEINFO_MIME_TYPE))->file($tmp)` harus `application/pdf` atau `image/png`, ukuran `<= 3 * 1024 * 1024`, simpan ke `dirname(__DIR__, 2) . '/storage/certificates/' . bin2hex(random_bytes(16)) . '.' . $ext`.
- Sajikan di `view()`: `basename()` + regex `/^[a-f0-9]{32}\.(pdf|png)$/`, `header('X-Content-Type-Options: nosniff')`, `readfile($path)`.

</details>

---

## Penutup Fase 5: PHP Web Development

### Rangkuman Fase 5
Selamat! Kamu baru saja menyelesaikan fondasi terpenting pengembangan web backend dengan PHP native dan PostgreSQL:
- Mengendalikan HTTP Request/Response (`header()`, `http_response_code()`, `php://input`, JSON, Redirect + `exit`).
- Memilih HTTP Method yang tepat (`GET` vs `POST`), pola PRG, dan *method spoofing*.
- Menjaga state dengan Cookie (`httponly`, `secure`, `samesite`) dan Session (`session_regenerate_id`, flash message).
- Mengamankan akun dengan `password_hash()`, `password_verify()`, `password_needs_rehash()`, serta alur Register/Login/Logout yang tahan *Account Enumeration* dan *Session Fixation*.
- Membedakan Authentication vs Authorization, menutup celah **IDOR** dan **CSRF**.
- Menangani **Upload File** di luar folder `public/` dengan `finfo_file()` dan nama acak, mengelola error produksi (`display_errors=0`, `log_errors=1`), serta menyusun aplikasi ke dalam arsitektur **MVC**.

### Daftar Periksa "Standar Lulus" Fase 5
- [ ] Saya selalu menulis `exit;` setelah `header('Location: ...')`.
- [ ] Saya paham beda Cookie (browser) dan Session (server) beserta `httponly` & `samesite`.
- [ ] Saya selalu memakai `password_hash()` + `password_verify()` dan pesan login seragam.
- [ ] Saya bisa menjelaskan dan mencegah **SQL Injection**, **XSS**, **CSRF**, **IDOR**, dan **Session Fixation**.
- [ ] Saya tidak pernah menaruh file upload pengguna di dalam `public/` dan tidak percaya MIME dari client.
- [ ] Saya bisa membangun aplikasi MVC sederhana dari `public/index.php` sampai view HTML yang ter-escape.

### Kesalahan yang Paling Sering Terjadi di Fase 5
1. Menulis output/spasi sebelum `header()` atau `session_start()`.
2. Mengira data JSON dari `fetch()` masuk ke `$_POST`, padahal harus dibaca lewat `php://input`.
3. Hanya menyembunyikan tombol di HTML tanpa memasang guard `requireRole()` atau cek kepemilikan di server (IDOR).
4. Membiarkan `display_errors = 1` di produksi sehingga detail PostgreSQL bocor ke pengguna.

### Apa yang Akan Dipelajari di Fase 6: Laravel Fundamentals?
Di **Fase 6**, kita tidak lagi menulis Router, CSRF helper, Session manager, atau PDO boilerplate dari nol—semuanya sudah disediakan dengan rapi dan teruji oleh **Laravel**! Kamu akan belajar instalasi Laravel dengan PostgreSQL, struktur folder Laravel, Routing, Controller, Middleware, Blade Template, Request/Validation, hingga Eloquent ORM & Migration. Karena kamu sudah membangun MVC dan keamanan dasarnya sendiri di Fase 5, cara kerja Laravel di balik layar akan terasa sangat masuk akal.

> Ketik **"lanjut"** jika kamu siap melangkah ke **Fase 6: Laravel Fundamentals (Materi 60: Instalasi Laravel)**!
