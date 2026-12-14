# 66. Migration

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di Fase 4, kamu membuat tabel PostgreSQL dengan mengetik `CREATE TABLE ...` langsung di `psql` atau pgAdmin. Masalahnya: kalau kamu bekerja dalam tim (atau memindahkan proyek dari laptop ke server produksi), bagaimana rekan timmu tahu kolom apa saja yang kamu tambahkan minggu lalu? Mengirim file `.sql` bolak-balik lewat chat sangat rawan tertinggal dan bikin struktur database tidak sinkron.

**Migration** adalah "Git untuk struktur database"—setiap pembuatan atau perubahan tabel ditulis dalam file PHP berurutan dengan cap waktu (*timestamp*). Kamu cukup menjalankan satu perintah (`php artisan migrate`), dan struktur PostgreSQL di laptop temanmu atau di server produksi langsung sama persis. Tanpa memahami migration, kolaborasi tim dan deployment akan berantakan.

---

## 2. Analogi Dunia Nyata

Bayangkan **cetak biru dan buku log renovasi bangunan**:
* Daripada langsung membongkar tembok tanpa catatan, arsitek menulis **lembar instruksi bernomor urut**:
  * Lembar 1 (`2026_01_01_...`): Bangun ruang `alat`.
  * Lembar 2 (`2026_01_02_...`): Bangun ruang `peminjaman` yang terhubung ke pintu `alat`.
  * Lembar 3 (`2026_01_03_...`): Tambah jendela (`kondisi`) di ruang `alat`.
* Jika ada kesalahan, ada instruksi kebalikan (`down()`) untuk membongkar lembar terakhir (*rollback*).

| Bagian Analogi (Buku Log Renovasi) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Satu lembar instruksi pembangunan/perubahan | Satu file **Migration** di `database/migrations/` |
| Instruksi membangun (`up`) & membongkar (`down`) | Method `up()` dan `down()` |
| Melaksanakan semua lembar instruksi yang belum dikerjakan | `php artisan migrate` |
| Membatalkan lembar instruksi terakhir | `php artisan migrate:rollback` |
| Daftar centang lembar mana saja yang sudah dikerjakan | Tabel `migrations` di PostgreSQL |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 4 (PostgreSQL SQL Manual) | Di Laravel 13 Migration | Catatan Perbedaan |
| :--- | :--- | :--- |
| `CREATE TABLE alat (id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY, ...)` | `Schema::create('alat', function (Blueprint $table) { $table->id(); ... });` | `$table->id()` otomatis membuat kolom `bigint` auto-increment primary key (`IDENTITY`/`BIGSERIAL` di PostgreSQL). |
| `REFERENCES alat(id) ON DELETE CASCADE` | `$table->foreignId('alat_id')->constrained('alat')->cascadeOnDelete();` | Sintaks PHP yang rapi dan bebas salah ketik SQL antar database. |
| `ALTER TABLE alat ADD COLUMN ...` | `php artisan make:migration add_kondisi_to_alat_table` + `Schema::table(...)` | **SAMA** secara konsep, tetapi tercatat otomatis di riwayat migration. |
| Mengeksekusi file `.sql` manual di `psql` | `php artisan migrate` | Laravel melacak file mana yang sudah dijalankan di tabel `migrations`. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat File Migration
```powershell
php artisan make:migration create_alat_table
```
Laravel membuat file di `database/migrations/2026_xx_xx_xxxxxx_create_alat_table.php`.

### B. Schema Builder: Tipe Kolom & Modifier
Di dalam method `up()`:

