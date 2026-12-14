# 69. Seeder dan Factory

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Saat mengembangkan fitur pencarian, filter, atau pagination untuk toko online, menguji aplikasi dengan hanya 2 atau 3 baris data yang diketik manual di `tinker` jelas tidak cukup. Kamu butuh ratusan data realistis untuk melihat apakah tampilan tabelmu berantakan, apakah query-mu lambat, dan apakah pagination berjalan mulus.

Laravel menyediakan **Factory** (pabrik pembuat data palsu realistis menggunakan library **Faker**) dan **Seeder** (penanam data ke database). Dengan satu perintah (`php artisan migrate:fresh --seed`), database PostgreSQL-mu langsung bersih dan terisi ratusan data contoh secara konsisten. Yang tidak kalah penting, kamu juga harus tahu batas tegas kapan data seed **boleh** dan **tidak boleh** dijalankan di server produksi.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu membuka **supermarket baru sebelum hari pembukaan**:
* **Factory** adalah **mesin pencetak barang tiruan (dummy)** untuk uji coba rak: ia bisa mencetak 200 kaleng minuman dengan merek, harga, dan deskripsi acak yang terlihat seperti asli (*Faker*), atau mencetak varian khusus seperti "barang diskon" (*state*).
* **Seeder** adalah **tim logistik** yang menyusun barang-barang tersebut ke rak PostgreSQL—baik barang tiruan dari Factory maupun data wajib awal (seperti akun Admin utama).

| Bagian Analogi (Supermarket) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Mesin pencetak data contoh realistis | **Factory** (`database/factories/`) |
| Generator nama, alamat, email, harga acak (bisa bahasa Indonesia) | **Faker (`fake('id_ID')`)** |
| Mode khusus mesin ("cetak produk yang stoknya habis") | **Factory `state()`** |
| Tim penanam data ke tabel | **Seeder** (`database/seeders/`) |
| Koordinator utama semua seeder | **`DatabaseSeeder.php`** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 4 / Pengujian Manual | Di Laravel 13 (Seeder & Factory) | Catatan Perbedaan |
| :--- | :--- | :--- |
| Menulis `INSERT INTO ...` berpuluh-puluh baris di file `.sql` | `Produk::factory()->count(100)->create()` | Satu baris menghasilkan 100 data unik dan realistis tanpa duplikat! |
| Mengisi array dummy statis di PHP | `fake('id_ID')->name()`, `fake()->numberBetween(...)` | Data dinamis menyerupai data asli pengguna Indonesia. |
| Mengulang input manual tiap kali reset database | `php artisan migrate:fresh --seed` | Reset seluruh tabel + tanam ulang data awal dalam hitungan detik. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Factory (`definition`, `state`, `sequence`) dan Faker `id_ID`
Buat factory dengan Artisan:
```powershell
php artisan make:factory ProdukFactory --model=Produk
```
Di `database/factories/ProdukFactory.php`:

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProdukFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sku' => strtoupper(fake()->unique()->bothify('PRD-####-??')),
            'nama' => fake('id_ID')->words(3, true),
            'harga' => fake()->numberBetween(15, 500) * 1000, // kelipatan Rp 1.000
            'stok' => fake()->numberBetween(1, 50),
            'aktif' => true,
        ];
    }

    // State: variasi khusus untuk produk stok habis
    public function habis(): static
    {
        return $this->state(fn (array $attributes) => [
            'stok' => 0,
            'aktif' => false,
        ]);
    }
}
```
* **Pastikan Model memakai trait `HasFactory`:**
  ```php
  use Illuminate\Database\Eloquent\Factories\HasFactory;

  class Produk extends Model
  {
      use HasFactory;
      // ...
  }
  ```
* **Sequence (`sequence()`):** Berguna jika kamu ingin nilai bergantian atau berpola teratur, misalnya:
  ```php
  Produk::factory()
      ->count(4)
      ->sequence(
          ['aktif' => true],
          ['aktif' => false],
      )
      ->create();
  ```

### B. Seeder dan `DatabaseSeeder`
Buat seeder khusus:
```powershell
php artisan make:seeder ProdukSeeder
```
Di `database/seeders/ProdukSeeder.php`:
```php
<?php

