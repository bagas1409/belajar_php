# 56. Error Handling

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Di lingkungan development, melihat pesan error lengkap beserta nomor baris sangat membantu untuk debugging. Namun jika aplikasi sudah online (*produksi*), membiarkan error PHP atau `PDOException` tampil mentah di layar pengguna adalah bencana: pengguna melihat halaman yang menyeramkan, dan penyerang bisa membaca nama tabel, query SQL, hingga lokasi folder servermu!

Materi ini membahas perbedaan Error dan Exception di PHP, cara memakai `try / catch / finally`, membuat exception kustom, memasang jaring pengaman global (`set_exception_handler`), membedakan pengaturan `display_errors` vs `log_errors`, serta menampilkan halaman 404/500 yang ramah.

---

## 2. Analogi Dunia Nyata

Bayangkan **dapur restoran dan pelayan di ruang makan**.

Jika kompor meledak atau bahan baku di dapur habis (*exception*), koki di dapur tentu harus mencatat kejadian itu di buku laporan internal (`error_log`) agar segera diperbaiki. Namun, pelayan tidak boleh berteriak ke tamu: *"Maaf, pipa gas bocor di rak nomor 3 dan password kulkas kami rusak!"*. Pelayan cukup menyampaikan dengan sopan: *"Mohon maaf, pesanan sedang tidak bisa diproses, silakan coba beberapa saat lagi"* (halaman `500` yang ramah).

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Masalah mendadak di dapur (stok habis / mesin rusak) | **Exception** (`throw new PaymentException(...)`) |
| Pelayan menangkap masalah agar tamu tidak panik | Blok **`try { ... } catch (...)`** |
| Membersihkan meja baik pesanan sukses maupun gagal | Blok **`finally { ... }`** |
| Buku catatan insiden internal untuk manajer | **`error_log()`** / file log server |
| Dapur transparan saat latihan memasak (development) | `display_errors = 1` |
| Dapur tertutup saat restoran buka untuk umum (produksi) | `display_errors = 0` + `log_errors = 1` |
| Jawaban sopan "Menu tidak ada" / "Sedang ada kendala" | Halaman **404** & **500** yang ramah |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP Native (Fase 5) | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| `try { ... } catch (err) { ... } finally { ... }` | `try { ... } catch (Throwable $e) { ... } finally { ... }` | **SAMA**, tetapi di PHP kita bisa menangkap tipe spesifik (mis. `catch (PDOException $e)`) sebelum `Throwable`. |
| `throw new Error('Pesan')` | `throw new RuntimeException('Pesan')` | **SAMA** secara konsep melempar pengecualian. |
| `class CustomError extends Error {}` | `class PaymentFailedException extends RuntimeException {}` | **SAMA** konsep pewarisannya. |
| `console.error(err)` | `error_log($e->getMessage())` | **BERBEDA**: `error_log()` menulis ke file log server (tidak tampil di browser pengguna!). |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Error vs Exception (dan `Throwable`)

Di PHP 8, hampir semua masalah runtime modern melempar objek yang mengimplementasikan `Throwable`, yang terbagi dua:
1. **`Exception`**: Masalah yang bisa dan seharusnya diantisipasi/ditangani aplikasi (misalnya `PDOException`, `InvalidArgumentException`, `RuntimeException`).
2. **`Error`**: Masalah fatal mesin PHP atau bug tipe data (misalnya `TypeError`, `DivisionByZeroError`).

Dengan `catch (Throwable $e)`, kita bisa menangkap keduanya sekaligus di lapisan paling luar!

### 4.2 `try / catch / finally`, `throw`, dan Exception Kustom

```php
<?php

declare(strict_types=1);

// Exception kustom untuk aturan bisnis
class InsufficientBalanceException extends RuntimeException
{
}

function prosesBayar(int $saldo, int $tagihan): string
{
    if ($tagihan <= 0) {
        throw new InvalidArgumentException('Nominal tagihan harus lebih dari nol.');
    }
    if ($saldo < $tagihan) {
        throw new InsufficientBalanceException('Saldo tidak mencukupi untuk transaksi ini.');
    }
    return 'Pembayaran berhasil!';
}

try {
    echo prosesBayar(50000, 120000);
} catch (InsufficientBalanceException $e) {
    // Error bisnis: aman ditampilkan pesannya ke user
    echo 'Info: ' . $e->getMessage();
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo 'Input salah: ' . $e->getMessage();
} finally {
    // Selalu dieksekusi, baik sukses maupun gagal (mis. tutup koneksi/file lock)
}
```

