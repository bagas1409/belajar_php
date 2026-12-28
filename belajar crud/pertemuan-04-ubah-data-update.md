# Pertemuan 4: Ubah Data (Update / `UPDATE`)

> **Bobot Pertemuan:** 20% — Menggabungkan `GET` (menampilkan data lama ke form) dan `POST` (menyimpan perubahan ke PostgreSQL lewat `UPDATE`).  
> **File proyekmu:** [koneksi.php](../php/login/koneksi.php), [dashboard.php](../php/login/dashboard.php), & [ubah.php](../php/login/ubah.php)

---

## 1. Gambaran Besar

Mengubah data (*Update*) adalah operasi paling menantang di CRUD dasar karena menggabungkan **dua alur sekaligus** dalam satu file (`ubah.php`):
1. Saat halaman baru dibuka (`GET`), PHP harus mengambil **1 data lama** mahasiswa berdasarkan `?id=...` lalu mengisikannya ke dalam kotak-kotak `<input>` agar user tidak perlu mengetik ulang semuanya dari nol.
2. Saat tombol **Ubah** diklik (`POST`), PHP harus tahu **ID mahasiswa mana** yang sedang diedit lewat `<input type="hidden">`, lalu menjalankan perintah SQL `UPDATE` dengan sintaks yang benar.

---

## 2. Analogi Dunia Nyata

Bayangkan **formulir revisi data di loket akademik**:
- Petugas terlebih dahulu mencetak **formulir yang sudah terisi data lamamu** (nama lama, NPM lama, prodi lama) berdasarkan nomor antreanmu (`?id=5`).
- Di bagian bawah formulir ada **stempel nomor ID rahasia** (`<input type="hidden" name="id" value="5">`) yang tidak perlu kamu edit, tapi ikut diserahkan kembali ke petugas saat kamu mengumpulkan revisinya.
- Petugas lalu mencoret data lama di baris nomor `5` dan menggantinya dengan tulisan barumu (`UPDATE ... SET ... WHERE id = 5`).

---

## 3. Perjalanan Request (2 Langkah di `ubah.php`)

```text
[Langkah 1: User klik Edit -> GET /login/ubah.php?id=5]
   └──▶ $id = 5 -> query("SELECT * FROM mahasiswa WHERE id = 5")[0]
   └──▶ Isi tiap <input value="<?= $mhs['nama'] ?>"> dengan data lama.

[Langkah 2: User edit Prodi lalu klik "ubah" -> POST /login/ubah.php?id=5]
   └──▶ isset($_POST["submit"]) TRUE!
   └──▶ Panggil ubah($_POST) -> baca $_POST["id"] dari input hidden!
   └──▶ UPDATE mahasiswa SET nama='...', npm='...', prodi='...', fakultas='...' WHERE id = 5
   └──▶ Jika > 0 -> $lanjut = true & ambil ulang $mhs terbaru agar form ikut ter-update!
```

---

## 4. Bedah Kode Baris per Baris ("Ini Kode Apaan?")

### A. Mengambil 1 Data Lama (`ubah.php`)

```php
$id = (int) ($_GET["id"] ?? 0);
$mhs = query("SELECT * FROM mahasiswa WHERE id = $id")[0] ?? null;
```
- **Kenapa ada `[0]` di belakang `query(...)`?**  
  Karena fungsi `query()` selalu mengembalikan **array berisi daftar baris** (misal `[['id' => 5, 'nama' => 'Bagas', ...]]`), meskipun hasilnya cuma 1 orang! Menulis `[0]` artinya kita langsung mengambil **item pertama** supaya nanti bisa langsung tulis `$mhs["nama"]`, bukan `$mhs[0]["nama"]`.

### B. `<input type="hidden">` di Dalam Form (`ubah.php`)

```html
<input type="hidden" name="id" value="<?= $mhs["id"]; ?>">
```
- **`type="hidden"`**: Kotak input yang tersembunyi dari tampilan layar, tetapi nilainya tetap ikut dikirim saat form di-submit ke `$_POST["id"]`.
- **Wajib ada `value="..."`!** Kalau kamu lupa menulis `value=` (cuma menulis `<input type="hidden" name="id" <?= $mhs["id"]; ?>>`), browser mengirim `$_POST["id"]` **kosong (`""`)**! Akibatnya `(int) $data["id"]` menjadi `0`, query menjalankan `WHERE id = 0`, tidak ada baris yang cocok, dan muncul `"gagal ubah data"`!

### C. Fungsi `ubah($data)` di `koneksi.php`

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
- **Beda `UPDATE` dengan `INSERT`:**  
  `INSERT` memakai `(kolom) VALUES (nilai)`.  
  `UPDATE` **TIDAK** memakai `VALUES`! Ia langsung memasangkan `kolom = 'nilai'` setelah `SET`, dan **`WHERE id = $id` wajib ditaruh di paling akhir**!

---

## 5. Tebak Dulu!

1. Apa yang terjadi kalau kamu lupa menutup tag `value="<?= $mhs["nama"]; ?>"` (tidak ada `value=` di input teks)?
2. Apa yang terjadi kalau di query `UPDATE` kamu lupa menulis `WHERE id = $id`?

**Jawaban:**
1. Kotak input tampil kosong saat halaman Edit dibuka—kalau user klik ubah, data lama bisa tertimpa kosong.
2. **Bencana database!** Seluruh baris mahasiswa di tabel akan berubah menjadi sama persis dengan data yang baru di-submit!

---

## 6. Kesalahan Umum Pertemuan 4

1. **Lupa `value=` pada `<input type="hidden" name="id">`** → `$_POST["id"]` kosong → `id = 0` → `gagal ubah data`.
2. **Mencampur sintaks `INSERT` ke `UPDATE`** (`UPDATE mahasiswa SET (nama, ...) VALUES (...)`) → Syntax error PostgreSQL.
3. **Menaruh `WHERE id = $id` sebelum `SET` atau di tengah** → Syntax error PostgreSQL.
4. **Tidak mengambil ulang `$mhs = query(...)` setelah `ubah($_POST)` berhasil** → Data di database sudah berubah, tapi kotak form di layar masih menampilkan tulisan lama sebelum di-refresh.

---

## 7. Latihan & Cek Pemahaman

**Cek Pemahaman:**
1. Mengapa `query("SELECT * FROM mahasiswa WHERE id = $id")` perlu diakhiri `[0]`?
2. Apa fungsi `<input type="hidden" name="id" value="...">` di halaman `ubah.php`?
3. Tuliskan kembali pola sintaks `UPDATE` yang benar di SQL!

**Latihan Praktik:**
1. Buka `dashboard.php`, klik **Edit** di salah satu mahasiswa, ubah Prodi-nya, lalu klik **ubah** dan pastikan banner berhasil muncul serta nilai di form langsung ikut berubah.
