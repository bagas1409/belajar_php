# 48. Ujian Fase 4: Database PostgreSQL & PDO

> **Fase 4: Database PostgreSQL — Evaluasi Akhir Fase**  
> **Versi acuan:** PHP 8.6 & PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> **Aturan main:** Kerjakan tanpa melihat kunci jawaban terlebih dahulu! Untuk tantangan kode, kamu boleh membaca dokumentasi resmi (`postgresql.org/docs` atau `php.net`), tetapi buatlah kode dari nol tanpa menyalin kerangka dari Materi 47.

---

## Bagian A: Soal Campuran (Teori, Analisis SQL, & Debugging — 10 Soal)

1. **(Tipe Data & Konvensi)** Mengapa kita disarankan memakai `NUMERIC(12, 2)` untuk harga uang dibanding `FLOAT`, dan `snake_case` huruf kecil tanpa tanda kutip ganda untuk nama tabel/kolom di PostgreSQL?
2. **(Constraint & DDL)** Kamu diminta menambah kolom `kode_pos VARCHAR(10) NOT NULL` ke tabel `alamat` yang sudah berisi 500 baris data. Mengapa `ALTER TABLE alamat ADD COLUMN kode_pos VARCHAR(10) NOT NULL;` akan gagal, dan bagaimana cara memperbaikinya?
3. **(NULL & Logika)** Apa yang salah dengan query di bawah ini? Tuliskan versi benarnya:
   ```sql
   SELECT nama FROM pelanggan WHERE kota = 'Bandung' OR kota = 'Depok' AND telepon != NULL;
   ```
4. **(JOIN & Agregasi)** Perhatikan query laporan berikut:
   ```sql
   SELECT k.nama, COUNT(*) AS jumlah_produk
   FROM kategori k
   LEFT JOIN produk p ON p.kategori_id = k.id
   GROUP BY k.id, k.nama;
   ```
   Jika kategori `'Elektronik'` belum memiliki satu pun produk di tabel `produk`, angka apa yang tampil untuk `jumlah_produk`? Mengapa, dan bagaimana memperbaikinya?
5. **(Relasi & Foreign Key)** Kamu punya tabel `pasien` dan `rekam_medis`. Satu pasien bisa punya banyak catatan rekam medis. Di tabel mana Foreign Key diletakkan, dan aksi `ON DELETE` apa (`RESTRICT` atau `CASCADE`) yang paling masuk akal secara hukum/medis? Jelaskan alasannya!
6. **(Index)** Jelaskan mengapa kolom `PRIMARY KEY` dan `UNIQUE` tidak perlu dibuatkan `CREATE INDEX` secara manual, tetapi kolom Foreign Key (`kategori_id` di tabel `produk`) sangat disarankan dibuatkan index.
7. **(PDO)** Sebutkan 3 opsi wajib saat membuat `new PDO(...)` di PHP dan jelaskan fungsi masing-masing!
8. **(SQL Injection)** Perhatikan kode PHP berikut:
   ```php
   $sort = $_GET['sort'] ?? 'id';
   $stmt = $pdo->prepare('SELECT id, nama FROM barang ORDER BY :sort ASC');
   $stmt->execute(['sort' => $sort]);
   ```
   Apakah kode ini bisa mengurutkan berdasarkan kolom `nama` saat `?sort=nama` dikirim? Mengapa, dan bagaimana cara yang benar?
9. **(RETURNING vs lastInsertId)** Bagaimana cara paling andal mendapatkan `id` baris yang baru saja dimasukkan lewat `INSERT` di PDO PostgreSQL?
10. **(Transaksi)** Dalam sistem transfer poin antar anggota (`UPDATE poin - 100` pada pengirim, lalu `UPDATE poin + 100` pada penerima), apa yang terjadi jika server mati tepat setelah query pertama tanpa memakai `BEGIN`/`COMMIT`?

<details>
<summary>🔑 Kunci Jawaban Bagian A (Buka Setelah Selesai Menjawab)</summary>

