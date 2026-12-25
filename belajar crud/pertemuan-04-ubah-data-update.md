# Pertemuan 4: Ubah Data (Update / `UPDATE`)

> **Bobot Pertemuan:** 20% — Mengisi form dengan data lama dari database, mengirim ID tersembunyi, dan menjalankan query `UPDATE`.  
> **File terkait:** `koneksi.php` (`function ubah`) & `ubah.php`

---

## Target Paham Pertemuan Ini
1. Paham alur 2 tahap halaman Edit: buka via `GET` (`?id=5`) untuk menampilkan data lama, lalu kirim via `POST` untuk menyimpan perubahan.
2. Paham fungsi `<input type="hidden" name="id" value="<?= $mhs['id'] ?>">` (dan jangan pernah lupa atribut `value="..."`!).
3. Paham perbedaan sintaks SQL **`UPDATE`** vs `INSERT`: `UPDATE` memakai `SET kolom = 'nilai'` (bukan `VALUES`) dan `WHERE` di paling akhir.

---

## 1. Fungsi `ubah($data)` di `koneksi.php`

```php
function ubah($data)
{
    global $conn;

    $id       = (int) $data["id"];
    $nama     = htmlspecialchars($data["nama"]);
    $npm      = htmlspecialchars($data["npm"]);
    $prodi    = htmlspecialchars($data["prodi"]);
    $fakultas = htmlspecialchars($data["fakultas"]);

    $query = "UPDATE mahasiswa SET
                nama = '$nama',
                npm = '$npm',
                prodi = '$prodi',
                fakultas = '$fakultas'
              WHERE id = $id";

    $result = pg_query($conn, $query);
    if (!$result) {
        return 0;
    }
    return pg_affected_rows($result);
}
```

---

## 2. Logika di `ubah.php`

```php
<?php
require __DIR__ . '/koneksi.php';

$id = (int) ($_GET["id"] ?? 0);
$mhs = query("SELECT * FROM mahasiswa WHERE id = $id")[0] ?? null;

if (!$mhs) {
    die("Data mahasiswa tidak ditemukan.");
}

if (isset($_POST["submit"])) {
    if (ubah($_POST) > 0) {
        $lanjut = true;
        // Ambil ulang data terbaru agar isi input langsung ter-update
        $mhs = query("SELECT * FROM mahasiswa WHERE id = $id")[0];
    } else {
        $gagal = true;
    }
}
?>
```
Di dalam `<form action="" method="post">`:
```html
<input type="hidden" name="id" value="<?= (int) $mhs['id']; ?>">
<input type="text" name="nama" required value="<?= htmlspecialchars($mhs['nama']); ?>">
<!-- Ulangi untuk npm, prodi, fakultas -->
```

---

## Latihan Mandiri Pertemuan 4
1. Ubah 1 data mahasiswa dari `dashboard.php` → klik **Edit** → ubah prodi → klik **Ubah** → pastikan data di form dan di `dashboard.php` ikut berubah.
