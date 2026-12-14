# 50. HTTP Methods: GET dan POST

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Di web, setiap permintaan (*request*) membawa kata kerja yang disebut **HTTP Method**, dan dua yang paling sering kamu temui di aplikasi web PHP adalah **GET** dan **POST**. Memilih method yang salah bukan sekadar masalah kerapian, melainkan bisa memicu bug fatal: misalnya tombol "Hapus Laporan" yang memakai link GET bisa tidak sengaja terklik oleh *crawler* mesin pencari atau memicu data terhapus dua kali saat halaman di-refresh.

Di sisi lain, form HTML standar hanya mendukung GET dan POST, padahal di REST API kita mengenal PUT, PATCH, dan DELETE. Materi ini menjelaskan kapan memakai GET, kapan memakai POST, bagaimana pola PRG mencegah pengiriman ganda, serta cara menyiasati keterbatasan form HTML sebelum nanti masuk ke Laravel.

---

## 2. Analogi Dunia Nyata

Bayangkan **papan pengumuman dan kotak saran di kantor kelurahan**.

Membaca papan pengumuman atau mencari nama di daftar warga tidak mengubah isi papan tersebut—kamu bisa melihatnya 10 kali tanpa efek samping. Itu adalah **GET**. Sebaliknya, memasukkan surat aduan baru ke dalam kotak saran mengubah kondisi di dalam kotak: ada surat baru yang masuk, dan kalau kamu memasukkannya dua kali, aduannya tercatat ganda. Itu adalah **POST**.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Melihat papan pengumuman / mencari data | **GET** (hanya membaca, bersifat aman) |
| Memasukkan surat ke kotak saran | **POST** (mengubah atau menambah data di server) |
| Melihat papan berkali-kali hasilnya sama | **Safe & Idempotent** |
| Nomor resi setelah memasukkan surat | **Pola PRG (Post/Redirect/Get)** agar tidak kirim ulang |
| Surat permohonan khusus ("Mohon hapus aduan #5") yang dimasukkan ke kotak yang sama | **Method Spoofing** (`_method=DELETE` di dalam POST) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / REST API | Di PHP + HTML Form | Catatan Perbedaan (SAMA / BERBEDA) |
| :--- | :--- | :--- |
| `fetch('/items', { method: 'GET' })` | `<form method="GET">` atau klik `<a href="...">` | **SAMA**: Data dikirim lewat URL query string (`?cari=jalan`). |
| `fetch('/items', { method: 'POST', body: ... })` | `<form method="POST">` | **SAMA**: Data dikirim lewat body HTTP, tidak muncul di URL. |
| `fetch('/items/1', { method: 'DELETE' })` | `<form method="POST">` + `<input type="hidden" name="_method" value="DELETE">` | **BERBEDA & MENJEBAK**: `<form method="DELETE">` di HTML **tidak berfungsi** dan otomatis dianggap `GET` oleh browser! |
| Router Express/REST (`app.post(...)`) | Cek `$_SERVER['REQUEST_METHOD'] === 'POST'` | **BERBEDA**: Di PHP native kita memeriksa method secara manual di dalam skrip. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Perjalanan Sebuah Request (Pola PRG: Post / Redirect / Get)

Tanpa PRG, menekan tombol **Refresh (`F5`)** setelah mengirim form POST akan memunculkan pop-up *"Confirm Form Resubmission"* dan mengirim data yang sama lagi ke database!

```text
[Browser] ──(1. POST /aduan.php)──► [PHP: Validasi & INSERT ke PostgreSQL]
                                                │
[Browser] ◄──(2. 302 Redirect: /aduan.php?ok=1)─┘ (lalu exit;)
    │
    └──(3. GET /aduan.php?ok=1)──► [PHP: SELECT daftar aduan]
                                                │
[Browser] ◄──(4. 200 OK HTML)───────────────────┘
(Sekarang kalau user menekan F5, browser hanya mengulang langkah 3 GET, bukan POST!)
```

### 4.2 Aman (*Safe*) vs Idempoten (*Idempotent*)

- **Aman (Safe):** Request hanya membaca data dan tidak mengubah state server (contoh: `GET`).
- **Idempoten (Idempotent):** Jika dijalankan 1 kali atau 10 kali berturut-turut, hasil akhir kondisi server tetap sama.
  - `GET`: Aman dan Idempoten.
  - `POST`: **Tidak** aman dan **tidak** idempoten (mengirim 2x membuat 2 baris aduan baru).
  - `PUT` / `DELETE`: Tidak aman, tapi seharusnya Idempoten (menghapus ID 5 berkali-kali hasil akhirnya tetap ID 5 tidak ada).