namespace Database\Seeders;

use App\Models\Produk;
use Illuminate\Database\Seeder;

class ProdukSeeder extends Seeder
{
    public function run(): void
    {
        // 100 produk aktif biasa
        Produk::factory()->count(100)->create();

        // 15 produk dengan state stok habis
        Produk::factory()->count(15)->habis()->create();
    }
}
```
Lalu panggil dari `database/seeders/DatabaseSeeder.php`:
```php
public function run(): void
{
    $this->call([
        ProdukSeeder::class,
        PelangganSeeder::class,
    ]);
}
```

### C. Menjalankan Seeder
```powershell
# Menjalankan DatabaseSeeder
php artisan db:seed

# Menjalankan satu seeder tertentu saja
php artisan db:seed --class=ProdukSeeder

# Menghapus semua tabel, migrate ulang, lalu langsung menjalankan DatabaseSeeder (HANYA DEV!)
php artisan migrate:fresh --seed
```

### D. Kapan Data Seed TIDAK Boleh Dijalankan di Produksi?
1. **Jangan pernah** menjalankan `migrate:fresh --seed` di server produksi karena itu menghapus seluruh data asli pelanggan!
2. **Data dummy (Factory)** hanya untuk *development* dan *testing*—jangan penuhi database produksi dengan ratusan pelanggan fiktif! Jika kamu butuh data awal wajib di produksi (misalnya daftar provinsi atau akun Super Admin awal), pisahkan ke seeder khusus (misal `ReferensiSeeder`) atau lindungi dengan pengecekan `if (app()->isLocal()) { ... }` di `DatabaseSeeder.php`.

---

## 5. Studi Kasus Utama: Mengisi Data Dummy Toko Online

**Situasi:** Kamu sedang membangun aplikasi **Toko Online Nusantara**. Agar bisa menguji tampilan katalog, kamu perlu mengisi tabel `pelanggan` (50 pelanggan Indonesia) dan tabel `produk` (120 produk, sebagian berstatus stok habis).

### Langkah 1: Migration `pelanggan` dan `produk`
```php
// create_pelanggan_table
Schema::create('pelanggan', function (Blueprint $table) {
    $table->id();
    $table->string('nama');
    $table->string('email')->unique();
    $table->string('telepon', 30);
    $table->string('kota', 100);
    $table->timestamps();
});

// create_produk_table
Schema::create('produk', function (Blueprint $table) {
    $table->id();
    $table->string('sku', 30)->unique();
    $table->string('nama');
    $table->integer('harga');
    $table->integer('stok')->default(0);
    $table->boolean('aktif')->default(true);
    $table->timestamps();
});
```

### Langkah 2: Model `Pelanggan` & `Produk` (dengan `HasFactory`)
```php
// app/Models/Pelanggan.php
class Pelanggan extends Model
{
    use HasFactory;
    protected $table = 'pelanggan';
    protected $fillable = ['nama', 'email', 'telepon', 'kota'];
}
```

### Langkah 3: `PelangganFactory.php` dengan Faker `id_ID`
```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PelangganFactory extends Factory
{
    public function definition(): array
    {
        $fakerId = fake('id_ID');

        return [
            'nama' => $fakerId->name(),
            'email' => $fakerId->unique()->safeEmail(),
            'telepon' => $fakerId->phoneNumber(),
            'kota' => $fakerId->city(),
        ];
    }
}
```

### Langkah 4: `DatabaseSeeder.php` yang Aman
```php
<?php

namespace Database\Seeders;

