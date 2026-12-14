# 54. Authentication dan Authorization

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Bisa login saja belum cukup. Bayangkan sebuah toko punya dua peran: **kasir** dan **admin**. Kasir sudah berhasil login (terautentikasi), tetapi tentu kasir tidak boleh menghapus akun admin atau mengintip rincian transaksi pribadi milik kasir lain hanya dengan mengganti angka `?id=2` di URL!

Di materi ini kita membedakan **Authentication** (siapa kamu?) dan **Authorization** (apa yang boleh kamu lakukan?). Kamu juga akan mempraktikkan dua celah keamanan web paling populer—**IDOR** dan **CSRF**—lalu menutupnya dengan pemeriksaan kepemilikan data, *guard* peran, serta token CSRF buatan sendiri.

---

## 2. Analogi Dunia Nyata

Bayangkan **gedung perkantoran dengan kartu akses**.

- **Authentication** adalah proses **satpam di lobi mengecek KTP-mu** dan memberimu kartu tamu bertuliskan namamu. Satpam sekarang yakin siapa kamu.
- **Authorization** adalah **izin pintu di dalam gedung**: kartu staf kasir hanya bisa membuka pintu ruang kasir, sedangkan ruang brankas keuangan hanya terbuka untuk kartu manajer/admin.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Cek KTP di lobi ("Kamu siapa?") | **Authentication** (Login + `$_SESSION['user_id']`) |
| Cek kartu akses di pintu tertentu ("Kamu boleh masuk sini?") | **Authorization** (Cek `role` dan kepemilikan data) |
| Kartu akses berhasil membuka pintu kamar orang lain karena kuncinya cuma cek nomor kamar | **IDOR** (*Insecure Direct Object Reference*) |
| Penipu menitipkan surat perintah transfer bertanda tangan palsu saat kamu sedang lengah | **CSRF** (*Cross-Site Request Forgery*) |
| Stempel rahasia di setiap formulir resmi dari meja resepsionis | **CSRF Token** |
| Membatasi salah ketik PIN maksimal 5 kali sebelum pintu dikunci sementara | **Rate Limiting / Pembatasan Percobaan Login** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Konsep REST / Frontend | Di PHP Native (Fase 5) | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| Menyembunyikan tombol "Hapus" di UI React untuk non-admin | Menyembunyikan tombol di HTML **DAN** wajib mengecek `role` di PHP | **MENJEBAK**: Menyembunyikan tombol di frontend/HTML **bukan keamanan**! Penyerang tetap bisa menembak endpoint PHP secara langsung. |
| Middleware auth di backend | Fungsi guard `requireAuth()`, `requireRole('admin')` | **SAMA** secara fungsi, hanya ditulis sebagai fungsi pembantu di awal skrip PHP. |
| Token CSRF otomatis di framework | Membuat token acak `random_bytes(32)` di `$_SESSION` & `hash_equals()` | **BERBEDA**: Di PHP native kita membuat dan memverifikasi CSRF token secara manual. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Guard Autentikasi dan Role

Buat fungsi penjaga (*guard*) agar setiap halaman terproteksi tidak perlu mengulang `if (!isset(...))` berulang kali:

```php
<?php

declare(strict_types=1);

function requireAuth(): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

function requireRole(string ...$allowedRoles): void
{
    requireAuth();
    $userRole = $_SESSION['user_role'] ?? '';
    if (!in_array($userRole, $allowedRoles, true)) {
        http_response_code(403);
        exit('403 Forbidden: Kamu tidak memiliki izin mengakses halaman ini.');
    }
}
```

Penjelasan:
- `requireAuth()` memastikan user sudah login; jika belum, lempar ke `/login.php` dan `exit`.
- `requireRole('admin')` memanggil `requireAuth()` dulu, lalu mengecek apakah peran user ada di daftar yang diizinkan. Jika tidak, kirim status `403 Forbidden` (bukan `404` atau redirect diam-diam, agar jelas akses ditolak).

### 4.2 Memahami dan Mencegah IDOR (*Insecure Direct Object Reference*)

