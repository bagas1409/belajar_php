# Pertemuan 2: Tambah Data (Create / `INSERT`)

> **Bobot Pertemuan:** 15% — Menangkap ketikan user dari form HTML, mengirimkannya lewat `POST`, dan menyimpannya sebagai baris baru di PostgreSQL.  
> **File proyekmu:** [koneksi.php](../php/login/koneksi.php) & [tambah.php](../php/login/tambah.php)

---

## 1. Gambaran Besar

Setelah bisa menampilkan data yang sudah ada di database, sekarang kita butuh cara menambah data baru langsung dari browser tanpa harus membuka pgAdmin setiap kali ada mahasiswa baru. Di pertemuan ini kamu belajar menghubungkan `<form>` HTML dengan `$_POST` di PHP, memahami kenapa sintaks `INSERT` di PostgreSQL berbeda dari tutorial MySQL di YouTube, dan cara memastikan apakah data benar-benar berhasil masuk ke database.

---

## 2. Analogi Dunia Nyata

Bayangkan **formulir pendaftaran kertas di loket kampus**:
- Setiap kotak isian di kertas punya **label nama kotak** (`name="nama"`, `name="npm"`). Tanpa label nama itu, petugas loket (`$_POST`) tidak tahu mana tulisan nama dan mana tulisan NPM!
- Tombol **Tambah** (`<button type="submit" name="submit">`) adalah tindakan menyerahkan kertas ke petugas.
- Petugas (`tambah($data)`) menyalin isi kertas itu ke buku induk PostgreSQL **tanpa mengisi nomor urut `id`**, karena nomor urut `id` sudah otomatis dicap oleh mesin buku induk PostgreSQL.

| Bagian Analogi | Kode Aslinya di PHP |
| :--- | :--- |
| Mengirim kertas formulir secara tertutup | `<form action="" method="post">` |
| Label nama kotak isian | `name="nama"`, `name="npm"`, dst. |
| Menyerahkan kertas (tombol diklik) | `isset($_POST["submit"])` |
| Menulis baris baru ke buku induk PostgreSQL | `INSERT INTO mahasiswa (nama, npm, ...) VALUES (...)` |
| Jumlah baris baru yang berhasil tercatat | `pg_affected_rows($result)` |

---

## 3. Perjalanan Request (Saat User Klik Tambah)

```text
[1. User buka tambah.php (GET)]
   └──▶ isset($_POST["submit"]) bernilai FALSE -> tampilkan form kosong.

[2. User isi form & klik tombol "Tambah" (POST)]
   │
   ▼
[tambah.php] ──▶ isset($_POST["submit"]) bernilai TRUE!
   │
   ├──▶ Panggil tambah($_POST) di koneksi.php
   │       └──▶ Jalankan SQL INSERT INTO mahasiswa (nama, npm, prodi, fakultas) VALUES (...)
   │       └──▶ Cek pg_affected_rows($result) -> mengembalikan 1 (sukses) atau 0 (gagal)
   │
   └──▶ Jika > 0, set $lanjut = true -> tampilkan banner hijau "berhasil ditambah"!
```

---

## 4. Bedah Kode Baris per Baris ("Ini Kode Apaan?")

### A. Fungsi `tambah($data)` di `koneksi.php`

```php
function tambah($data)
{
    global $conn;

    $nama     = htmlspecialchars($data["nama"]);
    $npm      = htmlspecialchars($data["npm"]);
    $prodi    = htmlspecialchars($data["prodi"]);
    $fakultas = htmlspecialchars($data["fakultas"]);

    $query = "INSERT INTO mahasiswa (nama, npm, prodi, fakultas)
              VALUES ('$nama', '$npm', '$prodi', '$fakultas')";

    $result = pg_query($conn, $query);
    if (!$result) {
        return 0;
    }
    return pg_affected_rows($result);
}
```

Mari bedah bagian pentingnya:
- **`$data` itu apa?**  
  Saat kita memanggil `tambah($_POST)`, seluruh isi array `$_POST` masuk ke parameter `$data`. Jadi `$data["nama"]` sama dengan `$_POST["nama"]`.
