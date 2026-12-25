# Pertemuan 2: Tambah Data (Create / `INSERT`)

> **Bobot Pertemuan:** 15% — Menangkap data form `POST` dan menyimpannya ke PostgreSQL dengan benar.  
> **File terkait:** `koneksi.php` (`function tambah`) & `tambah.php`

---

## Target Paham Pertemuan Ini
1. Paham cara kerja `<form action="" method="post">` dan `name="..."` pada tiap `<input>` serta `<button name="submit">`.
2. Paham perbedaan `INSERT` di PostgreSQL vs MySQL: **wajib** tulis daftar kolom `(nama, npm, prodi, fakultas)` tanpa `id` dan **jangan** kirim `''` untuk `id`.
3. Paham fungsi `pg_affected_rows($result)` (di PostgreSQL wajib menerima `$result`, bukan `$conn`).

---

## 1. Fungsi `tambah($data)` di `koneksi.php`

```php
function tambah($data)
{
    global $conn;

    $nama     = htmlspecialchars($data["nama"]);
    $npm      = htmlspecialchars($data["npm"]);
    $prodi    = htmlspecialchars($data["prodi"]);
    $fakultas = htmlspecialchars($data["fakultas"]);

    // Sebutkan nama kolom tanpa id agar PostgreSQL mengisi id otomatis!
    $query = "INSERT INTO mahasiswa (nama, npm, prodi, fakultas)
              VALUES ('$nama', '$npm', '$prodi', '$fakultas')";

    $result = pg_query($conn, $query);
    if (!$result) {
        return 0; // Pengaman jika query gagal
    }
    return pg_affected_rows($result); // Mengembalikan jumlah baris yang masuk (1)
}
```

---

## 2. Logika di `tambah.php`

```php
<?php
require __DIR__ . '/koneksi.php';

if (isset($_POST["submit"])) {
    if (tambah($_POST) > 0) {
        $lanjut = true; // Tampilkan notif berhasil hanya jika benar-benar > 0!
    } else {
        $gagal = true;
    }
}
?>
```

Di HTML, pastikan:
- Form memakai `action=""` dan `method="post"`.
- Setiap `<input>` punya atribut `name="nama"`, `name="npm"`, `name="prodi"`, `name="fakultas"`.
- Tombol punya `type="submit" name="submit"`.

---

## Latihan Mandiri Pertemuan 2
1. Pindahkan `$lanjut = true;` ke **dalam** `if (tambah($_POST) > 0)` jika sebelumnya masih di luar.
2. Tambahkan tombol "Kembali ke Dashboard" (`<a href="dashboard.php">`) di sebelah tombol Tambah.