### 4.3 `display_errors` (Dev) vs `log_errors` (Produksi) & `set_exception_handler`

Di **development** (laptop sendiri):
```php
ini_set('display_errors', '1');
error_reporting(E_ALL);
```
Di **produksi** (server publik):
```php
ini_set('display_errors', '0'); // WAJIB 0 agar detail SQL/path tidak bocor ke layar!
ini_set('log_errors', '1');     // Catat semua error ke file log server
ini_set('error_log', __DIR__ . '/storage/logs/app.log');
```

Pasang jaring pengaman terakhir dengan `set_exception_handler()` agar jika ada exception yang **lupa** di-`catch`, pengguna tetap melihat halaman 500 yang rapi, sementara detail lengkapnya dicatat ke `error_log()`:

```php
<?php

declare(strict_types=1);

set_exception_handler(function (Throwable $e): void {
    // Catat detail lengkap hanya untuk developer di log server
    error_log(sprintf(
        "[%s] %s in %s:%d\nStack trace:\n%s",
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    ));

    http_response_code(500);
    // Tampilkan pesan ramah tanpa membocorkan detail internal!
    echo '<h1>500 - Terjadi Kesalahan Server</h1><p>Silakan coba lagi nanti.</p>';
});
```

---

## 5. Studi Kasus Utama: Sistem Pembayaran Tiruan yang Kadang Gagal

Sebuah layanan pembayaran tiruan (`bayar.php`) memproses transaksi ke PostgreSQL. Ada tiga skenario kegagalan:
1. Input nominal tidak valid (`InvalidArgumentException` → HTTP `400`).
2. Saldo kurang atau gateway sedang simulasi gangguan (`PaymentException` → HTTP `422`).
3. Database mati / tabel tidak ada (`PDOException` → dicatat ke `storage/logs/app.log`, user hanya melihat halaman `500` yang ramah tanpa pesan SQL!).

Siapkan tabel PostgreSQL:
```sql
CREATE TABLE payment_wallets (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    owner_name VARCHAR(100) NOT NULL,
    balance INTEGER NOT NULL DEFAULT 0
);

INSERT INTO payment_wallets (owner_name, balance) VALUES ('Dina', 250000);
```

Buat folder `fase5/56-error-handling/`:
- `bootstrap.php` (konfigurasi mode dev/prod, logger, dan global exception handler)
- `bayar.php`

### File 1: `fase5/56-error-handling/bootstrap.php`

```php
<?php

declare(strict_types=1);

// Ubah ke 'production' untuk melihat efek display_errors=0 dan halaman 500 ramah
const APP_ENV = 'production';

$logDir = __DIR__ . '/storage/logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

ini_set('log_errors', '1');
ini_set('error_log', $logDir . '/app.log');
error_reporting(E_ALL);

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
}

set_exception_handler(function (Throwable $e): void {
    error_log(sprintf(
        "[UNCAUGHT %s] %s (%s:%d)",
        get_class($e),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    ));

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    if (APP_ENV === 'production') {
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>500</title></head><body>';
        echo '<h1>500 - Gangguan Sistem</h1>';
        echo '<p>Maaf, terjadi kendala teknis di server kami. Tim kami sudah mencatat masalah ini.</p>';
        echo '</body></html>';
    } else {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
});
```

### File 2: `fase5/56-error-handling/bayar.php`

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

class PaymentException extends RuntimeException
{
}

