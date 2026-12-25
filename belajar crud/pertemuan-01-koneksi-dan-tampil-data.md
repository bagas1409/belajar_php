# Pertemuan 1: Koneksi PostgreSQL & Tampil Data (Read)

> **Bobot Pertemuan:** 15% — Membangun jembatan dari PHP ke PostgreSQL dan menampilkan data ke tabel HTML.  
> **File terkait:** `koneksi.php` & `dashboard.php`

---

## Target Paham Pertemuan Ini
1. Bisa menyambungkan PHP ke database PostgreSQL (`students`) memakai `pg_connect()`.
2. Paham kenapa butuh `global $conn;` di dalam `function query($query)`.
3. Paham alur `pg_query()` → `pg_fetch_assoc()` → array `$tabels[]` → `return $tabels;`.
4. Bisa menampilkan array `$mahasiswa` ke tabel HTML (`<table>`, `<thead>`, `<tbody>`, `<tr>`, `<td>`) dengan `foreach`.

---

## 1. Kode Inti `koneksi.php` (Bagian Read)

```php
<?php
$conn = pg_connect("host=localhost port=5432 dbname=students user=postgres password=bagas");

function query($query)
{
    global $conn; // Ambil $conn dari luar fungsi
    $result = pg_query($conn, $query);
    $tabels = [];

    while ($tabel = pg_fetch_assoc($result)) {
        $tabels[] = $tabel; // Masukkan tiap baris ke array
    }

    return $tabels;
}
```

**Kenapa harus ada `global $conn;`?**  
Di PHP, fungsi punya ruang tertutup (*local scope*). Tanpa `global $conn;`, variabel `$conn` di dalam `function query()` dianggap tidak ada.

---

## 2. Kode Inti `dashboard.php`

```php
<?php
require __DIR__ . '/koneksi.php';
$mahasiswa = query("SELECT * FROM mahasiswa");
?>
```
Lalu di dalam `<tbody>`:
```php
<?php $i = 1; ?>
<?php foreach ($mahasiswa as $tabel) : ?>
    <tr class="hover:bg-slate-50">
        <td class="px-4 py-3"><?= $i; ?></td>
        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($tabel["nama"]) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($tabel["npm"]) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($tabel["prodi"]) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($tabel["fakultas"]) ?></td>
        <td class="px-4 py-3 flex gap-2">
            <a href="ubah.php?id=<?= (int) $tabel['id'] ?>">Edit</a>
            <a href="hapus.php?id=<?= (int) $tabel['id'] ?>">Hapus</a>
        </td>
    </tr>
    <?php $i++; ?>
<?php endforeach; ?>
```

---

## Latihan Mandiri Pertemuan 1
1. Ubah query menjadi `"SELECT * FROM mahasiswa ORDER BY id ASC"` agar urutan baris selalu rapi setelah diedit.
2. Cek dengan `var_dump($mahasiswa); die;` di bawah baris 3 untuk melihat bentuk array aslinya, lalu hapus kembali.
