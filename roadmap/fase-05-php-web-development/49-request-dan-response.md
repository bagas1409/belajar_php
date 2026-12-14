# 49. Request dan Response

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19  
> Di fase ini kita mulai membangun aplikasi web yang sesungguhnya: mengatur komunikasi HTTP, menjaga sesi pengguna, mengamankan login, menangani upload, hingga menyusun arsitektur MVC sebelum masuk ke Laravel.

---

## 1. Gambaran Besar

Setiap kali kamu membuka halaman web atau mengirim data dari JavaScript `fetch()`, sebenarnya terjadi dua hal: browser mengirim **Request** (permintaan) dan server PHP membalas dengan **Response** (jawaban). Selama ini mungkin kamu hanya memakai `echo` untuk mencetak HTML, padahal di balik layar PHP juga mengirim kode status (seperti `200 OK` atau `404 Not Found`) dan metadata di *header* HTTP.

Kalau kamu tidak memahami cara mengatur Request dan Response, aplikasi webmu akan kesulitan melakukan hal penting seperti mengarahkan ulang halaman (*redirect*), mengirim data JSON untuk frontend React, atau memberi tahu browser bahwa suatu halaman tidak ditemukan. Materi ini membekalimu kendali penuh atas komunikasi antara browser dan PHP.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu memesan makanan di **loket pemesanan restoran cepat saji**.

Kamu datang ke kasir sambil membawa kertas pesanan yang berisi menu pilihanmu dan catatan tambahan. Kasir (server PHP) membaca pesananmu, memprosesnya di dapur, lalu menyerahkan nampan berisi makanan beserta struk di atasnya. Struk itu memberi tahu isi nampannya (apakah minuman, makanan berat, atau justru tulisan "Maaf, menu habis").

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Kertas pesanan dari pelanggan | **HTTP Request** dari browser/client |
| Jenis pesanan (dine-in / takeaway) | **HTTP Method & Header** (`Accept`, `Content-Type`) |
| Catatan khusus di kertas pesanan | **Request Body** (JSON / form data) |
| Kasir yang memproses pesanan | **Skrip PHP** di server |
| Struk status di atas nampan | **HTTP Status Code & Response Header** (`200`, `404`, `Content-Type`) |
| Makanan di dalam nampan | **Response Body** (HTML atau JSON) |
| "Silakan pindah ke loket sebelah" | **Redirect** (`Location` header) |

---

## 3. Peta dari yang Sudah Kamu Tahu

Di JavaScript / Fetch API kamu biasa menjadi pihak yang *mengirim* request dan *membaca* response. Sekarang di PHP, posisimu berbalik: kamu menjadi server yang *membaca* request dan *menyusun* response.

| Di JavaScript / REST Client | Di PHP Native (Fase 5) | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| `fetch('/api/kamar', { headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) })` | `file_get_contents('php://input')` lalu `json_decode(..., true)` | **BERBEDA & MENJEBAK**: `$_POST` **kosong** kalau client mengirim JSON! Harus baca `php://input`. |
| Membaca `response.status` (mis. `200`, `404`) | Mengatur `http_response_code(404)` | **BERBEDA**: Di PHP kita yang *menetapkan* angkanya sebelum output dikirim. |
| Membaca `response.headers.get('Content-Type')` | Mengatur `header('Content-Type: application/json; charset=utf-8')` | **BERBEDA**: `header()` harus dipanggil **sebelum** ada `echo` atau spasi HTML apa pun. |
| `window.location.href = '/sukses'` | `header('Location: /sukses'); exit;` | **BERBEDA**: Tanpa `exit;`, kode PHP di bawahnya tetap dieksekusi! |
| `JSON.stringify(obj)` | `json_encode($array, JSON_THROW_ON_ERROR)` | **SAMA** secara konsep mengubah data terstruktur jadi string JSON. |

