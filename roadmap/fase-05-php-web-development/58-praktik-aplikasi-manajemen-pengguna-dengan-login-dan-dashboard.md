# 58. PRAKTIK: Aplikasi Manajemen Pengguna dengan Login dan Dashboard

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Proyek

Di proyek praktik puncak Fase 5 ini, kamu akan membangun **Aplikasi Manajemen Pengguna** dengan arsitektur **MVC** buatan sendiri di atas **PostgreSQL + PDO**. Aplikasi ini menggabungkan seluruh materi yang sudah kamu pelajari: routing front controller, session & cookie aman, password hashing, autentikasi, otorisasi berbasis role, pencegahan IDOR & CSRF, upload foto profil di luar folder `public/`, serta error handling yang rapi.

### Daftar Fitur Wajib
1. **Register & Login**: Validasi input, email unik, pesan error login seragam (`"Email atau password salah."`), `session_regenerate_id(true)`.
2. **Logout**: Hanya lewat `POST` + verifikasi CSRF, bersihkan session & cookie.
3. **Dashboard Pengguna**: Menampilkan profil sendiri, foto profil, dan form ganti password + upload foto profil (JPG/PNG/WebP maks 2MB).
4. **CRUD Pengguna (Khusus Admin)**:
   - Melihat daftar seluruh pengguna (`admin` & `member`).
   - Menambah pengguna baru, mengubah role/nama, dan menghapus pengguna lain (admin tidak boleh menghapus dirinya sendiri).
5. **Keamanan & UX**: Flash message sekali tampil, CSRF token di semua form `POST`, escaping `htmlspecialchars()`, log error ke file (`display_errors = 0` di mode produksi).

---

## 2. Rancangan Database (ERD & Skema PostgreSQL)

### ERD Teks
```text
+--------------------------------------------------+
|                      users                       |
+--------------------------------------------------+
| PK | id            | INTEGER (IDENTITY)          |
| UQ | email         | VARCHAR(150) NOT NULL       |
|    | name          | VARCHAR(100) NOT NULL       |
|    | password_hash | VARCHAR(255) NOT NULL       |
|    | role          | VARCHAR(20) DEFAULT 'member'|
|    | avatar_file   | VARCHAR(100) NULL           |
|    | created_at    | TIMESTAMP DEFAULT NOW()     |
+--------------------------------------------------+
```

### Skema SQL PostgreSQL
Jalankan di `psql` atau pgAdmin/DBeaver:
```sql
CREATE TABLE users (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'member' CHECK (role IN ('admin', 'member')),
    avatar_file VARCHAR(100),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

---

## 3. Rancangan Struktur Folder & Alur Request

```text
fase5/58-praktik-user-mgmt/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   └── AdminUserController.php
│   └── Models/
│       └── UserModel.php
├── core/
│   ├── Database.php
│   ├── Router.php
│   ├── Security.php
│   └── View.php
├── storage/
│   ├── logs/
│   └── avatars/          <-- Di luar public/, tidak bisa diakses langsung!
├── views/
│   ├── layout.php
│   ├── auth/
│   │   ├── login.php
│   │   └── register.php
│   ├── dashboard/
│   │   └── index.php
│   └── admin/
│       └── users.php
└── public/
    └── index.php         <-- Front controller
