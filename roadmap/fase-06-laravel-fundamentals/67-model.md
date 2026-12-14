# 67. Model

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Tabel di PostgreSQL sudah berhasil kita buat lewat Migration. Tapi kalau setiap kali ingin mengambil atau menyimpan data kita masih harus menulis array mentah atau string SQL secara manual, kode aplikasi akan terasa kaku dan mudah salah ketik nama kolom.

**Model** di Laravel (berbasis **Eloquent ORM**) adalah kelas PHP di folder `app/Models/` yang menjadi "wakil resmi" untuk satu tabel database. Lewat Model, satu baris data di PostgreSQL bisa diperlakukan seperti objek OOP PHP: kamu bisa mengatur kolom mana saja yang boleh diisi massal (`$fillable`) agar aman dari peretasan, mengubah tipe data otomatis (`casts()`), memformat nilai (*Accessor/Mutator*), menghapus data secara halus (*Soft Deletes*), dan membuat filter query yang bisa dipakai ulang (*Query Scope*).

---

## 2. Analogi Dunia Nyata

Bayangkan **manajer gudang khusus satu jenis barang** (misalnya Manajer Katalog Resep):
* Tabel `reseps` di PostgreSQL adalah **rak arsip resep**.
* **Model `Resep`** adalah **manajer yang memegang kunci rak tersebut**:
  * Ia punya **daftar kolom formulir yang boleh diisi pengunjung** (`$fillable`) supaya pengunjung tidak bisa menyisipkan tulisan "Status: Disetujui" sendiri.
  * Ia otomatis menerjemahkan catatan JSON atau tanggal menjadi objek yang siap pakai (`casts()`).
  * Kalau ada resep dihapus, ia tidak langsung membakarnya—melainkan memasukkannya ke **kotak arsip sementara** (*Soft Deletes*) agar bisa dipulihkan kalau salah hapus.

