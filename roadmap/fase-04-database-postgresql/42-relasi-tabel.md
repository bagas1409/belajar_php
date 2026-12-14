# 42. Relasi Tabel

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> **Prasyarat dari Materi 41:** Kamu sudah paham cara membuat Primary Key dan Foreign Key (`REFERENCES`).

---

## 1. Gambaran Besar

Kesalahan terbesar pemula saat merancang database adalah **menjejalkan semua data ke dalam satu tabel raksasa**—misalnya di tabel `mahasiswa` ada kolom `mata_kuliah_1`, `mata_kuliah_2`, `nama_dosen_1`, `no_hp_dosen_1`, dan seterusnya. Jika nama dosen berubah atau mahasiswa mengambil 8 mata kuliah, struktur itu langsung berantakan. Materi ini mengajarkan cara memecah data menjadi tabel-tabel yang bersih lewat tiga pola relasi (**One-to-One, One-to-Many, Many-to-Many**), menggambar **ERD (*Entity Relationship Diagram*)**, dan memahami **normalisasi** secara intuitif.

---

## 2. Analogi Dunia Nyata

Bayangkan **struktur administrasi sebuah kampus**:
- **One-to-One (1:1):** Satu `mahasiswa` hanya punya **satu** `kartu_perpustakaan` aktif, dan satu kartu itu hanya milik satu mahasiswa.
- **One-to-Many (1:N):** Satu `dosen` bisa membimbing **banyak** `mahasiswa` (atau satu `prodi` punya banyak `mahasiswa`), tetapi satu mahasiswa hanya terdaftar di satu prodi.
- **Many-to-Many (M:N):** Satu `mahasiswa` bisa mengambil **banyak** `mata_kuliah`, dan satu `mata_kuliah` bisa diambil oleh **banyak** `mahasiswa`. Karena dua tabel tidak bisa langsung saling menampung daftar ID, dibuatlah **tabel penghubung (tabel pivot)** bernama `krs` (*Kartu Rencana Studi*).