```

### Rancangan Alur
1. Semua request masuk lewat `public/index.php` (konfigurasi session cookie aman + error handler + autoloader + Router).
2. Rute publik (`/login`, `/register`) hanya untuk tamu; rute `/dashboard`, `/profile/password`, `/profile/avatar`, `/avatar` dilindungi `Security::requireAuth()`.
3. Rute `/admin/users*` dilindungi `Security::requireRole('admin')`.
4. Setiap request `POST` memanggil `Security::verifyCsrf()` sebelum memproses data.

---

## 4. Milestone Pengerjaan

Kerjakan bertahap agar tidak kewalahan:
- **Milestone 1 (Fondasi & Core):** Siapkan tabel PostgreSQL, `Database.php`, `Security.php` (CSRF, guard, flash, escaping), `Router.php`, dan `View.php`.
- **Milestone 2 (Autentikasi):** Bangun `UserModel.php` dan `AuthController.php` (register, login dengan pesan seragam + `session_regenerate_id(true)`, logout via POST).
- **Milestone 3 (Dashboard & Upload):** Bangun `DashboardController.php` untuk ganti password, upload foto profil (`finfo_file` + `random_bytes` + simpan di `storage/avatars/` + hapus foto lama), serta endpoint `/avatar` dengan `readfile()`.
- **Milestone 4 (CRUD Admin):** Bangun `AdminUserController.php` khusus role `admin` untuk daftar, tambah, ubah role, dan hapus user (cegah hapus diri sendiri).
- **Milestone 5 (Audit Mandiri):** Uji seluruh skenario menggunakan Daftar Periksa Keamanan di Bagian 6.

---

## 5. Kerangka Kode (Lengkapi Bagian `TODO`)

> Kerjakan bagian `TODO` terlebih dahulu sebelum melihat Kunci Jawaban di bagian paling bawah!

### 5.1 `core/Security.php`
```php
<?php

declare(strict_types=1);

namespace Core;

final class Security
{
    public static function e(string $val): string
    {
        return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        // TODO 1: Jika $_SESSION['csrf_token'] kosong, isi dengan bin2hex(random_bytes(32))
        return '';
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(): void
    {
        // TODO 2: Bandingkan $_POST['csrf_token'] dengan $_SESSION['csrf_token'] memakai hash_equals().
        // Jika tidak cocok, kirim http_response_code(403) dan exit().
    }

    public static function requireAuth(): void
    {
        // TODO 3: Jika $_SESSION['user_id'] belum ada, redirect ke /login dan exit.
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        // TODO 4: Jika ($_SESSION['user_role'] ?? '') !== $role, kirim 403 Forbidden dan exit.
    }

    public static function setFlash(string $key, string $message): void
    {
        $_SESSION['_flash'][$key] = $message;
    }

    public static function getFlash(string $key): ?string
    {
        $msg = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $msg;
    }
}
```

### 5.2 `app/Models/UserModel.php`
```php
<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use PDO;

final class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function findByEmail(string $email): ?array
    {
        // TODO 5: Prepared statement SELECT id, name, email, password_hash, role, avatar_file FROM users WHERE email = :email
        return null;
    }

    public function findById(int $id): ?array
    {
        // TODO 6: Prepared statement SELECT id, name, email, password_hash, role, avatar_file, created_at FROM users WHERE id = :id
        return null;
    }

    public function create(string $name, string $email, string $passwordHash, string $role = 'member'): int
    {
        // TODO 7: INSERT INTO users (...) VALUES (...) RETURNING id
        return 0;
    }

    public function all(): array
    {
        return $this->db
            ->query('SELECT id, name, email, role, avatar_file, created_at FROM users ORDER BY id ASC')
            ->fetchAll();
    }

    public function updatePassword(int $id, string $newHash): void
    {
        // TODO 8: UPDATE users SET password_hash = :hash WHERE id = :id
    }

    public function updateAvatar(int $id, string $filename): void
    {
        // TODO 9: UPDATE users SET avatar_file = :file WHERE id = :id
    }

    public function updateRole(int $id, string $role): void
    {
        // TODO 10: UPDATE users SET role = :role WHERE id = :id
    }

    public function deleteById(int $id): void
    {
        // TODO 11: DELETE FROM users WHERE id = :id
    }
}
```

### 5.3 `app/Controllers/AuthController.php`
```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use Core\Security;
use Core\View;

