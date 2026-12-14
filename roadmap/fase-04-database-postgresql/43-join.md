# 43. JOIN

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs/current/queries-table-expressions.html#QUERIES-JOIN](https://www.postgresql.org/docs/current/queries-table-expressions.html#QUERIES-JOIN)  
> **Prasyarat dari Materi 41–42:** Kamu sudah paham Primary Key, Foreign Key, dan relasi tabel (1:N dan M:N).

---

## 1. Gambaran Besar

Setelah memecah data ke beberapa tabel terpisah (`pelanggan`, `pesanan`, `menu`, `detail_pesanan`), muncul tantangan baru: di tabel `pesanan`, yang tersimpan hanyalah `pelanggan_id = 1`, bukan namanya! Pengguna tentu tidak mau melihat struk bertuliskan *"Pelanggan #1 membeli Menu #4"*. Perintah **`JOIN`** adalah jembatan yang menggabungkan baris-baris dari dua atau lebih tabel berdasarkan kunci relasinya (`PK = FK`) menjadi satu hasil query yang utuh dan siap tampil di web.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu **kasir restoran** yang sedang mencocokkan **bon pesanan (`pesanan`)** dengan **buku daftar pelanggan (`pelanggan`)**:
- **`INNER JOIN`**: Hanya mencatat bon pesanan yang **pelanggannya jelas terdaftar** di buku pelanggan, dan hanya pelanggan yang **pernah pesan** yang muncul.
- **`LEFT JOIN`**: Menampilkan **SEMUA pelanggan** dari buku daftar (tabel kiri), baik yang sudah pernah pesan maupun yang belum pernah pesan sama sekali (kolom pesanannya bernilai `NULL`).
- **`RIGHT JOIN`**: Kebalikannya—menampilkan semua data dari tabel kanan, meski di kiri tidak ada pasangannya.
- **`FULL JOIN`**: Menampilkan semua baris dari kiri maupun kanan, ada pasangan atau tidak.

```text
  INNER JOIN             LEFT JOIN              RIGHT JOIN             FULL JOIN
  (Irisan saja)     (Semua Kiri + Irisan)  (Semua Kanan + Irisan)  (Semua Kiri & Kanan)
   ___   ___              ___   ___              ___   ___              ___   ___
  /   \_/   \            /###\_/   \            /   \_/###\            /###\_/###\
  |  |###|  |            |###|#|   |            |   |#|###|            |###|#|###|
  \___/ \___/            \___/ \___/            \___/ \___/            \___/ \___/
```

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di PHP Array (Fase 2–3) | Di PostgreSQL (`JOIN`) | Status & Catatan |
| :--- | :--- | :--- |
| Loop `foreach ($pesanan)` lalu cari `$pelanggan[$id]` | `FROM pesanan p JOIN pelanggan pl ON pl.id = p.pelanggan_id` | **JAUH LEBIH CEPAT:** Dicocokkan langsung oleh mesin database |
| Menggabungkan data + menghitung total manual | `JOIN ... GROUP BY ... SUM(...)` | **SATU QUERY SAJA** untuk laporan lengkap |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `INNER JOIN` dan Alias Tabel

Kita memberi alias singkat (`p` untuk `pesanan`, `pl` untuk `pelanggan`) agar query pendek dan jelas jika ada nama kolom yang sama (seperti `id` atau `nama`):

```sql
SELECT
    p.id AS id_pesanan,
    pl.nama AS nama_pelanggan,
    p.tanggal_pesan
FROM pesanan p
INNER JOIN pelanggan pl ON pl.id = p.pelanggan_id;
```
Penjelasan baris per baris:
- `FROM pesanan p`: tabel utama diberi alias `p`.
- `INNER JOIN pelanggan pl`: gabungkan dengan tabel `pelanggan` (alias `pl`). (`INNER JOIN` boleh ditulis singkat `JOIN`).
- `ON pl.id = p.pelanggan_id`: syarat pencocokan barisnya—cocokkan PK `pl.id` dengan FK `p.pelanggan_id`.

### B. `LEFT JOIN` (Menemukan Data yang Belum Punya Pasangan!)