1. `FLOAT` memakai biner titik mengambang yang bisa memunculkan error pembulatan (`0.1 + 0.2 != 0.3`), sedangkan `NUMERIC(12,2)` presisi eksak. `snake_case` tanpa kutip ganda mencegah keharusan mengetik tanda kutip ganda + huruf besar persis di setiap query.
2. Gagal karena 500 baris lama bernilai `NULL` pada kolom baru sehingga melanggar `NOT NULL`. Perbaikinya: tambahkan `DEFAULT`, misal `ALTER TABLE alamat ADD COLUMN kode_pos VARCHAR(10) NOT NULL DEFAULT '00000';`.
3. Ada 2 kesalahan: (a) kurang tanda kurung pada `OR`, dan (b) `!= NULL` harus `IS NOT NULL`. Benar: `WHERE (kota = 'Bandung' OR kota = 'Depok') AND telepon IS NOT NULL;`.
4. Muncul `1` (keliru!), karena `LEFT JOIN` menghasilkan 1 baris dengan `p.id = NULL` dan `COUNT(*)` menghitung baris `NULL`. Perbaikan: ganti `COUNT(*)` menjadi `COUNT(p.id)`.
5. FK (`pasien_id`) diletakkan di tabel `rekam_medis` (sisi "Banyak"). `ON DELETE RESTRICT` paling masuk akal agar riwayat medis pasien tidak hilang terhapus tidak sengaja.
6. `PRIMARY KEY` dan `UNIQUE` otomatis dibuatkan index oleh PostgreSQL; Foreign Key tidak otomatis punya index, padahal sering dipakai di `JOIN` dan `WHERE`.
7. `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` (lempar exception saat error), `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC` (hasil array asosiatif bersih), `PDO::ATTR_EMULATE_PREPARES => false` (prepared statement asli di sisi PostgreSQL).
8. Tidak! Placeholder hanya mengikat **nilai**, bukan nama kolom (`ORDER BY 'nama'` hanya mengurutkan string konstan). Cara benar: validasi dengan **whitelist** (`in_array` / `match`).
9. Tambahkan `RETURNING id` di akhir query `INSERT` lalu ambil dengan `(int) $stmt->fetchColumn()`.
10. Poin pengirim sudah berkurang 100, tetapi penerima tidak pernah menerimanya (data tidak konsisten). Dengan `BEGIN ... COMMIT`, jika gagal di tengah jalan semua perubahan di-`ROLLBACK`.

</details>

---

## Bagian B: Tantangan Kode Tanpa Kerangka (Kasus Baru)

Kerjakan **3 tantangan** berikut dari nol di folder `fase4/ujian/` tanpa menyalin kerangka kode!

### Tantangan 1: Desain Skema & Query Laporan (Sistem Rental Kamera)
**Daftar Kebutuhan:**
1. Buat database `rental_kamera_db` dengan 3 tabel yang berelasi:
   - `pelanggan`: `id` (identity PK), `nama`, `no_hp` (unik).
   - `kamera`: `id` (identity PK), `nama_kamera`, `harga_sewa_per_hari` (integer, `CHECK > 0`), `tersedia` (boolean, default `true`).
   - `sewa`: `id` (identity PK), `pelanggan_id` (FK `RESTRICT`), `kamera_id` (FK `RESTRICT`), `lama_hari` (integer, `CHECK > 0`), `tanggal_sewa` (date, default `CURRENT_DATE`).
2. Pasang index pada `sewa(pelanggan_id)` dan `sewa(kamera_id)`.
3. Isi minimal 3 pelanggan, 3 kamera, dan 3 transaksi sewa.
4. Tulis 2 query laporan:
   - Daftar seluruh transaksi sewa lengkap dengan nama pelanggan, nama kamera, dan total biaya (`lama_hari * harga_sewa_per_hari`).
   - Daftar **semua kamera** beserta berapa kali kamera tersebut pernah disewa (kamera yang belum pernah disewa harus tetap muncul dengan angka `0`).