### 4.3 Membaca `$_SERVER['REQUEST_METHOD']` dan Method Spoofing

Karena HTML `<form>` hanya mengenal `GET` dan `POST`, kita bisa meniru `PUT`, `PATCH`, atau `DELETE` dengan *hidden input* bernama `_method`:

```php
<?php

declare(strict_types=1);

function getHttpMethod(): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if ($method === 'POST' && isset($_POST['_method'])) {
        $spoofed = strtoupper(trim((string) $_POST['_method']));
        if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
            return $spoofed;
        }
    }

    return $method;
}
```

Penjelasan:
- Kita memeriksa apakah request aslinya `POST` terlebih dahulu.
- Jika ada `$_POST['_method']` dan nilainya termasuk dalam daftar putih `['PUT', 'PATCH', 'DELETE']`, fungsi mengembalikan method tersebut.
- Pola persis seperti inilah yang dipakai oleh Laravel (`@method('DELETE')` di Blade).

---

## 5. Studi Kasus Utama: Sistem Pengaduan Warga

Kantor kelurahan membuat halaman pengaduan warga (`/aduan.php`). Warga dapat:
1. Mencari aduan berdasarkan kata kunci menggunakan **GET** (`?q=lampu`).
2. Mengirim aduan baru menggunakan **POST** + pola **PRG**.
3. Menandai aduan selesai atau menghapus aduan menggunakan **Method Spoofing** (`_method=PATCH` / `_method=DELETE`) di dalam form POST.

Siapkan tabel PostgreSQL:
```sql
CREATE TABLE complaints (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    reporter_name VARCHAR(100) NOT NULL,
    title VARCHAR(150) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'baru',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

### Versi Dasar (Memisahkan GET dan POST)

Simpan di `fase5/50-http-methods/dasar.php`:

```php
<?php

declare(strict_types=1);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $judul = trim($_POST['judul'] ?? '');

    if ($nama !== '' && $judul !== '') {
        // Di versi rapi kita simpan ke PostgreSQL
        header('Location: /dasar.php?sukses=1');
        exit;
    }
    $error = 'Nama dan judul wajib diisi.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pengaduan Dasar</title></head>
<body>
    <?php if (isset($_GET['sukses'])): ?>
        <p style="color: green;">Aduan berhasil dikirim!</p>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <p style="color: red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="POST" action="/dasar.php">
        <input type="text" name="nama" placeholder="Nama Pelapor" required>
        <input type="text" name="judul" placeholder="Judul Aduan" required>
        <button type="submit">Kirim Aduan</button>
    </form>
</body>
</html>
```

> **Tebak dulu:**
> 1. Setelah mengirim form di atas lalu menekan tombol Refresh (`F5`), apakah browser memunculkan peringatan *Confirm Form Resubmission*?
> 2. Kenapa form pencarian sebaiknya memakai `method="GET"` alih-alih `method="POST"`?
>
> **Jawaban:**
> 1. Tidak, karena setelah `POST` server melakukan `Redirect` ke `/dasar.php?sukses=1` sehingga request terakhir browser adalah `GET`.
> 2. Karena pencarian hanya membaca data (`safe`), dan dengan `GET` hasil pencarian bisa di-*bookmark* atau dibagikan lewat URL.

### Versi Lebih Rapi (PostgreSQL + PDO + Search GET + PRG + Method Spoofing)

Simpan di `fase5/50-http-methods/aduan.php`:

```php
<?php

declare(strict_types=1);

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

function resolveMethod(): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST' && isset($_POST['_method'])) {
        $spoofed = strtoupper(trim((string) $_POST['_method']));
        if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
            return $spoofed;
        }
    }
    return $method;
}

$method = resolveMethod();
$error = '';

if ($method === 'POST') {
    $nama = trim((string) ($_POST['reporter_name'] ?? ''));
    $judul = trim((string) ($_POST['title'] ?? ''));

    if ($nama === '' || $judul === '') {
        $error = 'Nama pelapor dan judul aduan wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO complaints (reporter_name, title) VALUES (:name, :title)'
        );
        $stmt->execute(['name' => $nama, 'title' => $judul]);
        header('Location: /aduan.php?msg=created');
        exit;
    }
} elseif ($method === 'PATCH') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("UPDATE complaints SET status = 'selesai' WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }
    header('Location: /aduan.php?msg=updated');
    exit;
} elseif ($method === 'DELETE') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('DELETE FROM complaints WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
    header('Location: /aduan.php?msg=deleted');
    exit;
}