IDOR terjadi ketika aplikasi mengambil data berdasarkan ID dari URL/form (misalnya `detail-shift.php?id=12`) **tanpa mengecek apakah data tersebut benar-benar milik user yang sedang login**.

- **Contoh Rentan (IDOR):**
  ```php
  // SALAH: Siapa pun yang login bisa melihat shift milik orang lain dengan ganti ?id=
  $stmt = $pdo->prepare('SELECT * FROM cashier_shifts WHERE id = :id');
  $stmt->execute(['id' => $shiftId]);
  ```
- **Perbaikan (Pemeriksaan Kepemilikan):**
  ```php
  // BENAR: Batasi query dengan user_id dari SESSION (kecuali jika role adalah admin)
  if ($_SESSION['user_role'] === 'admin') {
      $stmt = $pdo->prepare('SELECT * FROM cashier_shifts WHERE id = :id');
      $stmt->execute(['id' => $shiftId]);
  } else {
      $stmt = $pdo->prepare('SELECT * FROM cashier_shifts WHERE id = :id AND user_id = :uid');
      $stmt->execute(['id' => $shiftId, 'uid' => $_SESSION['user_id']]);
  }
  ```

### 4.3 Token CSRF Buatan Sendiri

**Serangan CSRF:** Kamu sedang login di `localhost:8000`. Lalu kamu membuka tab lain berisi situs jahat yang diam-diam punya `<form action="http://localhost:8000/hapus-shift.php" method="POST">` yang otomatis ter-submit lewat JavaScript. Browsermu otomatis melampirkan cookie `PHPSESSID`, sehingga server mengira kamu sendiri yang mengirimnya!

**Pertahanan dengan Token CSRF:**
1. Buat token acak per sesi menggunakan `bin2hex(random_bytes(32))` dan simpan di `$_SESSION['csrf_token']`.
2. Sisipkan token tersebut sebagai `<input type="hidden" name="csrf_token" value="...">` di setiap form `POST`.
3. Saat menerima `POST`, bandingkan token kiriman form dengan `$_SESSION['csrf_token']` memakai `hash_equals()` (aman dari timing attack). Situs jahat tidak bisa menebak token ini!

```php
<?php

declare(strict_types=1);

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfOrFail(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');

    if ($stored === '' || !hash_equals($stored, $submitted)) {
        http_response_code(403);
        exit('403 Forbidden: Token CSRF tidak valid atau sesi kedaluwarsa.');
    }
}
```

### 4.4 Pembatasan Percobaan Login & Session Fixation (Konsep)

- **Session Fixation:** Terjadi bila penyerang berhasil menanamkan ID sesi miliknya ke browser korban sebelum korban login. Pertahanannya sudah kita terapkan: selalu panggil `session_regenerate_id(true)` tepat saat login berhasil.
- **Pembatasan Percobaan Login (*Rate Limiting*):** Untuk mencegah *brute-force* menebak password ribuan kali per menit, simpan jumlah percobaan gagal (`failed_attempts`) dan waktu kunci (`locked_until`) per email/IP di PostgreSQL atau session/cache. Jika gagal 5 kali berturut-turut, tolak login sementara selama 5–15 menit.

---

## 5. Studi Kasus Utama: Dashboard Kasir dan Admin

Sebuah minimarket memiliki dua jenis pengguna di PostgreSQL: `admin` dan `kasir`.
- **Kasir** hanya boleh melihat dan menghapus catatan shift miliknya sendiri.
- **Admin** boleh melihat semua catatan shift dan mengakses halaman laporan omzet khusus admin.
- Semua aksi `POST` dilindungi **CSRF token**.

Siapkan tabel PostgreSQL:
```sql
CREATE TABLE staff_users (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'kasir' CHECK (role IN ('admin', 'kasir'))
);

CREATE TABLE cashier_shifts (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES staff_users(id) ON DELETE CASCADE,
    shift_date DATE NOT NULL,
    total_sales INTEGER NOT NULL
);

-- Isi 2 akun contoh (password keduanya: 'password123')
-- Jalankan atau buat lewat skrip PHP agar hash valid!
```

Buat folder `fase5/54-auth-authz/` dengan `auth.php`, `seed.php`, `login.php`, `dashboard.php`, `shift-detail.php`, dan `admin-laporan.php`.

