# 52. Password Hashing

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Salah satu kesalahan paling fatal dalam membangun aplikasi web adalah menyimpan password pengguna apa adanya (*plain text*) atau memakai fungsi kuno seperti `md5()` dan `sha1()`. Jika database bocor—baik lewat celah SQL injection maupun pencurian backup—seluruh akun pengguna langsung jatuh ke tangan peretas dalam hitungan detik.

Di PHP, kita tidak pernah boleh tahu isi password asli pengguna; kita hanya perlu memverifikasi apakah password yang diketik saat login cocok dengan sidik jari matematisnya (**hash**). Materi ini membahas cara kerja `password_hash()`, `password_verify()`, dan `password_needs_rehash()`, serta cara memigrasikan sistem lama dengan aman.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **mesin pencacah kertas sekaligus pembentuk sidik jari adonan** di bank.

- **Enkripsi** itu seperti **brankas dengan kunci**: dokumen dikunci, tapi siapa pun yang punya kuncinya bisa membukanya lagi dan membaca isi aslinya (*dua arah*).
- **Hashing** itu seperti **membuat jus buah**: sekali apel diblender menjadi jus, kamu **tidak bisa** mengembalikannya menjadi buah apel utuh lagi (*satu arah*). Namun, kalau seseorang membawa apel yang sama dan memblendernya dengan mesin yang sama, kamu bisa mencocokkan hasilnya.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Membaca ulang surat dari brankas (dua arah) | **Enkripsi** (bisa di-dekripsi) |
| Memblender buah menjadi jus (satu arah) | **Hashing** (`password_hash()`) |
| Menambahkan bumbu acak unik ke tiap gelas | **Salt** (otomatis dibuat oleh `password_hash`) |
| Mengatur mesin blender berputar lebih lama agar sulit ditiru | **Cost factor** (memperlambat *brute-force*) |
| Mencocokkan rasa jus baru dengan sampel di catatan | `password_verify($input, $hash)` |
| Mengganti mesin blender lama ke model terbaru | `password_needs_rehash()` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / Node / Konsep Umum | Di PHP Native (Fase 5) | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| Memakai library eksternal (`bcrypt` / `argon2` npm) | `password_hash($pw, PASSWORD_DEFAULT)` | **BERBEDA (Lebih Praktis)**: PHP sudah punya fungsi hashing aman bawaan tanpa perlu instal library tambahan! |
| `bcrypt.compare(plain, hash)` | `password_verify($plain, $hash)` | **SAMA** secara fungsi, mengembalikan `true` atau `false`. |
| Membuat salt manual (`genSalt`) | Otomatis di dalam `password_hash()` | **BERBEDA & MENJEBAK**: Jangan pernah membuat salt sendiri! PHP sudah membuat salt acak kriptografis dan menyimpannya di dalam string hash. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Kenapa Tidak Boleh Memakai `md5()` atau `sha1()`?

`md5()` dan `sha1()` dirancang untuk mengecek keutuhan file dengan **sangat cepat**. Saking cepatnya, kartu grafis modern bisa menebak miliaran kombinasi password MD5 per detik, ditambah lagi *rainbow table* (kamus hash MD5) sudah tersedia gratis di internet.

Sebaliknya, `password_hash()` dengan `PASSWORD_DEFAULT` (saat ini menggunakan **bcrypt**, atau bisa memilih `PASSWORD_ARGON2ID`) sengaja dibuat **lambat** (melalui parameter `cost`) dan menambahkan **salt acak** untuk setiap password. Jadi meskipun dua pengguna memakai password sama persis (`rahasia123`), hasil hash di database akan berbeda total!

### 4.2 `password_hash()` dan `password_verify()`

```php
<?php

declare(strict_types=1);

$passwordPolos = 'KopiPagi#2026';

// Membuat hash aman (salt dibuat otomatis)
$hash = password_hash($passwordPolos, PASSWORD_DEFAULT);

echo "Hash: " . $hash . PHP_EOL;

// Memverifikasi saat login
$inputUser = 'KopiPagi#2026';
if (password_verify($inputUser, $hash)) {
    echo "Password cocok!" . PHP_EOL;
} else {
    echo "Password salah!" . PHP_EOL;
}
```