> [!NOTE]
> **Bagian ini memang sering bikin bingung:** Di PHP, begitu ada satu karakter saja yang tercetak ke layar (bahkan spasi kosong sebelum `<?php`), PHP langsung mengirim *header* bawaan ke browser. Setelah itu, memanggil `header()` atau `http_response_code()` akan memunculkan error *"Cannot modify header information - headers already sent"*.

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Perjalanan Sebuah Request

```text
[Browser / Fetch Client]
   │  Mengirim HTTP Request:
   │  POST /cek-kamar.php
   │  Header: Content-Type: application/json
   │  Body: {"tipe": "deluxe"}
   ▼
[Web Server + PHP Engine]
   │  1. Membaca header & body mentah (php://input)
   │  2. Menjalankan logika & query PostgreSQL via PDO
   │
   ├──► [Kasus Sukses]
   │       http_response_code(200)
   │       header('Content-Type: application/json')
   │       echo json_encode([...])
   │       ──► Tampil data JSON di client / HTML di browser
   │
   └──► [Kasus Gagal (Input tidak valid / Kamar tidak ada)]
           http_response_code(400) atau 404
           header('Content-Type: application/json')
           echo json_encode(['error' => 'Data tidak valid'])
           ──► Client tahu request gagal dari status code 4xx
```

### 4.2 Mengatur Status Code dan Header Response

Fungsi `http_response_code(int $code)` dipakai untuk mengatur angka status HTTP. Fungsi `header(string $header)` dipakai untuk mengirim informasi tambahan ke browser, seperti jenis konten (`Content-Type`) atau perintah pindah halaman (`Location`).

```php
<?php

declare(strict_types=1);

// Mengatur status HTTP menjadi 200 OK
http_response_code(200);

// Memberi tahu browser bahwa isi response adalah JSON UTF-8, bukan HTML
header('Content-Type: application/json; charset=utf-8');

$data = [
    'status' => 'tersedia',
    'harga' => 450000,
];

echo json_encode($data, JSON_THROW_ON_ERROR);
```

Penjelasan baris per baris:
- `declare(strict_types=1);` — Mewajibkan tipe data ketat di file ini.
- `http_response_code(200);` — Menetapkan kode status HTTP `200`.
- `header('Content-Type: application/json; charset=utf-8');` — Menjelaskan ke browser/client bahwa format isi balasan adalah JSON.
- `json_encode($data, JSON_THROW_ON_ERROR);` — Mengubah array PHP menjadi string JSON. Flag `JSON_THROW_ON_ERROR` membuat PHP melempar error jika encoding gagal (lebih aman daripada diam-diam mengembalikan `false`).

**Output di HTTP Response (tab Network):**
```http
HTTP/1.1 200 OK
Content-Type: application/json; charset=utf-8

{"status":"tersedia","harga":450000}
```

### 4.3 Redirect dengan `Location` + `exit`

Saat memproses form atau mengalihkan pengguna ke halaman lain, kita memakai header `Location`.

```php
<?php

declare(strict_types=1);

$kamarDitemukan = false;

if (!$kamarDitemukan) {
    header('Location: /daftar-kamar.php?pesan=tidak-ditemukan', true, 302);
    exit;
}

// Kode di bawah ini tidak akan pernah berjalan jika redirect terjadi
echo 'Detail kamar...';
```

Penjelasan:
- Parameter kedua `true` menggantikan header `Location` sebelumnya jika ada, dan `302` adalah kode status redirect sementara (bisa juga `301` untuk permanen).
- `exit;` **wajib** ditulis tepat setelah `header('Location: ...')`. Jika lupa, server tetap menjalankan kode di bawahnya dan bahkan bisa membocorkan data rahasia di body response meskipun browser diarahkan pindah!

### 4.4 Membaca Body Mentah (`php://input`)

Jika frontend React atau Postman mengirim JSON lewat `POST`, PHP **tidak** memasukkannya ke `$_POST`. `$_POST` hanya terisi otomatis untuk `application/x-www-form-urlencoded` atau `multipart/form-data`. Untuk JSON, kita membaca aliran data mentah lewat `php://input`.