- **`INSERT INTO mahasiswa (nama, npm, prodi, fakultas) VALUES (...)`**  
  **Kenapa harus menulis `(nama, npm, prodi, fakultas)` padahal `id` otomatis?**  
  Karena kalau tidak disebut nama kolomnya, SQL selalu mencocokkan dari **kolom paling kiri** (`id`). Kalau kamu tulis `VALUES ('', '$nama', ...)` seperti di tutorial MySQL YouTube, PostgreSQL langsung menolak dengan error: *"sintaks masukan tidak valid untuk tipe bigint"* karena `id` bertipe angka, bukan teks kosong `''`! Dengan menyebut 4 kolom itu, PostgreSQL tahu: *"Oke, lewati `id`, isi `id` otomatis, dan masukkan 4 nilai ini ke 4 kolom tersebut."*
- **`if (!$result) { return 0; }`**  
  Pengaman! Jika query SQL gagal (`pg_query` mengembalikan `false`), kita langsung keluar dengan angka `0` agar `pg_affected_rows(false)` tidak membuat layar error `TypeError`.
- **`return pg_affected_rows($result);`**  
  Menghitung berapa baris yang berhasil masuk (normalnya `1`), lalu mengembalikan angka itu ke `tambah.php`. **Ingat:** di PostgreSQL, yang masuk ke dalam kurung `pg_affected_rows(...)` adalah **`$result`**, bukan `$conn`!

### B. Logika di `tambah.php`

```php
<?php
require __DIR__ . '/koneksi.php';

if (isset($_POST["submit"])) {
    if (tambah($_POST) > 0) {
        $lanjut = true;
    } else {
        $gagal = true;
    }
}
?>
```
- **`if (isset($_POST["submit"]))`**: Mengecek apakah halaman ini dibuka karena user mengklik `<button type="submit" name="submit">`. Kalau user baru membuka `tambah.php` pertama kali, blok ini dilewati.
- **`$lanjut = true;` harus di DALAM `if (tambah($_POST) > 0)`**: Jangan ditaruh di luar sebelum `if`! Kalau ditaruh di luar, nanti meskipun query gagal, tulisan `"berhasil ditambah"` tetap muncul!

---

## 5. Tebak Dulu!

1. Di `<form action=" " method="post">`, kalau ada `<input type="text" placeholder="masukan nama">` **tanpa** atribut `name="nama"`, apa isi `$_POST["nama"]` saat tombol diklik?
2. Kalau di database `npm` bersifat `UNIQUE` dan kamu memasukkan NPM yang sama dua kali, apa yang dikembalikan `tambah($_POST)`?

**Jawaban:**
1. **Error `Undefined array key "nama"`!** Tanpa atribut `name="..."`, browser tidak mengirimkan isi kotak input tersebut ke `$_POST`.
2. Query gagal (`$result` = `false`), lalu `if (!$result) return 0;` mengembalikan **`0`**, sehingga masuk ke cabang `else` (gagal).

---

## 6. Kesalahan Umum Pertemuan 2

1. **Meniru `VALUES ('', '$nama', ...)` dari tutorial MySQL** → Di PostgreSQL langsung error `invalid input syntax for type bigint`. Selalu sebutkan kolom tanpa `id`.
2. **Mengirim `$conn` ke `pg_affected_rows($conn)`** → Error `TypeError: Argument #1 ($result) must be of type PgSql\Result, PgSql\Connection given`. Harus `$result`.
3. **Menaruh `$lanjut = true;` sebelum `if (tambah($_POST) > 0)`** → Notif berhasil muncul terus walau penyimpanan gagal.
4. **Menulis `action=" "` (ada spasi di dalam kutip)** → Sebaiknya kosongkan bersih menjadi `action=""`.

---

## 7. Latihan & Cek Pemahaman

**Cek Pemahaman:**
1. Mengapa `VALUES ('', ...)` gagal di PostgreSQL meskipun berhasil di MySQL?
2. Apa fungsi `if (!$result) { return 0; }` sebelum `pg_affected_rows($result)`?
3. Apa yang terjadi jika `<button type="submit">` lupa diberi atribut `name="submit"`?

**Latihan Praktik:**
1. Pastikan di `tambah.php`, `$lanjut = true;` sudah berada di dalam `if (tambah($_POST) > 0)`.
2. Tambahkan tombol link kembali ke `dashboard.php` di sebelah tombol `tambah`, lalu uji tambah 1 mahasiswa baru dan cek di `dashboard.php`.