Penjelasan:
- `PASSWORD_DEFAULT` akan selalu mengikuti algoritma terkuat yang direkomendasikan versi PHP yang dipakai. Panjang kolom di PostgreSQL sebaiknya `VARCHAR(255)` agar cukup menampung panjang hash masa depan.
- `password_verify()` mengekstrak algoritma, cost, dan salt dari string `$hash`, lalu membandingkan hasilnya secara aman terhadap timing attack.

**Output contoh di terminal:**
```text
Hash: $2y$12$8uK4m...contohSaltDanHashPanjang60Karakter...
Password cocok!
```

### 4.3 `password_needs_rehash()`

Seiring waktu, standar keamanan meningkat (misalnya *cost* bcrypt naik dari `10` ke `12`, atau kamu beralih ke `PASSWORD_ARGON2ID`). Karena kita tidak tahu password asli user sampai ia login, kita bisa memutakhirkan hash-nya **tepat saat ia berhasil login**:

```php
<?php

declare(strict_types=1);

// Setelah password_verify($input, $hashDariDb) bernilai true:
if (password_needs_rehash($hashDariDb, PASSWORD_DEFAULT, ['cost' => 12])) {
    $hashBaru = password_hash($input, PASSWORD_DEFAULT, ['cost' => 12]);
    // Simpan $hashBaru ke database PostgreSQL untuk user tersebut
}
```

### 4.4 Aturan Emas Privasi Password

1. **Jangan pernah** menyimpan password polos di database, sesi, atau cookie.
2. **Jangan pernah** mencatat password polos maupun hash ke file log (`error_log`, log aplikasi).
3. **Jangan pernah** mengembalikan kolom `password_hash` di response JSON/API atau menampilkannya di HTML!

---

## 5. Studi Kasus Utama: Memigrasikan Sistem Lama yang Menyimpan Password Polos

Sebuah perusahaan mewarisi database lama yang menyimpan kolom `legacy_plain_password` (atau hash lama) di tabel `users`. Tim IT ingin memigrasikan sistem agar memakai kolom `password_hash VARCHAR(255)` secara bertahap: setiap kali user login, jika `password_hash` masih kosong atau memakai cost lama, sistem memverifikasi lalu langsung meng-hash dan menghapus password polosnya, serta membuktikan di PostgreSQL bahwa yang tersimpan kini adalah hash.

Siapkan tabel PostgreSQL:
```sql
CREATE TABLE legacy_users (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    email VARCHAR(150) UNIQUE NOT NULL,
    legacy_plain_password VARCHAR(100), -- Kolom lama yang akan dikosongkan bertahap
    password_hash VARCHAR(255)          -- Kolom baru yang aman
);

-- Contoh data lama sebelum migrasi
INSERT INTO legacy_users (email, legacy_plain_password, password_hash) VALUES
('budi@contoh.id', 'rahasiaBudi99', NULL);
```

### Versi Dasar (Meng-hash Semua Data Lama Sekaligus via CLI)

Simpan di `fase5/52-password-hashing/migrasi_batch.php`:

```php
<?php

declare(strict_types=1);

$pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=belajar_web', 'postgres', 'postgres', [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
]);

$rows = $pdo->query(
    'SELECT id, legacy_plain_password FROM legacy_users WHERE password_hash IS NULL AND legacy_plain_password IS NOT NULL'
)->fetchAll();

$update = $pdo->prepare(
    'UPDATE legacy_users SET password_hash = :hash, legacy_plain_password = NULL WHERE id = :id'
);

foreach ($rows as $row) {
    $hash = password_hash($row['legacy_plain_password'], PASSWORD_DEFAULT);
    $update->execute([
        'hash' => $hash,
        'id'   => $row['id'],
    ]);
    echo "User ID {$row['id']} berhasil dimigrasikan." . PHP_EOL;
}
```

Jalankan di terminal:
```powershell
php fase5/52-password-hashing/migrasi_batch.php
```