```php
<?php

declare(strict_types=1);

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody ?: '{}', true, 512, JSON_THROW_ON_ERROR);

$tipeKamar = $payload['tipe'] ?? '';
```

Penjelasan:
- `file_get_contents('php://input')` — Membaca seluruh body mentah dari request HTTP.
- `$rawBody ?: '{}'` — Jika body kosong, gunakan `'{}'` agar `json_decode` tidak gagal.
- `json_decode(..., true, 512, JSON_THROW_ON_ERROR)` — Parameter `true` mengubah JSON menjadi **associative array** PHP (bukan `stdClass` object).

---

## 5. Studi Kasus Utama: Endpoint "Cek Ketersediaan Kamar" (HTML & JSON)

Sebuah penginapan kecil ingin membuat halaman `/cek-kamar.php`. Jika diakses langsung lewat browser oleh pengunjung, halaman menampilkan daftar ketersediaan kamar dalam bentuk **HTML** dari database PostgreSQL. Namun jika diakses oleh aplikasi frontend atau skrip `fetch()` dengan query `?format=json` (atau header `Accept: application/json`), endpoint yang sama harus mengembalikan **JSON** beserta HTTP status code yang tepat (`200` atau `404`).

### Versi Dasar (Mengembalikan HTML atau JSON Sederhana)

Simpan di `fase5/49-request-response/dasar.php`.

```php
<?php

declare(strict_types=1);

// Simulasi data kamar (versi rapi nanti memakai PostgreSQL + PDO)
$kamar = [
    'standard' => ['nama' => 'Kamar Standard', 'tersedia' => 3, 'harga' => 300000],
    'deluxe'   => ['nama' => 'Kamar Deluxe',   'tersedia' => 0, 'harga' => 550000],
];

$tipe = $_GET['tipe'] ?? 'standard';
$format = $_GET['format'] ?? 'html';

if (!isset($kamar[$tipe])) {
    http_response_code(404);
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Tipe kamar tidak ditemukan'], JSON_THROW_ON_ERROR);
        exit;
    }
    echo '<h1>404 - Tipe kamar tidak ditemukan</h1>';
    exit;
}

$data = $kamar[$tipe];

if ($format === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Cek Kamar</title></head>
<body>
    <h1><?= htmlspecialchars($data['nama'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p>Tersedia: <?= (int) $data['tersedia'] ?> unit</p>
    <p>Harga: Rp <?= number_format($data['harga'], 0, ',', '.') ?></p>
</body>
</html>
```

> **Tebak dulu:**
> 1. Apa yang terjadi jika kamu membuka `http://localhost:8000/dasar.php?tipe=vip&format=json`?
> 2. Apa jadinya jika kita lupa menulis `exit;` di dalam blok `if ($format === 'json')`?
>
> **Jawaban:**
> 1. Browser/client menerima status `404 Not Found` dengan header `Content-Type: application/json` dan body `{"error":"Tipe kamar tidak ditemukan"}`.
> 2. Jika lupa `exit;`, PHP akan melanjutkan eksekusi ke bagian HTML di bawahnya, sehingga outputnya tercampur antara JSON dan HTML (`{...}<!DOCTYPE html>...`) yang membuat `JSON.parse()` di JavaScript error!

### Versi Lebih Rapi (PostgreSQL + PDO + Helper `jsonResponse` + Support `Accept` Header & `php://input`)

Simpan di `fase5/49-request-response/cek-kamar.php`.

Siapkan tabel PostgreSQL terlebih dahulu di database belajar (misal `belajar_web`):

