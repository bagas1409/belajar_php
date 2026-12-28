# Pertemuan 3: Hapus Data (Delete / `DELETE`)

> **Bobot Pertemuan:** 15% — Mengirim ID baris yang dipilih lewat URL (`$_GET`), menghapusnya di PostgreSQL, dan mengembalikan status ke layar.  
> **File proyekmu:** [koneksi.php](../php/login/koneksi.php), [dashboard.php](../php/login/dashboard.php), & [hapus.php](../php/login/hapus.php)

---

## 1. Gambaran Besar

Saat melihat tabel di `dashboard.php`, setiap baris punya tombol **Hapus**. Bagaimana `hapus.php` tahu **mahasiswa mana** yang harus dihapus dari sekian banyak baris di tabel? Jawabannya: kita menempelkan **`id` mahasiswa tersebut di ujung URL link** (`hapus.php?id=30`), lalu `hapus.php` menangkapnya lewat `$_GET["id"]`. Tanpa paham alur `?id=...` dan pengamanan `WHERE id = $id`, kamu bisa salah menghapus seluruh isi tabel atau kena error tipe data.

---

## 2. Analogi Dunia Nyata

Bayangkan **penghapusan arsip berdasarkan nomor map**:
- Di papan daftar (`dashboard.php`), setiap baris punya stiker alamat kecil bertuliskan nomor mapnya (`?id=30`).
- Saat kamu klik **Hapus** di baris Bagas, kamu berjalan ke loket penghapusan (`hapus.php`) sambil membawa nomor map `30` di tangan (`$_GET["id"]`).
- Petugas (`hapus($id)`) memastikan nomor itu benar-benar angka (`(int) $id`), lalu mencari **hanya** map nomor `30` (`WHERE id = 30`) dan membuangnya—bukan membakar seluruh lemari arsip!

---

## 3. Perjalanan Request (Klik Hapus di Baris `id = 30`)

```text
[1. Di dashboard.php, user klik <a href="hapus.php?id=30">Hapus</a>]
   │
   ▼  Browser mengirim GET /login/hapus.php?id=30
[hapus.php]
   ├──▶ Baca $_GET["id"] (nilainya "30")
   ├──▶ Panggil hapus($id) di koneksi.php
   │       └──▶ DELETE FROM mahasiswa WHERE id = 30
   │       └──▶ pg_affected_rows($result) mengembalikan 1
   └──▶ Karena 1 > 0 -> $lanjut = true -> tampilkan pesan "berhasil dihapus" + link ke dashboard.php
```

---

## 4. Bedah Kode Baris per Baris ("Ini Kode Apaan?")

### A. Link di `dashboard.php`

```html
<a href="hapus.php?id=<?= (int) $tabel['id'] ?>"
   onclick="return confirm('Yakin ingin menghapus data ini?')"
   class="text-red-600 hover:underline font-medium">
   Hapus
</a>
```
- **`hapus.php?id=<?= (int) $tabel['id'] ?>`**: Tanda `?` memulai parameter URL (*query string*). Setiap baris di `foreach` menghasilkan link dengan `id` berbeda (`?id=1`, `?id=2`, `?id=30`).
- **`onclick="return confirm(...)"`**: Pop-up konfirmasi JavaScript sederhana—kalau user klik **Cancel**, browser membatalkan perpindahan ke `hapus.php`.

### B. Fungsi `hapus($id)` di `koneksi.php`

```php
function hapus($id)
{
    global $conn;
    $id = (int) $id;
    $result = pg_query($conn, "DELETE FROM mahasiswa WHERE id = $id");

    if (!$result) {
        return 0;
    }
    return pg_affected_rows($result);
}
```
- **`$id = (int) $id;`**: Mengubah paksa apa pun dari URL menjadi **angka bulat** (*type casting*). Jika ada yang iseng mengetik `?id=abc` di address bar, `(int) "abc"` berubah jadi `0` sehingga PostgreSQL tidak error sintaks.
- **`WHERE id = $id`**: **Sangat kritis!** Tanpa `WHERE`, perintah `DELETE FROM mahasiswa` akan menghapus **semua** data di tabel!

### C. Logika di `hapus.php`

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
- **`$_GET["id"] ?? 0`**: Jika seseorang membuka `hapus.php` langsung tanpa `?id=...`, `?? 0` memberi nilai cadangan `0` agar tidak muncul warning *Undefined array key "id"*.
- **`$lanjut = true;` vs `$lanjut;`**: Wajib ditulis **`= true`**! Menulis `$lanjut;` saja tidak membuat variabelnya terisi, sehingga `if (isset($lanjut))` di HTML bawahnya akan selalu `false` (tidak pernah tampil!).

---

## 5. Tebak Dulu!

1. Jika kamu membuka `http://localhost:8000/login/hapus.php?id=99999` (ID tidak ada di tabel), apakah query `DELETE` error, atau mengembalikan angka berapa?
2. Mengapa di `hapus.php` tadi sempat gagal menampilkan pesan `"berhasil"` padahal di dalam `if (hapus($id) > 0)` sudah tertulis `$lanjut;`?

**Jawaban:**
1. **Tidak error!** Query tetap sah dijalankan oleh PostgreSQL, tetapi karena tidak ada baris yang cocok, `pg_affected_rows($result)` mengembalikan **`0`**, sehingga tampil pesan `"gagal"`.
2. Karena menulis `$lanjut;` **tanpa `= true;`**, sehingga `isset($lanjut)` tetap bernilai `false`.

---

## 6. Kesalahan Umum Pertemuan 3

1. **Menulis `$lanjut;` tanpa `= true;`** → Blok `<?php if (isset($lanjut)): ?>` tidak pernah tampil.
2. **Memakai `pg_affected_rows($conn)` di fungsi `hapus()`** → Error `TypeError` (harus `$result`).
3. **Lupa `return` sebelum `pg_affected_rows($result)`** → Fungsi mengembalikan `null`, sehingga `hapus($id) > 0` selalu salah.
4. **Lupa `WHERE id = $id` pada `DELETE`** → Seluruh isi tabel `mahasiswa` terhapus habis!

---

## 7. Latihan & Cek Pemahaman

**Cek Pemahaman:**
1. Dari mana `hapus.php` mendapatkan nilai `$_GET["id"]`?
2. Apa fungsi `(int) $id` sebelum menjalankan query `DELETE`?
3. Apa yang terjadi jika kamu menulis `DELETE FROM mahasiswa;` tanpa `WHERE`?

**Latihan Praktik:**
1. Tambahkan `onclick="return confirm('Yakin hapus?')"` pada tombol Hapus di `dashboard.php`.
2. Ubah teks `"berhasil ditambah"` di `hapus.php` menjadi `"berhasil dihapus"`, lalu uji menghapus 1 data dummy.