```php
Schema::create('alat', function (Blueprint $table) {
    $table->id();                               // Primary key (bigint identity di PostgreSQL)
    $table->string('kode', 20)->unique();       // VARCHAR(20) + UNIQUE
    $table->string('nama');                     // VARCHAR(255) NOT NULL
    $table->text('keterangan')->nullable();     // TEXT, boleh NULL
    $table->integer('stok')->default(0);        // INTEGER DEFAULT 0
    $table->boolean('tersedia')->default(true); // BOOLEAN asli PostgreSQL
    $table->timestamps();                       // created_at & updated_at
});
```
* Penjelasan:
  * `->nullable()`: mengizinkan nilai `NULL` (default-nya di Laravel adalah `NOT NULL`).
  * `->default(...)`: memberi nilai bawaan.
  * `->unique()`: menambah *unique constraint* dan index.
  * `->index()`: menambah index B-tree untuk mempercepat pencarian `WHERE`.

### C. Foreign Key di PostgreSQL
```php
$table->foreignId('alat_id')
    ->constrained('alat')   // merujuk ke kolom 'id' di tabel 'alat'
    ->cascadeOnDelete();    // ON DELETE CASCADE (atau ->restrictOnDelete() / ->nullOnDelete())
```
> **Penting:** Tabel induk (`alat`) **harus sudah ada** (file migration-nya memiliki timestamp lebih awal) sebelum tabel anak (`peminjaman`) yang memiliki `foreignId` dibuat!

### D. Perintah Artisan Migration Penting
1. `php artisan migrate` → Menjalankan semua migration baru yang belum pernah dijalankan.
2. `php artisan migrate:status` → Melihat daftar migration mana yang sudah `Ran` dan mana yang `Pending`.
3. `php artisan migrate:rollback` → Membatalkan batch migration terakhir (memanggil method `down()`).
4. `php artisan migrate:fresh` → **HATI-HATI!** Menghapus **SEMUA tabel beserta seluruh isinya**, lalu menjalankan ulang semua migration dari nol. Hanya boleh dipakai di laptop *development*, **JANGAN PERNAH** di produksi!

### E. Mengubah Tabel Lewat Migration Baru & Aturan Emas Tim
Jika tabel `alat` sudah terlanjur di-migrate dan di-push ke Git tim, **JANGAN PERNAH mengedit file migration lama itu**! Mengapa? Karena di laptop temanmu atau di server produksi, migration lama itu sudah tercatat di tabel `migrations` sehingga tidak akan dijalankan ulang oleh `php artisan migrate`.

**Cara yang benar:** Buat file migration baru untuk mengubahnya:
```powershell
php artisan make:migration add_lokasi_to_alat_table
```
```php
public function up(): void
{
    Schema::table('alat', function (Blueprint $table) {
        $table->string('lokasi', 100)->nullable()->after('nama');
    });
}

public function down(): void
{
    Schema::table('alat', function (Blueprint $table) {
        $table->dropColumn('lokasi');
    });
}
```
> **Catatan PostgreSQL:** Di PostgreSQL, klausa `->after('nama')` diabaikan secara diam-diam karena PostgreSQL selalu menaruh kolom baru di akhir tabel—dan itu normal serta tidak masalah.

---

## 5. Studi Kasus Utama: Sistem Peminjaman Alat

**Situasi:** Kamu membangun sistem **Peminjaman Alat Laboratorium**. Dibutuhkan tabel `alat` dan tabel `peminjaman` yang berelasi ke `users` (peminjam) dan `alat`, lalu di tengah jalan dosen meminta tambahan kolom `kondisi` pada tabel `alat`.

### Langkah 1: Buat Migration Tabel `alat`
```powershell
php artisan make:migration create_alat_table
```
Edit file migration tersebut:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_alat', 30)->unique();
            $table->string('nama_alat', 150);
            $table->integer('jumlah_stok')->default(1);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alat');
    }
};
```

### Langkah 2: Buat Migration Tabel `peminjaman`
```powershell
php artisan make:migration create_peminjaman_table
```
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('alat_id')->constrained('alat')->restrictOnDelete();
            $table->date('tanggal_pinjam');
            $table->date('tanggal_kembali')->nullable();
            $table->string('status', 20)->default('dipinjam')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
```