| Bagian Analogi (Manajer Katalog) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Manajer khusus tabel `reseps` | `class Resep extends Model` (`app/Models/Resep.php`) |
| Daftar kolom yang diizinkan untuk diisi massal | **`$fillable`** (whitelist) |
| Daftar kolom yang dilarang diisi massal | **`$guarded`** (blacklist) |
| Pengubah tipe data otomatis (string JSON → array, bool, tanggal) | **`casts()`** |
| Kotak arsip sementara sebelum benar-benar dihapus | **`SoftDeletes`** (`deleted_at`) |
| Tombol filter cepat ("Tampilkan resep yang sudah terbit saja") | **Query Scope** (`scopePublished`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 3–4 (OOP & PDO Manual) | Di Laravel 13 Model | Catatan Perbedaan |
| :--- | :--- | :--- |
| Membuat class `ProductRepository` + menulis `SELECT/INSERT` PDO manual | `class Resep extends Model` | **BERBEDA jauh**: Kamu tidak perlu menulis query SQL dasar sama sekali; cukup mewarisi `Model`. |
| Konversi manual `json_decode($row['bahan'], true)` tiap kali fetch | `protected function casts(): array { return ['bahan' => 'array']; }` | Laravel otomatis mengonversi JSON ↔ array PHP saat dibaca dan disimpan! |
| Membuat kolom `is_deleted` dan menambah `WHERE is_deleted = 0` di tiap query | `use SoftDeletes;` | Eloquent otomatis menyembunyikan data yang di-soft delete dari semua query normal. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat Model (+ Migration / Factory / Controller Sekaligus)
```powershell
# Hanya Model
php artisan make:model Resep

# Model + Migration (-m) + Factory (-f) + Resource Controller (-cr)
php artisan make:model Resep -mfc --resource
```

### B. Konvensi Nama Tabel & Primary Key
Secara default, Eloquent menebak:
* Nama class `Resep` → nama tabel bahasa Inggris jamak `reseps` (atau jika kamu memakai nama tabel Indonesia `resep` tanpa `s`, **wajib** tulis `protected $table = 'resep';`).
* Primary key default: kolom `id` bertipe `int` auto-increment. Jika berbeda, ubah dengan `protected $primaryKey = 'kode_resep';`.
* Timestamps: secara default menganggap ada kolom `created_at` dan `updated_at`. Jika tidak ada, set `public $timestamps = false;`.

### C. Mass Assignment: `$fillable` vs `$guarded` (DAN PERAGAAN CELAHNYA!)
Saat kamu memanggil `Resep::create($request->all())` atau `User::create($input)`, itu disebut **Mass Assignment** (mengisi banyak kolom sekaligus dari array).

**Bahaya jika sembarangan (Celah Mass Assignment):**
Bayangkan tabel `users` punya kolom `role` (default `'member'`) atau tabel `resep` punya kolom `disetujui` (default `false`). Jika developer malas menulis `$fillable` dan malah memakai `protected $guarded = [];` (mengizinkan semua kolom) lalu memanggil `Resep::create($request->all())`:
1. Penyerang membuka DevTools di browser dan menambahkan `<input type="hidden" name="disetujui" value="1">` pada form kirim resep.
2. `Resep::create($request->all())` langsung memasukkan `'disetujui' => '1'` ke PostgreSQL! Resep langsung terbit tanpa persetujuan admin!

**Pertahanan dengan `$fillable` (Whitelist):**
Di `app/Models/Resep.php`, daftarkan **hanya** kolom yang aman diisi oleh pengguna:

```php
protected $fillable = [
    'judul',
    'waktu_masak',
    'bahan',
    'langkah',
];
// Kolom 'disetujui' TIDAK ada di $fillable, jadi otomatis diabaikan (atau melempar MassAssignmentException)!
```
> **Aturan Emas:** Selalu gunakan `$fillable` (whitelist), bukan `$guarded = []`, kecuali kamu benar-benar memvalidasi dan memakai `$request->validated()` secara ketat.

### D. Casts, Accessor & Mutator, Soft Deletes, dan Query Scope
Di Laravel 11–13, `casts()` ditulis sebagai method `protected function casts(): array`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resep extends Model
{
    use SoftDeletes;

    protected $table = 'resep';

    protected $fillable = [
        'judul',
        'waktu_masak',
        'bahan',
        'dipublikasikan',
    ];

    protected function casts(): array
    {
        return [
            'bahan' => 'array',
            'dipublikasikan' => 'boolean',
            'waktu_masak' => 'integer',
        ];
    }

    // Accessor & Mutator modern: merapikan huruf awal judul saat disimpan & dibaca
    protected function judul(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => ucwords($value),
            set: fn (string $value) => strtolower(trim($value)),
        );
    }

    // Query Scope: bisa dipanggil lewat Resep::publik()->get()
    public function scopePublik(Builder $query): void
    {
        $query->where('dipublikasikan', true);
    }
}
```

---

## 5. Studi Kasus Utama: Katalog Resep

**Situasi:** Kamu membangun model `Resep` untuk aplikasi **Katalog Resep Dapur**. Kita akan membuat migration-nya (memakai `jsonb` di PostgreSQL untuk kolom `bahan`, `softDeletes()`, dan kolom `disetujui` yang tidak boleh diubah sembarang orang), lalu membuktikan celah Mass Assignment dan memperbaikinya dengan `$fillable`.

### Langkah 1: Migration `create_resep_table`
```php
Schema::create('resep', function (Blueprint $table) {
    $table->id();
    $table->string('judul');
    $table->integer('waktu_masak'); // menit
    $table->jsonb('bahan');         // tipe JSONB native PostgreSQL
    $table->boolean('disetujui')->default(false);
    $table->timestamps();
    $table->softDeletes();          // menambah kolom deleted_at
});
```
Jalankan `php artisan migrate`.

### Langkah 2: Peragakan Celah (JANGAN DITIRU di Produksi!)
Seandainya di `Resep.php` kita menulis `protected $guarded = [];` dan di Controller menulis `Resep::create($request->all())`:
Jika penyerang mengirim `['judul' => 'Nasi Goreng', 'waktu_masak' => 15, 'bahan' => ['Nasi', 'Telur'], 'disetujui' => true]`, maka di PostgreSQL kolom `disetujui` ikut tersimpan `true`!

### Langkah 3: Perbaiki di `app/Models/Resep.php`
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resep extends Model
{
    use SoftDeletes;

    protected $table = 'resep';

    protected $fillable = [
        'judul',
        'waktu_masak',
        'bahan',
    ];

    protected function casts(): array
    {
        return [
            'bahan' => 'array',
            'waktu_masak' => 'integer',
            'disetujui' => 'boolean',
        ];
    }

    protected function judul(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => ucwords($value),
            set: fn (string $value) => strtolower(trim($value)),
        );
    }

    public function scopeDisetujui(Builder $query): void
    {
        $query->where('disetujui', true);
    }
}
```

