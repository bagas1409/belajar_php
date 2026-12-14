# 39. WHERE dan ORDER BY

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs/current/queries-table-expressions.html](https://www.postgresql.org/docs/current/queries-table-expressions.html)  
> **Prasyarat dari Materi 38:** Kamu sudah bisa menggunakan `SELECT`, alias `AS`, dan `LIMIT`/`OFFSET`.

---

## 1. Gambaran Besar

Saat pengguna mencari kos-kosan di aplikasi, mereka tidak mau melihat ribuan kos sekaligus secara acak—mereka ingin memfilter: *"Cari kos di Depok yang harganya di bawah 1,5 juta, ada WiFi, dan urutkan dari yang termurah."* Di SQL, penyaringan itu dilakukan oleh **`WHERE`** dan pengurutannya dilakukan oleh **`ORDER BY`**. Tanpa memahami keduanya (termasuk jebakan nilai `NULL` dan perbedaan `LIKE` vs `ILIKE` di PostgreSQL), fitur pencarianmu akan menampilkan hasil yang salah atau urutannya berantakan saat pagination.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu mencari kamar di **agen properti kos-kosan**:
- **`WHERE`** adalah **daftar syarat yang kamu sebutkan ke agen**: *"Saya mau yang di daerah Depok (`kota = 'Depok'`), harga 1 juta sampai 1,5 juta (`BETWEEN`), bukan khusus putri, dan ada kata 'wifi' di deskripsinya (`ILIKE`)."*
- **`IS NULL` / `IS NOT NULL`** adalah pertanyaan: *"Cari kos yang kolom catatannya masih kosong (belum diisi pemilik)"*—ingat, kolom kosong di database bukan `= ''`, tapi `IS NULL`.
- **`ORDER BY`** adalah **cara agen menyusun brosur di mejamu**: *"Susun dari harga termurah ke termahal (`ASC`), dan kalau harganya sama, susun yang kamarnya paling luas dulu (`DESC`)."*

| Bagian Analogi (Agen Kos) | Bagian Teknis Aslinya |
| :--- | :--- |
| Syarat filter kos | `WHERE harga <= 1500000 AND kota = 'Depok'` |
| Cari kata tanpa peduli huruf besar/kecil | `ILIKE '%wifi%'` (khas PostgreSQL!) |
| Cek data yang belum diisi | `WHERE catatan IS NULL` |
| Urutkan dari termurah lalu terluas | `ORDER BY harga ASC, luas_m2 DESC` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / PHP (Fase 1–2) | Di PostgreSQL (`WHERE` & `ORDER BY`) | Status & Catatan |
| :--- | :--- | :--- |
| `===` untuk membandingkan sama | `=` (satu sama dengan!) | **BERBEDA!** SQL memakai `=` dan `<>` atau `!=` |
| `&&`, `\|\|`, `!` | `AND`, `OR`, `NOT` | **BERBEDA kata kunci** |
| `$x === null` | `x IS NULL` (BUKAN `x = NULL`) | **JEBAKAN KLASIK!** `= NULL` selalu salah/unknown |
| `stripos($teks, 'wifi') !== false` | `teks ILIKE '%wifi%'` | **KHAS PostgreSQL:** `LIKE` peka huruf besar/kecil, `ILIKE` tidak! |
| `usort($data, ...)` di PHP | `ORDER BY kolom1 ASC, kolom2 DESC` | **JAUH LEBIH RINGKAS & CEPAT** di database |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Operator Perbandingan & Logika (`AND`, `OR`, `NOT`)

Operator perbandingan di SQL: `=`, `!=` (atau `<>`), `<`, `<=`, `>`, `>=`.
Gunakan tanda kurung `(...)` saat menggabungkan `AND` dan `OR`, karena `AND` dievaluasi lebih dulu daripada `OR`!

```sql
SELECT nama_kos, kota, harga_bulanan
FROM kos
WHERE (kota = 'Depok' OR kota = 'Bekasi')
  AND harga_bulanan <= 1500000
  AND NOT khusus_putri;
```
Penjelasan baris per baris:
- `(kota = 'Depok' OR kota = 'Bekasi')`: kurung memastikan syarat kota dievaluasi bersama sebelum digabung `AND`.
- `AND NOT khusus_putri`: karena `khusus_putri` bertipe `BOOLEAN`, `NOT khusus_putri` berarti `khusus_putri = false`.

### B. `IN` dan `BETWEEN`

- **`IN (...)`**: cara singkat menulis banyak `OR` untuk kolom yang sama.
- **`BETWEEN a AND b`**: rentang **inklusif** (ujung `a` dan `b` ikut masuk!).

```sql
SELECT nama_kos, kota, harga_bulanan
FROM kos
WHERE kota IN ('Depok', 'Bandung', 'Yogyakarta')
  AND harga_bulanan BETWEEN 800000 AND 1500000;
```

### C. `LIKE` vs `ILIKE` (Khas PostgreSQL!)

Wildcard di SQL:
- `%` = nol atau banyak karakter apa saja.
- `_` = tepat satu karakter apa saja.

Di PostgreSQL:
- **`LIKE`** bersifat **case-sensitive** (`'Wifi'` TIDAK cocok dengan `'%wifi%'`).
- **`ILIKE`** (ekstensi khas PostgreSQL) bersifat **case-insensitive** (`'WiFi'`, `'WIFI'`, `'wifi'` semua cocok!).

```sql
-- Mencari kos yang fasilitasnya menyebut kata wifi (huruf besar/kecil bebas)
SELECT nama_kos, fasilitas
FROM kos
WHERE fasilitas ILIKE '%wifi%';
```

### D. Jebakan `NULL`: Selalu Pakai `IS NULL` / `IS NOT NULL`

Di SQL, `NULL` berarti **"tidak diketahui / belum ada nilai"**. Karena tidak diketahui, `NULL = NULL` hasilnya bukan `true`, melainkan `NULL` (dianggap salah oleh `WHERE`)!

```sql
-- SALAH: tidak akan pernah mengembalikan baris apa pun!
SELECT nama_kos FROM kos WHERE catatan = NULL;

-- BENAR:
SELECT nama_kos FROM kos WHERE catatan IS NULL;
SELECT nama_kos FROM kos WHERE catatan IS NOT NULL;
```

### E. `ORDER BY` (Satu/Banyak Kolom) + `LIMIT/OFFSET`

- `ASC` = urut naik (`A–Z`, kecil ke besar) — ini nilai **default** jika tidak ditulis.
- `DESC` = urut turun (`Z–A`, besar ke kecil).

```sql
SELECT nama_kos, kota, harga_bulanan, sisa_kamar
FROM kos
WHERE sisa_kamar > 0
ORDER BY harga_bulanan ASC, sisa_kamar DESC
LIMIT 5 OFFSET 0;
```
Penjelasan: urutkan dari `harga_bulanan` termurah dulu; jika ada dua kos dengan harga persis sama, taruh yang `sisa_kamar`-nya lebih banyak di atas; lalu ambil 5 baris pertama.

---

## 5. Studi Kasus Utama: Pencarian Kos-Kosan

Kamu membangun fitur pencarian kos-kosan di database `cari_kos_db` dengan filter kota, rentang harga, fasilitas WiFi, dan urutan harga termurah.

Buat file `fase4/39_pencarian_kos.sql`:

```sql
-- File: fase4/39_pencarian_kos.sql
DROP TABLE IF EXISTS kos;

CREATE TABLE kos (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_kos VARCHAR(120) NOT NULL,
    kota VARCHAR(60) NOT NULL,
    tipe VARCHAR(20) NOT NULL, -- 'Putra', 'Putri', 'Campur'
    harga_bulanan INTEGER NOT NULL,
    sisa_kamar INTEGER NOT NULL,
    fasilitas TEXT NOT NULL,
    catatan TEXT -- Boleh NULL
);

INSERT INTO kos (nama_kos, kota, tipe, harga_bulanan, sisa_kamar, fasilitas, catatan) VALUES
('Kos Melati Indah', 'Depok', 'Putri', 1200000, 3, 'AC, WiFi kencang, Kamar Mandi Dalam', 'Dekat stasiun UI'),
('Kos Bintang Mas', 'Depok', 'Putra', 950000, 5, 'Kipas, wifi gratis, Parkir Motor', NULL),
('Kos Harmoni', 'Depok', 'Campur', 1500000, 0, 'AC, WiFi, Dapur Bersama', 'Penuh bulan ini'),
('Kos Cempaka', 'Bandung', 'Putri', 1100000, 2, 'Kasur, Lemari, Water Heater', NULL),
('Kos Ganesha', 'Bandung', 'Campur', 1350000, 4, 'AC, WiFi, Meja Belajar', 'Bebas jam malam'),
('Kos Mentari', 'Yogyakarta', 'Putra', 850000, 6, 'WiFi, Parkir Luas', NULL);

-- Query pencarian utama:
-- Kos di Depok atau Bandung, masih ada kamar, harga 800rb - 1.4jt, ada WiFi,
-- urutkan harga termurah, ambil halaman 1 (maks 2 data per halaman).
SELECT id, nama_kos, kota, harga_bulanan, sisa_kamar
FROM kos
WHERE kota IN ('Depok', 'Bandung')
  AND sisa_kamar > 0
  AND harga_bulanan BETWEEN 800000 AND 1400000
  AND fasilitas ILIKE '%wifi%'
ORDER BY harga_bulanan ASC, sisa_kamar DESC
LIMIT 2 OFFSET 0;
```

Cara menjalankan:
```powershell
psql -U postgres -c "CREATE DATABASE cari_kos_db;"
psql -U postgres -d cari_kos_db -f fase4/39_pencarian_kos.sql
```

**Tebak dulu:**
Dari 6 kos di atas, mengapa `'Kos Harmoni'` dan `'Kos Cempaka'` tidak masuk hasil query pencarian utama?

**Jawaban:**
- `'Kos Harmoni'` gugur karena `sisa_kamar` adalah `0` (gagal di `sisa_kamar > 0`) dan harganya `1500000` (di luar `BETWEEN 800000 AND 1400000`).
- `'Kos Cempaka'` gugur karena di kolom `fasilitas` tidak ada kata `wifi`.
- Yang lolos dan tampil (urut termurah): `Kos Bintang Mas` (950.000) dan `Kos Melati Indah` (1.200.000). (`Kos Ganesha` 1.350.000 ada di halaman 2 karena `LIMIT 2`).

---

## 6. Cek di Terminal (`psql`) / GUI

1. Jalankan `psql -U postgres -d cari_kos_db`.
2. Bandingkan hasil `WHERE fasilitas LIKE '%wifi%'` vs `WHERE fasilitas ILIKE '%wifi%'`. Kamu akan melihat `LIKE` melewatkan `'WiFi'` huruf kapital, sedangkan `ILIKE` menangkap semuanya!
3. Cek `SELECT nama_kos, catatan FROM kos WHERE catatan IS NULL;` untuk memastikan 3 kos tanpa catatan muncul.

---

## 7. Kesalahan Umum

### 1. Lupa Kurung Saat Mencampur `AND` dan `OR`
- **Kode salah:**
  ```sql
  SELECT * FROM kos WHERE kota = 'Depok' OR kota = 'Bandung' AND harga_bulanan <= 1000000;
  ```
- **Gejala:** Semua kos di Depok (termasuk yang harganya 5 juta!) ikut muncul, karena PostgreSQL membacanya sebagai `kota = 'Depok' OR (kota = 'Bandung' AND harga_bulanan <= 1000000)`.
- **Versi benar:** Bungkus `OR` dengan kurung: `(kota = 'Depok' OR kota = 'Bandung') AND harga_bulanan <= 1000000`.

### 2. Memakai `= NULL` atau `!= NULL`
- **Gejala:** Query selalu mengembalikan `0 rows`, padahal jelas ada data kosong.
- **Versi benar:** Selalu gunakan `IS NULL` atau `IS NOT NULL`.

### 3. Memakai `LIMIT/OFFSET` Tanpa `ORDER BY`
- **Gejala:** Saat halaman 2 dibuka, data yang muncul bisa acak atau bahkan ada item dari halaman 1 yang muncul lagi.
- **Versi benar:** Selalu tambahkan `ORDER BY` (ideal sampai kolom unik seperti `ORDER BY harga_bulanan ASC, id ASC`) sebelum `LIMIT`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Nanti saat pencarian `ILIKE '%kata%'` dihubungkan dengan input pengguna dari PHP (`$_GET['q']`), **jangan pernah** menggabungkan string SQL secara langsung (`"WHERE nama ILIKE '%" . $_GET['q'] . "%'"`) karena sangat rentan **SQL Injection**. Kita wajib memakai **Prepared Statements** (Materi 46).
- **Keterkaitan:**
  - Di **Materi 40**, kita memakai `WHERE` untuk membatasi baris mana yang boleh diubah (`UPDATE`) atau dihapus (`DELETE`) agar tidak menghancurkan seluruh tabel.
  - Di **Materi 47 (Praktik)**, filter pencarian, sort kolom, dan pagination di aplikasi PHP produk semuanya bertumpu pada materi ini!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Tabel **`lowongan_kerja`** di portal karir (kolom: `id`, `posisi`, `perusahaan`, `kota`, `gaji_min`, `remote`, `ditutup_pada` [boleh `NULL`]).

```sql
CREATE TABLE lowongan_kerja (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    posisi VARCHAR(120) NOT NULL,
    perusahaan VARCHAR(100) NOT NULL,
    kota VARCHAR(60) NOT NULL,
    gaji_min INTEGER NOT NULL,
    remote BOOLEAN NOT NULL DEFAULT false,
    ditutup_pada DATE
);

INSERT INTO lowongan_kerja (posisi, perusahaan, kota, gaji_min, remote, ditutup_pada) VALUES
('Backend PHP Developer', 'PT Maju Jaya', 'Jakarta', 9000000, true, '2026-12-31'),
('Frontend React Engineer', 'CV Kreatif', 'Bandung', 7500000, false, NULL),
('Fullstack Laravel Dev', 'Tech Nusantara', 'Jakarta', 11000000, true, '2026-11-30'),
('Junior QA Tester', 'PT Aman Sentosa', 'Surabaya', 5500000, false, NULL),
('Data Analyst', 'Startup Kilat', 'Yogyakarta', 8000000, true, '2026-12-15');
```

### Level 1 (Mudah)
Tampilkan `posisi`, `perusahaan`, dan `gaji_min` untuk semua lowongan yang bisa **`remote`** (`true`) dan berlokasi di **`Jakarta`**, urutkan dari `gaji_min` tertinggi.

### Level 2 (Sedang)
Cari lowongan yang:
- Kolom `ditutup_pada` masih kosong (`NULL`), **ATAU**
- `gaji_min` antara `7000000` sampai `10000000` **dan** posisinya mengandung kata `'developer'` (tidak peduli huruf besar/kecil).

### Level 3 (Menantang)
Tampilkan halaman ke-2 (dengan ukuran 2 baris per halaman) dari semua lowongan di luar kota `'Surabaya'`, diurutkan berdasarkan `remote` (`true` duluan, `false` belakangan — petunjuk: di PostgreSQL `DESC` menaruh `true` di atas `false`), lalu `gaji_min` tertinggi, dan `id` terkecil.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `WHERE remote = true AND kota = 'Jakarta' ORDER BY gaji_min DESC`.
- Level 2: Gunakan kurung pada bagian `AND` / `OR`, pakai `IS NULL`, `BETWEEN`, dan `ILIKE '%developer%'`.
- Level 3: Pakai `kota <> 'Surabaya'` (atau `!=`), `ORDER BY remote DESC, gaji_min DESC, id ASC`, dan `LIMIT 2 OFFSET 2`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa `WHERE kolom = NULL` tidak pernah bekerja di SQL? Bagaimana cara yang benar?
2. Apa perbedaan utama antara `LIKE` dan `ILIKE` di PostgreSQL?
3. Apakah nilai batas awal dan akhir pada `BETWEEN 100 AND 200` ikut terpilih?
4. Mengapa urutan `ORDER BY harga ASC, id ASC` penting saat kita memakai `LIMIT` dan `OFFSET` untuk pagination?
5. **Jelaskan dengan kata-katamu sendiri:** Apa bahayanya menulis `WHERE A OR B AND C` tanpa tanda kurung?

---

## 11. Ringkasan Cepat

1. `WHERE` menyaring baris berdasarkan kondisi sebelum ditampilkan atau dihitung.
2. Operator logika SQL: `AND`, `OR`, `NOT` (selalu pakai kurung saat mencampur `AND` dan `OR`).
3. `IN (...)` meringkas banyak `OR`; `BETWEEN a AND b` menyaring rentang inklusif.
4. `ILIKE` adalah fitur PostgreSQL untuk pencarian teks yang tidak peduli huruf besar/kecil.
5. Selalu gunakan `IS NULL` / `IS NOT NULL` untuk mengecek data kosong.
6. `ORDER BY kolom ASC|DESC` mengurutkan hasil (bisa bertingkat banyak kolom).
7. Pasangkan `ORDER BY` dengan `LIMIT` dan `OFFSET` untuk pagination yang konsisten.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```sql
-- Level 1
SELECT posisi, perusahaan, gaji_min
FROM lowongan_kerja
WHERE remote = true AND kota = 'Jakarta'
ORDER BY gaji_min DESC;

-- Level 2
SELECT posisi, perusahaan, gaji_min, ditutup_pada
FROM lowongan_kerja
WHERE ditutup_pada IS NULL
   OR (gaji_min BETWEEN 7000000 AND 10000000 AND posisi ILIKE '%developer%');

-- Level 3
SELECT id, posisi, kota, remote, gaji_min
FROM lowongan_kerja
WHERE kota <> 'Surabaya'
ORDER BY remote DESC, gaji_min DESC, id ASC
LIMIT 2 OFFSET 2;
```

</details>

---

**Materi berikutnya:** [40. INSERT, UPDATE, DELETE](40-insert-update-delete.md)  
Kenapa urutannya begitu? Setelah mahir membaca dan menyaring data, sekarang kita belajar memanipulasi data secara aman—menambah (`INSERT` + `RETURNING`), mengubah (`UPDATE`), menghapus (`DELETE`), dan membungkusnya dalam transaksi agar data tidak pernah rusak setengah jalan!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 40!
