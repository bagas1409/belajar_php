# 36. Database dan Tabel (PostgreSQL)

> **Fase 4: Database PostgreSQL**  
> **Versi acuan:** PostgreSQL 19 (versi stabil terbaru; seluruh perintah di fase ini juga kompatibel dengan PostgreSQL 15–18).  
> Dokumentasi resmi: [postgresql.org/docs](https://www.postgresql.org/docs/)  
> **Prasyarat dari Fase 1–3:** Pastikan kamu sudah paham struktur array asosiatif/multidimensi (untuk membaca hasil baris tabel), keterbatasan file JSON dari Materi 22, serta konsep dasar OOP & Interface (yang nanti dipakai membangun Repository database).

---

## 1. Gambaran Besar

Di akhir Fase 2 kita melihat sendiri kelemahan file JSON sebagai tempat menyimpan data: antrean kunci file (*locking*) yang lambat saat ramai, pencarian yang harus membongkar seluruh isi file, dan tidak adanya relasi antar-data. Untuk membangun aplikasi web sungguhan (skripsi, e-commerce, atau sistem kampus), kita butuh **Database Relasional (RDBMS)** yang dirancang khusus menyimpan jutaan baris data dengan cepat, aman, dan konsisten. Di seluruh roadmap ini kita memakai **PostgreSQL**—salah satu database open-source paling tangguh dan standar industri modern.

---

## 2. Analogi Dunia Nyata

Bayangkan **gedung arsip toko buku yang super rapi** (bukan tumpukan kertas JSON di satu map):
- **RDBMS (PostgreSQL)** adalah **sistem manajemen gedung arsip** lengkap dengan petugas pencari super cepat dan satpam aturan.
- **Database** adalah **satu ruangan khusus** untuk satu proyek (misal ruangan `toko_buku`).
- **Tabel (*Table*)** adalah **lemari khusus** di dalam ruangan itu (lemari `buku`, lemari `pelanggan`, lemari `pesanan`).
- **Kolom (*Column*)** adalah **kotak isian tetap** pada setiap kartu di lemari (judul, harga, stok) lengkap dengan aturan jenis datanya.
- **Baris (*Row / Record*)** adalah **satu lembar kartu data** (misal: 1 buku spesifik).

| Bagian Analogi (Gedung Arsip) | Bagian Teknis Aslinya |
| :--- | :--- |
| Sistem manajemen arsip & petugas | **RDBMS** (PostgreSQL) |
| Satu ruangan proyek | **Database** (`toko_buku`) |
| Satu lemari data sejenis | **Tabel** (`buku`) |
| Judul kotak isian + aturan tipenya | **Kolom & Tipe Data** (`judul VARCHAR(150)`, `harga INTEGER`) |
| Satu lembar kartu data | **Baris / Record** (1 data buku) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di PHP / File JSON (Fase 2) | Di PostgreSQL (Fase 4) | Status |
| :--- | :--- | :--- |
| Satu file `buku.json` | Satu **tabel** `buku` di dalam **database** | **MIRIP konsep** |
| Array asosiatif `['judul' => '...', 'harga' => 50000]` | **1 baris (row)** dengan kolom `judul` dan `harga` | **SAMA konsepnya** |
| Tipe data bebas campur di JSON | **Ketat!** Kolom `INTEGER` menolak teks `'abc'` | **BERBEDA (Lebih aman & konsisten)** |
| `uniqid()` manual di PHP | Kolom **`GENERATED ALWAYS AS IDENTITY`** (otomatis `1, 2, 3...` oleh PostgreSQL) | **JAUH LEBIH RAPI** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Menyiapkan PostgreSQL (Pilih Satu Cara)

1. **Instalasi Lokal (Windows - Paling Umum):**
   - Unduh installer resmi dari [postgresql.org/download/windows](https://www.postgresql.org/download/windows/).
   - Saat instalasi, catat **password user `postgres`** yang kamu buat dan biarkan port default `5432`.
   - Opsi lain: tambahkan PostgreSQL di **Laragon** (*Tools -> Quick add -> postgresql*).
2. **Docker (Alternatif Ringan Tanpa Mengotori Windows):**
   ```powershell
   docker run --name pg-belajar -e POSTGRES_PASSWORD=rahasia -p 5432:5432 -d postgres:18
   ```
3. **Layanan Cloud Gratis (Tanpa Instalasi Lokal):**
   - Bisa menggunakan layanan gratis seperti **Supabase** atau **Neon** (*serverless Postgres*), lalu salin kredensial koneksi (`host`, `port`, `dbname`, `user`, `password`).

### B. Mengenal `psql` (Terminal) dan Klien GUI (`pgAdmin` / `DBeaver`)

- **`psql`** adalah alat terminal bawaan PostgreSQL (mirip PHP CLI). Contoh masuk ke PostgreSQL lokal:
  ```powershell
  psql -U postgres
  ```
  Perintah dasar di dalam `psql`:
  - `\l` : melihat daftar semua database.
  - `\c nama_db` : pindah (*connect*) ke database tertentu.
  - `\dt` : melihat daftar tabel di database aktif.
  - `\d nama_tabel` : melihat struktur kolom sebuah tabel.
  - `\q` : keluar dari `psql`.
- **Klien GUI (`pgAdmin 4` atau `DBeaver`)**: aplikasi visual seperti Excel untuk melihat tabel, menjalankan query, dan menggambar relasi dengan klik mouse. `pgAdmin 4` otomatis terinstal bersama installer resmi PostgreSQL; **DBeaver Community** sangat ringan dan populer di kalangan developer.

### C. Tipe Data Umum PostgreSQL (dan Khas PostgreSQL!)

| Tipe Data | Kegunaan | Contoh & Catatan Penting |
| :--- | :--- | :--- |
| `INTEGER` / `BIGINT` | Bilangan bulat | `stok INTEGER` (hingga ~2 miliar), `BIGINT` untuk angka raksasa |
| `GENERATED ALWAYS AS IDENTITY` | ID angka urut otomatis | **Standar SQL modern di PostgreSQL** (pengganti `SERIAL` lama!) |
| `VARCHAR(n)` / `TEXT` | Teks / String | `VARCHAR(150)` membatasi panjang; `TEXT` untuk panjang bebas (di PostgreSQL performanya sama cepatnya!) |
| `NUMERIC(p, s)` | Angka desimal akurat (uang!) | **Selalu pakai `NUMERIC(12, 2)` atau `INTEGER` untuk uang**, jangan `FLOAT` agar tidak ada error pembulatan sen! |
| `BOOLEAN` | Benar / Salah | Tipe asli **`true` / `false`** (bukan `0`/`1` seperti di beberapa DB lain) |
| `TIMESTAMPTZ` | Tanggal + jam + zona waktu | **Selalu utamakan `TIMESTAMPTZ`** (timestamp with time zone) daripada `TIMESTAMP` polos! |

> [!NOTE]
> **Kebiasaan Khas PostgreSQL (Wajib Tahu):**  
> PostgreSQL otomatis mengubah nama tabel dan kolom menjadi **huruf kecil semua** (`snake_case`), kecuali kamu membungkusnya dengan tanda kutip ganda (`"NamaTabel"`). Karena itu, **selalu gunakan `snake_case` huruf kecil tanpa tanda kutip ganda** (contoh: `buku`, `tanggal_terbit`, `harga_satuan`).

---

## 5. Studi Kasus Utama: Merancang Tabel Toko Buku

Kamu merancang struktur awal database `toko_buku` di PostgreSQL untuk menyimpan katalog buku dan data penerbitnya.

### Rancangan Tabel `buku` (Preview SQL — Dibahas Tuntas di Materi 37)

```sql
CREATE TABLE buku (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE NOT NULL,
    judul VARCHAR(200) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    harga NUMERIC(12, 2) NOT NULL,
    stok INTEGER NOT NULL DEFAULT 0,
    tersedia BOOLEAN NOT NULL DEFAULT true,
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

Penjelasan baris per baris:
- `id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY`: nomor ID unik otomatis `1, 2, 3...` yang dikelola PostgreSQL.
- `isbn VARCHAR(20) UNIQUE NOT NULL`: kode ISBN maksimal 20 karakter, tidak boleh kembar, wajib diisi.
- `harga NUMERIC(12, 2)`: total hingga 12 digit dengan 2 angka di belakang koma—akurat untuk nominal uang.
- `tersedia BOOLEAN ... DEFAULT true`: tipe boolean asli PostgreSQL.
- `dibuat_pada TIMESTAMPTZ ... DEFAULT NOW()`: otomatis mencatat tanggal dan jam saat baris dibuat.

**Tebak dulu:** Jika kamu membuat kolom bernama `HargaBuku` tanpa tanda kutip ganda di PostgreSQL, nama apa yang sebenarnya disimpan oleh PostgreSQL?

**Jawaban:** `hargabuku` (semua huruf kecil!). Karena itu di PostgreSQL kita konsisten memakai `harga_buku`.

---

## 6. Cek di Terminal (`psql`) / GUI

1. Jalankan `psql -U postgres` di terminal (masukkan passwordmu).
2. Ketik `\l` untuk memastikan PostgreSQL sudah menyala dan merespons.
3. Atau buka **pgAdmin 4** / **DBeaver**, buat koneksi baru ke `localhost`, port `5432`, database `postgres`, user `postgres`, lalu klik *Test Connection*.
4. Jangan lupa juga cek di terminal apakah ekstensi PHP `pdo_pgsql` sudah aktif (`php -m` — seperti yang kita pelajari di Materi 1) sebagai persiapan Materi 45 nanti!

---

## 7. Kesalahan Umum

### 1. Memakai `FLOAT` / `REAL` untuk Menyimpan Harga Uang
- **Gejala:** Penjumlahan `0.1 + 0.2` menjadi `0.30000000000000004` di laporan keuangan.
- **Versi benar:** Gunakan `NUMERIC(12, 2)` (atau `INTEGER`/`BIGINT` dalam rupiah penuh tanpa sen).

### 2. Memakai Tanda Kutip Ganda `"..."` pada Nama Tabel/Kolom dengan Huruf Kapital
- **Kode salah:** `CREATE TABLE "BukuSaya" ("JudulBuku" TEXT);` -> setiap kali query nanti kamu **terpaksa** menulis `"BukuSaya"` pakai kutip ganda dan huruf kapital persis!
- **Versi benar:** Pakai huruf kecil `snake_case` tanpa tanda kutip: `buku_saya`, `judul_buku`.

### 3. Mengira `SERIAL` Masih Satu-Satunya Cara Membuat Auto-Increment
- **Catatan:** `SERIAL` masih berfungsi, tetapi `GENERATED ALWAYS AS IDENTITY` adalah standar SQL modern yang direkomendasikan di dokumentasi resmi PostgreSQL.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Jangan pernah memakai password superuser `postgres` yang lemah atau menyebarkan kredensial koneksi di kode Git. Di proyek nyata, kita memakai user khusus per aplikasi dan menyimpannya di `.env`.
- **Keterkaitan:** Di Materi 37 (**SQL Fundamental**), kita akan langsung mempraktikkan `CREATE DATABASE`, `CREATE TABLE`, `ALTER TABLE`, dan berbagai *constraint* (`CHECK`, `UNIQUE`, `DEFAULT`) di dalam `psql`/DBeaver!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Merancang tabel **Katalog Menu Restoran** (`menu_restoran`).

### Level 1 (Mudah)
Tuliskan tipe data PostgreSQL yang paling tepat (tanpa perlu menulis `CREATE TABLE` lengkap dulu) untuk kolom-kolom berikut:
- `id` (angka urut otomatis)
- `nama_menu` (teks maksimal 100 karakter)
- `harga` (uang akurat)
- `sedang_tersedia` (ya/tidak)
- `dibuat_pada` (tanggal dan waktu + zona waktu)

### Level 2 (Sedang)
Pasang PostgreSQL di komputermu (lokal / Docker / cloud), lalu masuk ke `psql` (atau DBeaver/pgAdmin) dan jalankan `\l` untuk memverifikasi koneksi berhasil.

### Level 3 (Menantang)
Cek ekstensi PHP dengan `php -m` di terminal. Pastikan `pdo_pgsql` muncul di daftar; jika belum, aktifkan di `php.ini` seperti panduan di Materi 1.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: Gunakan `BIGINT GENERATED ALWAYS AS IDENTITY`, `VARCHAR(100)`, `NUMERIC(12, 2)`, `BOOLEAN`, dan `TIMESTAMPTZ`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara **Database**, **Tabel**, **Kolom**, dan **Baris**?
2. Mengapa `NUMERIC(12, 2)` lebih baik daripada `FLOAT` untuk menyimpan harga barang?
3. Apa perbedaan `psql` dan `DBeaver`/`pgAdmin`?
4. Apa efek penulisan `"NamaKolom"` dengan tanda kutip ganda di PostgreSQL dibanding tanpa tanda kutip?
5. **Jelaskan dengan kata-katamu sendiri:** Kenapa kita berpindah dari menyimpan data di file JSON (Fase 2) ke RDBMS PostgreSQL di Fase 4?

---

## 11. Ringkasan Cepat

1. PostgreSQL adalah **RDBMS** (database relasional) yang tangguh dan gratis.
2. Urutan hierarki: Server PostgreSQL -> Database -> Tabel -> Kolom & Baris.
3. Gunakan `GENERATED ALWAYS AS IDENTITY` untuk ID otomatis (pengganti `SERIAL`).
4. Gunakan `NUMERIC(12, 2)` (atau `INTEGER`) untuk uang, `BOOLEAN` untuk true/false, `TIMESTAMPTZ` untuk waktu.
5. Selalu pakai huruf kecil `snake_case` tanpa tanda kutip untuk nama tabel/kolom.
6. Gunakan `psql` (CLI) atau `DBeaver`/`pgAdmin` (GUI) untuk berinteraksi langsung dengan database.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
- `id`: `BIGINT GENERATED ALWAYS AS IDENTITY`
- `nama_menu`: `VARCHAR(100)`
- `harga`: `NUMERIC(12, 2)` (atau `INTEGER` jika rupiah bulat tanpa sen)
- `sedang_tersedia`: `BOOLEAN`
- `dibuat_pada`: `TIMESTAMPTZ`

### Level 2 & 3
Verifikasi di terminal:
- `psql -U postgres` berhasil masuk dan `\l` menampilkan daftar database (`postgres`, `template0`, `template1`).
- `php -m` menampilkan `pdo_pgsql` di dalam daftar modul aktif.

</details>

---

**Materi berikutnya:** [37. SQL Fundamental: Membuat dan Mengubah Struktur](37-sql-fundamental-membuat-dan-mengubah-struktur.md)  
Kenapa urutannya begitu? Setelah kenal konsep tabel, tipe data, dan alat kerjanya, sekarang kita langsung mempraktikkan perintah SQL untuk membangun dan mengubah struktur database serta aturan constraint-nya!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 37!