### Tantangan 2: Script PHP CLI Transaksi Aman (Transfer Saldo Dompet Digital)
**Daftar Kebutuhan:**
1. Buat tabel `dompet` (`id`, `pemilik` unik, `saldo` integer `CHECK (saldo >= 0)`), isi 2 akun (`'Ayu'` saldo `500000`, `'Bima'` saldo `100000`).
2. Buat skrip PHP CLI `transfer.php` yang memiliki fungsi `transferSaldo(PDO $pdo, string $pengirim, string $penerima, int $jumlah): void`.
3. Fungsi wajib memakai **Transaksi PDO** (`$pdo->beginTransaction()`, `commit()`, `rollBack()`), **Prepared Statements**, dan validasi:
   - `$jumlah > 0`
   - Pengirim & penerima ada di database dan berbeda
   - Saldo pengirim mencukupi (jika gagal di langkah mana pun, `rollBack()` dan lempar `RuntimeException` dengan pesan jelas).
4. Uji dua skenario di skrip: (a) transfer valid `150000` dari Ayu ke Bima, dan (b) transfer gagal `9999999` dari Ayu ke Bima yang membuktikan saldo keduanya tetap utuh setelah `rollBack()`.

### Tantangan 3: Mini Web Pencarian & Tambah Catatan Pasien (PHP + PostgreSQL)
**Daftar Kebutuhan:**
1. Bangun aplikasi web mini (boleh 2–3 file PHP rapi dengan `PDO` + OOP ringan) untuk mengelola tabel `catatan_kunjungan` (`id`, `nama_pasien`, `keluhan`, `biaya`, `dibuat_pada`).
2. Halaman utama menampilkan tabel kunjungan dengan fitur:
   - Pencarian `nama_pasien` atau `keluhan` via `ILIKE` (Prepared Statement).
   - Urutkan berdasarkan `biaya` atau `dibuat_pada` (wajib whitelist).
3. Form tambah kunjungan dengan validasi server-side (`nama_pasien` wajib, `biaya >= 0`), PRG (*Post/Redirect/Get*), `htmlspecialchars()` di semua output, dan `INSERT ... RETURNING id`.

---

## Rubrik Penilaian Mandiri

| Kriteria | Bobot | Standar Lulus (Minimal 75%) |
| :--- | :---: | :--- |
| **Desain Skema & Relasi PostgreSQL** | 25% | Pakai `GENERATED ALWAYS AS IDENTITY`, `CHECK`, `UNIQUE`, FK `ON DELETE` tepat, `snake_case` tanpa kutip ganda, dan index pada FK. |
| **Kebenaran Query SQL (`JOIN`, `LEFT JOIN`, Agregat)** | 20% | `LEFT JOIN` memakai `COUNT(kanan.id)` / `COALESCE`, tidak ada error kolom ambigu. |
| **Keamanan PDO & Prepared Statements** | 30% | `EMULATE_PREPARES => false`, `ERRMODE_EXCEPTION`, nol penggabungan string untuk input user, `ORDER BY` di-whitelist, `htmlspecialchars()` di HTML. |
| **Transaksi & Penanganan Error** | 15% | `beginTransaction()` / `commit()` / `rollBack()` berjalan benar, `PDOException` ditangkap tanpa membocorkan kredensial. |
| **Kerapian Kode PHP 8.6** | 10% | `declare(strict_types=1)`, type hint jelas, PRG rapi, struktur folder bersih. |

---

## Contoh Solusi Pembanding (Buka Setelah Mengerjakan!)

<details>
<summary>🔑 Contoh Solusi Pembanding Tantangan 1 & 2</summary>