Sangat berguna untuk laporan seperti *"Siapa saja pelanggan yang BELUM pernah memesan?"* atau *"Menu apa yang belum pernah laku?"*:

```sql
SELECT
    pl.nama AS nama_pelanggan,
    COUNT(p.id) AS jumlah_pesanan
FROM pelanggan pl
LEFT JOIN pesanan p ON p.pelanggan_id = pl.id
GROUP BY pl.id, pl.nama;
```
> [!IMPORTANT]
> Perhatikan `COUNT(p.id)`! Jangan memakai `COUNT(*)` pada `LEFT JOIN` jika ingin menghitung jumlah pesanan, karena pelanggan yang belum pernah pesan tetap punya 1 baris hasil `LEFT JOIN` dengan `p.id = NULL`. `COUNT(p.id)` mengabaikan `NULL` sehingga hasilnya tepat `0`!

### C. `JOIN` Banyak Tabel + `GROUP BY`

Menghubungkan 4 tabel sekaligus (`pesanan` -> `pelanggan`, `detail_pesanan`, `menu`) untuk membuat nota total bayar per pesanan:

```sql
SELECT
    p.id AS id_pesanan,
    pl.nama AS pelanggan,
    SUM(dp.jumlah * m.harga) AS total_bayar
FROM pesanan p
JOIN pelanggan pl ON pl.id = p.pelanggan_id
JOIN detail_pesanan dp ON dp.pesanan_id = p.id
JOIN menu m ON m.id = dp.menu_id
GROUP BY p.id, pl.nama
ORDER BY p.id ASC;
```

---

## 5. Studi Kasus Utama: Pesanan Restoran

Kamu mengelola database `restoran_db` berisi 4 tabel: `pelanggan`, `menu`, `pesanan`, dan `detail_pesanan`. Kita ingin melihat:
1. Rincian item setiap pesanan.
2. Total tagihan per pesanan.
3. Pelanggan yang belum pernah memesan sama sekali (`LEFT JOIN`).

Buat file `fase4/43_restoran.sql`:

```sql
-- File: fase4/43_restoran.sql
DROP TABLE IF EXISTS detail_pesanan;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS pelanggan;

CREATE TABLE pelanggan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL
);

CREATE TABLE menu (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_menu VARCHAR(100) NOT NULL,
    harga INTEGER NOT NULL
);

CREATE TABLE pesanan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pelanggan_id BIGINT NOT NULL REFERENCES pelanggan(id) ON DELETE RESTRICT,
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE detail_pesanan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pesanan_id BIGINT NOT NULL REFERENCES pesanan(id) ON DELETE CASCADE,
    menu_id BIGINT NOT NULL REFERENCES menu(id) ON DELETE RESTRICT,
    jumlah INTEGER NOT NULL CHECK (jumlah > 0)
);

INSERT INTO pelanggan (nama) VALUES ('Tari'), ('Bimo'), ('Sinta');
INSERT INTO menu (nama_menu, harga) VALUES
('Nasi Goreng', 25000),
('Es Teh Manis', 6000),
('Ayam Bakar', 32000);

-- Tari (1) pesan 2x; Bimo (2) pesan 1x; Sinta (3) belum pernah pesan
INSERT INTO pesanan (pelanggan_id) VALUES (1), (2);
INSERT INTO detail_pesanan (pesanan_id, menu_id, jumlah) VALUES
(1, 1, 2), -- Tari: 2 Nasi Goreng = 50.000
(1, 2, 2), -- Tari: 2 Es Teh = 12.000
(2, 3, 1); -- Bimo: 1 Ayam Bakar = 32.000

-- Laporan 1: Total tagihan per pesanan
SELECT
    p.id AS id_pesanan,
    pl.nama AS pelanggan,
    SUM(dp.jumlah * m.harga) AS total_bayar
FROM pesanan p
JOIN pelanggan pl ON pl.id = p.pelanggan_id
JOIN detail_pesanan dp ON dp.pesanan_id = p.id
JOIN menu m ON m.id = dp.menu_id
GROUP BY p.id, pl.nama
ORDER BY p.id ASC;

-- Laporan 2: Semua pelanggan beserta jumlah pesanannya (termasuk Sinta yang 0)
SELECT
    pl.nama,
    COUNT(p.id) AS total_pesanan
FROM pelanggan pl
LEFT JOIN pesanan p ON p.pelanggan_id = pl.id
GROUP BY pl.id, pl.nama
ORDER BY pl.id ASC;
```