### Tebak Dulu!
1. Setelah kita memasang `$fillable` di atas (tanpa `'disetujui'`), kalau seseorang memanggil `Resep::create(['judul' => '  soto ayam ', 'waktu_masak' => 45, 'bahan' => ['Ayam', 'Kunyit'], 'disetujui' => true])`, nilai apa yang tersimpan untuk kolom `judul` dan `disetujui` di PostgreSQL?
2. Jika kita memanggil `$resep->delete()` pada model yang memakai `SoftDeletes`, apakah barisnya hilang permanen dari PostgreSQL?

**Jawaban:**
1. Kolom `judul` tersimpan `'soto ayam'` (efek mutator `set`), saat dibaca menjadi `'Soto Ayam'` (efek accessor `get`), dan kolom `disetujui` tetap `false` (default database) karena `'disetujui'` diabaikan oleh `$fillable`!
2. Tidak hilang permanen! Kolom `deleted_at` diisi timestamp saat ini, sehingga query biasa tidak menampilkannya lagi (kecuali memakai `Resep::withTrashed()->get()`).

---

## 6. Cek di Browser / Terminal / Database

Uji langsung di `php artisan tinker`:

```php
$r = App\Models\Resep::create([
    'judul' => '  soto ayam ',
    'waktu_masak' => 45,
    'bahan' => ['Ayam', 'Kunyit'],
    'disetujui' => true, // mencoba menyusupkan kolom terlarang
]);

$r->disetujui; // null / false (tidak ikut tersimpan!)
$r->judul;     // "Soto Ayam"
$r->bahan;     // ["Ayam", "Kunyit"] (otomatis jadi array PHP!)

// Coba Soft Delete:
$r->delete();
App\Models\Resep::count(); // 0
App\Models\Resep::withTrashed()->count(); // 1
```

---

## 7. Kesalahan Umum

### Kesalahan 1: `Add [judul] to fillable property to allow mass assignment`
* **Gejala:** Muncul `MassAssignmentException` saat memanggil `Model::create(...)`.
* **Penyebab:** Kolom `judul` belum dimasukkan ke dalam array `protected $fillable`.
* **Versi Benar:** Tambahkan nama kolom yang memang boleh diisi pengguna ke `protected $fillable = ['judul', ...];`.

### Kesalahan 2: Lupa `protected $table = 'nama_tabel';` untuk nama tabel non-jamak
* **Gejala:** Error `relation "reseps" does not exist` padahal tabel di PostgreSQL bernama `resep`.
* **Penyebab:** Eloquent otomatis menambahkan huruf `s` di akhir nama class (`Resep` → `reseps`).
* **Versi Benar:** Definisikan `protected $table = 'resep';` di dalam Model.

### Kesalahan 3: Menggunakan `$guarded = []` sambil memanggil `Model::create($request->all())`
* **Gejala:** Tidak ada pesan error, tapi pengguna jahat bisa memodifikasi kolom sensitif (`role`, `saldo`, `disetujui`).
* **Penyebab:** Membuka semua kolom terhadap mass assignment sekaligus menerima semua input mentah dari client.
* **Versi Benar:** Gunakan `$fillable` secara eksplisit dan hanya kirim data hasil `$request->validated()` atau `$request->only([...])`.

---

## 8. Keamanan dan Keterkaitan

* **Mass Assignment Protection:** Celah mass assignment adalah salah satu celah paling terkenal di framework MVC (pernah menimpa GitHub di masa lalu). Selalu lindungi Model dengan `$fillable` dan jangan pernah melempar `$request->all()` ke `create()` atau `update()`.
* **Keterkaitan:** Di Materi 68 (*Eloquent ORM*), kita akan menggunakan Model `Resep` dan Model lainnya untuk melakukan seluruh operasi CRUD dan query builder ke PostgreSQL.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi **Catatan Keuangan Mahasiswa** (tabel `transaksi`).