```sql
CREATE TABLE rooms (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    slug VARCHAR(50) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    available_count INTEGER NOT NULL DEFAULT 0,
    price_per_night INTEGER NOT NULL
);

INSERT INTO rooms (slug, name, available_count, price_per_night) VALUES
('standard', 'Kamar Standard', 3, 300000),
('deluxe', 'Kamar Deluxe', 0, 550000),
('suite', 'Kamar Suite', 2, 950000);
```

Kode PHP lengkap `fase5/49-request-response/cek-kamar.php`:

```php
<?php

declare(strict_types=1);

function getPdo(): PDO
{
    $dsn = 'pgsql:host=127.0.0.1;port=5432;dbname=belajar_web';
    return new PDO($dsn, 'postgres', 'postgres', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function sendJson(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_THROW_ON_ERROR);
    exit;
}

function wantsJson(): bool
{
    if (($_GET['format'] ?? '') === 'json') {
        return true;
    }
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($accept, 'application/json');
}

// Ambil parameter slug baik dari query string (?tipe=...) maupun body JSON POST
$slug = $_GET['tipe'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '{}', true);
    if (is_array($body) && isset($body['tipe'])) {
        $slug = (string) $body['tipe'];
    }
}

$slug = trim($slug);
if ($slug === '') {
    if (wantsJson()) {
        sendJson(['error' => 'Parameter tipe kamar wajib diisi'], 400);
    }
    header('Location: /cek-kamar.php?tipe=standard');
    exit;
}

$pdo = getPdo();
$stmt = $pdo->prepare('SELECT slug, name, available_count, price_per_night FROM rooms WHERE slug = :slug');
$stmt->execute(['slug' => $slug]);
$room = $stmt->fetch();

if ($room === false) {
    if (wantsJson()) {
        sendJson(['error' => 'Kamar tidak ditemukan'], 404);
    }
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>404</h1><p>Kamar tidak ditemukan.</p>';
    exit;
}

if (wantsJson()) {
    sendJson([
        'slug'      => $room['slug'],
        'nama'      => $room['name'],
        'tersedia'  => (int) $room['available_count'],
        'bisa_pesan' => $room['available_count'] > 0,
        'harga'     => (int) $room['price_per_night'],
    ]);
}

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ketersediaan <?= htmlspecialchars($room['name'], ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>
    <h1><?= htmlspecialchars($room['name'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p>Status: <strong><?= $room['available_count'] > 0 ? 'Tersedia (' . (int) $room['available_count'] . ' kamar)' : 'Penuh' ?></strong></p>
    <p>Tarif per malam: Rp <?= number_format((int) $room['price_per_night'], 0, ',', '.') ?></p>
</body>
</html>
```

Cara menjalankan:
```powershell
php -S localhost:8000 -t fase5/49-request-response
```
Lalu uji:
- HTML di browser: `http://localhost:8000/cek-kamar.php?tipe=suite`
- JSON lewat browser / curl: `http://localhost:8000/cek-kamar.php?tipe=suite&format=json`
- Redirect otomatis jika tanpa parameter: `http://localhost:8000/cek-kamar.php`

---

## 6. Cek di Browser / Terminal / Database

1. **Tab Network di Chrome/Edge DevTools:**
   - Buka DevTools (`F12`) → pilih tab **Network**.
   - Akses `http://localhost:8000/cek-kamar.php?tipe=suite&format=json`.
   - Klik item `cek-kamar.php` di daftar Network:
     - Di tab **Headers**: pastikan `Status Code` bernilai `200 OK` dan `Response Headers` berisi `Content-Type: application/json; charset=utf-8`.
     - Di tab **Preview / Response**: pastikan muncul JSON rapi, bukan tag HTML.
   - Uji kasus error (`?tipe=ngawur&format=json`) dan pastikan status di tab Network berwarna merah dengan kode `404 Not Found`.
2. **Uji `POST` JSON lewat terminal (PowerShell):**
   ```powershell
   Invoke-RestMethod -Uri "http://localhost:8000/cek-kamar.php?format=json" -Method Post -ContentType "application/json" -Body '{"tipe":"deluxe"}'
   ```