Cara menjalankan:
```powershell
psql -U postgres -c "CREATE DATABASE restoran_db;"
psql -U postgres -d restoran_db -f fase4/43_restoran.sql
```

**Tebak dulu:**
Pada Laporan 2, jika kita mengganti `COUNT(p.id)` menjadi `COUNT(*)`, berapa `total_pesanan` yang muncul untuk `'Sinta'`?

**Jawaban:**
Akan muncul **`1`** (salah!), karena `LEFT JOIN` tetap menghasilkan 1 baris untuk `'Sinta'` dengan kolom `p.id` bernilai `NULL`, dan `COUNT(*)` ikut menghitung baris yang bernilai `NULL`.

---

## 6. Cek di Terminal (`psql`) / GUI

1. Masuk ke `psql -U postgres -d restoran_db`.
2. Jalankan Laporan 1 dan Laporan 2, lalu cocokkan angkanya:
   - Pesanan #1 (Tari): `62000`
   - Pesanan #2 (Bimo): `32000`
   - Jumlah pesanan Sinta: `0`

---

## 7. Kesalahan Umum

### 1. Nama Kolom Ambigu (`column reference "id" is ambiguous`)
- **Kode salah:** `SELECT id, nama FROM pesanan JOIN pelanggan ON pelanggan.id = pesanan.pelanggan_id;`
- **Penyebab:** Kedua tabel sama-sama punya kolom `id`.
- **Versi benar:** Selalu awali dengan alias tabel: `SELECT p.id, pl.nama ...`.

### 2. Menaruh Filter Tabel Kanan di `WHERE` Saat Memakai `LEFT JOIN`
- **Gejala:** `LEFT JOIN` diam-diam berubah menjadi `INNER JOIN` karena baris `NULL` terbuang oleh `WHERE`.
- **Versi benar:** Jika ingin memfilter kondisi pada tabel kanan tanpa membuang baris kiri yang belum punya pasangan, taruh syaratnya di klausa `ON`, bukan `WHERE` (kecuali memang sengaja mencari yang `WHERE p.id IS NULL`).

### 3. Lupa Klausa `ON` / Kondisi Salah (Cartesian Product)
- **Gejala:** Jumlah baris membengkak jadi `jumlah_baris_A * jumlah_baris_B`!
- **Versi benar:** Pastikan setiap `JOIN` selalu punya `ON` yang mencocokkan `PK = FK`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Saat melakukan `JOIN` dari tabel sensitif (seperti `users`), tetap pilih kolom secara spesifik (`u.id, u.nama`), jangan pernah menulis `SELECT *` yang ikut menarik `u.password_hash`.
- **Keterkaitan:**
  - Di **Materi 44 (Index)**, kita akan melihat bahwa kolom Foreign Key yang sering dipakai di `ON` pada `JOIN` sangat terbantu jika memiliki index agar `JOIN` ribuan baris tetap kilat.
  - Di **Materi 47 (Praktik)**, kita akan memakai `JOIN` untuk menampilkan `nama_kategori` pada daftar `produk`.
  - Di **Fase 8**, kamu akan mengenal masalah performa N+1 di Laravel dan melihat bahwa solusi *Eager Loading* Laravel sebenarnya bekerja dengan cara yang mirip `JOIN` / query terstruktur.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Menggunakan database `restoran_db` di atas, buatlah query laporan baru:

### Level 1 (Mudah)
Tampilkan daftar rincian pesanan berisi: `id_pesanan`, `nama_menu`, `harga`, `jumlah`, dan `subtotal` (`dp.jumlah * m.harga`), urutkan berdasarkan `p.id ASC`.

### Level 2 (Sedang)
Tampilkan **semua menu** beserta **total porsi terjual** (`COALESCE(SUM(dp.jumlah), 0)`). Pastikan menu yang belum pernah dipesan (jika ada) tetap muncul dengan angka `0`. *(Petunjuk: `COALESCE(nilai, 0)` mengubah `NULL` menjadi `0`!)*