1. **Level 1 (Mudah):** Buat migration dan model `Transaksi` (`protected $table = 'transaksi';`) dengan kolom `judul`, `nominal` (integer), `tipe` (`'masuk'`/`'keluar'`), `terverifikasi` (boolean default false). Atur `$fillable` agar hanya `judul`, `nominal`, dan `tipe` yang boleh diisi massal.
2. **Level 2 (Sedang):** Tambahkan `casts()` pada `Transaksi` (`nominal` → `integer`, `terverifikasi` → `boolean`), serta tambahkan Accessor `nominal_rupiah` (`Attribute::make(get: fn () => 'Rp ' . number_format($this->nominal, 0, ',', '.'))`) agar `$transaksi->nominal_rupiah` menampilkan format Rupiah.
3. **Level 3 (Menantang):** Tanpa melihat contoh di atas, aktifkan `SoftDeletes` pada migration dan model `Transaksi`, lalu buat dua query scope: `scopePemasukan` (`tipe = 'masuk'`) dan `scopePengeluaran` (`tipe = 'keluar'`). Uji di `php artisan tinker`.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: `php artisan make:model Transaksi -m`.
* Level 2: Untuk virtual accessor yang tidak punya kolom sendiri, `Attribute::make(get: fn () => ...)` cukup pakai `get:`.
* Level 3: `public function scopePemasukan(Builder $query): void { $query->where('tipe', 'masuk'); }`.

</details>

---

## 10. Cek Pemahaman

1. Apa konvensi penamaan tabel otomatis oleh Eloquent jika nama Model-nya adalah `Karyawan`? Bagaimana cara mengubahnya jika tabel di PostgreSQL bernama `karyawan`?
2. Jelaskan bagaimana celah **Mass Assignment** bisa terjadi dan bagaimana `$fillable` menghentikannya!
3. Apa fungsi `casts()` di Model Laravel 13? Berikan contoh kapan itu berguna untuk PostgreSQL.
4. Apa perbedaan `$model->delete()` saat Model memakai `SoftDeletes` vs tidak memakainya?
5. **Jelaskan dengan kata-katamu sendiri:** Apa kegunaan *Query Scope* di Model dan bagaimana ia membantu menjaga Controller tetap ramping?

---

## 11. Ringkasan Cepat

1. Model di `app/Models/` merepresentasikan satu tabel PostgreSQL.
2. Gunakan `php artisan make:model Nama -mfc --resource` untuk membuat kerangka lengkap sekaligus.
3. Definisikan `$table` jika nama tabel tidak mengikuti aturan jamak bahasa Inggris.
4. **Wajib** pakai `$fillable` untuk mencegah celah **Mass Assignment**.
5. Gunakan `protected function casts(): array` untuk konversi tipe otomatis (`array`, `boolean`, `datetime`).
6. Gunakan `Attribute::make()` untuk Accessor/Mutator, `SoftDeletes` untuk hapus sementara, dan `scopeNama()` untuk filter query yang bisa dipakai ulang.

---

**Materi Berikutnya:** [68. Eloquent ORM](./68-eloquent-orm.md) — Model sudah siap dan aman. Sekarang kita akan mempraktikkan seluruh operasi CRUD, Query Builder, Collection, dan melihat SQL asli yang dihasilkan Eloquent ke PostgreSQL.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   class Transaksi extends Model
   {
       protected $table = 'transaksi';
       protected $fillable = ['judul', 'nominal', 'tipe'];
   }
   ```
2. **Level 2:**
   ```php
   protected function casts(): array
   {
       return [
           'nominal' => 'integer',
           'terverifikasi' => 'boolean',
       ];
   }

   protected function nominalRupiah(): Attribute
   {
       return Attribute::make(
           get: fn () => 'Rp ' . number_format($this->nominal, 0, ',', '.'),
       );
   }
   ```
3. **Level 3:**
   Tambah `$table->softDeletes();` di migration, `use SoftDeletes;` di Model, dan:
   ```php
   public function scopePemasukan(Builder $query): void
   {
       $query->where('tipe', 'masuk');
   }

   public function scopePengeluaran(Builder $query): void
   {
       $query->where('tipe', 'keluar');
   }
   ```