### Langkah 3: Jalankan Migrate, lalu Tambah Kolom `kondisi` Lewat Migration Baru
```powershell
php artisan migrate
php artisan make:migration add_kondisi_to_alat_table
```
Isi migration baru:
```php
public function up(): void
{
    Schema::table('alat', function (Blueprint $table) {
        $table->string('kondisi', 30)->default('baik');
    });
}

public function down(): void
{
    Schema::table('alat', function (Blueprint $table) {
        $table->dropColumn('kondisi');
    });
}
```
Jalankan lagi `php artisan migrate`.

### Tebak Dulu!
1. Kenapa pada `alat_id` kita memakai `->restrictOnDelete()` sedangkan pada `user_id` memakai `->cascadeOnDelete()`?
2. Jika sekarang kita menjalankan `php artisan migrate:rollback`, tabel atau kolom apa yang terhapus?

**Jawaban:**
1. `restrictOnDelete()` mencegah alat dihapus jika masih ada riwayat peminjaman yang merujuk ke alat itu (menjaga integritas data).
2. Hanya batch terakhir yang dibatalkan, yaitu kolom `kondisi` di tabel `alat` (`add_kondisi_to_alat_table`), sedangkan tabel `alat` dan `peminjaman` tetap ada.

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan `php artisan migrate:status` → pastikan semua migration berstatus `Ran`.
2. Cek struktur tabel di PostgreSQL lewat Artisan:
   ```powershell
   php artisan db:table alat
   php artisan db:table peminjaman
   ```
   Atau lewat `psql`:
   ```sql
   \d alat
   \d peminjaman
   ```
   Pastikan tipe kolom, *unique index*, dan *foreign key constraint* muncul sesuai definisi.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa menjalankan `php artisan migrate` setelah membuat file migration
* **Gejala:** Error `SQLSTATE[42P01]: Undefined table: 7 ERROR: relation "alat" does not exist` saat aplikasi mencoba mengakses tabel.
* **Penyebab:** File migration baru hanya berupa "rencana" di folder `database/migrations/`, belum dieksekusi ke PostgreSQL.
* **Versi Benar:** Selalu jalankan `php artisan migrate` setelah membuat atau mengedit migration.

### Kesalahan 2: Urutan timestamp migration tabel anak lebih dulu daripada tabel induk
* **Gejala:** Error `SQLSTATE[42P01]: Undefined table: relation "alat" does not exist` saat `migrate` membuat foreign key di `peminjaman`.
* **Penyebab:** File `create_peminjaman_table` memiliki timestamp lebih awal daripada `create_alat_table`.
* **Versi Benar:** Buat migration tabel induk (`alat`) lebih dulu daripada tabel anak (`peminjaman`).

### Kesalahan 3: Mengedit file migration lama setelah sudah dijalankan di tim/produksi
* **Gejala:** Di laptop sendiri lancar (setelah `migrate:fresh`), tapi di laptop teman atau server produksi kolom barunya tidak muncul saat `php artisan migrate`.
* **Penyebab:** Migration lama sudah tercatat di tabel `migrations` sehingga dilewati.
* **Versi Benar:** Selalu buat file migration baru (`add_..._to_..._table`) untuk mengubah tabel yang sudah pernah di-migrate.

---

## 8. Keamanan dan Keterkaitan

* **Integritas Data & Bahaya `migrate:fresh`:** Memasang `foreignId()->constrained()->restrictOnDelete()` di level database melindungi aplikasi dari data yatim (*orphan records*) meskipun ada bug di PHP. Dan ingat: **jangan pernah** menjalankan `migrate:fresh` di database produksi karena seluruh data pengguna akan lenyap seketika!
* **Keterkaitan:** Struktur tabel PostgreSQL yang baru saja kita buat akan menjadi rumah bagi **Model** (Materi 67) dan **Eloquent ORM** (Materi 68).

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Manajemen Ruang Kelas**.