use App\Models\Pelanggan;
use App\Models\Produk;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            $this->command->warn('Seeder dummy dilewati karena bukan lingkungan local.');
            return;
        }

        Pelanggan::factory()->count(50)->create();
        Produk::factory()->count(100)->create();
        Produk::factory()->count(20)->habis()->create();
    }
}
```

### Tebak Dulu!
1. Kalau `APP_ENV=production` di `.env` lalu seseorang menjalankan `php artisan db:seed`, apakah 50 pelanggan dummy tadi akan masuk ke PostgreSQL?
2. Jika kita menjalankan `php artisan db:seed` dua kali berturut-turut di lokal tanpa `migrate:fresh`, bagaimana agar `sku` dan `email` tidak bertabrakan?

**Jawaban:**
1. Tidak! Karena ada penjaga `if (! app()->isLocal()) { return; }` di `DatabaseSeeder.php`.
2. Di Factory kita sudah memakai `fake()->unique()`, sehingga dalam satu eksekusi tidak ada duplikat; namun jika dijalankan terpisah, `bothify('PRD-####-??')` dan `safeEmail()` sangat kecil kemungkinannya bertabrakan (kecuali daftar kombinasi habis).

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan di terminal:
   ```powershell
   php artisan migrate:fresh --seed
   ```
2. Verifikasi jumlah baris lewat `php artisan tinker`:
   ```php
   App\Models\Pelanggan::count(); // 50
   App\Models\Produk::count();    // 120
   App\Models\Produk::where('stok', 0)->count(); // 20
   App\Models\Pelanggan::first(); // Lihat nama & kota khas Indonesia (id_ID)
   ```

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa menambahkan `use HasFactory;` pada Model
* **Gejala:** Error `Call to undefined method App\Models\Produk::factory()`.
* **Penyebab:** Model dibuat manual atau lupa menyertakan trait `HasFactory`.
* **Versi Benar:** Tambahkan `use Illuminate\Database\Eloquent\Factories\HasFactory;` di dalam class Model.

### Kesalahan 2: Lupa memanggil `->create()` setelah `factory()`
* **Gejala:** Tidak ada data yang masuk ke PostgreSQL saat `php artisan db:seed` dijalankan.
* **Penyebab:** `Produk::factory()->count(10)->make()` hanya membuat objek di memori PHP tanpa menyimpannya ke database!
* **Versi Benar:** Gunakan `->create()` untuk menyimpan ke PostgreSQL (`make()` hanya untuk unit test tanpa DB).

### Kesalahan 3: Menjalankan `php artisan migrate:fresh --seed` di server produksi
* **Gejala:** Seluruh data user dan transaksi asli hilang seketika!
* **Penyebab:** `migrate:fresh` melakukan `DROP ALL TABLES`.
* **Versi Benar:** Di produksi hanya jalankan `php artisan migrate --force` (tanpa `fresh` dan tanpa seeder dummy).

---

## 8. Keamanan dan Keterkaitan

* **Jangan Pernah Taruh Password Asli Admin Produksi di Seeder yang Di-commit ke Git:** Jika kamu membuat seeder akun Admin untuk *development*, gunakan password uji coba yang jelas dan hanya jalankan di lingkungan `local` (`app()->isLocal()`).
* **Keterkaitan:** Di Fase 7 (*Frontend Laravel*), ratusan data dari `ProdukSeeder` ini akan sangat berguna untuk menguji komponen tabel dan **Pagination**. Di Fase 8 (*Testing*), **Factory** akan menjadi alat utama untuk membuat data uji otomatis di setiap test!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi **Portal Berita Kampus** (Model `Artikel`: `judul`, `slug`, `isi`, `status` [`'draft'`/`'terbit'`], `dibaca` [int]).

1. **Level 1 (Mudah):** Buat `ArtikelFactory` dengan `fake('id_ID')` yang menghasilkan `judul`, `slug` (pakai `Str::slug($judul)`), `isi` (3 paragraf dengan `paragraphs(3, true)`), `status` `'terbit'`, dan `dibaca` antara 0–1000.
2. **Level 2 (Sedang):** Tambahkan method state `draft()` pada `ArtikelFactory` yang mengubah `status` menjadi `'draft'` dan `dibaca` menjadi `0`. Lalu buat `ArtikelSeeder` yang menanam 30 artikel terbit dan 10 artikel draft.
3. **Level 3 (Menantang):** Tanpa melihat catatan di atas, gunakan `->sequence(...)` pada `Artikel::factory()->count(6)->sequence(...)` di dalam seeder untuk membuat 6 artikel dengan status bergantian `'terbit'` dan `'draft'`, lalu daftarkan di `DatabaseSeeder` dengan proteksi agar tidak jalan saat `APP_ENV=production`.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: Simpan `$judul = fake('id_ID')->sentence(5);` ke variabel dulu, lalu `'slug' => Str::slug($judul) . '-' . fake()->unique()->numberBetween(100, 999)`.
* Level 2: `return $this->state(fn () => ['status' => 'draft', 'dibaca' => 0]);`.
* Level 3: Cek `if (app()->isLocal())`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara **Factory** dan **Seeder**?
2. Apa perbedaan `Produk::factory()->make()` dan `Produk::factory()->create()`?
3. Bagaimana cara menggunakan Faker dengan data khas Indonesia (nama, kota, nomor telepon)?
4. Apa kegunaan method `state()` pada sebuah Factory?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa `php artisan migrate:fresh --seed` tidak boleh dijalankan di server produksi, dan bagaimana cara melindungi seeder dummy agar tidak sengaja jalan di produksi?

---

## 11. Ringkasan Cepat

1. **Factory** (`database/factories/`) mencetak data dummy realistis memakai **Faker** (`fake('id_ID')`).
2. Model wajib memakai trait `HasFactory` agar bisa memanggil `Model::factory()`.
3. Gunakan `state()` untuk varian data khusus dan `sequence()` untuk pola bergantian.
4. **Seeder** (`database/seeders/`) memasukkan data ke PostgreSQL; koordinatornya adalah `DatabaseSeeder`.
5. Jalankan dengan `php artisan db:seed` atau `php artisan migrate:fresh --seed` (khusus dev!).
6. Lindungi seeder dummy dengan `if (! app()->isLocal()) return;`.

---

**Materi Berikutnya:** [70. Validation](./70-validation.md) — Data di database sudah terisi rapi, tapi bagaimana cara memastikan data yang dikirim pengguna lewat form tidak kosong, format email-nya benar, dan tidak duplikat di PostgreSQL? Kita pelajari **Validation** di Materi 70.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   public function definition(): array
   {
       $judul = fake('id_ID')->sentence(5);
       return [
           'judul' => $judul,
           'slug' => \Illuminate\Support\Str::slug($judul) . '-' . fake()->unique()->numberBetween(100, 9999),
           'isi' => fake('id_ID')->paragraphs(3, true),
           'status' => 'terbit',
           'dibaca' => fake()->numberBetween(0, 1000),
       ];
   }
   ```
2. **Level 2:**
   ```php
   public function draft(): static
   {
       return $this->state(fn () => ['status' => 'draft', 'dibaca' => 0]);
   }
   ```
   Di `ArtikelSeeder::run()`:
   ```php
   Artikel::factory()->count(30)->create();
   Artikel::factory()->count(10)->draft()->create();
   ```
3. **Level 3:**
   ```php
   Artikel::factory()
       ->count(6)
       ->sequence(
           ['status' => 'terbit'],
           ['status' => 'draft'],
       )
       ->create();
   ```
   Dan di `DatabaseSeeder::run()`:
   ```php
   if (! app()->isLocal()) {
       return;
   }
   $this->call(ArtikelSeeder::class);
   ```