| Jenis Relasi | Contoh di Kampus | Cara Implementasi di PostgreSQL |
| :--- | :--- | :--- |
| **One-to-One (1:1)** | `mahasiswa` ↔ `profil_kesehatan` | FK di salah satu tabel + **`UNIQUE`** pada kolom FK |
| **One-to-Many (1:N)** | `dosen` → `mahasiswa` (wali) | FK (`dosen_wali_id`) ditaruh di sisi **"Banyak"** (`mahasiswa`) |
| **Many-to-Many (M:N)** | `mahasiswa` ↔ `mata_kuliah` | Buat **tabel pivot** (`krs`) berisi 2 FK (`mahasiswa_id`, `mata_kuliah_id`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / JSON (Fase 2) | Di PostgreSQL (Relasi Tabel) | Status & Catatan |
| :--- | :--- | :--- |
| Object bersarang `mahasiswa.mata_kuliah = [...]` | Tabel terpisah + Foreign Key / Pivot Table | **BERBEDA!** SQL tidak menyimpan array objek di 1 kolom untuk relasi utama |
| Menulis ulang `nama_dosen` di setiap objek mahasiswa | Simpan `dosen_id` saja di `mahasiswa` | **LEBIH RAPI (Normalisasi):** Ubah nama dosen cukup di 1 baris tabel `dosen` |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Mengapa Tidak Menyimpan Data Berulang? (Normalisasi Intuitif)

Bayangkan jika kita menyimpan `nama_dosen` dan `email_dosen` langsung di tabel `mata_kuliah` tanpa tabel `dosen`:
1. Jika Pak Budi mengajar 5 mata kuliah, namanya ditulis 5 kali (boros & rawan salah ketik: `'Budi'` vs `'Budi Santoso'`).
2. Jika Pak Budi ganti email, kita harus mencari dan mengubah 5 baris sekaligus.
3. Solusinya (**Normalisasi**): Pisahkan `dosen` ke tabel sendiri, lalu tabel `mata_kuliah` cukup menyimpan `dosen_id` (Foreign Key)!

### B. Pola 1: One-to-One (1:1)

Tambahkan `UNIQUE` pada kolom Foreign Key agar satu induk tidak bisa punya lebih dari satu anak:

```sql
CREATE TABLE profil_mahasiswa (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    mahasiswa_id BIGINT NOT NULL UNIQUE REFERENCES mahasiswa(id) ON DELETE CASCADE,
    golongan_darah VARCHAR(3),
    kontak_darurat VARCHAR(20) NOT NULL
);
```

### C. Pola 2: One-to-Many (1:N) — Paling Sering Dipakai!

Aturan emas: **Foreign Key selalu ditaruh di tabel sisi "Banyak"**.
Satu `dosen` membimbing banyak `mahasiswa` -> `dosen_wali_id` ditaruh di tabel `mahasiswa`:

```sql
CREATE TABLE dosen (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nidn VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL
);

CREATE TABLE mahasiswa (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nim VARCHAR(15) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    dosen_wali_id BIGINT REFERENCES dosen(id) ON DELETE SET NULL
);
```

### D. Pola 3: Many-to-Many (M:N) dengan Tabel Pivot

Satu `mahasiswa` ambil banyak `mata_kuliah`, satu `mata_kuliah` diambil banyak `mahasiswa`. Kita buat tabel pivot `krs`:

```sql
CREATE TABLE krs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    mahasiswa_id BIGINT NOT NULL REFERENCES mahasiswa(id) ON DELETE CASCADE,
    mata_kuliah_id BIGINT NOT NULL REFERENCES mata_kuliah(id) ON DELETE RESTRICT,
    semester VARCHAR(10) NOT NULL,
    nilai_huruf VARCHAR(2),
    -- Mencegah mahasiswa mengambil matkul yang sama dua kali di semester yang sama
    UNIQUE (mahasiswa_id, mata_kuliah_id, semester)
);
```
Penjelasan baris per baris:
- `krs` punya dua Foreign Key: `mahasiswa_id` dan `mata_kuliah_id`.
- Tabel pivot juga bisa menyimpan data tambahan milik hubungan itu sendiri, misalnya `semester` dan `nilai_huruf`.
- `UNIQUE (mahasiswa_id, mata_kuliah_id, semester)` adalah *composite unique constraint* yang mencegah duplikasi pendaftaran KRS.

### E. Menggambar ERD Sederhana dengan Teks

Sebelum menulis SQL, biasakan menggambar **ERD (Entity Relationship Diagram)** teks seperti ini:

```text
[dosen] 1 --------< * [mahasiswa] 1 -------- 1 [profil_mahasiswa]
                            | 1
                            |
                            v *
                          [krs] * >-------- 1 [mata_kuliah]
```
Cara membaca simbol:
- `1 -------- 1` : One-to-One
- `1 --------< *` : One-to-Many (satu dosen ke banyak mahasiswa)
- `* >-------- 1` : Many-to-One (banyak baris KRS merujuk satu mata kuliah)

---

## 5. Studi Kasus Utama: Sistem Kampus Lengkap

Kita gabungkan seluruh struktur kampus (`dosen`, `mahasiswa`, `profil_mahasiswa`, `mata_kuliah`, dan tabel pivot `krs`) ke dalam database `kampus_relasi_db`.

Buat file `fase4/42_kampus_relasi.sql`:

```sql
-- File: fase4/42_kampus_relasi.sql
DROP TABLE IF EXISTS krs;
DROP TABLE IF EXISTS profil_mahasiswa;
DROP TABLE IF EXISTS mata_kuliah;
DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS dosen;

CREATE TABLE dosen (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nidn VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL
);

CREATE TABLE mahasiswa (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nim VARCHAR(15) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    dosen_wali_id BIGINT REFERENCES dosen(id) ON DELETE SET NULL
);

CREATE TABLE profil_mahasiswa (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    mahasiswa_id BIGINT NOT NULL UNIQUE REFERENCES mahasiswa(id) ON DELETE CASCADE,
    alamat TEXT NOT NULL,
    no_hp VARCHAR(20) NOT NULL
);

CREATE TABLE mata_kuliah (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    kode VARCHAR(10) NOT NULL UNIQUE,
    nama VARCHAR(120) NOT NULL,
    sks INTEGER NOT NULL CHECK (sks BETWEEN 1 AND 6)
);

CREATE TABLE krs (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    mahasiswa_id BIGINT NOT NULL REFERENCES mahasiswa(id) ON DELETE CASCADE,
    mata_kuliah_id BIGINT NOT NULL REFERENCES mata_kuliah(id) ON DELETE RESTRICT,
    semester VARCHAR(10) NOT NULL,
    nilai_huruf VARCHAR(2),
    UNIQUE (mahasiswa_id, mata_kuliah_id, semester)
);

-- Isi contoh data
INSERT INTO dosen (nidn, nama) VALUES ('001122', 'Dr. Sari Wijaya');
INSERT INTO mahasiswa (nim, nama, dosen_wali_id) VALUES
('2301001', 'Bagas Pratama', 1),
('2301002', 'Nadia Putri', 1);

INSERT INTO profil_mahasiswa (mahasiswa_id, alamat, no_hp) VALUES
(1, 'Jl. Margonda Raya, Depok', '081234567890');

INSERT INTO mata_kuliah (kode, nama, sks) VALUES
('IF101', 'Pemrograman Web', 3),
('IF102', 'Basis Data', 3);

-- Bagas (1) ambil 2 matkul, Nadia (2) ambil Basis Data (2)
INSERT INTO krs (mahasiswa_id, mata_kuliah_id, semester, nilai_huruf) VALUES
(1, 1, '2026-1', 'A'),
(1, 2, '2026-1', 'A-'),
(2, 2, '2026-1', 'B+');
```

Cara menjalankan:
```powershell
psql -U postgres -c "CREATE DATABASE kampus_relasi_db;"
psql -U postgres -d kampus_relasi_db -f fase4/42_kampus_relasi.sql
```

**Tebak dulu:**
Jika kita mencoba menambahkan lagi `(1, 1, '2026-1', 'B')` ke tabel `krs`, apa yang terjadi?

**Jawaban:**
PostgreSQL **menolak** dengan error `duplicate key value violates unique constraint "krs_mahasiswa_id_mata_kuliah_id_semester_key"`, karena mahasiswa `1` sudah mengambil mata kuliah `1` di semester `'2026-1'`.

---

## 6. Cek di Terminal (`psql`) / GUI

1. Masuk ke `psql -U postgres -d kampus_relasi_db`.
2. Jalankan `\dt` untuk memastikan kelima tabel sudah ada.
3. Di **DBeaver**, klik dua kali database `kampus_relasi_db` -> buka tab **ER Diagram** untuk melihat DBeaver otomatis menggambar garis panah relasi 1:1, 1:N, dan M:N dari Foreign Key yang baru kamu buat!

---

## 7. Kesalahan Umum

### 1. Menaruh Foreign Key di Sisi yang Salah pada Relasi 1:N
- **Kode salah:** Menaruh `mahasiswa_id` di tabel `dosen` untuk relasi dosen wali.
- **Gejala:** Satu dosen hanya bisa membimbing 1 mahasiswa!
- **Versi benar:** Taruh `dosen_wali_id` di tabel `mahasiswa` (sisi "Banyak").

### 2. Membuat Kolom `matkul_1`, `matkul_2`, `matkul_3` di Tabel `mahasiswa`
- **Gejala:** Sulit mencari siapa saja yang mengambil `'Basis Data'`, dan mentok kalau mahasiswa ambil 7 matkul.
- **Versi benar:** Gunakan tabel pivot `krs` (relasi Many-to-Many).

### 3. Lupa Menambahkan `UNIQUE` pada Tabel Pivot atau Relasi 1:1
- **Gejala:** Satu mahasiswa bisa punya 2 profil berbeda di `profil_mahasiswa`, atau tercatat mengambil mata kuliah yang sama dua kali di semester yang sama.
- **Versi benar:** Tambahkan `UNIQUE` pada FK (untuk 1:1) dan `UNIQUE (kolom_a, kolom_b)` pada tabel pivot (untuk M:N).

---

## 8. Keamanan dan Keterkaitan

- **Keamanan & Kualitas Data:** Pemisahan tabel yang ternormalisasi mencegah inkonsistensi data (misalnya nama dosen beda-beda di tiap baris) dan memudahkan pembatasan akses per tabel.
- **Keterkaitan:**
  - Di **Materi 43 (JOIN)**, kita akan menggabungkan kelima tabel ini kembali saat menampilkan transkrip nilai: `Bagas Pratama` + `Pemrograman Web` + `Nilai A`.
  - Di **Fase 8 (Laravel Eloquent Relationships)**, relasi 1:1 (`hasOne`), 1:N (`hasMany` / `belongsTo`), dan M:N (`belongsToMany` + pivot) langsung memetakan rancangan tabel ini!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Platform **Blog & Artikel** (`artikel`, `penulis`, `tag`).

### Level 1 (Mudah)
Tentukan jenis relasi (1:1, 1:N, atau M:N) dan di mana Foreign Key diletakkan:
1. Satu `penulis` menulis banyak `artikel`, satu `artikel` hanya punya satu `penulis`.
2. Satu `artikel` bisa punya banyak `tag` (misal: `php`, `laravel`, `sql`), dan satu `tag` dipakai di banyak `artikel`.

### Level 2 (Sedang)
Gambarkan ERD teks untuk tiga tabel utama (`penulis`, `artikel`, `tag`) beserta tabel pivot-nya (`artikel_tag`).

### Level 3 (Menantang)
Tuliskan perintah SQL `CREATE TABLE` lengkap untuk `penulis`, `artikel`, `tag`, dan `artikel_tag` lengkap dengan Primary Key, Foreign Key, `ON DELETE` yang masuk akal, dan constraint `UNIQUE` agar satu artikel tidak bisa dipasangi tag yang sama dua kali.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `penulis` → `artikel` adalah 1:N (`penulis_id` di `artikel`). `artikel` ↔ `tag` adalah M:N (butuh tabel pivot `artikel_tag`).
- Level 3: Di `artikel_tag`, pasang `UNIQUE (artikel_id, tag_id)`.

</details>

---

## 10. Cek Pemahaman

1. Di relasi One-to-Many antara `kategori` dan `produk`, di tabel mana `kategori_id` harus diletakkan? Kenapa?
2. Apa bedanya cara membuat relasi One-to-One vs One-to-Many di PostgreSQL?
3. Kapan kita wajib membuat **tabel pivot**?
4. Mengapa menyimpan `nama_kategori` langsung di setiap baris `produk` (tanpa tabel `kategori`) dianggap desain yang buruk?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara kerja tabel pivot mengubah masalah Many-to-Many menjadi dua hubungan One-to-Many?

---

## 11. Ringkasan Cepat

1. **One-to-One (1:1):** FK di salah satu tabel + wajib diberi `UNIQUE`.
2. **One-to-Many (1:N):** FK selalu ditaruh di tabel sisi **"Banyak"**.
3. **Many-to-Many (M:N):** Wajib memakai **tabel pivot** yang berisi dua FK dari kedua tabel.
4. Gunakan `UNIQUE (fk_a, fk_b)` di tabel pivot untuk mencegah pasangan ganda.
5. **Normalisasi:** Pisahkan entitas yang berulang ke tabel sendiri agar tidak ada duplikasi dan inkonsistensi.
6. Selalu gambar **ERD teks** sebelum mulai mengetik `CREATE TABLE`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
1. `penulis` → `artikel`: **One-to-Many (1:N)**. `penulis_id` ditaruh di tabel `artikel`.
2. `artikel` ↔ `tag`: **Many-to-Many (M:N)**. Butuh tabel pivot `artikel_tag`.

### Level 2
```text
[penulis] 1 --------< * [artikel] 1 --------< * [artikel_tag] * >-------- 1 [tag]
```

### Level 3
```sql
CREATE TABLE penulis (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE
);

CREATE TABLE artikel (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    penulis_id BIGINT NOT NULL REFERENCES penulis(id) ON DELETE RESTRICT,
    judul VARCHAR(200) NOT NULL,
    konten TEXT NOT NULL
);

CREATE TABLE tag (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE artikel_tag (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    artikel_id BIGINT NOT NULL REFERENCES artikel(id) ON DELETE CASCADE,
    tag_id BIGINT NOT NULL REFERENCES tag(id) ON DELETE CASCADE,
    UNIQUE (artikel_id, tag_id)
);
```

</details>

---

**Materi berikutnya:** [43. JOIN](43-join.md)  
Kenapa urutannya begitu? Setelah kita memecah data ke beberapa tabel yang rapi, sekarang kita butuh cara **menggabungkannya kembali** saat query `SELECT` agar aplikasi bisa menampilkan nama pelanggan, nama menu, dan total tagihan dalam satu tampilan utuh!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 43!