1. **Level 1 (Mudah):** Buat migration `create_ruangan_table` dengan kolom `id`, `kode_ruang` (string 15, unique), `nama_ruang` (string 100), `kapasitas` (integer, default 30), `tersedia` (boolean, default true), dan `timestamps()`. Jalankan `php artisan migrate`.
2. **Level 2 (Sedang):** Buat migration `create_jadwal_kelas_table` yang berelasi ke `ruangan` (`foreignId('ruangan_id')->constrained('ruangan')->cascadeOnDelete()`), memiliki `mata_kuliah` (string), `hari` (string 20, index), `jam_mulai` (time), dan `timestamps()`.
3. **Level 3 (Menantang):** Tanpa melihat catatan di atas, tambahkan kolom `fasilitas` (`text`, `nullable`) ke tabel `ruangan` menggunakan file migration baru (jangan ubah file lama!), lengkap dengan method `down()` untuk menghapus kolom tersebut. Uji dengan `migrate`, lalu `migrate:rollback`, lalu `migrate` lagi.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: `php artisan make:migration create_ruangan_table`.
* Level 2: Gunakan `$table->time('jam_mulai');` dan `->index()` pada `hari`.
* Level 3: `php artisan make:migration add_fasilitas_to_ruangan_table`, lalu pakai `Schema::table('ruangan', ...)`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa kita tidak boleh mengedit file migration lama yang sudah di-push ke Git tim?
2. Apa perbedaan `php artisan migrate:rollback` dan `php artisan migrate:fresh`? Mana yang sangat berbahaya di server produksi?
3. Apa fungsi `->constrained('alat')->restrictOnDelete()` pada kolom foreign key?
4. Bagaimana cara mengecek daftar migration mana yang sudah berjalan dan mana yang masih tertunda?
5. **Jelaskan dengan kata-katamu sendiri:** Masalah apa yang diselesaikan oleh Migration dibandingkan menulis `CREATE TABLE` manual di `psql`?

---

## 11. Ringkasan Cepat

1. Migration adalah kontrol versi untuk struktur tabel database di `database/migrations/`.
2. Buat dengan `php artisan make:migration create_nama_table`.
3. Method `up()` mengubah struktur; `down()` membatalkannya.
4. Gunakan `foreignId('...')->constrained('...')->cascadeOnDelete()` untuk relasi PostgreSQL.
5. Jangan ubah migration lama yang sudah dijalankan; buat migration baru dengan `Schema::table()`.
6. Cek status dengan `migrate:status` dan inspeksi tabel dengan `php artisan db:table nama_tabel`.

---

**Materi Berikutnya:** [67. Model](./67-model.md) — Tabel di PostgreSQL sudah siap. Sekarang kita akan membuat class **Model** di PHP sebagai wakil tabel tersebut, sekaligus membongkar jebakan keamanan **Mass Assignment** (`$fillable`).

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   Schema::create('ruangan', function (Blueprint $table) {
       $table->id();
       $table->string('kode_ruang', 15)->unique();
       $table->string('nama_ruang', 100);
       $table->integer('kapasitas')->default(30);
       $table->boolean('tersedia')->default(true);
       $table->timestamps();
   });
   ```
2. **Level 2:**
   ```php
   Schema::create('jadwal_kelas', function (Blueprint $table) {
       $table->id();
       $table->foreignId('ruangan_id')->constrained('ruangan')->cascadeOnDelete();
       $table->string('mata_kuliah');
       $table->string('hari', 20)->index();
       $table->time('jam_mulai');
       $table->timestamps();
   });
   ```
3. **Level 3:**
   ```php
   public function up(): void
   {
       Schema::table('ruangan', function (Blueprint $table) {
           $table->text('fasilitas')->nullable();
       });
   }

   public function down(): void
   {
       Schema::table('ruangan', function (Blueprint $table) {
           $table->dropColumn('fasilitas');
       });
   }
   ```
