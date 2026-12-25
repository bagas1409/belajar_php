# Pertemuan 3: Hapus Data (Delete / `DELETE`)

> **Bobot Pertemuan:** 15% — Mengirim ID lewat URL (`$_GET`), menghapus 1 baris spesifik, dan memberi umpan balik.  
> **File terkait:** `koneksi.php` (`function hapus`) & `hapus.php`

---

## Target Paham Pertemuan Ini
1. Paham cara mengirim data lewat URL: `hapus.php?id=5` dan membacanya di PHP dengan `$_GET["id"]`.
2. Paham wajibnya klausa **`WHERE id = $id`** pada `DELETE` (tanpa `WHERE`, seluruh tabel terhapus!).
3. Paham kenapa `$lanjut = true;` butuh `= true` (menulis `$lanjut;` saja tidak membuat variabelnya dianggap ada oleh `isset()`).

---

## 1. Link Hapus di `dashboard.php`

```html
<a href="hapus.php?id=<?= (int) $tabel['id'] ?>"
   onclick="return confirm('Yakin hapus data ini?')"
   class="text-red-600 hover:underline font-medium">
   Hapus
</a>
```

---

## 2. Fungsi `hapus($id)` di `koneksi.php`

```php
function hapus($id)
{
    global $conn;
    $id = (int) $id; // Paksa jadi angka bulat agar aman
    $result = pg_query($conn, "DELETE FROM mahasiswa WHERE id = $id");

    if (!$result) {
        return 0;
    }
    return pg_affected_rows($result);
}
```

---

## 3. Logika di `hapus.php`

```php
<?php
require __DIR__ . '/koneksi.php';

$id = $_GET["id"] ?? 0;

if (hapus($id) > 0) {
    $lanjut = true;
} else {
    $noo = true;
}
?>
```

---

## Latihan Mandiri Pertemuan 3
1. Coba buka `hapus.php` tanpa `?id=...` — pastikan tidak muncul error karena sudah ada `?? 0`.
2. Ganti teks `"berhasil ditambah"` di `hapus.php` menjadi `"berhasil dihapus"`.