final class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function showLogin(): void
    {
        View::render('auth/login', ['title' => 'Login']);
    }

    public function login(): void
    {
        Security::verifyCsrf();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        // TODO 12:
        // 1. Cari user dengan $this->users->findByEmail($email)
        // 2. Jika null atau !password_verify($password, $user['password_hash']):
        //    setFlash('error', 'Email atau password salah.') -> redirect /login
        // 3. Jika cocok:
        //    session_regenerate_id(true);
        //    Simpan user_id dan user_role ke $_SESSION, rotasi csrf_token, redirect /dashboard
    }

    public function showRegister(): void
    {
        View::render('auth/register', ['title' => 'Register']);
    }

    public function register(): void
    {
        Security::verifyCsrf();
        // TODO 13: Validasi nama, email, password (>= 8 karakter) + konfirmasi, cek duplikat email,
        // hash password dengan PASSWORD_DEFAULT, simpan ke DB, flash sukses, redirect /login.
    }

    public function logout(): void
    {
        Security::verifyCsrf();
        // TODO 14: Kosongkan $_SESSION, hapus cookie sesi, panggil session_destroy(), redirect /login.
    }
}
```

### 5.4 `app/Controllers/DashboardController.php` & `AdminUserController.php`
- Di `DashboardController`:
  - `index()`: ambil data user berdasar `$_SESSION['user_id']`, tampilkan `dashboard/index`.
  - `changePassword()`: `Security::requireAuth()`, `Security::verifyCsrf()`, cek `password_verify` password lama, validasi password baru, update DB, `session_regenerate_id(true)`.
  - `uploadAvatar()`: `Security::requireAuth()`, `Security::verifyCsrf()`, cek `UPLOAD_ERR_OK`, ukuran <= 2MB, validasi `finfo_file()` (`image/jpeg`, `image/png`, `image/webp`), simpan dengan `bin2hex(random_bytes(16))` ke `storage/avatars/`, hapus foto lama (`unlink`), update DB.
  - `serveAvatar()`: `Security::requireAuth()`, ambil `basename($_GET['file'])`, validasi regex, sajikan lewat `readfile()` + header `Content-Type` & `X-Content-Type-Options: nosniff`.
- Di `AdminUserController`:
  - Semua method memanggil `Security::requireRole('admin')`.
  - Semua aksi `POST` memanggil `Security::verifyCsrf()`.
  - `delete()` wajib menolak jika `$targetId === (int) $_SESSION['user_id']` (admin tidak boleh menghapus akunnya sendiri).

---

## 6. Daftar Periksa Keamanan (Security Checklist)

Sebelum menyatakan proyekmu selesai, centang seluruh poin berikut:
- [ ] **SQL Injection:** Semua query memakai PDO `prepare()` + `execute()` dengan `ATTR_EMULATE_PREPARES => false`.
- [ ] **XSS:** Seluruh output teks dari user/DB di file `views/*.php` dibungkus `Security::e(...)` (`htmlspecialchars`).
- [ ] **CSRF:** Setiap `<form method="POST">` menyertakan `Security::csrfField()` dan controller memanggil `Security::verifyCsrf()`.
- [ ] **Session & Cookie:** `httponly: true`, `samesite: 'Lax'`, `session_regenerate_id(true)` dipanggil saat login & ganti password.
- [ ] **Password:** Menggunakan `password_hash()` dan `password_verify()`, pesan error login seragam, hash tidak pernah dikirim ke view.
- [ ] **Authorization / IDOR:** Rute admin memanggil `Security::requireRole('admin')`, bukan hanya menyembunyikan tombol di HTML.
- [ ] **Upload File:** Memeriksa `finfo_file()`, batas ukuran, nama acak `random_bytes()`, disimpan di luar `public/`, disajikan dengan `readfile()` + `basename()`.
- [ ] **Error Handling:** `display_errors = 0` di mode produksi, `PDOException` dicatat ke `storage/logs/app.log`.

---

## 7. Kunci Jawaban Lengkap (Terpisah)

<details>
<summary>Klik untuk membuka Kunci Jawaban Lengkap seluruh file (jalankan setelah mencoba sendiri)</summary>

### `core/Database.php`
```php
<?php

declare(strict_types=1);

namespace Core;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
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
        return self::$pdo;
    }
}
```

### `core/Router.php`
```php
<?php

declare(strict_types=1);

namespace Core;

final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $uriPath): void
    {
        $method = strtoupper($method);
        if (!isset($this->routes[$method][$uriPath])) {
            http_response_code(404);
            echo '<h1>404 - Halaman tidak ditemukan</h1>';
            return;
        }
        [$class, $action] = $this->routes[$method][$uriPath];
        (new $class())->$action();
    }
}
```

### `core/View.php`
```php
<?php

declare(strict_types=1);

namespace Core;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $path = dirname(__DIR__) . '/views/' . $template . '.php';
        if (!is_file($path)) {
            throw new \RuntimeException("View tidak ditemukan: {$template}");
        }
        ob_start();
        require $path;
        $content = ob_get_clean();
        require dirname(__DIR__) . '/views/layout.php';
    }
}
```

### `core/Security.php`
```php
<?php

declare(strict_types=1);

namespace Core;

final class Security
{
    public static function e(string $val): string
    {
        return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . self::e(self::csrfToken()) . '">';
    }

    public static function verifyCsrf(): void
    {
        $submitted = (string) ($_POST['csrf_token'] ?? '');
        $stored = (string) ($_SESSION['csrf_token'] ?? '');
        if ($stored === '' || !hash_equals($stored, $submitted)) {
            http_response_code(403);
            exit('403 Forbidden: Token CSRF tidak valid.');
        }
    }

    public static function requireAuth(): void
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: /login');
            exit;
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['user_role'] ?? '') !== $role) {
            http_response_code(403);
            exit('403 Forbidden: Akses khusus ' . self::e($role) . '.');
        }
    }

    public static function setFlash(string $key, string $message): void
    {
        $_SESSION['_flash'][$key] = $message;
    }

    public static function getFlash(string $key): ?string
    {
        $msg = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $msg;
    }
}
```

### `app/Models/UserModel.php`
```php
<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use PDO;

final class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, password_hash, role, avatar_file FROM users WHERE email = :email'
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, password_hash, role, avatar_file, created_at FROM users WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(string $name, string $email, string $passwordHash, string $role = 'member'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role) RETURNING id'
        );
        $stmt->execute(['name' => $name, 'email' => $email, 'hash' => $passwordHash, 'role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    public function all(): array
    {
        return $this->db
            ->query('SELECT id, name, email, role, avatar_file, created_at FROM users ORDER BY id ASC')
            ->fetchAll();
    }

    public function updatePassword(int $id, string $newHash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $newHash, 'id' => $id]);
    }

    public function updateAvatar(int $id, string $filename): void
    {
        $stmt = $this->db->prepare('UPDATE users SET avatar_file = :file WHERE id = :id');
        $stmt->execute(['file' => $filename, 'id' => $id]);
    }

    public function updateRole(int $id, string $role): void
    {
        $stmt = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute(['role' => $role, 'id' => $id]);
    }

    public function deleteById(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
```

### `app/Controllers/AuthController.php`
```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use Core\Security;
use Core\View;

final class AuthController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function showLogin(): void
    {
        if (isset($_SESSION['user_id'])) {
            header('Location: /dashboard');
            exit;
        }
        View::render('auth/login', ['title' => 'Login']);
    }

    public function login(): void
    {
        Security::verifyCsrf();
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            Security::setFlash('error', 'Email atau password salah.');
            header('Location: /login');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        header('Location: /dashboard');
        exit;
    }

    public function showRegister(): void
    {
        if (isset($_SESSION['user_id'])) {
            header('Location: /dashboard');
            exit;
        }
        View::render('auth/register', ['title' => 'Register']);
    }

    public function register(): void
    {
        Security::verifyCsrf();
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        $conf = (string) ($_POST['password_confirmation'] ?? '');

        if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($pw) < 8 || $pw !== $conf) {
            Security::setFlash('error', 'Periksa kembali nama, email, dan password (min 8 karakter).');
            header('Location: /register');
            exit;
        }

        if ($this->users->findByEmail($email) !== null) {
            Security::setFlash('error', 'Email sudah terdaftar.');
            header('Location: /register');
            exit;
        }

        $this->users->create($name, $email, password_hash($pw, PASSWORD_DEFAULT), 'member');
        Security::setFlash('sukses', 'Registrasi berhasil, silakan login.');
        header('Location: /login');
        exit;
    }

    public function logout(): void
    {
        Security::verifyCsrf();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        header('Location: /login');
        exit;
    }
}
```

### `app/Controllers/DashboardController.php`
```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use Core\Security;
use Core\View;
use finfo;

final class DashboardController
{
    private UserModel $users;
    private string $avatarDir;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->avatarDir = dirname(__DIR__, 2) . '/storage/avatars';
        if (!is_dir($this->avatarDir)) {
            mkdir($this->avatarDir, 0755, true);
        }
    }

    public function index(): void
    {
        Security::requireAuth();
        $user = $this->users->findById((int) $_SESSION['user_id']);
        if ($user === null) {
            header('Location: /login');
            exit;
        }
        unset($user['password_hash']);
        View::render('dashboard/index', ['title' => 'Dashboard', 'user' => $user]);
    }

    public function changePassword(): void
    {
        Security::requireAuth();
        Security::verifyCsrf();

        $old = (string) ($_POST['old_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $conf = (string) ($_POST['confirm_password'] ?? '');

        $user = $this->users->findById((int) $_SESSION['user_id']);
        if ($user === null || !password_verify($old, $user['password_hash'])) {
            Security::setFlash('error', 'Password lama salah.');
            header('Location: /dashboard');
            exit;
        }
        if (mb_strlen($new) < 8 || $new !== $conf) {
            Security::setFlash('error', 'Password baru minimal 8 karakter dan harus cocok.');
            header('Location: /dashboard');
            exit;
        }

        $this->users->updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        session_regenerate_id(true);
        Security::setFlash('sukses', 'Password berhasil diganti.');
        header('Location: /dashboard');
        exit;
    }

    public function uploadAvatar(): void
    {
        Security::requireAuth();
        Security::verifyCsrf();

        $file = $_FILES['avatar'] ?? null;
        if ($file === null || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 2 * 1024 * 1024) {
            Security::setFlash('error', 'Upload gagal atau ukuran lebih dari 2MB.');
            header('Location: /dashboard');
            exit;
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if ($mime === false || !isset($allowed[$mime])) {
            Security::setFlash('error', 'Format foto harus JPG, PNG, atau WebP.');
            header('Location: /dashboard');
            exit;
        }

        $newName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $this->avatarDir . '/' . $newName)) {
            Security::setFlash('error', 'Gagal menyimpan foto.');
            header('Location: /dashboard');
            exit;
        }

        $user = $this->users->findById((int) $_SESSION['user_id']);
        if ($user !== null && !empty($user['avatar_file'])) {
            $oldPath = $this->avatarDir . '/' . basename($user['avatar_file']);
            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }

        $this->users->updateAvatar((int) $_SESSION['user_id'], $newName);
        Security::setFlash('sukses', 'Foto profil diperbarui.');
        header('Location: /dashboard');
        exit;
    }

    public function serveAvatar(): void
    {
        Security::requireAuth();
        $name = basename((string) ($_GET['file'] ?? ''));
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
            http_response_code(400);
            exit('Invalid filename');
        }
        $path = $this->avatarDir . '/' . $name;
        if (!is_file($path)) {
            http_response_code(404);
            exit('Not found');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }
}
```

### `app/Controllers/AdminUserController.php`
```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\UserModel;
use Core\Security;
use Core\View;

final class AdminUserController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function index(): void
    {
        Security::requireRole('admin');
        View::render('admin/users', [
            'title' => 'Kelola Pengguna',
            'list'  => $this->users->all(),
        ]);
    }

    public function store(): void
    {
        Security::requireRole('admin');
        Security::verifyCsrf();

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $pw = (string) ($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? 'member') === 'admin' ? 'admin' : 'member';

        if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($pw) < 8) {
            Security::setFlash('error', 'Data pengguna baru tidak valid.');
            header('Location: /admin/users');
            exit;
        }
        if ($this->users->findByEmail($email) !== null) {
            Security::setFlash('error', 'Email sudah dipakai.');
            header('Location: /admin/users');
            exit;
        }

        $this->users->create($name, $email, password_hash($pw, PASSWORD_DEFAULT), $role);
        Security::setFlash('sukses', 'Pengguna ditambahkan.');
        header('Location: /admin/users');
        exit;
    }

    public function updateRole(): void
    {
        Security::requireRole('admin');
        Security::verifyCsrf();

        $id = (int) ($_POST['id'] ?? 0);
        $role = ($_POST['role'] ?? 'member') === 'admin' ? 'admin' : 'member';
        if ($id > 0 && $id !== (int) $_SESSION['user_id']) {
            $this->users->updateRole($id, $role);
            Security::setFlash('sukses', 'Role diperbarui.');
        }
        header('Location: /admin/users');
        exit;
    }

    public function destroy(): void
    {
        Security::requireRole('admin');
        Security::verifyCsrf();

        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $_SESSION['user_id']) {
            Security::setFlash('error', 'Tidak bisa menghapus akun Anda sendiri.');
            header('Location: /admin/users');
            exit;
        }
        $this->users->deleteById($id);
        Security::setFlash('sukses', 'Pengguna dihapus.');
        header('Location: /admin/users');
        exit;
    }
}
```

### `public/index.php`
```php
<?php

declare(strict_types=1);

$logDir = dirname(__DIR__) . '/storage/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/app.log');

set_exception_handler(function (Throwable $e): void {
    error_log('[UNCAUGHT] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<h1>500 - Terjadi kesalahan sistem</h1>';
});

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

spl_autoload_register(function (string $class): void {
    $map = ['App\\' => dirname(__DIR__) . '/app/', 'Core\\' => dirname(__DIR__) . '/core/'];
    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
    }
});

use App\Controllers\AdminUserController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use Core\Router;

$router = new Router();
$router->get('/', [AuthController::class, 'showLogin']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);

$router->get('/dashboard', [DashboardController::class, 'index']);
$router->post('/profile/password', [DashboardController::class, 'changePassword']);
$router->post('/profile/avatar', [DashboardController::class, 'uploadAvatar']);
$router->get('/avatar', [DashboardController::class, 'serveAvatar']);

$router->get('/admin/users', [AdminUserController::class, 'index']);
$router->post('/admin/users', [AdminUserController::class, 'store']);
$router->post('/admin/users/role', [AdminUserController::class, 'updateRole']);
$router->post('/admin/users/delete', [AdminUserController::class, 'destroy']);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
```

*(Untuk view `layout.php`, `auth/login.php`, `auth/register.php`, `dashboard/index.php`, dan `admin/users.php`, gunakan `Security::e(...)` untuk setiap output dan `Security::csrfField()` di setiap form `POST`.)*

</details>

---

**Materi berikutnya:** [59. Ujian Fase 5](59-ujian-fase-5-termasuk-audit-keamanan-temukan-dan-perbaiki-celah-di-kode-contoh.md) — saatnya menguji pemahamanmu lewat soal konsep, **audit keamanan kode**, dan **3 tantangan kode** tanpa kerangka!