> **Tebak dulu:**
> 1. Setelah skrip `migrasi_batch.php` dijalankan, apa isi kolom `legacy_plain_password` dan `password_hash` di tabel `legacy_users`?
> 2. Jika ada 2 user sama-sama punya password lama `'123456'`, apakah nilai `password_hash` keduanya di PostgreSQL akan identik?
>
> **Jawaban:**
> 1. `legacy_plain_password` menjadi `NULL` (terhapus), dan `password_hash` berisi string hash panjang yang diawali `$2y$...`.
> 2. Tidak! Keduanya berbeda karena `password_hash()` menghasilkan salt acak unik untuk setiap pemanggilan.

### Versi Lebih Rapi (Verifikasi Login + Auto-Rehash Saat Cost/Algoritma Berubah)

Simpan di `fase5/52-password-hashing/verifikasi_login.php`:

```php
<?php

declare(strict_types=1);

function getPdo(): PDO
{
    return new PDO('pgsql:host=127.0.0.1;port=5432;dbname=belajar_web', 'postgres', 'postgres', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function authenticateUser(PDO $pdo, string $email, string $plainPassword): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, email, password_hash FROM legacy_users WHERE email = :email'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user === false || $user['password_hash'] === null) {
        return null;
    }

    if (!password_verify($plainPassword, $user['password_hash'])) {
        return null;
    }

    // Cek apakah hash perlu ditingkatkan ke standar cost terbaru
    $options = ['cost' => 12];
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT, $options)) {
        $newHash = password_hash($plainPassword, PASSWORD_DEFAULT, $options);
        $upd = $pdo->prepare('UPDATE legacy_users SET password_hash = :hash WHERE id = :id');
        $upd->execute(['hash' => $newHash, 'id' => $user['id']]);
    }

    // Penting: hapus password_hash sebelum mengembalikan data user ke pemanggil!
    unset($user['password_hash']);
    return $user;
}

// Uji coba lewat CLI
$pdo = getPdo();
$loggedIn = authenticateUser($pdo, 'budi@contoh.id', 'rahasiaBudi99');

if ($loggedIn !== null) {
    echo 'Login sukses untuk: ' . $loggedIn['email'] . PHP_EOL;
} else {
    echo 'Login gagal.' . PHP_EOL;
}
```

---

## 6. Cek di Browser / Terminal / Database

Buktikan di PostgreSQL (`psql`) bahwa password polos sudah hilang dan tergantikan hash:

```sql
SELECT id, email, legacy_plain_password, password_hash FROM legacy_users;
```

Output yang seharusnya terlihat:
```text
 id |     email      | legacy_plain_password |                        password_hash
----+----------------+-----------------------+--------------------------------------------------------------
  1 | budi@contoh.id | NULL                  | $2y$12$...contohHash60Karakter...
```

---

## 7. Kesalahan Umum

### 1. Memakai `md5()` atau `sha256()` untuk Password
```php
// SALAH & BERBAHAYA
$hash = md5($password);
```
- **Gejala:** Kelihatannya aman karena teks berubah jadi acak (`e10adc3949ba59abbe56e057f20f883e`), tapi sebenarnya bisa ditebak dengan instan.
- **Penyebab:** `md5()` terlalu cepat dan tidak memiliki salt bawaan.
- **Versi Benar:** Selalu gunakan `password_hash($password, PASSWORD_DEFAULT)`.

### 2. Membandingkan Hash dengan `===` Alih-alih `password_verify()`
```php
// SALAH
if (password_hash($input, PASSWORD_DEFAULT) === $hashDariDb) { ... }
```
- **Gejala:** User **tidak akan pernah bisa login**, meskipun password yang diketik 100% benar!
- **Penyebab:** Setiap pemanggilan `password_hash()` menghasilkan salt acak baru sehingga output string-nya selalu berbeda.
- **Versi Benar:** Gunakan `password_verify($input, $hashDariDb)`.

### 3. Panjang Kolom Database Terlalu Pendek
```sql
-- SALAH
password_hash VARCHAR(32) NOT NULL
```
- **Gejala:** Hash terpotong saat disimpan (atau error di PostgreSQL: `value too long for type character varying(32)`), sehingga `password_verify()` selalu gagal.
- **Penyebab:** Bcrypt menghasilkan minimal 60 karakter, dan Argon2id bisa lebih panjang lagi.
- **Versi Benar:** Gunakan `VARCHAR(255)`.

---

## 8. Keamanan dan Keterkaitan