3. **Cek isi tabel di PostgreSQL:**
   ```sql
   SELECT * FROM rooms;
   ```

---

## 7. Kesalahan Umum

### 1. Output Sebelum `header()` (Headers Already Sent)
```php
// SALAH: Ada spasi atau HTML sebelum <?php atau echo sebelum header()
?>
<?php
header('Content-Type: application/json');
```
- **Gejala:** Muncul warning `Cannot modify header information - headers already sent` dan header tidak berubah.
- **Penyebab:** PHP langsung mengirim header HTTP saat ada output pertama (termasuk baris kosong atau BOM UTF-8).
- **Versi Benar:** Pastikan `<?php` berada di baris 1 kolom 1 tanpa spasi sebelumnya, dan panggil semua `header()` / `http_response_code()` sebelum `echo` atau HTML apa pun.

### 2. Lupa `exit;` Setelah Redirect
```php
// SALAH
if (!$sudahLogin) {
    header('Location: /login.php');
}
echo 'Data rahasia admin!';
```
- **Gejala:** Browser memang pindah ke `/login.php`, tapi jika diperiksa pakai `curl` atau tool HTTP, body halaman tetap berisi `"Data rahasia admin!"`.
- **Penyebab:** `header('Location: ...')` hanya menempelkan header, tidak menghentikan eksekusi skrip PHP.
- **Versi Benar:**
```php
if (!$sudahLogin) {
    header('Location: /login.php');
    exit;
}
```

### 3. Mengira JSON dari `fetch()` Masuk ke `$_POST`
```php
// SALAH saat client mengirim Content-Type: application/json
$tipe = $_POST['tipe'] ?? ''; // Selalu kosong!
```
- **Gejala:** `$tipe` selalu bernilai string kosong meskipun di tab Network Payload terlihat data JSON terkirim.
- **Penyebab:** PHP hanya mem-parsing `application/x-www-form-urlencoded` dan `multipart/form-data` ke `$_POST`.
- **Versi Benar:** Baca dari `file_get_contents('php://input')` lalu `json_decode(..., true)`.

---

## 8. Keamanan dan Keterkaitan

- **Open Redirect:** Jangan pernah langsung memasukkan input user ke header `Location` tanpa validasi, misalnya `header('Location: ' . $_GET['next'])`. Penyerang bisa membuat link phising seperti `https://webkamu.com/go.php?next=https://situs-palsu.com`. **Pertahanan:** Gunakan daftar rute internal yang diizinkan (*whitelist*) atau pastikan URL tujuan hanya path relatif yang valid.
- **XSS pada Output JSON/HTML:** Jika mengembalikan JSON, selalu set `Content-Type: application/json`. Jika mengembalikan HTML, selalu bungkus output teks dari database/user dengan `htmlspecialchars()`.
- **Keterkaitan:** Pemahaman Request dan Response ini menjadi fondasi langsung untuk **materi 50 (HTTP Methods)** dan nantinya di **Fase 6 (Laravel)** menjadi objek `Illuminate\Http\Request` dan `response()->json()`, serta di **Fase 8 (REST API)** yang akan dikonsumsi oleh aplikasi React.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Layanan konversi mata uang sederhana (`/konversi.php`).

1. **Level 1 (Mudah):** Buat file `konversi.php` yang menerima query `?jumlah=100&ke=USD` lewat GET, mengatur `Content-Type: application/json`, dan mengembalikan JSON hasil konversi (asumsikan `1 USD = 16000 IDR`, `1 EUR = 17500 IDR`).
2. **Level 2 (Sedang):** Tambahkan validasi: jika `jumlah` <= 0 atau mata uang `ke` bukan `USD`/`EUR`, kembalikan status code `400` dengan pesan JSON error yang jelas.
3. **Level 3 (Menantang):** Ubah agar endpoint mendukung dua mode:
   - Jika request adalah `POST` dengan JSON body (`{"jumlah": 320000, "ke": "USD"}`), baca lewat `php://input` dan kembalikan JSON.
   - Jika request adalah `GET` tanpa parameter `format=json`, tampilkan halaman HTML sederhana (dan jika query `redirect=1` dikirim, redirect ke `https://www.bi.go.id` tidak dilakukan, melainkan redirect ke `?jumlah=160000&ke=USD` dengan `exit`).