// Bagian GET: ambil daftar aduan (mendukung filter pencarian ?q=...)
$keyword = trim((string) ($_GET['q'] ?? ''));
if ($keyword !== '') {
    $stmt = $pdo->prepare(
        'SELECT id, reporter_name, title, status, created_at
         FROM complaints
         WHERE title ILIKE :q OR reporter_name ILIKE :q
         ORDER BY id DESC'
    );
    $stmt->execute(['q' => '%' . $keyword . '%']);
} else {
    $stmt = $pdo->query(
        'SELECT id, reporter_name, title, status, created_at FROM complaints ORDER BY id DESC'
    );
}
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Sistem Pengaduan Warga</title></head>
<body>
    <h1>Sistem Pengaduan Warga</h1>

    <?php if (isset($_GET['msg'])): ?>
        <p style="color: green;">Aksi berhasil (<?= htmlspecialchars($_GET['msg'], ENT_QUOTES, 'UTF-8') ?>).</p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <!-- Form Pencarian memakai GET -->
    <form method="GET" action="/aduan.php">
        <input type="text" name="q" value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari aduan...">
        <button type="submit">Cari</button>
        <?php if ($keyword !== ''): ?><a href="/aduan.php">Reset</a><?php endif; ?>
    </form>

    <hr>

    <!-- Form Tambah Aduan memakai POST -->
    <form method="POST" action="/aduan.php">
        <input type="text" name="reporter_name" placeholder="Nama Warga" required>
        <input type="text" name="title" placeholder="Isi Aduan Singkat" required>
        <button type="submit">Kirim Aduan</button>
    </form>

    <hr>

    <ul>
        <?php foreach ($complaints as $item): ?>
            <li>
                <strong><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                oleh <?= htmlspecialchars($item['reporter_name'], ENT_QUOTES, 'UTF-8') ?>
                [<?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>]

                <?php if ($item['status'] !== 'selesai'): ?>
                    <form method="POST" action="/aduan.php" style="display:inline;">
                        <input type="hidden" name="_method" value="PATCH">
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button type="submit">Tandai Selesai</button>
                    </form>
                <?php endif; ?>

                <form method="POST" action="/aduan.php" style="display:inline;">
                    <input type="hidden" name="_method" value="DELETE">
                    <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                    <button type="submit">Hapus</button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</body>
</html>
```

Jalankan dengan:
```powershell
php -S localhost:8000 -t fase5/50-http-methods
```

---

## 6. Cek di Browser / Terminal / Database

1. **DevTools Network:**
   - Centang **Preserve log** di tab Network agar log POST tidak hilang saat redirect.
   - Kirim aduan baru: kamu akan melihat 2 baris request berurutan: `POST /aduan.php` (status `302`) diikuti `GET /aduan.php?msg=created` (status `200`).
   - Klik `POST /aduan.php` → lihat tab **Payload** untuk melihat `reporter_name`, `title`, atau `_method: DELETE`.
2. **PostgreSQL (`psql`):**
   ```sql
   SELECT id, reporter_name, title, status FROM complaints ORDER BY id DESC;
   ```

---

## 7. Kesalahan Umum

### 1. Memakai Link `<a>` (GET) untuk Menghapus Data
```html
<!-- SALAH: Berbahaya! -->
<a href="/hapus-aduan.php?id=5">Hapus</a>
```
- **Gejala:** Data bisa terhapus tiba-tiba oleh *link prefetcher* browser atau ekstensi pemeriksa tautan.
- **Penyebab:** Request `GET` seharusnya *safe* (tidak mengubah data).
- **Versi Benar:** Selalu gunakan `<form method="POST">` (dengan `_method=DELETE` dan token CSRF yang akan dipelajari di materi 54).

### 2. Menulis `method="DELETE"` di Tag `<form>`
```html
<!-- SALAH -->
<form method="DELETE" action="/aduan.php">
```
- **Gejala:** Ketika tombol diklik, server menerima request `GET`, bukan `DELETE`.
- **Penyebab:** Spesifikasi HTML hanya mendukung `GET` dan `POST` pada atribut `method` milik `<form>`.
- **Versi Benar:** Gunakan `method="POST"` dan tambahkan `<input type="hidden" name="_method" value="DELETE">`.

### 3. Mengirim Data Sensitif Lewat `GET`
```html
<!-- SALAH -->
<form method="GET" action="/login.php">
    <input type="password" name="password">