- **Kebocoran Data:** Jangan pernah menulis `error_log("Login gagal untuk $email dengan password $password")` atau mengirim field `password_hash` ke API JSON/template HTML.
- **Panjang Password & DoS:** Algoritma bcrypt hanya memproses maksimal 72 byte pertama dan bisa lambat jika input terlalu panjang. Batasi panjang maksimal password saat validasi (misalnya minimal 8 karakter, maksimal 72 karakter).
- **Keterkaitan:** Fungsi `password_hash()` dan `password_verify()` ini langsung kita pakai di **materi 53 (Login & Register)**, dan di **Laravel (Fase 6)** dibungkus menjadi `Hash::make()` dan `Hash::check()`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Alat CLI pengecek kekuatan dan pembuat hash untuk akun admin baru.

1. **Level 1 (Mudah):** Buat skrip CLI yang menerima sebuah string password, meng-hash-nya dengan `PASSWORD_DEFAULT`, lalu memverifikasinya dengan `password_verify()`.
2. **Level 2 (Sedang):** Buat fungsi `hashPasswordAman(string $pw): string` yang menolak password kurang dari 8 karakter (lempar `InvalidArgumentException`) sebelum memanggil `password_hash()`.
3. **Level 3 (Menantang):** Simulasikan hash lama dengan `['cost' => 8]`, lalu buat fungsi yang memeriksa dengan `password_verify()`, mengecek `password_needs_rehash(..., ['cost' => 12])`, dan mencetak pesan apakah hash perlu diperbarui atau tidak.

<details>
<summary>Petunjuk (Hint)</summary>

- Gunakan `mb_strlen($pw, 'UTF-8') < 8` untuk mengecek panjang karakter.
- `password_needs_rehash($oldHash, PASSWORD_DEFAULT, ['cost' => 12])` akan mengembalikan `true` jika `$oldHash` dibuat dengan `cost => 8`.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

```php
<?php

declare(strict_types=1);

function hashPasswordAman(string $pw, int $cost = 12): string
{
    if (mb_strlen($pw, 'UTF-8') < 8) {
        throw new InvalidArgumentException('Password minimal 8 karakter.');
    }
    return password_hash($pw, PASSWORD_DEFAULT, ['cost' => $cost]);
}

$hashLama = hashPasswordAman('RahasiaAdmin99', 8);
$input = 'RahasiaAdmin99';

if (password_verify($input, $hashLama)) {
    echo "Verifikasi berhasil.\n";
    if (password_needs_rehash($hashLama, PASSWORD_DEFAULT, ['cost' => 12])) {
        $hashBaru = hashPasswordAman($input, 12);
        echo "Hash lama (cost 8) perlu di-rehash ke cost 12.\n";
    }
}
```

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan mendasar antara **enkripsi** dan **hashing**? Mengapa password harus di-hash, bukan dienkripsi?
2. Mengapa kita tidak boleh memanggil `password_hash($input, PASSWORD_DEFAULT) === $hashDb` saat login?
3. Apa fungsi `salt` dan `cost` dalam `password_hash()`?
4. Kapan saat yang tepat untuk menjalankan `password_needs_rehash()`?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa `md5()` dan `sha1()` dilarang keras untuk menyimpan password pengguna?

---

## 11. Ringkasan Cepat

- Hashing bersifat **satu arah**; password tidak pernah bisa (dan tidak boleh) dikembalikan ke teks aslinya.
- Selalu gunakan `password_hash($password, PASSWORD_DEFAULT)` dan simpan di kolom `VARCHAR(255)`.
- Selalu verifikasi password dengan `password_verify($input, $hashDariDb)`.
- Gunakan `password_needs_rehash()` saat user login untuk memutakhirkan hash lama secara otomatis.
- Jangan memakai `md5()`, `sha1()`, atau membuat salt sendiri.
- Jangan pernah menyimpan, mencatat di log, atau mengembalikan password polos maupun hash ke client.

---

**Materi berikutnya:** [53. Login dan Register](53-login-dan-register.md) — sekarang kita gabungkan Session (materi 51), Password Hashing (materi 52), dan PostgreSQL PDO menjadi alur Register, Login, dan Logout yang utuh.
