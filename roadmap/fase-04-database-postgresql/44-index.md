# 44. Index

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs/current/indexes.html](https://www.postgresql.org/docs/current/indexes.html)  
> **Prasyarat dari Materi 39 & 43:** Kamu sudah bisa memakai `WHERE`, `ORDER BY`, dan `JOIN`.

---

## 1. Gambaran Besar

Saat aplikasimu baru punya 50 baris data, semua query `SELECT ... WHERE ...` terasa instan. Masalah baru muncul enam bulan kemudian ketika tabel transaksi sudah berisi **1 juta baris**: halaman admin tiba-tiba butuh 3 detik hanya untuk mencari satu nomor resi! Ini terjadi karena tanpa **Index**, PostgreSQL terpaksa membaca seluruh tabel dari baris pertama sampai terakhir (*Sequential Scan*). Materi ini membahas cara kerja Index, cara membuktikan kecepatannya dengan `EXPLAIN ANALYZE`, serta biaya yang harus dibayar jika memasang terlalu banyak index.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **buku ensiklopedia tebal 1.500 halaman**:
- **Tanpa Index (*Sequential Scan*):** Untuk mencari topik `"PostgreSQL"`, kamu harus membuka halaman 1, 2, 3... sampai halaman 1.240 satu per satu. Melelahkan dan lambat!
- **Dengan Index (B-Tree):** Kamu langsung membuka **Daftar Indeks di halaman belakang buku**, melihat huruf `"P"` -> `"PostgreSQL: hal. 1240"`, lalu langsung melompat ke halaman 1.240 dalam hitungan detik!
- **Biaya Index:** Setiap kali penerbit menambah bab baru (`INSERT`/`UPDATE`/`DELETE`), penerbit juga harus memperbarui daftar indeks di belakang buku, dan buku menjadi lebih tebal (memakan ruang penyimpanan).

| Bagian Analogi (Ensiklopedia) | Bagian Teknis Aslinya |
| :--- | :--- |
| Membaca dari halaman 1 sampai akhir | **Sequential Scan (`Seq Scan`)** |
| Daftar indeks di belakang buku | **Index (`B-Tree` Index)** |
| Langsung lompat ke halaman target | **Index Scan** |
| Buku lebih tebal & revisi lebih lama | Ruang disk ekstra + `INSERT`/`UPDATE`/`DELETE` sedikit lebih lambat |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / PHP | Di PostgreSQL (Index) | Status & Catatan |
| :--- | :--- | :--- |
| `array_search()` (cek satu per satu, $O(n)$) | **Seq Scan** (tanpa index) | Lambat jika datanya jutaan baris |
| Pencarian di kamus terurut / *Binary Search* ($O(\log n)$) | **B-Tree Index** (`CREATE INDEX`) | Sangat cepat untuk `=`, `<`, `>`, `BETWEEN`, `ORDER BY` |
| `PRIMARY KEY` & `UNIQUE` di Materi 37 | **Otomatis dibuatkan Index** oleh PostgreSQL! | Tidak perlu buat index manual lagi untuk kolom PK/UNIQUE |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Cara Kerja B-Tree Index & Perintah `CREATE INDEX`

B-Tree (*Balanced Tree*) adalah jenis index bawaan PostgreSQL. Struktur pohon terurut ini membuat pencarian dari jutaan baris hanya butuh beberapa langkah lompatan saja.

```sql
-- Membuat index biasa pada kolom yang sering dicari atau di-JOIN
CREATE INDEX idx_transaksi_pelanggan_id ON transaksi (pelanggan_id);

-- Membuat UNIQUE index (mencegah duplikat sekaligus mempercepat pencarian)
CREATE UNIQUE INDEX idx_transaksi_kode_unik ON transaksi (kode_resi);

-- Menghapus index jika tidak dibutuhkan lagi
DROP INDEX IF EXISTS idx_transaksi_pelanggan_id;
```

> [!NOTE]
> Di PostgreSQL, kolom `PRIMARY KEY` dan `UNIQUE` **sudah otomatis dibuatkan index**. Namun, **kolom Foreign Key TIDAK otomatis dibuatkan index** oleh PostgreSQL! Biasakan membuat index pada kolom FK yang sering dipakai `JOIN` atau `WHERE`.

### B. Membuktikan Efek Index dengan `EXPLAIN ANALYZE`

Jangan menebak performa query—ukur langsung dengan **`EXPLAIN ANALYZE`**:
- `EXPLAIN`: hanya menampilkan *rencana* eksekusi PostgreSQL.
- `EXPLAIN ANALYZE`: benar-benar **menjalankan** query tersebut dan melaporkan waktu eksekusi aslinya (dalam milidetik `ms`).

*(Catatan: Jangan jalankan `EXPLAIN ANALYZE` pada `DELETE` atau `UPDATE` tanpa membungkusnya di dalam `BEGIN; ... ROLLBACK;`, karena query-nya benar-benar dieksekusi!)*

### C. Biaya Index & Kapan TIDAK Perlu Index

Index bukan sihir tanpa harga:
1. **Memakan ruang disk** tambahan.
2. **Memperlambat operasi tulis** (`INSERT`, `UPDATE`, `DELETE`) karena setiap index di tabel ikut diperbarui.

**Kapan TIDAK perlu membuat index:**
- Tabel kecil (misalnya tabel `kategori` yang isinya cuma 10–50 baris; `Seq Scan` lebih cepat daripada baca index).
- Kolom yang sangat jarang dipakai di `WHERE`, `JOIN`, atau `ORDER BY`.
- Kolom dengan variasi nilai sangat sedikit (misalnya kolom `BOOLEAN` `aktif` di mana 95% isinya `true`).

---

## 5. Studi Kasus Utama: Tabel Transaksi Ratusan Ribu Baris

Kita akan membuat database `performa_db` dan mengisi **200.000 baris transaksi** dalam hitungan detik menggunakan fungsi bawaan PostgreSQL `generate_series()`, lalu membandingkan kecepatan pencarian sebelum dan sesudah memasang Index.

Buat file `fase4/44_index_transaksi.sql`:

```sql
-- File: fase4/44_index_transaksi.sql
DROP TABLE IF EXISTS transaksi;

CREATE TABLE transaksi (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    kode_resi VARCHAR(30) NOT NULL,
    pelanggan_id INTEGER NOT NULL,
    nominal INTEGER NOT NULL,
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Isi 200.000 baris dummy secara instan
INSERT INTO transaksi (kode_resi, pelanggan_id, nominal)
SELECT
    'RESI-' || i,
    (i % 5000) + 1,
    ((i * 17) % 500000) + 10000
FROM generate_series(1, 200000) AS i;

-- 1. Uji SEBELUM ada index pada kode_resi
EXPLAIN ANALYZE
SELECT * FROM transaksi WHERE kode_resi = 'RESI-185432';

-- 2. Pasang UNIQUE INDEX pada kode_resi
CREATE UNIQUE INDEX idx_transaksi_kode_resi ON transaksi (kode_resi);

-- 3. Uji SESUDAH ada index
EXPLAIN ANALYZE
SELECT * FROM transaksi WHERE kode_resi = 'RESI-185432';
```

Cara menjalankan:
```powershell
psql -U postgres -c "CREATE DATABASE performa_db;"
psql -U postgres -d performa_db -f fase4/44_index_transaksi.sql
```

**Tebak dulu:**
Bagaimana perbedaan rencana eksekusi (`Seq Scan` vs `Index Scan`) dan waktu eksekusi (`Execution Time`) sebelum dan sesudah `CREATE UNIQUE INDEX`?

**Jawaban:**
- **Sebelum index:** PostgreSQL memakai **`Parallel Seq Scan on transaksi`** (memeriksa ratusan ribu baris) dengan *Execution Time* sekitar **10–40 ms** (tergantung spesifikasi PC).
- **Sesudah index:** PostgreSQL langsung beralih ke **`Index Scan using idx_transaksi_kode_resi`** dengan *Execution Time* turun drastis menjadi sekitar **0.03–0.15 ms** (puluhan hingga ratusan kali lebih cepat!).

---

## 6. Cek di Terminal (`psql`) / GUI

1. Masuk ke `psql -U postgres -d performa_db`.
2. Jalankan `\di` untuk melihat daftar semua index yang ada di database aktif.
3. Coba jalankan `EXPLAIN ANALYZE SELECT * FROM transaksi WHERE pelanggan_id = 42;` (belum ada index), lalu buat `CREATE INDEX idx_transaksi_pelanggan ON transaksi (pelanggan_id);` dan jalankan ulang `EXPLAIN ANALYZE` untuk melihat perbedaannya!

---

## 7. Kesalahan Umum

### 1. Membungkus Kolom Terindeks dengan Fungsi di `WHERE`
- **Kode salah:** `SELECT * FROM transaksi WHERE LOWER(kode_resi) = 'resi-185432';`
- **Gejala:** Index `idx_transaksi_kode_resi` **diabaikan** oleh PostgreSQL dan kembali memakai `Seq Scan` yang lambat!
- **Penyebab:** Index B-Tree menyimpan nilai asli `kode_resi`, bukan hasil `LOWER(kode_resi)`.
- **Versi benar:** Samakan format data saat menyimpan, atau buat *expression index* jika memang perlu (`CREATE INDEX ... ON transaksi (LOWER(kode_resi))`).

### 2. Menggunakan `ILIKE '%kata%'` dengan Wildcard `%` di Depan
- **Gejala:** B-Tree index biasa tidak terpakai jika pola diawali `%` (seperti `'%laptop%'`), karena tidak tahu harus mulai mencari dari huruf apa.
- **Catatan:** `LIKE 'RESI-185%'` (tanpa `%` di depan) bisa memakai index khusus, sedangkan pencarian kata bebas di tengah kalimat pada tabel raksasa biasanya memakai fitur *Full-Text Search* atau *Trigram Index* (`pg_trgm`) pada proyek lanjut.

### 3. Memasang Index di Semua Kolom Secara Membabi Buta
- **Gejala:** Ukuran database membengkak dan proses `INSERT` massal terasa lambat.
- **Versi benar:** Pasang index hanya pada kolom yang terbukti sering dipakai di `WHERE`, `JOIN` (FK), atau `ORDER BY` pada tabel berukuran besar.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan & Ketersediaan:** Query lambat tanpa index adalah penyebab umum server aplikasi kehabisan koneksi (*timeout*) saat trafik sedang tinggi (*denial of service* tidak disengaja).
- **Keterkaitan:**
  - Di **Materi 45–47**, saat aplikasi PHP kita memfilter atau mengurutkan tabel `produk`, keberadaan index pada `kategori_id` dan `nama` menjaga respons halaman tetap cepat.
  - Di **Fase 6 (Laravel Migration)**, kita akan membuat index dengan mudah menggunakan `$table->index('pelanggan_id')` atau `->constrained()`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Gunakan tabel `transaksi` (200.000 baris) di database `performa_db`.

### Level 1 (Mudah)
Jalankan `EXPLAIN ANALYZE` untuk menghitung semua transaksi milik `pelanggan_id = 123`:
`SELECT COUNT(*) FROM transaksi WHERE pelanggan_id = 123;`
Catat apakah ia memakai `Seq Scan` dan berapa waktu eksekusinya.

### Level 2 (Sedang)
Buat index biasa bernama `idx_transaksi_pelanggan_id` pada kolom `pelanggan_id`, lalu jalankan ulang query Level 1 dengan `EXPLAIN ANALYZE`. Bandingkan jenis scan (`Bitmap Index Scan` / `Index Scan`) dan waktu eksekusinya!

### Level 3 (Menantang)
Kita sering menampilkan daftar transaksi terbaru milik satu pelanggan tertentu dengan query:
`SELECT id, kode_resi, nominal, dibuat_pada FROM transaksi WHERE pelanggan_id = 123 ORDER BY id DESC LIMIT 10;`
Buat sebuah **Composite Index** (index gabungan dua kolom: `(pelanggan_id, id DESC)`) dan buktikan dengan `EXPLAIN ANALYZE` bahwa PostgreSQL tidak perlu melakukan langkah *Sort* tambahan lagi.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: `CREATE INDEX idx_transaksi_pelanggan_id ON transaksi (pelanggan_id);`
- Level 3: `CREATE INDEX idx_transaksi_pelanggan_id_desc ON transaksi (pelanggan_id, id DESC);`

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `Seq Scan` dan `Index Scan`?
2. Mengapa kolom `PRIMARY KEY` dan `UNIQUE` tidak perlu dibuatkan `CREATE INDEX` lagi, sedangkan kolom Foreign Key sering kali perlu?
3. Apa efek samping jika kita memasang terlalu banyak index pada satu tabel?
4. Mengapa query `WHERE LOWER(email) = 'budi@mail.com'` tidak otomatis memakai index biasa pada kolom `email`?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan sebuah tabel **tidak** membutuhkan index tambahan?

---

## 11. Ringkasan Cepat

1. **Index** mempercepat `SELECT`, `WHERE`, `JOIN`, dan `ORDER BY` pada tabel besar (seperti daftar indeks di belakang buku).
2. `CREATE INDEX nama_idx ON tabel (kolom);` membuat index B-Tree standar.
3. `CREATE UNIQUE INDEX` mempercepat pencarian sekaligus menjaga keunikan nilai.
4. `PRIMARY KEY` dan `UNIQUE` otomatis punya index; **Foreign Key tidak otomatis punya index**.
5. Gunakan `EXPLAIN ANALYZE` untuk mengukur bukti nyata sebelum dan sesudah membuat index.
6. Index membuat ukuran penyimpanan lebih besar dan proses tulis (`INSERT`/`UPDATE`/`DELETE`) sedikit lebih lambat.
7. Jangan pasang index pada tabel kecil atau kolom yang jarang dicari.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```sql
-- Level 1
EXPLAIN ANALYZE SELECT COUNT(*) FROM transaksi WHERE pelanggan_id = 123;
-- Terlihat: Seq Scan / Parallel Seq Scan.

-- Level 2
CREATE INDEX idx_transaksi_pelanggan_id ON transaksi (pelanggan_id);
EXPLAIN ANALYZE SELECT COUNT(*) FROM transaksi WHERE pelanggan_id = 123;
-- Terlihat: Index Scan / Bitmap Index Scan, waktu jauh lebih singkat.

-- Level 3
CREATE INDEX idx_transaksi_pelanggan_id_desc ON transaksi (pelanggan_id, id DESC);
EXPLAIN ANALYZE
SELECT id, kode_resi, nominal, dibuat_pada
FROM transaksi
WHERE pelanggan_id = 123
ORDER BY id DESC
LIMIT 10;
-- Terlihat: Index Scan Backward / Index Scan using idx_transaksi_pelanggan_id_desc tanpa node Sort tambahan!
```

</details>

---

**Materi berikutnya:** [45. PDO PostgreSQL](45-pdo-postgresql.md)  
Kenapa urutannya begitu? Sampai Materi 44 kita baru bermain di terminal `psql`. Sekarang saatnya **menghubungkan PHP 8.6 dengan PostgreSQL** menggunakan **PDO (*PHP Data Objects*)** agar data dari database bisa tampil di halaman web browser!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 45!