### Solusi Pembanding Tantangan 1 (`rental_kamera.sql`)
```sql
CREATE TABLE pelanggan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NOT NULL UNIQUE
);

CREATE TABLE kamera (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama_kamera VARCHAR(120) NOT NULL,
    harga_sewa_per_hari INTEGER NOT NULL CHECK (harga_sewa_per_hari > 0),
    tersedia BOOLEAN NOT NULL DEFAULT true
);

CREATE TABLE sewa (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pelanggan_id BIGINT NOT NULL REFERENCES pelanggan(id) ON DELETE RESTRICT,
    kamera_id BIGINT NOT NULL REFERENCES kamera(id) ON DELETE RESTRICT,
    lama_hari INTEGER NOT NULL CHECK (lama_hari > 0),
    tanggal_sewa DATE NOT NULL DEFAULT CURRENT_DATE
);

CREATE INDEX idx_sewa_pelanggan_id ON sewa (pelanggan_id);
CREATE INDEX idx_sewa_kamera_id ON sewa (kamera_id);

INSERT INTO pelanggan (nama, no_hp) VALUES
('Raka', '0811111111'), ('Dina', '0822222222'), ('Fajar', '0833333333');

INSERT INTO kamera (nama_kamera, harga_sewa_per_hari) VALUES
('Sony A7 III', 250000), ('Canon EOS R6', 280000), ('Fujifilm X-T5', 200000);

INSERT INTO sewa (pelanggan_id, kamera_id, lama_hari) VALUES
(1, 1, 3), (2, 1, 2), (3, 2, 1);

-- Laporan 1: Rincian sewa + total biaya
SELECT s.id, pl.nama AS pelanggan, k.nama_kamera, s.lama_hari,
       (s.lama_hari * k.harga_sewa_per_hari) AS total_biaya
FROM sewa s
JOIN pelanggan pl ON pl.id = s.pelanggan_id
JOIN kamera k ON k.id = s.kamera_id
ORDER BY s.id ASC;

-- Laporan 2: Semua kamera & jumlah disewa (termasuk yang 0)
SELECT k.nama_kamera, COUNT(s.id) AS jumlah_disewa
FROM kamera k
LEFT JOIN sewa s ON s.kamera_id = k.id
GROUP BY k.id, k.nama_kamera
ORDER BY jumlah_disewa DESC;
```

### Solusi Pembanding Tantangan 2 (`transfer.php`)
```php
<?php

declare(strict_types=1);

function transferSaldo(PDO $pdo, string $pengirim, string $penerima, int $jumlah): void
{
    if ($jumlah <= 0) {
        throw new InvalidArgumentException('Jumlah transfer harus lebih dari 0.');
    }
    if ($pengirim === $penerima) {
        throw new InvalidArgumentException('Pengirim dan penerima tidak boleh sama.');
    }

    $pdo->beginTransaction();
    try {
        $stmtCek = $pdo->prepare('SELECT id, saldo FROM dompet WHERE pemilik = :pemilik FOR UPDATE');
        $stmtCek->execute(['pemilik' => $pengirim]);
        $akunPengirim = $stmtCek->fetch();

        if ($akunPengirim === false) {
            throw new RuntimeException("Akun pengirim '$pengirim' tidak ditemukan.");
        }
        if ((int) $akunPengirim['saldo'] < $jumlah) {
            throw new RuntimeException('Saldo pengirim tidak mencukupi.');
        }

        $stmtCek->execute(['pemilik' => $penerima]);
        $akunPenerima = $stmtCek->fetch();
        if ($akunPenerima === false) {
            throw new RuntimeException("Akun penerima '$penerima' tidak ditemukan.");
        }

        $stmtKurang = $pdo->prepare('UPDATE dompet SET saldo = saldo - :jml WHERE id = :id');
        $stmtKurang->execute(['jml' => $jumlah, 'id' => $akunPengirim['id']]);

        $stmtTambah = $pdo->prepare('UPDATE dompet SET saldo = saldo + :jml WHERE id = :id');
        $stmtTambah->execute(['jml' => $jumlah, 'id' => $akunPenerima['id']]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
```

</details>

---

## Penutup Fase 4: Database PostgreSQL