### Level 3 (Menantang)
Tampilkan **total uang yang sudah dibelanjakan oleh masing-masing pelanggan** (semua pelanggan, termasuk `'Sinta'` yang harus tampil dengan total `0`), urutkan dari pelanggan yang paling banyak belanja (`DESC`).

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `JOIN` tabel `pesanan`, `detail_pesanan`, dan `menu`.
- Level 2: Mulai dari `FROM menu m LEFT JOIN detail_pesanan dp ON dp.menu_id = m.id`.
- Level 3: Mulai dari `FROM pelanggan pl LEFT JOIN pesanan p ... LEFT JOIN detail_pesanan dp ... LEFT JOIN menu m ...`, lalu pakai `COALESCE(SUM(dp.jumlah * m.harga), 0)`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan utama antara `INNER JOIN` dan `LEFT JOIN`?
2. Mengapa kita harus memakai `COUNT(kolom_tabel_kanan)` bukan `COUNT(*)` saat menghitung relasi di `LEFT JOIN`?
3. Apa fungsi fungsi `COALESCE(SUM(...), 0)` pada laporan `LEFT JOIN`?
4. Apa yang terjadi jika kedua tabel yang di-`JOIN` sama-sama memiliki kolom bernama `nama` dan kita lupa memberi alias tabel di `SELECT`?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara menentukan kapan harus memakai `INNER JOIN` dan kapan harus memakai `LEFT JOIN`?

---

## 11. Ringkasan Cepat

1. `JOIN` menggabungkan beberapa tabel berdasarkan kecocokan kunci (`ON tabel_a.pk = tabel_b.fk`).
2. `INNER JOIN` (atau `JOIN`) hanya mengambil baris yang punya pasangan di kedua tabel.
3. `LEFT JOIN` mengambil semua baris tabel kiri, dan mengisi `NULL` jika di kanan tidak ada pasangan.
4. Selalu gunakan alias tabel (`p.id`, `pl.nama`) agar bebas error ambigu.
5. Gunakan `COUNT(kanan.id)` dan `COALESCE(SUM(...), 0)` agar data tanpa pasangan terbaca `0`, bukan `1` atau `NULL`.
6. Gabungkan `JOIN` dengan `GROUP BY` untuk membuat laporan rekap transaksi yang kuat.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```sql
-- Level 1
SELECT
    p.id AS id_pesanan,
    m.nama_menu,
    m.harga,
    dp.jumlah,
    (dp.jumlah * m.harga) AS subtotal
FROM pesanan p
JOIN detail_pesanan dp ON dp.pesanan_id = p.id
JOIN menu m ON m.id = dp.menu_id
ORDER BY p.id ASC;

-- Level 2
SELECT
    m.nama_menu,
    COALESCE(SUM(dp.jumlah), 0) AS total_terjual
FROM menu m
LEFT JOIN detail_pesanan dp ON dp.menu_id = m.id
GROUP BY m.id, m.nama_menu
ORDER BY total_terjual DESC;

-- Level 3
SELECT
    pl.nama,
    COALESCE(SUM(dp.jumlah * m.harga), 0) AS total_belanja
FROM pelanggan pl
LEFT JOIN pesanan p ON p.pelanggan_id = pl.id
LEFT JOIN detail_pesanan dp ON dp.pesanan_id = p.id
LEFT JOIN menu m ON m.id = dp.menu_id
GROUP BY pl.id, pl.nama
ORDER BY total_belanja DESC;
```

</details>

---

**Materi berikutnya:** [44. Index](44-index.md)  
Kenapa urutannya begitu? Sekarang kamu sudah bisa menulis query `WHERE` dan `JOIN` yang kompleks. Tapi saat datamu tumbuh jadi ratusan ribu atau jutaan baris, query-query itu bisa tiba-tiba melambat drastis! Di Materi 44 kita belajar bagaimana **Index** membuat pencarian jutaan baris tetap secepat kilat.

Ketik **"lanjut"** jika kamu siap masuk ke Materi 44!
