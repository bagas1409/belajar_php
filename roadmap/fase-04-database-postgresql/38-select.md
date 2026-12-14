# 38. SELECT

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs/current/sql-select.html](https://www.postgresql.org/docs/current/sql-select.html)  
> **Prasyarat dari Materi 37:** Kamu sudah tahu cara membuat database dan tabel di PostgreSQL serta menjalankannya lewat `psql` atau DBeaver.

---

## 1. Gambaran Besar

Menyimpan data di database tidak ada gunanya kalau kita tidak bisa membacanya kembali sesuai kebutuhan. Perintah **`SELECT`** adalah perintah SQL yang paling sering kamu pakai sehari-hari—mulai dari menampilkan daftar produk di halaman web, mengambil 10 data per halaman, sampai menghitung total omzet dan rata-rata rating. Tanpa menguasai `SELECT`, aplikasi PHP kita akan mengambil terlalu banyak data yang tidak perlu dan bikin server lambat.

---

## 2. Analogi Dunia Nyata

Bayangkan database adalah **arsip katalog di sebuah bioskop besar**, dan `SELECT` adalah **permintaan laporan ke petugas arsip**:
- `SELECT *` artinya: *"Tolong fotokopi SEMUA kolom informasi dari semua film."* (Boros kertas!)
- `SELECT judul, tahun_rilis` artinya: *"Saya cuma butuh judul dan tahun rilisnya saja."*
- `AS` (Alias) artinya: *"Di laporan nanti, tulis judul kolomnya sebagai `Judul Film`, bukan `judul`."*
- `DISTINCT` artinya: *"Sebutkan daftar genre yang ada, tapi kalau ada yang sama cukup tulis sekali saja."*
- `LIMIT 5 OFFSET 5` artinya: *"Tampilkan 5 film saja, tapi lewati 5 film pertama (halaman ke-2)."*
- Fungsi agregat (`COUNT`, `SUM`, `AVG`, `MIN`, `MAX`) + `GROUP BY` artinya: *"Hitung berapa jumlah film per genre, lalu laporkan hanya genre yang punya lebih dari 2 film (`HAVING`)."*

| Bagian Analogi (Petugas Arsip Bioskop) | Bagian Teknis Aslinya |
| :--- | :--- |
| Minta kolom tertentu saja | `SELECT judul, durasi_menit FROM film;` |
| Ganti nama header di laporan | `SELECT judul AS judul_film ...` |
| Daftar unik tanpa duplikat | `SELECT DISTINCT genre FROM film;` |
| Ambil sebagian / sistem halaman | `LIMIT 5 OFFSET 5` |
| Rekap angka total / rata-rata | `COUNT(*)`, `SUM(...)`, `AVG(...)`, `MIN(...)`, `MAX(...)` |
| Kelompokkan rekap per kategori | `GROUP BY genre HAVING COUNT(*) > 2` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / PHP Array (Fase 2) | Di PostgreSQL (`SELECT`) | Status & Catatan |
| :--- | :--- | :--- |
| `array_map(fn($f) => $f['judul'], $film)` | `SELECT judul FROM film;` | **SAMA tujuannya**, tapi DB hanya mengirim kolom yang diminta |
| `array_unique(array_column($film, 'genre'))` | `SELECT DISTINCT genre FROM film;` | **JAUH LEBIH CEPAT** di PostgreSQL |
| `array_slice($film, 5, 5)` | `SELECT ... LIMIT 5 OFFSET 5;` | **SAMA konsepnya** untuk pagination |
| `count($film)` / `array_sum(...)` | `COUNT(*)`, `SUM(...)`, `AVG(...)` | **BERBEDA:** Dihitung di mesin database, bukan menarik semua baris ke PHP |
| Mengelompokkan array manual pakai `foreach` | `GROUP BY` + `HAVING` | **JAUH LEBIH RINGKAS** di SQL |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `SELECT kolom` vs `SELECT *` dan Alias (`AS`)

- `SELECT *` mengambil **semua kolom**. Cocok untuk mengecek cepat di `psql`, **hindari di kode aplikasi produksi** karena membebani memori dan jaringan jika tabel punya banyak kolom (seperti deskripsi panjang).
- `AS` memberi nama sementara pada kolom hasil query agar lebih mudah dibaca atau cocok dengan nama field JSON/API nanti.

```sql
SELECT judul, tahun_rilis AS tahun, rating
FROM film;
```

Penjelasan baris per baris:
- `SELECT judul, tahun_rilis AS tahun, rating`: hanya mengambil 3 kolom, dan kolom `tahun_rilis` akan tampil dengan header `tahun`.
- `FROM film`: sumber datanya adalah tabel `film`.

### B. Menghapus Duplikat dengan `DISTINCT`

```sql
SELECT DISTINCT genre
FROM film;
```
Jika ada 10 film dengan genre `'Sci-Fi'` dan `'Drama'`, hasil yang keluar hanya 2 baris unik: `'Sci-Fi'` dan `'Drama'`.

### C. Membatasi Jumlah Baris dengan `LIMIT` dan `OFFSET`

Dipakai untuk fitur *pagination* (Halaman 1, Halaman 2, dst.):

```sql
-- Halaman 1: ambil 3 baris pertama
SELECT id, judul FROM film LIMIT 3 OFFSET 0;

-- Halaman 2: lewati 3 baris pertama, ambil 3 baris berikutnya
SELECT id, judul FROM film LIMIT 3 OFFSET 3;
```
> [!TIP]
> Selalu pasangkan `LIMIT`/`OFFSET` dengan `ORDER BY` (dibahas di Materi 39) agar urutan halamannya selalu konsisten dan tidak acak!

### D. Fungsi Agregat Dasar (`COUNT`, `SUM`, `AVG`, `MIN`, `MAX`)

Fungsi agregat meringkas banyak baris menjadi **satu angka**:

```sql
SELECT
    COUNT(*) AS total_film,
    AVG(rating) AS rata_rata_rating,
    MIN(durasi_menit) AS terpendek,
    MAX(durasi_menit) AS terpanjang,
    SUM(pendapatan_juta) AS total_pendapatan
FROM film;
```
Catatan: `COUNT(*)` menghitung semua baris (termasuk yang kolomnya bernilai `NULL`), sedangkan `COUNT(nama_kolom)` hanya menghitung baris yang kolom tersebut **tidak `NULL`**.

### E. Pengantar `GROUP BY` dan `HAVING`

Bagaimana jika kita ingin menghitung rata-rata rating **per genre**, bukan seluruh tabel sekaligus? Gunakan `GROUP BY`:

```sql
SELECT
    genre,
    COUNT(*) AS jumlah_film,
    ROUND(AVG(rating), 2) AS rata_rating
FROM film
GROUP BY genre
HAVING COUNT(*) >= 2;
```

Penjelasan baris per baris:
- `GROUP BY genre`: mengumpulkan baris-baris yang `genre`-nya sama menjadi satu kelompok.
- `ROUND(AVG(rating), 2)`: menghitung rata-rata rating tiap kelompok lalu membulatkannya ke 2 angka di belakang koma.
- `HAVING COUNT(*) >= 2`: menyaring **hasil pengelompokan**—hanya genre yang punya minimal 2 film yang ditampilkan. (Beda dengan `WHERE` yang menyaring baris sebelum dikelompokkan!)

---

## 5. Studi Kasus Utama: Katalog Film

Kamu mengelola database **`bioskop_db`** untuk aplikasi katalog film. Kita akan membuat tabel `film`, mengisi contoh datanya (perintah `INSERT` sekilas untuk bahan uji—dibahas tuntas di Materi 40), lalu menjalankan berbagai laporan `SELECT`.

Buat file `fase4/38_katalog_film.sql`:

```sql
-- File: fase4/38_katalog_film.sql
DROP TABLE IF EXISTS film;

CREATE TABLE film (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    genre VARCHAR(50) NOT NULL,
    tahun_rilis INTEGER NOT NULL,
    durasi_menit INTEGER NOT NULL,
    rating NUMERIC(3, 1) NOT NULL,
    pendapatan_juta INTEGER NOT NULL
);

INSERT INTO film (judul, genre, tahun_rilis, durasi_menit, rating, pendapatan_juta) VALUES
('Laskar Pelangi', 'Drama', 2008, 125, 8.2, 47000),
('Pengabdi Setan', 'Horor', 2017, 107, 7.8, 42000),
('KKN di Desa Penari', 'Horor', 2022, 130, 6.9, 100000),
('Agak Laen', 'Komedi', 2024, 119, 8.1, 91000),
('Cek Toko Sebelah', 'Komedi', 2016, 104, 8.3, 26000),
('Mencuri Raden Saleh', 'Aksi', 2022, 154, 8.0, 23500),
('Jatuh Cinta Seperti di Film-Film', 'Drama', 2023, 118, 8.5, 18000);

-- 1. Daftar ringkas katalog untuk halaman 1 (3 film per halaman)
SELECT id, judul, genre, rating
FROM film
LIMIT 3 OFFSET 0;

-- 2. Daftar genre unik
SELECT DISTINCT genre FROM film;

-- 3. Ringkasan laporan per genre yang punya lebih dari 1 film
SELECT
    genre,
    COUNT(*) AS total_film,
    ROUND(AVG(rating), 2) AS rata_rating,
    SUM(pendapatan_juta) AS total_pendapatan_juta
FROM film
GROUP BY genre
HAVING COUNT(*) > 1;
```

Cara menjalankan:
```powershell
psql -U postgres -c "CREATE DATABASE bioskop_db;"
psql -U postgres -d bioskop_db -f fase4/38_katalog_film.sql
```

**Tebak dulu:**
Pada query nomor 3 (`GROUP BY genre HAVING COUNT(*) > 1`), genre `'Aksi'` punya 1 film (`Mencuri Raden Saleh`). Apakah `'Aksi'` akan muncul di output?

**Jawaban:**
**Tidak muncul!** Karena `HAVING COUNT(*) > 1` hanya meloloskan kelompok genre yang jumlah filmnya lebih dari 1 (`Drama`, `Horor`, `Komedi`).

Contoh output query nomor 3:
```text
 genre  | total_film | rata_rating | total_pendapatan_juta
--------+------------+-------------+-----------------------
 Drama  |          2 |        8.35 |                 65000
 Horor  |          2 |        7.35 |                142000
 Komedi |          2 |        8.20 |                117000
(3 rows)
```

---

## 6. Cek di Terminal (`psql`) / GUI

1. Jalankan `psql -U postgres -d bioskop_db`.
2. Coba jalankan `SELECT judul, rating * 10 AS skor_persen FROM film;` untuk melihat bahwa `SELECT` juga bisa melakukan perhitungan aritmatika langsung di database.
3. Di **DBeaver**, buka SQL Editor, tempel query `SELECT`, lalu tekan `Ctrl + Enter` untuk melihat hasil dalam bentuk tabel visual yang rapi.

---

## 7. Kesalahan Umum

### 1. Memilih Kolom Biasa di `SELECT` Tanpa Memasukkannya ke `GROUP BY`
- **Kode salah:**
  ```sql
  SELECT genre, judul, COUNT(*) FROM film GROUP BY genre;
  ```
- **Gejala:** Error `column "film.judul" must appear in the GROUP BY clause or be used in an aggregate function`.
- **Penyebab:** Jika data sudah diringkas per `genre`, PostgreSQL bingung harus menampilkan `judul` yang mana untuk tiap grup.
- **Versi benar:** Semua kolom di `SELECT` harus berupa kolom yang ada di `GROUP BY`, atau dibungkus fungsi agregat (`COUNT`, `MAX`, `AVG`, dll.).

### 2. Memakai `WHERE` untuk Menyaring Hasil Agregat (`COUNT`, `SUM`, `AVG`)
- **Kode salah:**
  ```sql
  SELECT genre, COUNT(*) FROM film WHERE COUNT(*) > 1 GROUP BY genre;
  ```
- **Gejala:** Error `aggregate functions are not allowed in WHERE`.
- **Penyebab:** `WHERE` bekerja *sebelum* data dikelompokkan, jadi `COUNT(*)` belum ada.
- **Versi benar:** Pakai `HAVING COUNT(*) > 1` *setelah* `GROUP BY`.

### 3. Mengandalkan `SELECT *` Terus-Menerus di Aplikasi
- **Gejala:** Aplikasi terasa lambat saat tabel punya kolom besar (misalnya `sinopsis TEXT` atau `konten_artikel TEXT`), dan kode PHP rawan error jika struktur kolom berubah.
- **Versi benar:** Selalu tulis eksplisit kolom yang dibutuhkan, misalnya `SELECT id, judul, rating FROM film;`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Jangan pernah memakai `SELECT *` saat menampilkan data pengguna ke API/frontend! Jika tabel `users` punya kolom `password_hash`, `SELECT *` berisiko membocorkan hash password ke response JSON. Selalu pilih kolom yang aman (`SELECT id, nama, email FROM users`).
- **Keterkaitan:**
  - Di **Materi 39**, kita akan menambahkan penyaringan baris (`WHERE`) dan pengurutan (`ORDER BY`) agar `SELECT` dan `LIMIT/OFFSET` bisa dipakai untuk fitur pencarian dan pagination yang sesungguhnya.
  - Di **Fase 6–8 (Laravel)**, `SELECT`, `COUNT`, `GROUP BY` akan ditulis melalui Eloquent Query Builder seperti `Film::select('judul', 'rating')->paginate(10)`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Tabel **`inventaris_alat_musik`** di toko musik (kolom: `id`, `nama_alat`, `kategori`, `merek`, `harga`, `stok`).

```sql
CREATE TABLE inventaris_alat_musik (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_alat VARCHAR(120) NOT NULL,
    kategori VARCHAR(50) NOT NULL,
    merek VARCHAR(50) NOT NULL,
    harga INTEGER NOT NULL,
    stok INTEGER NOT NULL
);

INSERT INTO inventaris_alat_musik (nama_alat, kategori, merek, harga, stok) VALUES
('Yamaha F310', 'Gitar', 'Yamaha', 1650000, 12),
('Fender Stratocaster', 'Gitar', 'Fender', 12500000, 3),
('Roland FP-30X', 'Piano', 'Roland', 11000000, 5),
('Yamaha PSR-E373', 'Keyboard', 'Yamaha', 3200000, 8),
('Pearl Roadshow', 'Drum', 'Pearl', 7800000, 2),
('Cort AD810', 'Gitar', 'Cort', 1450000, 10);
```

### Level 1 (Mudah)
Tampilkan hanya `nama_alat` (dengan alias `produk`) dan `harga` dari tabel `inventaris_alat_musik`, lalu tampilkan daftar `merek` unik tanpa duplikat.

### Level 2 (Sedang)
Hitung **total seluruh stok** barang (`SUM(stok)`), **harga termurah** (`MIN(harga)`), **harga termahal** (`MAX(harga)`), dan **total nilai aset** (`SUM(harga * stok)`) dari seluruh toko.

### Level 3 (Menantang)
Buat laporan ringkasan **per `kategori`** yang menampilkan: nama kategori, jumlah jenis alat (`COUNT(*)`), dan total stok per kategori (`SUM(stok)`), **khusus untuk kategori yang total stoknya minimal 8 unit**.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: Pakai `AS produk` dan `SELECT DISTINCT merek`.
- Level 2: `SUM(harga * stok)` bisa langsung dihitung di dalam `SELECT`.
- Level 3: Gunakan `GROUP BY kategori` dan `HAVING SUM(stok) >= 8`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan `SELECT *` dengan menulis nama kolom secara eksplisit, baik dari sisi performa maupun keamanan?
2. Apa bedanya `COUNT(*)` dengan `COUNT(nama_kolom)`?
3. Kapan kita memakai `HAVING`, dan kenapa `COUNT(*)` tidak boleh ditaruh di dalam `WHERE`?
4. Jika tabel punya 25 baris, apa yang tampil jika kita menjalankan `LIMIT 10 OFFSET 20`?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara kerja `GROUP BY` mengubah banyak baris mentah menjadi baris ringkasan?

---

## 11. Ringkasan Cepat

1. `SELECT kolom1, kolom2 FROM tabel;` mengambil kolom tertentu (hindari `SELECT *` di produksi).
2. `AS` mengganti nama tampilan kolom pada hasil query.
3. `DISTINCT` menghilangkan nilai duplikat dari hasil.
4. `LIMIT n OFFSET m` membatasi jumlah baris dan melewati `m` baris pertama (dasar pagination).
5. Agregat: `COUNT`, `SUM`, `AVG`, `MIN`, `MAX` meringkas banyak baris menjadi satu nilai.
6. `GROUP BY` mengelompokkan baris berdasarkan kolom tertentu agar agregat dihitung per grup.
7. `HAVING` menyaring hasil *setelah* `GROUP BY` dijalankan.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```sql
-- Level 1
SELECT nama_alat AS produk, harga FROM inventaris_alat_musik;
SELECT DISTINCT merek FROM inventaris_alat_musik;

-- Level 2
SELECT
    SUM(stok) AS total_semua_stok,
    MIN(harga) AS harga_termurah,
    MAX(harga) AS harga_termahal,
    SUM(harga * stok) AS total_nilai_aset
FROM inventaris_alat_musik;

-- Level 3
SELECT
    kategori,
    COUNT(*) AS jumlah_jenis,
    SUM(stok) AS total_stok
FROM inventaris_alat_musik
GROUP BY kategori
HAVING SUM(stok) >= 8;
-- Output: Gitar (3 jenis, stok 25) dan Keyboard (1 jenis, stok 8).
```

</details>

---

**Materi berikutnya:** [39. WHERE dan ORDER BY](39-where-dan-order-by.md)  
Kenapa urutannya begitu? `SELECT` baru mengambil semua baris sekaligus; sekarang kita belajar cara **menyaring baris spesifik** (`WHERE`, `ILIKE`, `NULL`) dan **mengurutkannya** (`ORDER BY`) agar fitur pencarian dan filter katalog bisa bekerja!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 39!