### 1. Rangkuman Fase 4
Selamat! Di Fase 4 kamu telah berpindah dari penyimpanan file JSON sederhana menuju **PostgreSQL** yang tangguh:
- Membangun struktur tabel modern dengan `GENERATED ALWAYS AS IDENTITY`, `NUMERIC`, `BOOLEAN`, `TIMESTAMPTZ`, serta constraint `NOT NULL`, `UNIQUE`, `DEFAULT`, dan `CHECK`.
- Menguasai query `SELECT`, agregat (`COUNT`, `SUM`, `AVG`), `GROUP BY` + `HAVING`, `WHERE` (termasuk `ILIKE` & `IS NULL`), `ORDER BY`, `LIMIT/OFFSET`, serta `INSERT ... RETURNING`, `UPDATE`, `DELETE`, dan transaksi.
- Merancang relasi tabel (`1:1`, `1:N`, `M:N` pivot) dengan Primary Key & Foreign Key, menggabungkannya dengan `INNER JOIN` / `LEFT JOIN`, dan mempercepat query dengan **B-Tree Index** + `EXPLAIN ANALYZE`.
- Menghubungkan PHP 8.6 ke PostgreSQL menggunakan **PDO (`pdo_pgsql`)** dengan **Prepared Statements** untuk membasmi SQL Injection secara tuntas.

### 2. Daftar Periksa "Standar Lulus" Fase 4
Sebelum lanjut ke Fase 5, pastikan kamu sudah bisa mencentang semua poin ini:
- [ ] Saya bisa masuk ke `psql` (atau DBeaver), membuat database, membuat tabel dengan constraint, dan menginspeksi struktur dengan `\d`.
- [ ] Saya paham perbedaan `LIKE` vs `ILIKE`, serta tahu kenapa harus memakai `IS NULL` bukan `= NULL`.
- [ ] Saya bisa merancang ERD teks untuk relasi 1:N dan M:N (tabel pivot) serta menulis query `JOIN` dan `LEFT JOIN` dengan benar.
- [ ] Saya tahu cara membuat Index dan membuktikannya dengan `EXPLAIN ANALYZE`.
- [ ] Saya selalu mengonfigurasi PDO dengan `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, dan `EMULATE_PREPARES => false`.
- [ ] Saya **tidak pernah** menggabungkan input pengguna ke string SQL—selalu memakai Prepared Statements (`prepare` + `execute`), `RETURNING id`, dan whitelist untuk `ORDER BY`.

### 3. Kesalahan yang Paling Sering Terjadi di Fase 4
1. Memakai `= NULL` di `WHERE` atau lupa tanda kurung saat mencampur `AND` dan `OR`.
2. Memakai `COUNT(*)` alih-alih `COUNT(tabel_kanan.id)` saat `LEFT JOIN`, sehingga item tanpa pasangan terhitung `1`.
3. Menulis nama tabel/kolom dengan huruf kapital dan tanda kutip ganda `"NamaTabel"`.
4. Menaruh kutip tunggal di sekitar placeholder PDO (`':email'`) atau mencoba memakai placeholder untuk nama kolom `ORDER BY`.
5. Lupa mengaktifkan `pdo_pgsql` di `php.ini` atau lupa `try/catch (PDOException $e)` saat koneksi.

### 4. Pratinjau Fase 5: PHP Web Development
Di **Fase 5**, kita akan menaikkan level aplikasi web PHP + PostgreSQL kita menjadi aplikasi fullstack native yang lengkap sebelum masuk ke Laravel:
- Mengendalikan HTTP Request & Response (`header()`, status code, JSON endpoint).
- **Session & Cookies** (`httponly`, `samesite`, `session_regenerate_id`, flash message).
- **Keamanan Web Lanjutan:** `password_hash` & `password_verify`, Login/Register, Authorization & pencegahan **IDOR**, token **CSRF**, dan **Upload File** yang aman.
- **Error Handling** terpusat dan **Pola Arsitektur MVC** (*Model-View-Controller*) buatan sendiri—yang menjadi jembatan langsung menuju Laravel di Fase 6!

---

Ketik **"lanjut"** jika kamu sudah menyelesaikan Ujian Fase 4 dan siap memulai **Fase 5: PHP Web Development (Materi 49)**!
