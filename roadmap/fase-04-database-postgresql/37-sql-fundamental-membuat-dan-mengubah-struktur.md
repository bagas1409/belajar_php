# 37. SQL Fundamental: Membuat dan Mengubah Struktur

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs/current/sql-createtable.html](https://www.postgresql.org/docs/current/sql-createtable.html)  
> **Prasyarat dari Materi 36:** Pastikan PostgreSQL sudah terpasang dan kamu bisa masuk ke `psql` atau DBeaver/pgAdmin, serta sudah paham tipe data dasar PostgreSQL (`INTEGER`, `VARCHAR`, `TEXT`, `NUMERIC`, `BOOLEAN`, `TIMESTAMPTZ`, `GENERATED ALWAYS AS IDENTITY`).

---

## 1. Gambaran Besar

Di Materi 36 kita baru melihat bentuk tabel di atas kertas. Sekarang saatnya benar-benar membangun database dan tabelnya memakai perintah **SQL (Structured Query Language)**—bahasa standar untuk berbicara dengan PostgreSQL. Tanpa memahami cara membuat dan mengubah struktur tabel beserta aturannya (*constraint*), database kita bisa kemasukan data sampah seperti email ganda, nilai minus, atau nama yang kosong. Materi ini membahas **DDL (*Data Definition Language*)**: perintah untuk membangun, mengubah, dan membongkar struktur database.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu sedang membangun **gedung kampus baru**:
- **`CREATE DATABASE`** seperti **membeli dan memagari sebidang tanah** khusus untuk satu proyek kampus (`akademik`).
- **`CREATE TABLE`** seperti **membangun ruang kelas dan ruang arsip** lengkap dengan formulir pendaftaran baku di dalamnya.
- **Constraint (`NOT NULL`, `UNIQUE`, `DEFAULT`, `CHECK`)** adalah **satpam dan aturan formulir** di pintu masuk ruangan: "Nama wajib diisi!", "NIM tidak boleh kembar!", "Semester minimal 1!".
- **`ALTER TABLE`** seperti **merenovasi ruangan** yang sudah jadi—menambah papan tulis baru (kolom baru) atau mengganti aturan tanpa merobohkan gedungnya.
- **`DROP TABLE` / `DROP DATABASE`** seperti **merobohkan ruangan atau seluruh gedung** beserta semua isinya (hati-hati, tidak bisa di-*undo*!).

| Bagian Analogi (Gedung Kampus) | Bagian Teknis Aslinya |
| :--- | :--- |
| Tanah proyek khusus kampus | `CREATE DATABASE akademik;` |
| Membangun ruang arsip mahasiswa | `CREATE TABLE mahasiswa (...);` |
| Satpam aturan formulir masuk | **Constraints** (`NOT NULL`, `UNIQUE`, `DEFAULT`, `CHECK`) |
| Renovasi menambah/mengubah fasilitas | `ALTER TABLE mahasiswa ADD COLUMN ...;` |
| Merobohkan ruangan beserta isinya | `DROP TABLE mahasiswa;` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / PHP JSON (Fase 2–3) | Di PostgreSQL (SQL DDL) | Status & Catatan |
| :--- | :--- | :--- |
| Membuat file `data.json` kosong | `CREATE DATABASE` + `CREATE TABLE` | **BERBEDA:** Tabel wajib punya skema kolom & tipe data sejak awal |
| Validasi `if ($nama === '')` di PHP | `NOT NULL` dan `CHECK (...)` di kolom | **SAMA tujuannya**, tapi DB menjaga aturan meski diakses dari mana saja |
| Cek manual apakah email sudah ada di array | `UNIQUE` constraint di kolom | **JAUH LEBIH AMAN** di DB (otomatis tolak duplikat bahkan saat concurrent) |
| Nilai default parameter `function f($status = 'aktif')` | `DEFAULT 'aktif'` pada kolom tabel | **SAMA konsepnya** |
| Menambah properti baru ke object JS kapan saja | `ALTER TABLE ... ADD COLUMN ...` | **BERBEDA:** Di SQL struktur harus diubah secara eksplisit |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat dan Pindah Database (`CREATE DATABASE`)

Di dalam `psql`, kita membuat database baru bernama `akademik` lalu berpindah masuk ke dalamnya:

```sql
CREATE DATABASE akademik;
```

Penjelasan baris per baris:
- `CREATE DATABASE akademik;` : memerintahkan PostgreSQL membuat ruang database kosong bernama `akademik`. Akhiri setiap perintah SQL dengan titik koma `;`.

Di `psql`, pindah ke database `akademik` dengan meta-command:
```text
\c akademik
```
Output di `psql`:
```text
You are now connected to database "akademik" as user "postgres".
```

### B. Membuat Tabel dan Memasang Constraint (`CREATE TABLE`)

Constraint adalah aturan ketat yang dijaga langsung oleh PostgreSQL:
1. **`NOT NULL`**: kolom wajib diisi, tidak boleh kosong (`NULL`).
2. **`UNIQUE`**: nilai di kolom ini tidak boleh ada yang sama antarbaris (misalnya `nim`, `email`).
3. **`DEFAULT nilai`**: jika saat input kolom ini tidak diisi, PostgreSQL otomatis mengisi nilai bawaan.
4. **`CHECK (syarat)`**: memastikan nilai memenuhi syarat logika tertentu (misalnya `sks > 0`, `ipk >= 0 AND ipk <= 4.00`).

Contoh membuat tabel `mata_kuliah`:

```sql
CREATE TABLE mata_kuliah (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    kode VARCHAR(10) NOT NULL UNIQUE,
    nama VARCHAR(120) NOT NULL,
    sks INTEGER NOT NULL CHECK (sks BETWEEN 1 AND 6),
    wajib BOOLEAN NOT NULL DEFAULT true,
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

Penjelasan baris per baris:
- `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`: kolom ID unik yang angkanya diisi otomatis oleh PostgreSQL (`1, 2, 3...`).
- `kode VARCHAR(10) NOT NULL UNIQUE`: kode mata kuliah maksimal 10 karakter, wajib diisi, dan tidak boleh ada dua mata kuliah dengan kode sama.
- `nama VARCHAR(120) NOT NULL`: nama mata kuliah wajib diisi.
- `sks INTEGER NOT NULL CHECK (sks BETWEEN 1 AND 6)`: jumlah SKS wajib bilangan bulat antara `1` sampai `6`. Jika ada yang mencoba mengisi `0` atau `10`, PostgreSQL langsung menolak!
- `wajib BOOLEAN NOT NULL DEFAULT true`: jika tidak disebutkan saat input, otomatis bernilai `true`.
- `dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()`: otomatis mencatat waktu pembuatan baris lengkap dengan zona waktu.

### C. Mengubah Struktur Tabel (`ALTER TABLE`)

Aplikasi berkembang, kebutuhan kolom berubah. Kita tidak perlu menghapus tabel untuk mengubahnya:

```sql
-- 1. Menambah kolom baru
ALTER TABLE mata_kuliah
ADD COLUMN deskripsi TEXT;

-- 2. Mengubah batas panjang atau tipe kolom
ALTER TABLE mata_kuliah
ALTER COLUMN nama TYPE VARCHAR(180);

-- 3. Mengganti nama kolom
ALTER TABLE mata_kuliah
RENAME COLUMN wajib TO adalah_wajib;

-- 4. Menambah constraint CHECK pada tabel yang sudah ada
ALTER TABLE mata_kuliah
ADD CONSTRAINT chk_kode_tidak_kosong CHECK (LENGTH(TRIM(kode)) > 0);

-- 5. Menghapus kolom (hati-hati, datanya ikut hilang!)
ALTER TABLE mata_kuliah
DROP COLUMN deskripsi;
```

Penjelasan baris per baris:
- `ADD COLUMN deskripsi TEXT`: menambah kolom `deskripsi` yang boleh `NULL` (karena tidak ada `NOT NULL`).
- `ALTER COLUMN nama TYPE VARCHAR(180)`: memperlebar batas `nama` dari 120 menjadi 180 karakter.
- `RENAME COLUMN ... TO ...`: mengganti nama kolom tanpa menghapus datanya.
- `ADD CONSTRAINT nama_constraint CHECK (...)`: memberi nama aturan constraint (`chk_kode_tidak_kosong`) agar mudah dikenali jika terjadi error atau ingin dihapus nanti.
- `DROP COLUMN deskripsi`: menghapus kolom beserta seluruh isi datanya di semua baris.

### D. Menghapus Tabel dan Database (`DROP`)

```sql
-- Menghapus tabel hanya jika tabelnya memang ada (aman dari error)
DROP TABLE IF EXISTS mata_kuliah;

-- Menghapus database (jalankan dari database lain, misalnya postgres, bukan dari dalam akademik!)
DROP DATABASE IF EXISTS akademik;
```

Penjelasan baris per baris:
- `IF EXISTS`: mencegah error jika objek yang mau dihapus ternyata sudah tidak ada. Sangat berguna di skrip setup ulang.

### E. Kebiasaan Penamaan di PostgreSQL

- Gunakan **`snake_case` huruf kecil semua** tanpa tanda kutip ganda (`mahasiswa`, `tahun_masuk`, `mata_kuliah`).
- Nama tabel umumnya jamak atau tunggal secara konsisten (di roadmap ini kita pakai bentuk tunggal atau jamak bahasa Indonesia yang jelas, misalnya `mahasiswa`, `mata_kuliah`, `buku`).
- Untuk constraint bernama, pakai awalan jelas: `uq_` untuk unique, `chk_` untuk check, `fk_` untuk foreign key.

---

## 5. Studi Kasus Utama: Sistem Akademik Sederhana

Kamu diminta membangun struktur awal database **`akademik`** untuk menyimpan data **`mahasiswa`** dan **`mata_kuliah`** dengan aturan kampus yang ketat: NIM dan email tidak boleh kembar, angkatan minimal tahun 2000, status mahasiswa hanya boleh `'aktif'`, `'cuti'`, atau `'lulus'`, dan IPK berada di rentang `0.00` sampai `4.00`.

### Tahap 1: Buat File Skrip SQL (`fase4/37_akademik.sql`)

```sql
-- File: fase4/37_akademik.sql
-- Jalankan di psql setelah terhubung ke database akademik: \i fase4/37_akademik.sql

DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS mata_kuliah;

CREATE TABLE mahasiswa (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nim VARCHAR(15) NOT NULL UNIQUE,
    nama_lengkap VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    angkatan INTEGER NOT NULL CHECK (angkatan >= 2000),
    ipk NUMERIC(3, 2) NOT NULL DEFAULT 0.00 CHECK (ipk >= 0.00 AND ipk <= 4.00),
    status VARCHAR(10) NOT NULL DEFAULT 'aktif' CHECK (status IN ('aktif', 'cuti', 'lulus')),
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE mata_kuliah (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    kode VARCHAR(10) NOT NULL UNIQUE,
    nama VARCHAR(150) NOT NULL,
    sks INTEGER NOT NULL CHECK (sks BETWEEN 1 AND 6),
    semester_rekomendasi INTEGER NOT NULL DEFAULT 1 CHECK (semester_rekomendasi BETWEEN 1 AND 8)
);

-- Tahap 2: Simulasi perubahan kebutuhan kampus (menambah kolom no_hp)
ALTER TABLE mahasiswa
ADD COLUMN no_hp VARCHAR(20);
```

Cara menjalankan dari terminal PowerShell (Windows):
```powershell
psql -U postgres -c "CREATE DATABASE akademik;"
psql -U postgres -d akademik -f fase4/37_akademik.sql
```

**Tebak dulu:**
1. Jika seseorang mencoba memasukkan data mahasiswa dengan `status = 'dikeluarkan'`, apa yang terjadi?
2. Jika kolom `no_hp` ditambahkan lewat `ALTER TABLE` tanpa `NOT NULL`, apakah baris mahasiswa yang sudah ada sebelumnya akan error?

**Jawaban:**
1. PostgreSQL **menolak** perintah tersebut dengan error `new row for relation "mahasiswa" violates check constraint "mahasiswa_status_check"`, karena `'dikeluarkan'` tidak ada di daftar `IN ('aktif', 'cuti', 'lulus')`.
2. **Tidak error!** Baris yang sudah ada otomatis bernilai `NULL` pada kolom `no_hp`.

---

## 6. Cek di Terminal (`psql`) / GUI

Masuk ke database `akademik` lewat `psql`:
```powershell
psql -U postgres -d akademik
```
Lalu jalankan perintah inspeksi berikut:
- `\dt` → memastikan tabel `mahasiswa` dan `mata_kuliah` sudah terdaftar.
- `\d mahasiswa` → melihat seluruh kolom, tipe data, nilai `DEFAULT`, serta daftar `Check constraints` dan `Indexes` (otomatis dibuat untuk `PRIMARY KEY` dan `UNIQUE`).

Contoh cuplikan output `\d mahasiswa`:
```text
                                         Table "public.mahasiswa"
    Column    |           Type           | Collation | Nullable |             Default
--------------+--------------------------+-----------+----------+----------------------------------
 id           | bigint                   |           | not null | generated always as identity
 nim          | character varying(15)    |           | not null |
 ...
 no_hp        | character varying(20)    |           |          |
Indexes:
    "mahasiswa_pkey" PRIMARY KEY, btree (id)
    "mahasiswa_email_key" UNIQUE CONSTRAINT, btree (email)
    "mahasiswa_nim_key" UNIQUE CONSTRAINT, btree (nim)
Check constraints:
    "mahasiswa_angkatan_check" CHECK (angkatan >= 2000)
    "mahasiswa_ipk_check" CHECK (ipk >= 0.00 AND ipk <= 4.00)
    "mahasiswa_status_check" CHECK (status::text = ANY (ARRAY['aktif'::character varying, ...]))
```

---

## 7. Kesalahan Umum

### 1. Menambah Kolom `NOT NULL` Tanpa `DEFAULT` ke Tabel yang Sudah Berisi Data
- **Gejala:** Error `column "..." of relation "..." contains null values`.
- **Penyebab:** Baris lama tidak punya nilai untuk kolom baru tersebut, padahal aturan `NOT NULL` melarang nilai kosong.
- **Versi benar:** Sertakan `DEFAULT` saat menambah kolom wajib, misalnya:
  ```sql
  ALTER TABLE mahasiswa ADD COLUMN aktif BOOLEAN NOT NULL DEFAULT true;
  ```

### 2. Lupa Menjalankan `DROP DATABASE` dari Luar Database Target
- **Gejala:** Error `ERROR: cannot drop the currently open database`.
- **Penyebab:** Kamu sedang berada di dalam database `akademik` (`\c akademik`) lalu mencoba menghapus `akademik`.
- **Versi benar:** Pindah dulu ke database `postgres` (`\c postgres`), baru jalankan `DROP DATABASE IF EXISTS akademik;`.

### 3. Salah Menggunakan Tanda Kutip Tunggal vs Ganda
- **Kode salah:** `CREATE TABLE mahasiswa (status VARCHAR(10) DEFAULT "aktif");` -> Error `column "aktif" does not exist`.
- **Penyebab:** Di SQL standar/PostgreSQL, **kutip tunggal `'...'`** adalah untuk **nilai teks (string)**, sedangkan **kutip ganda `"..."`** adalah untuk **nama kolom/tabel**.
- **Versi benar:** Gunakan kutip tunggal: `DEFAULT 'aktif'`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Memasang constraint (`NOT NULL`, `UNIQUE`, `CHECK`) adalah **benteng pertahanan lapis kedua** setelah validasi PHP. Jika ada bug di aplikasi PHP atau ada skrip lain yang langsung menyentuh database, PostgreSQL tetap menolak data rusak atau duplikat.
- **Keterkaitan:**
  - Di **Materi 38–40**, kita akan mengisi, membaca, mengubah, dan menghapus baris data di dalam tabel yang sudah kita buat.
  - Di **Fase 6 (Laravel)** nanti, semua perintah `CREATE TABLE` dan `ALTER TABLE` ini tidak lagi ditulis manual per file SQL, melainkan dikelola lewat **Laravel Migration** yang menghasilkan DDL PostgreSQL di balik layar!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Pendaftaran Event & Workshop Teknologi** (database `event_kampus`).

### Level 1 (Mudah)
Buat database bernama `event_kampus`, lalu buat tabel `peserta` dengan kolom:
- `id` (auto-increment identity primary key)
- `nama` (wajib, maks 100 karakter)
- `email` (wajib, unik, maks 150 karakter)
- `sudah_bayar` (boolean, wajib, default `false`)
- `dibuat_pada` (timestamptz, wajib, default waktu sekarang)

### Level 2 (Sedang)
Tambahkan tabel `sesi_workshop` di `event_kampus` dengan kolom `id`, `judul` (wajib, maks 150 karakter), `kuota` (integer, wajib, `CHECK` harus lebih dari 0 dan maksimal 200), dan `biaya` (`NUMERIC(10, 2)`, wajib, default `0.00`, `CHECK` tidak boleh negatif).

### Level 3 (Menantang)
Ternyata panitia butuh mencatat nomor WhatsApp dan asal instansi peserta:
1. Gunakan `ALTER TABLE` pada `peserta` untuk menambah kolom `no_wa` (`VARCHAR(20)`) dan `instansi` (`VARCHAR(100)` dengan nilai bawaan `'Umum'` dan `NOT NULL`).
2. Tambahkan constraint bernama `chk_email_format` pada `peserta` yang memastikan kolom `email` mengandung karakter `'@'` (petunjuk: `CHECK (email LIKE '%@%')`).
3. Verifikasi hasil akhirnya dengan `\d peserta` di `psql`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: Pakai `BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY` dan `TIMESTAMPTZ NOT NULL DEFAULT NOW()`.
- Level 2: Pakai `CHECK (kuota > 0 AND kuota <= 200)` atau `CHECK (kuota BETWEEN 1 AND 200)`.
- Level 3: Karena `instansi` memakai `NOT NULL`, wajib sertakan `DEFAULT 'Umum'` di `ALTER TABLE ... ADD COLUMN`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan fungsi `UNIQUE` dan `CHECK` pada definisi kolom?
2. Mengapa penambahan kolom baru bertipe `NOT NULL` pada tabel yang sudah ada isinya membutuhkan `DEFAULT`?
3. Di PostgreSQL, apa beda fungsi tanda kutip tunggal `'...'` dan tanda kutip ganda `"..."`?
4. Apa yang terjadi jika kita menjalankan `DROP TABLE mahasiswa;`? Apakah ada tombol *undo*?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa aturan data (`NOT NULL`, `CHECK`, `UNIQUE`) tetap penting dipasang di database walaupun form HTML dan kode PHP kita sudah punya validasi?

---

## 11. Ringkasan Cepat

1. `CREATE DATABASE nama_db;` membuat database baru; `\c nama_db` di `psql` berpindah ke dalamnya.
2. `CREATE TABLE` mendefinisikan kolom, tipe data, dan aturan (`constraint`).
3. Empat constraint utama: `NOT NULL` (wajib isi), `UNIQUE` (anti duplikat), `DEFAULT` (nilai bawaan), `CHECK` (syarat logika).
4. `ALTER TABLE` dipakai untuk menambah, mengubah, mengganti nama, atau menghapus kolom/constraint tanpa menghancurkan tabel.
5. `DROP TABLE IF EXISTS` / `DROP DATABASE IF EXISTS` menghapus struktur dan seluruh datanya secara permanen.
6. Nilai teks SQL selalu memakai **kutip tunggal `'...'`**, bukan kutip ganda.
7. Gunakan nama `snake_case` huruf kecil agar tidak pernah berurusan dengan kutip ganda di PostgreSQL.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```sql
-- Level 1
CREATE DATABASE event_kampus;
-- Di psql: \c event_kampus

CREATE TABLE peserta (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    sudah_bayar BOOLEAN NOT NULL DEFAULT false,
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Level 2
CREATE TABLE sesi_workshop (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    kuota INTEGER NOT NULL CHECK (kuota BETWEEN 1 AND 200),
    biaya NUMERIC(10, 2) NOT NULL DEFAULT 0.00 CHECK (biaya >= 0)
);

-- Level 3
ALTER TABLE peserta
ADD COLUMN no_wa VARCHAR(20),
ADD COLUMN instansi VARCHAR(100) NOT NULL DEFAULT 'Umum';

ALTER TABLE peserta
ADD CONSTRAINT chk_email_format CHECK (email LIKE '%@%');
```

</details>

---

**Materi berikutnya:** [38. SELECT](38-select.md)  
Kenapa urutannya begitu? Setelah struktur tabel berdiri kokoh, langkah pertama sebelum mengolah data di PHP adalah belajar cara **mengambil, memilih kolom, menghitung ringkasan, dan mengelompokkan data** dengan `SELECT`.

Ketik **"lanjut"** jika kamu siap masuk ke Materi 38!
