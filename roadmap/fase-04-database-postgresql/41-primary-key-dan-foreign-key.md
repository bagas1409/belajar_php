# 41. Primary Key dan Foreign Key

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs/current/ddl-constraints.html](https://www.postgresql.org/docs/current/ddl-constraints.html)  
> **Prasyarat dari Materi 40:** Kamu sudah bisa membuat tabel dan menjalankan `INSERT`, `UPDATE`, dan `DELETE`.

---

## 1. Gambaran Besar

Sampai saat ini tabel-tabel kita masih berdiri sendiri. Padahal di aplikasi nyata, data saling terhubung: peminjaman harus merujuk ke anggota yang benar-benar ada dan buku yang benar-benar terdaftar. Tanpa **Primary Key** dan **Foreign Key**, bisa saja ada catatan peminjaman untuk anggota ID `999` yang tidak pernah ada, atau seorang anggota dihapus padahal catatan pinjamannya masih menggantung (*orphan data*). Materi ini membahas cara menjaga **integritas referensial** antar tabel langsung dari dalam PostgreSQL.

---

## 2. Analogi Dunia Nyata

Bayangkan **sistem kartu perpustakaan**:
- **Primary Key (`id` di tabel `anggota`)** adalah **Nomor Induk Anggota (NIA)** yang tercetak unik di kartu perpustakaan. Tidak mungkin ada dua anggota berbeda punya nomor kartu yang sama, dan tidak mungkin kosong.
- **Foreign Key (`anggota_id` di tabel `peminjaman`)** adalah **kolom "Nomor Kartu Peminjam" di slip peminjaman buku**. Petugas tidak akan mau mencatat peminjaman jika nomor kartumu tidak terdaftar di buku induk anggota!
- **`ON DELETE RESTRICT`** adalah aturan: *"Anggota tidak boleh keluar/dihapus datanya selama masih punya catatan peminjaman!"*
- **`ON DELETE CASCADE`** adalah aturan: *"Jika data induk dihapus, semua catatan anaknya ikut terhapus otomatis."*
- **`ON DELETE SET NULL`** adalah aturan: *"Jika data induk dihapus, catatan anaknya tetap disimpan tetapi kolom rujukannya dikosongkan (`NULL`)."*

| Bagian Analogi (Perpustakaan) | Bagian Teknis Aslinya |
| :--- | :--- |
| Nomor unik kartu anggota | **Primary Key** (`id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`) |
| Nomor kartu di slip pinjaman | **Foreign Key** (`anggota_id BIGINT REFERENCES anggota(id)`) |
| Tolak hapus jika masih ada slip | `ON DELETE RESTRICT` (perilaku paling aman) |
| Hapus induk -> slip ikut terhapus | `ON DELETE CASCADE` |
| Hapus induk -> kolom jadi kosong | `ON DELETE SET NULL` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JSON / Array PHP (Fase 2) | Di PostgreSQL (PK & FK) | Status & Catatan |
| :--- | :--- | :--- |
| `uniqid()` di array asosiatif | `PRIMARY KEY` (`GENERATED ALWAYS AS IDENTITY`) | **LEBIH RAPI:** Angka urut, unik, dan diindeks otomatis |
| Menyimpan `anggota_id` di array tanpa cek | `FOREIGN KEY ... REFERENCES anggota(id)` | **BERBEDA:** PostgreSQL menolak ID yang tidak ada di induk |
| Hapus anggota -> catatan pinjam jadi rusak | `ON DELETE RESTRICT / CASCADE / SET NULL` | **KEUNGGULAN RDBMS:** Integritas terjaga otomatis |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Primary Key (PK)

Primary Key adalah kolom (atau gabungan kolom) yang menjadi **identitas tunggal** setiap baris di tabel. Syarat mutlak PK:
1. **Unik** (tidak boleh ada dua baris dengan PK sama).
2. **Tidak boleh `NULL`** (`NOT NULL`).

```sql
CREATE TABLE anggota (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL
);
```

### B. Foreign Key (FK) dan Integritas Referensial

Foreign Key adalah kolom di tabel anak yang merujuk ke Primary Key di tabel induk:

```sql
CREATE TABLE peminjaman (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    anggota_id BIGINT NOT NULL REFERENCES anggota(id) ON DELETE RESTRICT,
    tanggal_pinjam DATE NOT NULL DEFAULT CURRENT_DATE
);
```
Penjelasan baris per baris:
- `anggota_id BIGINT NOT NULL`: tipe datanya (`BIGINT`) harus cocok dengan tipe `id` di tabel `anggota`.
- `REFERENCES anggota(id)`: mendaftarkan kolom ini sebagai **Foreign Key** ke `anggota(id)`.
- `ON DELETE RESTRICT`: jika ada yang mencoba menghapus anggota yang masih punya baris di `peminjaman`, PostgreSQL akan **menolak**.

### C. Memilih Aksi `ON DELETE`

| Opsi `ON DELETE` | Perilaku Saat Induk Dihapus | Kapan Dipakai? |
| :--- | :--- | :--- |
| **`RESTRICT`** (atau `NO ACTION`) | **Menolak** penghapusan induk jika masih ada anak | Transaksi keuangan, peminjaman buku, pesanan |
| **`CASCADE`** | **Menghapus otomatis** semua baris anak terkait | Detail item pesanan saat pesanan dihapus, komentar saat postingan dihapus |
| **`SET NULL`** | Mengubah kolom FK di anak menjadi **`NULL`** (kolom FK wajib boleh `NULL`) | Jika produk punya `kategori_id` opsional dan kategori dihapus |

---

## 5. Studi Kasus Utama: Perpustakaan (Anggota, Buku, Peminjaman)

Kamu membangun database `perpustakaan_db` yang memiliki 3 tabel saling terhubung: `anggota`, `buku`, dan `peminjaman`.

Buat file `fase4/41_perpustakaan.sql`:

```sql
-- File: fase4/41_perpustakaan.sql
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS anggota;

CREATE TABLE anggota (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    no_kartu VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL
);

CREATE TABLE buku (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    penulis VARCHAR(100) NOT NULL
);

CREATE TABLE peminjaman (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    anggota_id BIGINT NOT NULL REFERENCES anggota(id) ON DELETE RESTRICT,
    buku_id BIGINT NOT NULL REFERENCES buku(id) ON DELETE RESTRICT,
    tanggal_pinjam DATE NOT NULL DEFAULT CURRENT_DATE,
    sudah_kembali BOOLEAN NOT NULL DEFAULT false
);

INSERT INTO anggota (no_kartu, nama) VALUES
('ANG-01', 'Rina'),
('ANG-02', 'Damar');

INSERT INTO buku (judul, penulis) VALUES
('Laskar Pelangi', 'Andrea Hirata'),
('Bumi Manusia', 'Pramoedya Ananta Toer');

-- Peminjaman sah: Rina (id 1) meminjam Bumi Manusia (id 2)
INSERT INTO peminjaman (anggota_id, buku_id) VALUES (1, 2);
```

Cara menjalankan:
```powershell
psql -U postgres -c "CREATE DATABASE perpustakaan_db;"
psql -U postgres -d perpustakaan_db -f fase4/41_perpustakaan.sql
```

**Tebak dulu:**
Apa yang terjadi jika kita menjalankan dua perintah ini di `psql`?
1. `INSERT INTO peminjaman (anggota_id, buku_id) VALUES (99, 1);`
2. `DELETE FROM anggota WHERE id = 1;`

**Jawaban:**
1. **Ditolak!** Muncul error `insert or update on table "peminjaman" violates foreign key constraint ... Key (anggota_id)=(99) is not present in table "anggota".`
2. **Ditolak!** Muncul error `update or delete on table "anggota" violates foreign key constraint ... Key (id)=(1) is still referenced from table "peminjaman".` (Karena kita memakai `ON DELETE RESTRICT`).

---

## 6. Cek di Terminal (`psql`) / GUI

1. Masuk ke `psql -U postgres -d perpustakaan_db`.
2. Jalankan `\d peminjaman` untuk melihat bagian `Foreign-key constraints` yang dibuat PostgreSQL.
3. Coba jalankan `DELETE FROM anggota WHERE id = 2;` (Damar, yang belum pernah meminjam buku). Perintah ini **berhasil** karena tidak ada baris di `peminjaman` yang merujuk ke `id = 2`.

---

## 7. Kesalahan Umum

### 1. Salah Urutan Saat `CREATE TABLE` atau `DROP TABLE`
- **Gejala:** Error `relation "anggota" does not exist` saat membuat `peminjaman`, atau `cannot drop table anggota because other objects depend on it` saat menghapus.
- **Penyebab:** Tabel induk (`anggota`, `buku`) harus dibuat **lebih dulu** sebelum tabel anak (`peminjaman`). Sebaliknya, saat menghapus, tabel anak harus dihapus **lebih dulu**.
- **Versi benar:** Urutan buat: `anggota` -> `buku` -> `peminjaman`. Urutan hapus: `peminjaman` -> `buku` -> `anggota`.

### 2. Tipe Data Foreign Key Tidak Cocok dengan Primary Key
- **Kode salah:** `id BIGINT` di `anggota`, tapi `anggota_id VARCHAR(20)` di `peminjaman`.
- **Gejala:** Error `foreign key constraint ... cannot be implemented: Key columns "anggota_id" and "id" are of incompatible types`.
- **Versi benar:** Jika PK bertipe `BIGINT`, FK juga harus `BIGINT`.

### 3. Memasang `ON DELETE SET NULL` pada Kolom `NOT NULL`
- **Gejala:** Saat baris induk dihapus, PostgreSQL error `null value in column "..." violates not-null constraint`.
- **Versi benar:** Hapus `NOT NULL` pada kolom FK jika memang ingin memakai `ON DELETE SET NULL`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan & Keandalan:** Foreign key menjamin tidak akan ada "data hantu" akibat bug kode PHP atau penghapusan parsial. Bahkan jika dua user menghapus dan meminjam buku secara bersamaan, PostgreSQL menjaga integritasnya.
- **Keterkaitan:**
  - Di **Materi 42**, kita memakai Primary Key dan Foreign Key untuk merancang 3 jenis relasi tabel (*1-to-1, 1-to-Many, Many-to-Many*).
  - Di **Materi 43**, kita menggabungkan tabel-tabel yang terhubung lewat PK & FK ini menggunakan `JOIN` agar `anggota_id = 1` bisa tampil sebagai nama `'Rina'`.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Tiket Bantuan Pelanggan (*Helpdesk*)** dengan tabel `pelanggan` dan `tiket`.

### Level 1 (Mudah)
Buat tabel `pelanggan` (`id` identity PK, `nama` wajib, `email` unik wajib) dan tabel `tiket` (`id` identity PK, `pelanggan_id` FK ke `pelanggan(id)` dengan `ON DELETE CASCADE`, `subjek` wajib, `status` default `'terbuka'`).

### Level 2 (Sedang)
Masukkan 2 pelanggan (`id` 1 dan 2) dan 2 tiket untuk pelanggan `id = 1`. Uji coba dengan memasukkan 1 tiket untuk `pelanggan_id = 999` dan amati pesan error-nya.

### Level 3 (Menantang)
Hapus pelanggan `id = 1` dengan `DELETE FROM pelanggan WHERE id = 1;`, lalu cek isi tabel `tiket`. Jelaskan kenapa tiket milik pelanggan `id = 1` ikut hilang! Kemudian ubah skema `tiket` agar penghapusan pelanggan yang masih punya tiket **ditolak** (`RESTRICT`), bukan dihapus otomatis.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `pelanggan_id BIGINT NOT NULL REFERENCES pelanggan(id) ON DELETE CASCADE`.
- Level 3: Karena `ON DELETE CASCADE`, menghapus induk otomatis menghapus anaknya. Untuk mengubah ke `RESTRICT`, kamu bisa `DROP CONSTRAINT` lalu `ADD CONSTRAINT ... FOREIGN KEY ... ON DELETE RESTRICT`, atau buat ulang tabel `tiket`.

</details>

---

## 10. Cek Pemahaman

1. Apa dua syarat wajib dari sebuah kolom Primary Key?
2. Apa yang dimaksud dengan **integritas referensial**?
3. Kapan sebaiknya memakai `ON DELETE RESTRICT` dibandingkan `ON DELETE CASCADE`?
4. Mengapa urutan pembuatan tabel (`CREATE TABLE`) dan penghapusan tabel (`DROP TABLE`) saling berkebalikan?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa lebih baik mengandalkan Foreign Key di database daripada hanya mengecek `if ($anggotaAda)` di PHP?

---

## 11. Ringkasan Cepat

1. **Primary Key (PK)** adalah identitas unik dan wajib ada (`NOT NULL`) di setiap baris.
2. **Foreign Key (FK)** adalah kolom di tabel anak yang merujuk ke PK tabel induk (`REFERENCES tabel_induk(id)`).
3. Tipe data FK harus sama dengan tipe data PK yang dirujuknya.
4. `ON DELETE RESTRICT`: tolak hapus induk jika masih dipakai anak (paling aman).
5. `ON DELETE CASCADE`: hapus induk akan ikut menghapus semua anak terkait.
6. `ON DELETE SET NULL`: hapus induk akan mengosongkan kolom FK anak (kolom FK tidak boleh `NOT NULL`).
7. Selalu buat tabel induk dulu sebelum anak, dan hapus tabel anak dulu sebelum induk.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```sql
-- Level 1
CREATE TABLE pelanggan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE
);

CREATE TABLE tiket (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pelanggan_id BIGINT NOT NULL REFERENCES pelanggan(id) ON DELETE CASCADE,
    subjek VARCHAR(150) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'terbuka'
);

-- Level 2
INSERT INTO pelanggan (nama, email) VALUES
('Adi', 'adi@example.com'),
('Bela', 'bela@example.com');

INSERT INTO tiket (pelanggan_id, subjek) VALUES
(1, 'Gagal login'),
(1, 'Invoice tidak muncul');

-- Uji gagal (akan error foreign key violation):
-- INSERT INTO tiket (pelanggan_id, subjek) VALUES (999, 'Tes ilegal');

-- Level 3
DELETE FROM pelanggan WHERE id = 1;
SELECT * FROM tiket; -- Kosong, karena ON DELETE CASCADE menghapus anak otomatis.
```

</details>

---

**Materi berikutnya:** [42. Relasi Tabel](42-relasi-tabel.md)  
Kenapa urutannya begitu? Setelah tahu mekanisme PK dan FK, sekarang kita belajar merancang **hubungan bisnis antar tabel** (*One-to-One, One-to-Many, Many-to-Many*), menggambar ERD teks, dan menghindari duplikasi data (*normalisasi*).

Ketik **"lanjut"** jika kamu siap masuk ke Materi 42!