function getPdo(): PDO
{
    return new PDO('pgsql:host=127.0.0.1;port=5432;dbname=belajar_web', 'postgres', 'postgres', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

$statusMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $walletId = (int) ($_POST['wallet_id'] ?? 1);
    $amount = (int) ($_POST['amount'] ?? 0);
    $simulateDbError = isset($_POST['simulasi_db_error']);

    $pdo = null;
    try {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal pembayaran harus lebih dari Rp 0.');
        }

        $pdo = getPdo();
        $pdo->beginTransaction();

        if ($simulateDbError) {
            // Sengaja memicu PDOException (tabel tidak ada)
            $pdo->query('SELECT * FROM tabel_yang_tidak_ada');
        }

        $stmt = $pdo->prepare('SELECT balance FROM payment_wallets WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $walletId]);
        $wallet = $stmt->fetch();

        if ($wallet === false) {
            http_response_code(404);
            throw new PaymentException('Dompet tidak ditemukan.');
        }

        if ((int) $wallet['balance'] < $amount) {
            http_response_code(422);
            throw new PaymentException('Saldo tidak mencukupi untuk pembayaran ini.');
        }

        $upd = $pdo->prepare('UPDATE payment_wallets SET balance = balance - :amt WHERE id = :id');
        $upd->execute(['amt' => $amount, 'id' => $walletId]);

        $pdo->commit();
        $statusMessage = 'Pembayaran Rp ' . number_format($amount, 0, ',', '.') . ' berhasil!';
    } catch (InvalidArgumentException $e) {
        http_response_code(400);
        $errorMessage = $e->getMessage();
    } catch (PaymentException $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errorMessage = $e->getMessage();
    } catch (PDOException $e) {
        if ($pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Catat detail PDOException di log, JANGAN tampilkan $e->getMessage() ke user!
        error_log('[DB ERROR] ' . $e->getMessage());
        http_response_code(500);
        $errorMessage = 'Terjadi gangguan pada layanan database. Silakan coba lagi nanti.';
    } finally {
        // Contoh cleanup: selalu tercatat selesai memproses percobaan bayar
        error_log('[AUDIT] Percobaan pembayaran diproses untuk wallet_id=' . $walletId);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Simulasi Pembayaran</title></head>
<body>
    <h1>Pembayaran Tiruan</h1>

    <?php if ($statusMessage !== ''): ?>
        <p style="color: green;"><?= htmlspecialchars($statusMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($errorMessage !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="wallet_id" value="1">
        <label>Nominal (Rp):</label>
        <input type="number" name="amount" value="50000"><br><br>
        <label>
            <input type="checkbox" name="simulasi_db_error" value="1">
            Simulasikan Error Database (PDOException)
        </label><br><br>
        <button type="submit">Bayar Sekarang</button>
    </form>
</body>
</html>
```

Jalankan:
```powershell
php -S localhost:8000 -t fase5/56-error-handling
```

> **Tebak dulu:**
> 1. Jika kamu mencentang *"Simulasikan Error Database"* lalu klik Bayar, apakah pesan SQL PostgreSQL seperti `Undefined table: tabel_yang_tidak_ada` tampil di browser?
> 2. Di mana developer bisa melihat pesan asli error PostgreSQL tersebut?
>
> **Jawaban:**
> 1. Tidak! Browser hanya melihat pesan ramah: `"Terjadi gangguan pada layanan database. Silakan coba lagi nanti."` dengan status `500`.
> 2. Di file `fase5/56-error-handling/storage/logs/app.log`.

---

## 6. Cek di Browser / Terminal / Database

1. Uji semua skenario di `http://localhost:8000/bayar.php`:
   - Nominal `0` → status `400` di tab Network.
   - Nominal `9999999` → status `422` (`Saldo tidak mencukupi`).
   - Centang simulasi DB error → status `500` dengan pesan ramah.
2. Buka file `fase5/56-error-handling/storage/logs/app.log` di editor atau terminal:
   ```powershell
   Get-Content fase5/56-error-handling/storage/logs/app.log -Tail 10
   ```
   Pastikan `[DB ERROR]` lengkap tercatat di sana.

---

## 7. Kesalahan Umum

### 1. Membiarkan `display_errors = 1` di Server Produksi
- **Gejala:** Ketika database error, browser menampilkan path file server (`/var/www/html/config.php`), nama kolom, atau bahkan kredensial koneksi di stack trace!
- **Versi Benar:** Pastikan `display_errors = 0` dan `log_errors = 1` di produksi.

### 2. Menangkap Exception Kosong (`catch (Exception $e) {}`)
- **Gejala:** Aplikasi gagal menyimpan data secara diam-diam tanpa error di layar dan tanpa catatan di log. Debugging menjadi mimpi buruk!
- **Versi Benar:** Minimal selalu panggil `error_log($e->getMessage())` di dalam blok `catch`.

### 3. Menampilkan `$e->getMessage()` dari `PDOException` Langsung ke User
- **Gejala:** Pesan seperti `SQLSTATE[23505]: Unique violation...` tampil di UI, membingungkan user dan membocorkan skema database.
- **Versi Benar:** Tangkap `PDOException`, catat ke `error_log()`, dan tampilkan pesan umum yang ramah.

---

## 8. Keamanan dan Keterkaitan

- **Information Disclosure:** Kebocoran stack trace atau pesan SQL adalah temuan audit keamanan klasik (*CWE-209*). Mematikan `display_errors` di produksi adalah kewajiban mutlak sebelum deploy.
- **Keterkaitan:** Di **Laravel (Fase 6)**, pengaturan ini diwakili oleh `APP_DEBUG=true` (lokal) vs `APP_DEBUG=false` (produksi) di file `.env`, dan semua error otomatis dicatat ke `storage/logs/laravel.log`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Pembaca file konfigurasi JSON di skrip CLI (`baca_config.php`).

1. **Level 1 (Mudah):** Buat fungsi `bacaJson(string $path): array` yang melempar `RuntimeException` jika file tidak ditemukan.
2. **Level 2 (Sedang):** Tangkap `JsonException` (dari `json_decode(..., JSON_THROW_ON_ERROR)`) dan catat ke `error_log()`, lalu tampilkan pesan ramah ke user.
3. **Level 3 (Menantang):** Pasang `set_exception_handler()` dan `set_error_handler()` (yang mengubah warning/notice menjadi `ErrorException`) dalam satu file `init.php` agar semua error & exception tertangani seragam.

<details>
<summary>Petunjuk (Hint)</summary>

- `set_error_handler(fn(int $severity, string $msg, string $file, int $line) => throw new ErrorException($msg, 0, $severity, $file, $line));`

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

```php
<?php

declare(strict_types=1);

set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

set_exception_handler(function (Throwable $e): void {
    error_log('[FATAL] ' . $e->getMessage());
    echo "Terjadi kendala sistem. Silakan cek log.\n";
});

function bacaJson(string $path): array
{
    if (!is_file($path)) {
        throw new RuntimeException("File tidak ditemukan: {$path}");
    }
    $raw = file_get_contents($path);
    return json_decode($raw ?: '', true, 512, JSON_THROW_ON_ERROR);
}

try {
    $cfg = bacaJson(__DIR__ . '/tidak_ada.json');
} catch (JsonException $e) {
    error_log('JSON rusak: ' . $e->getMessage());
    echo "Format konfigurasi tidak valid.\n";
} catch (RuntimeException $e) {
    error_log($e->getMessage());
    echo "Konfigurasi belum tersedia.\n";
}
```

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `Exception` dan `Error` di PHP 8, dan apa induk keduanya?
2. Kapan kode di dalam blok `finally` dijalankan?
3. Mengapa `display_errors` harus bernilai `0` di server produksi meskipun `log_errors` bernilai `1`?
4. Mengapa kita tidak boleh menampilkan `$e->getMessage()` milik `PDOException` langsung ke browser pengguna?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana peran `try/catch` lokal dibandingkan dengan `set_exception_handler()` global?

---

## 11. Ringkasan Cepat

- Gunakan `try / catch / finally` untuk menangani error yang bisa dipulihkan (validasi, saldo kurang, DB error).
- Buat **exception kustom** (mis. `PaymentException`) untuk membedakan error bisnis yang aman ditampilkan vs error teknis sistem.
- Jangan pernah membocorkan pesan `PDOException` atau stack trace ke pengguna.
- Di **development**: `display_errors = 1`. Di **produksi**: `display_errors = 0` dan `log_errors = 1`.
- Pasang `set_exception_handler()` sebagai jaring pengaman terakhir untuk menampilkan halaman `500` yang ramah.

---

**Materi berikutnya:** [57. MVC Pattern](57-mvc-pattern.md) — sekarang semua komponen web (request, session, auth, upload, error handling) sudah lengkap; saatnya merapikan kode PHP yang berantakan menjadi arsitektur **Model-View-Controller** sebelum masuk ke Laravel.