<details>
<summary>Petunjuk (Hint)</summary>

- Gunakan `$_SERVER['REQUEST_METHOD']` untuk membedakan `GET` dan `POST`.
- Gunakan `match ($ke)` di PHP 8 untuk memetakan kurs mata uang dengan rapi.
- Jangan lupa `http_response_code(400)` saat input tidak valid.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

```php
<?php

declare(strict_types=1);

$rates = [
    'USD' => 16000,
    'EUR' => 17500,
];

if (isset($_GET['redirect']) && $_GET['redirect'] === '1') {
    header('Location: /konversi.php?jumlah=160000&ke=USD');
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$input = $_GET;

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '{}', true);
    $input = is_array($decoded) ? $decoded : [];
}

$jumlah = isset($input['jumlah']) ? (float) $input['jumlah'] : 0.0;
$ke = strtoupper(trim((string) ($input['ke'] ?? '')));

if ($jumlah <= 0 || !isset($rates[$ke])) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error' => 'Jumlah harus lebih dari 0 dan mata uang harus USD atau EUR',
    ], JSON_THROW_ON_ERROR);
    exit;
}

$hasil = round($jumlah / $rates[$ke], 2);

if ($method === 'POST' || ($_GET['format'] ?? '') === 'json') {
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'jumlah_idr' => $jumlah,
        'mata_uang'  => $ke,
        'hasil'      => $hasil,
    ], JSON_THROW_ON_ERROR);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
echo '<p>Rp ' . number_format($jumlah, 0, ',', '.') . ' = ' . $hasil . ' ' . htmlspecialchars($ke, ENT_QUOTES, 'UTF-8') . '</p>';
```

</details>

---

## 10. Cek Pemahaman

1. Kenapa kita tetap harus menulis `exit;` tepat setelah `header('Location: /login.php');`?
2. Jika frontend React mengirim `fetch('/api.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({id: 5}) })`, apakah `$_POST['id']` berisi `5`? Jelaskan alasannya.
3. Apa penyebab munculnya error `Cannot modify header information - headers already sent`?
4. Mengapa mengembalikan status code `404` atau `400` lebih baik daripada selalu mengembalikan `200 OK` dengan teks `{"error": "..."}`?
5. **Jelaskan dengan kata-katamu sendiri:** Apa perbedaan antara HTTP Request dan HTTP Response, serta peran `Content-Type` di dalamnya?

---

## 11. Ringkasan Cepat

- **Request** masuk ke PHP lewat `$_GET`, `$_POST`, `$_SERVER`, dan `php://input` (untuk JSON mentah).
- **Response** dikendalikan lewat `http_response_code()`, `header()`, dan output (`echo`).
- Selalu panggil `header()` dan `http_response_code()` **sebelum** ada output apa pun ke browser.
- Gunakan `header('Content-Type: application/json; charset=utf-8')` saat mengirim JSON.
- Wajib tulis `exit;` setelah `header('Location: ...')` agar skrip berhenti seketika.
- Pakai `file_get_contents('php://input')` + `json_decode(..., true)` untuk membaca body JSON.
- Tab **Network** di DevTools adalah sahabat terbaik untuk memverifikasi status code, header, dan payload.

---

**Materi berikutnya:** [50. HTTP Methods: GET dan POST](50-http-methods-get-dan-post.md) — setelah paham bentuk umum Request & Response, sekarang kita bedah aturan pakai method GET, POST, serta trik *method spoofing* untuk form HTML.
