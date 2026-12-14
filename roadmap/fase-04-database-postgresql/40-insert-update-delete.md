# 40. INSERT, UPDATE, DELETE

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs/current/dml.html](https://www.postgresql.org/docs/current/dml.html)  
> **Prasyarat dari Materi 39:** Kamu sudah paham cara memakai `WHERE` untuk menyaring baris secara spesifik. Ini **wajib** sebelum menjalankan `UPDATE` dan `DELETE`.

---

## 1. Gambaran Besar

Sampai materi sebelumnya kita baru membaca data. Padahal inti dari hampir semua aplikasi web (CRUD: *Create, Read, Update, Delete*) adalah **menambah data baru (`INSERT`), mengubah data yang ada (`UPDATE`), dan menghapus data (`DELETE`)**. Jika kamu ceroboh menjalankan `UPDATE` atau `DELETE` tanpa `WHERE`, seluruh isi tabel bisa berubah atau terhapus dalam sekejap! Di materi ini kita juga belajar fitur andalan PostgreSQL bernama **`RETURNING`** serta konsep **Transaksi (`BEGIN`, `COMMIT`, `ROLLBACK`)** agar operasi data tetap aman.

---

## 2. Analogi Dunia Nyata

Bayangkan **pencatatan stok barang di gudang**:
- **`INSERT`** adalah **mencatat barang baru masuk** ke buku stok.
- **`RETURNING`** adalah **meminta petugas langsung membacakan nomor ID resi** yang baru saja tercatat saat itu juga, tanpa perlu membuka halaman buku lagi.
- **`UPDATE ... WHERE`** adalah **mengubah jumlah stok satu barang tertentu** (harus tunjuk barangnya dengan `WHERE`, kalau tidak semua barang di gudang stoknya ikut berubah!).
- **`DELETE ... WHERE`** adalah **mencoret satu barang dari daftar** (tanpa `WHERE`, seluruh buku stok dicoret habis!).
- **Transaksi (`BEGIN ... COMMIT / ROLLBACK`)** adalah **memindahkan barang antar rak pakai nota sementara**: kalau di tengah jalan ada barang jatuh/gagal dicatat, seluruh pemindahan dibatalkan (`ROLLBACK`) sehingga stok tidak pernah selisih.

| Bagian Analogi (Gudang) | Bagian Teknis Aslinya |
| :--- | :--- |
| Mencatat barang baru | `INSERT INTO barang (...) VALUES (...);` |
| Langsung dapat nomor ID baru | `RETURNING id, dibuat_pada;` (khas PostgreSQL!) |
| Ubah stok barang tertentu | `UPDATE barang SET stok = ... WHERE id = ...;` |
| Hapus barang tertentu | `DELETE FROM barang WHERE id = ...;` |
| Nota sementara anti selisih | `BEGIN; ... COMMIT;` atau `ROLLBACK;` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di File JSON (Fase 2) | Di PostgreSQL (DML) | Status & Catatan |
| :--- | :--- | :--- |
| `$data[] = $baru; file_put_contents(...)` | `INSERT INTO ... VALUES (...) RETURNING id;` | **JAUH LEBIH AMAN:** Tidak menimpa seluruh file |
| Loop cari `id` lalu ubah elemen array | `UPDATE ... SET ... WHERE id = ...;` | **LEBIH CEPAT & ATOMIK** |
| `array_filter` untuk membuang 1 item | `DELETE FROM ... WHERE id = ...;` | **PERINGATAN:** Tanpa `WHERE`, semua baris hilang! |
| `flock()` manual mencegah data rusak | `BEGIN; ... COMMIT; / ROLLBACK;` | **STANDAR INDUSTRI** untuk konsistensi multi-langkah |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `INSERT` (Satu Baris, Banyak Baris, dan `RETURNING`)

Kita tidak mengisi kolom `id` karena sudah diatur sebagai `GENERATED ALWAYS AS IDENTITY` oleh PostgreSQL:

```sql
-- 1. Insert 1 baris dan langsung minta ID-nya kembali dengan RETURNING
INSERT INTO barang (kode, nama, stok, harga)
VALUES ('BRG-01', 'Kertas A4 80gr', 50, 55000)
RETURNING id, kode;
```
Output:
```text
 id |  kode
----+--------
  1 | BRG-01
(1 row)
```

```sql
-- 2. Insert banyak baris sekaligus dalam 1 perintah (jauh lebih cepat!)
INSERT INTO barang (kode, nama, stok, harga)
VALUES
    ('BRG-02', 'Tinta Printer Hitam', 20, 95000),
    ('BRG-03', 'Map Plastik', 100, 3500)
RETURNING id, nama;
```
> [!TIP]
> `RETURNING` adalah fitur favorit di PostgreSQL! Nanti di PHP/PDO kita tidak perlu menjalankan dua query hanya untuk tahu ID yang baru saja dibuat.

### B. `UPDATE` dengan `WHERE`

Selalu biasakan **mengecek dulu dengan `SELECT`** sebelum menjalankan `UPDATE`:

```sql
-- Cek dulu baris mana yang akan diubah
SELECT id, nama, stok, harga FROM barang WHERE kode = 'BRG-01';

-- Ubah stok dan harga hanya untuk BRG-01
UPDATE barang
SET stok = stok + 25,
    harga = 58000
WHERE kode = 'BRG-01'
RETURNING id, nama, stok, harga;
```
Penjelasan:
- `SET stok = stok + 25`: mengambil nilai stok lama lalu menambahkannya dengan 25 secara langsung di database.
- `WHERE kode = 'BRG-01'`: memastikan hanya baris `BRG-01` yang berubah.

### C. `DELETE` dengan `WHERE`

```sql
-- Hapus hanya barang dengan kode BRG-03
DELETE FROM barang
WHERE kode = 'BRG-03'
RETURNING id, nama;
```
> [!CAUTION]
> Jika kamu menulis `DELETE FROM barang;` **tanpa `WHERE`**, PostgreSQL akan menghapus **SELURUH BARIS** di tabel `barang` tanpa bertanya konfirmasi!

### D. Pengantar Transaksi (`BEGIN`, `COMMIT`, `ROLLBACK`)

Transaksi memastikan sekumpulan query berjalan sebagai **satu kesatuan** (*all or nothing*):

```sql
BEGIN;

UPDATE barang SET stok = stok - 5 WHERE kode = 'BRG-01';
-- Misal terjadi kesalahan logika atau salah input di langkah berikutnya:
UPDATE barang SET stok = stok - 999 WHERE kode = 'BRG-02';

-- Batalkan semua perubahan sejak BEGIN:
ROLLBACK;
```
Jika semuanya benar dan ingin disimpan permanen, tutup dengan `COMMIT;`. Sebelum `COMMIT;` dijalankan, perubahanmu belum terlihat oleh koneksi pengguna lain.

---

## 5. Studi Kasus Utama: Inventaris Gudang

Kamu mengelola database `gudang_db` dengan tabel `barang`. Hari ini ada 3 kejadian di gudang:
1. Datang 3 barang baru sekaligus.
2. Stok `'Kertas A4'` terjual 10 rim.
3. Barang yang stoknya sudah 0 dan tidak diproduksi lagi dihapus, lalu kamu menguji simulasi batal hapus dengan `ROLLBACK`.

Buat file `fase4/40_gudang.sql`:

```sql
-- File: fase4/40_gudang.sql
DROP TABLE IF EXISTS barang;

CREATE TABLE barang (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(120) NOT NULL,
    stok INTEGER NOT NULL CHECK (stok >= 0),
    harga INTEGER NOT NULL CHECK (harga >= 0)
);

-- 1. Tambah 3 barang baru
INSERT INTO barang (kode, nama, stok, harga)
VALUES
    ('GDG-01', 'Kertas A4 Rim', 30, 52000),
    ('GDG-02', 'Lakban Bening', 15, 12000),
    ('GDG-03', 'Kardus Bekas', 0, 5000)
RETURNING id, kode, nama;

-- 2. Penjualan 10 rim Kertas A4
UPDATE barang
SET stok = stok - 10
WHERE kode = 'GDG-01'
RETURNING kode, stok;

-- 3. Simulasi transaksi yang dibatalkan
BEGIN;
DELETE FROM barang WHERE kode = 'GDG-02';
-- Wah, salah hapus! Batalkan:
ROLLBACK;

-- 4. Hapus barang yang benar-benar habis & tidak dipakai
DELETE FROM barang
WHERE kode = 'GDG-03' AND stok = 0
RETURNING id, kode;

-- Lihat hasil akhir
SELECT * FROM barang ORDER BY id ASC;
```

Cara menjalankan:
```powershell
psql -U postgres -c "CREATE DATABASE gudang_db;"
psql -U postgres -d gudang_db -f fase4/40_gudang.sql
```

**Tebak dulu:**
Setelah seluruh skrip di atas selesai dijalankan, barang mana saja yang masih tersisa di tabel `barang` dan berapa stok `'GDG-01'`?

**Jawaban:**
Yang tersisa adalah **`GDG-01` (stok `20`)** dan **`GDG-02` (stok `15`)**. `GDG-02` tetap selamat karena `DELETE`-nya di-`ROLLBACK`, sedangkan `GDG-03` terhapus permanen.

---

## 6. Cek di Terminal (`psql`) / GUI

1. Masuk ke `psql -U postgres -d gudang_db`.
2. Jalankan `SELECT * FROM barang ORDER BY id ASC;` untuk memeriksa isi akhir tabel.
3. Coba jalankan `UPDATE barang SET stok = stok - 100 WHERE kode = 'GDG-01';` — lihat bagaimana `CHECK (stok >= 0)` melindungi gudang dari stok minus!

---

## 7. Kesalahan Umum

### 1. Lupa `WHERE` pada `UPDATE` atau `DELETE`
- **Kode salah:** `UPDATE barang SET harga = 10000;`
- **Gejala:** Harga **semua** barang di gudang berubah menjadi 10.000!
- **Versi benar:** Selalu tulis `WHERE` terlebih dahulu atau uji dengan `SELECT` sebelum `UPDATE`/`DELETE`.

### 2. Memaksa Mengisi Kolom `GENERATED ALWAYS AS IDENTITY`
- **Kode salah:** `INSERT INTO barang (id, kode, nama, stok, harga) VALUES (1, 'GDG-99', ...);`
- **Gejala:** Error `cannot insert a non-DEFAULT value into column "id"`.
- **Penyebab:** Kolom `id` didefinisikan `GENERATED ALWAYS`, artinya PostgreSQL yang bertanggung jawab penuh mengisi nilainya.
- **Versi benar:** Jangan sertakan `id` di daftar kolom `INSERT`.

### 3. Jumlah Kolom Tidak Sama dengan Jumlah Nilai di `INSERT`
- **Gejala:** Error `INSERT has more target columns than expressions` (atau sebaliknya).
- **Versi benar:** Pastikan urutan dan jumlah kolom di `INSERT INTO tabel (k1, k2)` persis sama dengan `VALUES (v1, v2)`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Saat membuat fitur hapus/ubah di web (misalnya `DELETE FROM produk WHERE id = ?`), pastikan bukan hanya `WHERE id = ?` yang ada, tetapi juga cek hak akses pemilik data (dibahas di Fase 5 & 8) agar user tidak bisa menghapus data milik orang lain.
- **Keterkaitan:**
  - Di **Materi 41**, kita akan melihat apa yang terjadi jika kita mencoba `DELETE` data induk yang masih dipakai oleh tabel anak (Foreign Key).
  - Di **Materi 45–47**, kita akan mengeksekusi `INSERT ... RETURNING id`, `UPDATE`, dan `DELETE` langsung dari PHP menggunakan PDO!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Tabel **`catatan_keuangan`** (kolom: `id`, `judul`, `jenis` [`'masuk'`/`'keluar'`], `nominal`, `sudah_verifikasi` [boolean default `false`]).

```sql
CREATE TABLE catatan_keuangan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    judul VARCHAR(120) NOT NULL,
    jenis VARCHAR(10) NOT NULL CHECK (jenis IN ('masuk', 'keluar')),
    nominal INTEGER NOT NULL CHECK (nominal > 0),
    sudah_verifikasi BOOLEAN NOT NULL DEFAULT false
);
```

### Level 1 (Mudah)
Masukkan 3 baris transaksi sekaligus (`INSERT` multi-baris) dengan `RETURNING id, judul`:
1. `'Gaji Bulanan'`, `'masuk'`, `5000000`
2. `'Bayar Listrik'`, `'keluar'`, `450000`
3. `'Salah Input'`, `'keluar'`, `10000`

### Level 2 (Sedang)
Ubah transaksi `'Bayar Listrik'` agar `nominal`-nya menjadi `475000` dan `sudah_verifikasi` menjadi `true`, lalu tampilkan kolom yang berubah dengan `RETURNING`.

### Level 3 (Menantang)
1. Mulai transaksi (`BEGIN;`).
2. Hapus baris `'Salah Input'`.
3. Ubah semua transaksi yang berjenis `'masuk'` menjadi `sudah_verifikasi = true`.
4. Periksa hasilnya dengan `SELECT * FROM catatan_keuangan;`, lalu simpan permanen dengan `COMMIT;`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `INSERT INTO catatan_keuangan (judul, jenis, nominal) VALUES (...), (...), (...) RETURNING id, judul;`
- Level 2: `UPDATE catatan_keuangan SET nominal = 475000, sudah_verifikasi = true WHERE judul = 'Bayar Listrik' RETURNING ...;`
- Level 3: Bungkus perintah dengan `BEGIN;` di awal dan `COMMIT;` di akhir.

</details>

---

## 10. Cek Pemahaman

1. Apa keuntungan fitur `RETURNING` milik PostgreSQL saat melakukan `INSERT`?
2. Apa akibatnya jika kita menjalankan `DELETE FROM catatan_keuangan;` tanpa klausa `WHERE`?
3. Mengapa `INSERT INTO tabel (k1, k2) VALUES (...), (...)` lebih disarankan daripada memanggil `INSERT` satu per satu berkali-kali?
4. Apa perbedaan antara `COMMIT` dan `ROLLBACK` setelah perintah `BEGIN`?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa dalam aplikasi perbankan atau e-commerce, pemotongan saldo dan pencatatan pesanan wajib dibungkus di dalam transaksi (`BEGIN ... COMMIT`)?

---

## 11. Ringkasan Cepat

1. `INSERT INTO tabel (kolom...) VALUES (nilai...)` menambah satu atau banyak baris baru.
2. Tambahkan `RETURNING id` (khas PostgreSQL) untuk langsung menerima data baris yang baru dibuat/diubah/dihapus.
3. `UPDATE tabel SET kolom = nilai WHERE kondisi;` mengubah baris yang memenuhi syarat.
4. `DELETE FROM tabel WHERE kondisi;` menghapus baris yang memenuhi syarat.
5. **Aturan emas:** Jangan pernah menjalankan `UPDATE` atau `DELETE` tanpa memastikan klausa `WHERE`-nya benar.
6. `BEGIN` ... `COMMIT` menyimpan banyak perubahan secara atomik; `ROLLBACK` membatalkan semuanya jika ada masalah.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```sql
-- Level 1
INSERT INTO catatan_keuangan (judul, jenis, nominal)
VALUES
    ('Gaji Bulanan', 'masuk', 5000000),
    ('Bayar Listrik', 'keluar', 450000),
    ('Salah Input', 'keluar', 10000)
RETURNING id, judul;

-- Level 2
UPDATE catatan_keuangan
SET nominal = 475000,
    sudah_verifikasi = true
WHERE judul = 'Bayar Listrik'
RETURNING id, judul, nominal, sudah_verifikasi;

-- Level 3
BEGIN;
DELETE FROM catatan_keuangan WHERE judul = 'Salah Input';
UPDATE catatan_keuangan SET sudah_verifikasi = true WHERE jenis = 'masuk';
SELECT * FROM catatan_keuangan;
COMMIT;
```

</details>

---

**Materi berikutnya:** [41. Primary Key dan Foreign Key](41-primary-key-dan-foreign-key.md)  
Kenapa urutannya begitu? Sekarang kamu sudah bisa memanipulasi data di satu tabel. Di aplikasi nyata, tabel-tabel saling terhubung (misal anggota meminjam buku). Kita perlu **Primary Key** dan **Foreign Key** agar hubungan antar tabel tidak pernah rusak atau punya data yatim piatu!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 41!