### File 1: `fase5/54-auth-authz/auth.php`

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
        $pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=belajar_web', 'postgres', 'postgres', [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
    if ($sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        exit('403 Forbidden: Token CSRF tidak valid.');
    }
}

function requireAuth(): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: /login.php');
        exit;
    }
}

function requireRole(string ...$roles): void
{
    requireAuth();
    if (!in_array($_SESSION['user_role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('403 Forbidden: Akses ditolak untuk peran Anda.');
    }
}
```

### File 2: `fase5/54-auth-authz/seed.php` (Jalankan sekali lewat CLI)

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$pdo = getPdo();
$hash = password_hash('password123', PASSWORD_DEFAULT);

$pdo->exec('TRUNCATE TABLE cashier_shifts, staff_users RESTART IDENTITY CASCADE');

$insUser = $pdo->prepare(
    'INSERT INTO staff_users (name, email, password_hash, role) VALUES (:name, :email, :hash, :role) RETURNING id'
);

$insUser->execute(['name' => 'Andi Kasir', 'email' => 'andi@toko.id', 'hash' => $hash, 'role' => 'kasir']);
$andiId = (int) $insUser->fetchColumn();

$insUser->execute(['name' => 'Siti Kasir', 'email' => 'siti@toko.id', 'hash' => $hash, 'role' => 'kasir']);
$sitiId = (int) $insUser->fetchColumn();

$insUser->execute(['name' => 'Bos Admin', 'email' => 'admin@toko.id', 'hash' => $hash, 'role' => 'admin']);

$insShift = $pdo->prepare('INSERT INTO cashier_shifts (user_id, shift_date, total_sales) VALUES (:uid, :dt, :total)');
$insShift->execute(['uid' => $andiId, 'dt' => '2026-12-10', 'total' => 1500000]);
$insShift->execute(['uid' => $sitiId, 'dt' => '2026-12-10', 'total' => 2750000]);

echo "Seed berhasil! Akun: andi@toko.id, siti@toko.id, admin@toko.id (password: password123)\n";
```

### File 3: `fase5/54-auth-authz/login.php`

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = getPdo()->prepare('SELECT id, name, password_hash, role FROM staff_users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user === false || !password_verify($password, $user['password_hash'])) {
        $error = 'Email atau password salah.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Rotasi token CSRF saat login
        header('Location: /dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Login Kasir & Admin</title></head>
<body>
    <h1>Login Minimarket</h1>
    <?php if ($error !== ''): ?><p style="color:red;"><?= e($error) ?></p><?php endif; ?>
    <form method="POST">
        <?= csrfField() ?>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Masuk</button>
    </form>
</body>
</html>
```

### File 4: `fase5/54-auth-authz/dashboard.php`

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireAuth();

$pdo = getPdo();
if ($_SESSION['user_role'] === 'admin') {
    $stmt = $pdo->query(
        'SELECT s.id, s.shift_date, s.total_sales, u.name AS staff_name
         FROM cashier_shifts s JOIN staff_users u ON u.id = s.user_id ORDER BY s.id DESC'
    );
} else {
    $stmt = $pdo->prepare(
        'SELECT s.id, s.shift_date, s.total_sales, u.name AS staff_name
         FROM cashier_shifts s JOIN staff_users u ON u.id = s.user_id
         WHERE s.user_id = :uid ORDER BY s.id DESC'
    );
    $stmt->execute(['uid' => $_SESSION['user_id']]);
}
$shifts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Dashboard</title></head>
<body>
    <h1>Halo, <?= e($_SESSION['user_name']) ?> (<?= e($_SESSION['user_role']) ?>)</h1>
    <?php if ($_SESSION['user_role'] === 'admin'): ?>
        <p><a href="/admin-laporan.php">Buka Laporan Khusus Admin</a></p>
    <?php endif; ?>

    <h2>Daftar Shift</h2>
    <ul>
        <?php foreach ($shifts as $s): ?>
            <li>
                Shift #<?= (int) $s['id'] ?> (<?= e($s['staff_name']) ?>) - <?= e($s['shift_date']) ?>
                <a href="/shift-detail.php?id=<?= (int) $s['id'] ?>">Lihat Detail</a>
            </li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
```

### File 5: `fase5/54-auth-authz/shift-detail.php` (Anti-IDOR + Anti-CSRF)

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireAuth();

$id = (int) ($_GET['id'] ?? 0);
$pdo = getPdo();

// Pemeriksaan kepemilikan: Kasir hanya boleh melihat shift miliknya sendiri!
if ($_SESSION['user_role'] === 'admin') {
    $stmt = $pdo->prepare('SELECT * FROM cashier_shifts WHERE id = :id');
    $stmt->execute(['id' => $id]);
} else {
    $stmt = $pdo->prepare('SELECT * FROM cashier_shifts WHERE id = :id AND user_id = :uid');
    $stmt->execute(['id' => $id, 'uid' => $_SESSION['user_id']]);
}
$shift = $stmt->fetch();

if ($shift === false) {
    http_response_code(403);
    exit('403 Forbidden: Data tidak ditemukan atau bukan milik Anda.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    verifyCsrf();
    $del = $pdo->prepare('DELETE FROM cashier_shifts WHERE id = :id');
    $del->execute(['id' => $id]);
    header('Location: /dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Detail Shift</title></head>
<body>
    <h1>Detail Shift #<?= (int) $shift['id'] ?></h1>
    <p>Tanggal: <?= e($shift['shift_date']) ?></p>
    <p>Total Penjualan: Rp <?= number_format((int) $shift['total_sales'], 0, ',', '.') ?></p>

    <form method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="_method" value="DELETE">
        <button type="submit">Hapus Shift</button>
    </form>
    <p><a href="/dashboard.php">Kembali</a></p>
</body>
</html>
```

### File 6: `fase5/54-auth-authz/admin-laporan.php`

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
requireRole('admin'); // Hanya admin yang boleh masuk!

$total = getPdo()->query('SELECT COALESCE(SUM(total_sales), 0) FROM cashier_shifts')->fetchColumn();
echo '<h1>Laporan Omzet Total (Khusus Admin)</h1>';
echo '<p>Total seluruh shift: Rp ' . number_format((int) $total, 0, ',', '.') . '</p>';
```

> **Tebak dulu:**
> 1. Jika Andi (`kasir`, user_id=1) login lalu mengetik manual `/shift-detail.php?id=2` (milik Siti) di address bar browser, apa yang terjadi?
> 2. Jika Andi mengetik manual `/admin-laporan.php` di address bar, apa yang terjadi?
>
> **Jawaban:**
> 1. Query `WHERE id = 2 AND user_id = 1` mengembalikan `false`, sehingga server merespons `403 Forbidden`. IDOR berhasil dicegah!
> 2. `requireRole('admin')` menolak akses Andi dan mengembalikan `403 Forbidden`.

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan `php fase5/54-auth-authz/seed.php` lalu `php -S localhost:8000 -t fase5/54-auth-authz`.
2. Login sebagai `andi@toko.id`, coba buka `/shift-detail.php?id=2` dan `/admin-laporan.php` → lihat status `403` di tab Network.
3. Uji CSRF: di tab Elements DevTools, ubah nilai `<input name="csrf_token">` menjadi teks acak lalu klik tombol *Hapus Shift* → server harus menolak dengan `403 Forbidden: Token CSRF tidak valid`.

---

## 7. Kesalahan Umum

### 1. Hanya Menyembunyikan Menu di HTML Tanpa Guard di PHP
- **Gejala:** Menu "Laporan Admin" tidak tampil untuk kasir, tapi kasir tetap bisa membuka `/admin-laporan.php` lewat URL langsung.
- **Penyebab:** Otorisasi hanya dilakukan di tampilan (UI), tidak di endpoint server.
- **Versi Benar:** Selalu panggil `requireRole('admin')` di paling atas file/endpoint admin.

### 2. Membandingkan CSRF Token dengan `===` Biasa
- **Gejala:** Secara fungsional jalan, tapi secara kriptografi rentan terhadap *timing attack* (penyerang mengukur selisih waktu perbandingan string karakter demi karakter).
- **Versi Benar:** Gunakan `hash_equals($sessionToken, $submittedToken)`.

### 3. Mengambil `user_id` untuk Simpan/Edit dari `$_POST['user_id']`
```php
// SALAH: User bisa memalsukan hidden input user_id di DevTools!
$userId = (int) $_POST['user_id'];
```
- **Gejala:** Kasir A bisa membuat/mengubah data atas nama Kasir B.
- **Versi Benar:** Selalu ambil ID pemilik dari `$_SESSION['user_id']` di server.

---

## 8. Keamanan dan Keterkaitan

- **Pertahanan Berlapis:** Gabungan `samesite: 'Lax'` pada cookie sesi + **CSRF token** di setiap form `POST` memberikan perlindungan ganda terhadap serangan lintas situs.
- **Keterkaitan:**
  - Di **Laravel (Fase 6–7)**, guard menjadi middleware `auth`, CSRF token menjadi `@csrf` (error `419 Page Expired` jika lupa), dan pemeriksaan kepemilikan IDOR menjadi **Laravel Policy**.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi catatan pribadi mahasiswa (`notes`: `id`, `user_id`, `title`, `body`).

1. **Level 1 (Mudah):** Buat fungsi `requireAuth()` dan terapkan di halaman `notes.php`.
2. **Level 2 (Sedang):** Buat endpoint `edit-note.php?id=...` yang memastikan hanya pemilik catatan (`user_id = $_SESSION['user_id']`) yang bisa melihat dan mengeditnya (cegah IDOR).
3. **Level 3 (Menantang):** Tambahkan perlindungan **CSRF token** pada form tambah dan hapus catatan, serta buat konsep *rate limiting* sederhana di `$_SESSION` (jika gagal login 3 kali, blokir percobaan selama 30 detik).

<details>
<summary>Petunjuk (Hint)</summary>

- Untuk rate limiting di session: simpan `$_SESSION['login_attempts']` dan `$_SESSION['locked_until'] = time() + 30`.
- Cek `if (time() < ($_SESSION['locked_until'] ?? 0))` sebelum memproses query login.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

Cuplikan rate limiting di login:
```php
$lockedUntil = $_SESSION['locked_until'] ?? 0;
if (time() < $lockedUntil) {
    $sisa = $lockedUntil - time();
    $error = "Terlalu banyak percobaan gagal. Coba lagi dalam {$sisa} detik.";
} else {
    // Proses login... jika gagal:
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    if ($_SESSION['login_attempts'] >= 3) {
        $_SESSION['locked_until'] = time() + 30;
        $_SESSION['login_attempts'] = 0;
    }
}
```

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara **Authentication** dan **Authorization**? Berikan contoh nyata pada satu aplikasi.
2. Jelaskan bagaimana celah **IDOR** bisa terjadi pada URL `/invoice.php?id=105` dan bagaimana cara memperbaikinya di query PostgreSQL.
3. Mengapa `hash_equals()` lebih disarankan daripada `===` saat memverifikasi CSRF token?
4. Apa fungsi `session_regenerate_id(true)` dalam mencegah **Session Fixation**?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara kerja serangan CSRF dan mengapa menyisipkan token acak di form mampu menghentikannya?

---

## 11. Ringkasan Cepat

- **Authentication** = memverifikasi identitas (`user_id` di session). **Authorization** = memverifikasi hak akses (`role` dan kepemilikan).
- Jangan pernah percaya UI; selalu pasang guard (`requireAuth`, `requireRole`) di server.
- Cegah **IDOR** dengan selalu menyaring `WHERE id = :id AND user_id = :uid` dari `$_SESSION`.
- Cegah **CSRF** dengan `bin2hex(random_bytes(32))` di session + hidden input + `hash_equals()`.
- Cegah **Session Fixation** dengan `session_regenerate_id(true)` saat login.

---

**Materi berikutnya:** [55. Upload File](55-upload-file.md) — setelah pengguna bisa login dengan aman, kita belajar cara menerima unggahan foto profil dan dokumen tanpa membuka celah eksekusi skrip PHP berbahaya di server.
