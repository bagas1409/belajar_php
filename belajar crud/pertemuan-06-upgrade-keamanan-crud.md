# Pertemuan 6: Upgrade Keamanan CRUD (Prepared Statements & Session)

> **Bobot Pertemuan:** 20% — Mengubah CRUD latihanmu dari "asal jalan" menjadi **aman dari serangan nyata** (SQL Injection, XSS, akses tanpa login, & kirim ulang saat refresh).  
> **File terkait:** Semua file di `php/login/`

---

## Target Paham Pertemuan Ini
1. **Anti SQL Injection:** Mengganti penggabungan string `'$nama'` dengan **`pg_query_params()`** (atau `PDO` prepared statements).
2. **Anti-XSS:** Menaruh `htmlspecialchars()` saat **menampilkan** data di HTML (`dashboard.php`, `ubah.php`), bukan cuma saat menyimpan.
3. **Pola Post/Redirect/Get (PRG):** Setelah `tambah()` / `ubah()` / `hapus()` sukses, lakukan `header("Location: dashboard.php"); exit;` supaya menekan `F5` tidak mengirim ulang data!
4. **Proteksi Halaman (`session_start()`):** Agar orang tidak bisa langsung menembak URL `dashboard.php` tanpa melewati `login.php`.

---

## 1. Upgrade `koneksi.php` dengan `pg_query_params()`

Perhatikan betapa bersih dan amannya saat tidak lagi menyisipkan `'$nama'` ke dalam string SQL (nama seperti `Ma'ruf` tidak akan bikin error lagi!):

```php
function tambah($data)
{
    global $conn;
    $query = "INSERT INTO mahasiswa (nama, npm, prodi, fakultas)
              VALUES ($1, $2, $3, $4)";

    $result = pg_query_params($conn, $query, [
        trim($data["nama"] ?? ''),
        trim($data["npm"] ?? ''),
        trim($data["prodi"] ?? ''),
        trim($data["fakultas"] ?? ''),
    ]);

    return $result ? pg_affected_rows($result) : 0;
}

function ubah($data)
{
    global $conn;
    $query = "UPDATE mahasiswa
              SET nama = $1, npm = $2, prodi = $3, fakultas = $4
              WHERE id = $5";

    $result = pg_query_params($conn, $query, [
        trim($data["nama"] ?? ''),
        trim($data["npm"] ?? ''),
        trim($data["prodi"] ?? ''),
        trim($data["fakultas"] ?? ''),
        (int) ($data["id"] ?? 0),
    ]);

    return $result ? pg_affected_rows($result) : 0;
}
```

---

## 2. Kunci Halaman dengan Session (`session_start()`)

Di **`login.php`** (saat login sukses):
```php
session_start();
$_SESSION["login"] = true;
header("Location: dashboard.php");
exit;
```

Di paling atas **`dashboard.php`**, **`tambah.php`**, **`ubah.php`**, **`hapus.php`**:
```php
session_start();
if (!isset($_SESSION["login"])) {
    header("Location: login.php");
    exit;
}
```

---

## Daftar Periksa Lulus CRUD PHP + PostgreSQL
- [ ] Bisa menampilkan data (`SELECT`) dari PostgreSQL ke tabel HTML.
- [ ] Bisa menambah data (`INSERT`) tanpa menyertakan kolom `id`.
- [ ] Bisa menghapus data (`DELETE`) dengan `WHERE id = ...`.
- [ ] Bisa mengubah data (`UPDATE`) dengan `SET ... WHERE id = ...` + `<input type="hidden" name="id" value="...">`.
- [ ] Sudah mengamankan query dengan `pg_query_params()` dan halaman dengan `session_start()`.