</form>
```
- **Gejala:** Password tampil jelas di address bar browser (`/login.php?password=rahasia`), tersimpan di riwayat browser, dan tercatat di log server.
- **Penyebab:** `GET` menempelkan seluruh isi form ke URL.
- **Versi Benar:** Gunakan `method="POST"` untuk data sensitif atau perubahan data.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Memisahkan aksi baca (`GET`) dan aksi ubah (`POST`) adalah pertahanan pertama agar operasi penting tidak bisa dipicu hanya lewat tag `<img src="/hapus?id=1">` atau klik link biasa. (Perlindungan penuh dari pemalsuan form lintas situs dilakukan dengan **CSRF token** di materi 54).
- **Keterkaitan:**
  - Di **Laravel (Fase 6)**, method spoofing dilakukan otomatis oleh directive Blade `@method('PUT')` atau `@method('DELETE')`.
  - Di **REST API (Fase 8)** yang dikonsumsi React lewat `fetch()`, kamu tidak perlu method spoofing karena JavaScript bisa langsung mengirim `method: 'PUT'`, `PATCH`, atau `DELETE` secara native.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi daftar tugas harian (*To-Do List*) di `/todo.php` (boleh pakai tabel `todos (id, task, is_done)` di PostgreSQL).

1. **Level 1 (Mudah):** Buat form `POST` untuk menambah tugas baru dan tampilkan daftar tugas dengan `GET`.
2. **Level 2 (Sedang):** Terapkan pola **PRG** setelah menambah tugas agar menekan `F5` tidak menambah tugas yang sama dua kali, dan tambahkan form pencarian `GET` (`?cari=...`).
3. **Level 3 (Menantang):** Tambahkan fitur ubah status selesai/belum selesai menggunakan method spoofing `_method=PATCH`, serta fitur hapus tugas menggunakan `_method=DELETE`.

<details>
<summary>Petunjuk (Hint)</summary>

- Buat fungsi pembantu `resolveMethod()` seperti pada studi kasus.
- Pada `PATCH`, kamu bisa membalik nilai boolean di PostgreSQL dengan `UPDATE todos SET is_done = NOT is_done WHERE id = :id`.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

```php
<?php

declare(strict_types=1);

$pdo = new PDO('pgsql:host=127.0.0.1;port=5432;dbname=belajar_web', 'postgres', 'postgres', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'POST' && in_array(strtoupper($_POST['_method'] ?? ''), ['PATCH', 'DELETE'], true)) {
    $method = strtoupper($_POST['_method']);
}

if ($method === 'POST') {
    $task = trim((string) ($_POST['task'] ?? ''));
    if ($task !== '') {
        $stmt = $pdo->prepare('INSERT INTO todos (task) VALUES (:task)');
        $stmt->execute(['task' => $task]);
    }
    header('Location: /todo.php');
    exit;
}

if ($method === 'PATCH') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('UPDATE todos SET is_done = NOT is_done WHERE id = :id');
    $stmt->execute(['id' => $id]);
    header('Location: /todo.php');
    exit;
}

if ($method === 'DELETE') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare('DELETE FROM todos WHERE id = :id');
    $stmt->execute(['id' => $id]);
    header('Location: /todo.php');
    exit;
}

$cari = trim((string) ($_GET['cari'] ?? ''));
$stmt = $pdo->prepare('SELECT id, task, is_done FROM todos WHERE task ILIKE :q ORDER BY id DESC');
$stmt->execute(['q' => '%' . $cari . '%']);
$todos = $stmt->fetchAll();
```

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara method HTTP yang **safe** dan yang **idempotent**? Beri masing-masing contohnya.
2. Mengapa tombol "Hapus Data" tidak boleh dibuat memakai tag `<a href="/hapus.php?id=10">`?
3. Apa yang terjadi di browser jika setelah memproses `POST`, server langsung mencetak HTML tanpa `header('Location: ...')` lalu pengguna menekan `F5`?
4. Bagaimana cara mengirim simulasi `PATCH` atau `DELETE` dari form HTML biasa?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan sebaiknya kita memakai `GET` dan kapan harus memakai `POST`?

---

## 11. Ringkasan Cepat

- **GET**: hanya untuk membaca/mencari data (*safe*), parameter tampil di URL, bisa di-bookmark.
- **POST**: untuk membuat atau mengubah data, parameter ada di body HTTP, tidak tampil di URL.
- Gunakan **PRG (Post → Redirect → Get)** agar refresh browser (`F5`) tidak mengirim ulang form POST.
- HTML `<form>` hanya mendukung `GET` dan `POST`; gunakan `<input type="hidden" name="_method" value="DELETE">` untuk **method spoofing**.
- Selalu periksa `$_SERVER['REQUEST_METHOD']` sebelum memproses aksi perubahan data.

---

**Materi berikutnya:** [51. Session dan Cookies](51-session-dan-cookies.md) — setelah mengerti cara request dan response berpindah, kita perlu cara agar server "mengingat" pengguna di antara request yang terpisah.
