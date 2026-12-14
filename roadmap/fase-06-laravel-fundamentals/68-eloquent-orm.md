# 68. Eloquent ORM

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di Fase 4, untuk mengambil dan menyimpan data ke PostgreSQL kamu harus menulis string SQL, memanggil `$pdo->prepare(...)`, melakukan `bindValue(...)`, `execute()`, lalu `fetchAll(PDO::FETCH_ASSOC)`. Untuk 1–2 tabel itu masih terasa seru, tapi untuk aplikasi nyata dengan puluhan fitur, menulis kode PDO berulang-ulang akan sangat melelahkan dan rawan salah ketik nama kolom.

**Eloquent ORM** (*Object-Relational Mapping*) adalah cara Laravel berbicara dengan PostgreSQL menggunakan sintaks PHP yang ekspresif, aman dari SQL injection secara default, dan langsung mengembalikan objek Model serta **Collection** yang kaya fitur (`map`, `filter`, `sum`, `pluck`). Kalau kamu tidak menguasai Eloquent, kamu akan kehilangan salah satu kekuatan terbesar Laravel dan berisiko membuat query yang lambat tanpa sadar.

---

## 2. Analogi Dunia Nyata

Bayangkan kamu memesan makanan di restoran modern lewat **asisten pribadi pintar (Eloquent)**:
* Di Fase 4 (PDO), kamu harus **masuk ke dapur** dan memberi instruksi teknis langkah demi langkah kepada koki PostgreSQL (`PREPARE`, `BIND`, `EXECUTE`).
* Dengan **Eloquent**, kamu cukup berkata dalam bahasa yang ringkas: *"Carikan 5 kursus yang masih aktif, urutkan dari yang terbaru, dan ambil judulnya saja."* Asisten Eloquent yang akan menerjemahkannya menjadi **Prepared Statement SQL PostgreSQL** yang aman, mengambil hasilnya, lalu menyajikannya di nampan rapi (**Collection**).

| Bagian Analogi (Asisten Pribadi) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Meminta asisten mengambil 1 data atau langsung bilang "tidak ada (404)" | `Kursus::findOrFail($id)` |
| Nampan berisi banyak hasil data yang bisa langsung disaring/diubah | **`Illuminate\Support\Collection`** |
| Meminta asisten menunjukkan catatan SQL yang ia kirim ke dapur | `->toSql()` / `DB::enableQueryLog()` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / Fase 2 & 4 (PDO Manual) | Di Laravel 13 (Eloquent ORM) | Catatan Perbedaan |
| :--- | :--- | :--- |
| `SELECT * FROM kursus WHERE id = :id` + `prepare` + `fetch` | `Kursus::find($id)` atau `Kursus::findOrFail($id)` | Eloquent otomatis memakai *prepared statement* PDO di balik layar! |
| `INSERT INTO kursus (...) VALUES (...) RETURNING id` | `Kursus::create([...])` | Otomatis mengembalikan objek Model lengkap dengan `id` baru dari PostgreSQL. |
| `array.filter(...).map(...)` di JS / `array_map` di PHP Fase 2 | `$collection->filter(...)->map(...)` | **SAMA** secara konsep! Bahkan Eloquent Collection bisa dirantai (*chaining*) seperti JS. |
| `SELECT COUNT(*), SUM(harga) FROM ...` | `Kursus::where(...)->count()` / `->sum('harga')` | Tidak perlu `fetchColumn()` manual. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Operasi CRUD Dasar dengan Eloquent
1. **Create:**
   ```php
   $kursus = Kursus::create([
       'judul' => 'Laravel 13 untuk Pemula',
       'harga' => 250000,
       'aktif' => true,
   ]);
   ```
2. **Read (`find`, `findOrFail`, `first`, `all`):**
   ```php
   $semua = Kursus::all();
   $satu = Kursus::find(1);          // null jika tidak ada
   $wajib = Kursus::findOrFail(1);   // otomatis melempar 404 jika tidak ada!
   ```
3. **Update:**
   ```php
   $kursus = Kursus::findOrFail(1);
   $kursus->update(['harga' => 200000]);
   ```
4. **Delete:**
   ```php
   $kursus->delete();
   // Atau langsung hapus berdasarkan ID:
   Kursus::destroy([2, 3]);
   ```
5. **Helper Cerdas (`firstOrCreate` & `updateOrCreate`):**
   ```php
   // Cari berdasarkan 'kode'; jika belum ada, buat baru dengan gabungan kedua array
   $kursus = Kursus::firstOrCreate(
       ['kode' => 'LAR-13'],
       ['judul' => 'Laravel 13', 'harga' => 250000]
   );

   // Cari berdasarkan 'kode'; jika ada -> update, jika belum ada -> buat baru
   $kursus = Kursus::updateOrCreate(
       ['kode' => 'LAR-13'],
       ['judul' => 'Laravel 13 Edisi Revisi', 'harga' => 275000]
   );
   ```

### B. Query Builder & Agregat
```php
// Menyaring, mengurutkan, mengambil kolom tertentu
$judulMurah = Kursus::where('aktif', true)
    ->where('harga', '<=', 300000)
    ->orderBy('harga', 'asc')
    ->latest()              // sama dengan orderBy('created_at', 'desc')
    ->limit(5)
    ->pluck('judul');       // hanya mengambil 1 kolom sebagai Collection

// Agregat
$jumlah = Kursus::where('aktif', true)->count();
$rataHarga = Kursus::avg('harga');
$termahal = Kursus::max('harga');
```
> **Catatan PostgreSQL:** Untuk pencarian teks yang tidak peduli huruf besar/kecil di PostgreSQL, gunakan `where('judul', 'ILIKE', "%{$kata}%")` (karena `LIKE` di PostgreSQL bersifat *case-sensitive*!).

### C. Eloquent Collection (Jembatan dari JS `map`/`filter` & Fase 2)
Hasil dari `->get()` adalah objek `Collection` (bukan array polos). Kamu bisa memakai method mirip JavaScript:

```php
$kursus = Kursus::where('aktif', true)->get();

$diskon = $kursus
    ->filter(fn (Kursus $k) => $k->harga > 200000)
    ->map(fn (Kursus $k) => [
        'judul' => $k->judul,
        'harga_promo' => $k->harga * 0.8,
    ])
    ->values(); // mereset indeks array seperti array_values setelah array_filter!
```

### D. Mengintip SQL Asli (`toSql` dan Query Log)
```php
// 1. Melihat template SQL tanpa menjalankannya
$sql = Kursus::where('aktif', true)->where('harga', '>', 100000)->toSql();
// Output: select * from "kursus" where "aktif" = ? and "harga" > ?

// 2. Melihat query yang benar-benar dieksekusi beserta binding & waktu (ms)
DB::enableQueryLog();
Kursus::where('aktif', true)->get();
dd(DB::getQueryLog());
```

---

## 5. Studi Kasus Utama: Sistem Pemesanan Kursus

**Situasi:** Kamu membuat backend **Sistem Pemesanan Kursus Online**. Setiap peserta bisa melihat daftar kursus aktif, mencari kursus berdasarkan kata kunci (`ILIKE` di PostgreSQL), melihat detail kursus (`findOrFail`), dan memesan kursus (dengan `updateOrCreate` agar peserta tidak terdaftar ganda di kursus yang sama).

### Langkah 1: Migration & Model `Kursus` dan `Pemesanan`
Migration `create_kursus_table`:
```php
Schema::create('kursus', function (Blueprint $table) {
    $table->id();
    $table->string('kode', 20)->unique();
    $table->string('judul');
    $table->integer('harga');
    $table->boolean('aktif')->default(true);
    $table->timestamps();
});
```
Migration `create_pemesanan_table`:
```php
Schema::create('pemesanan', function (Blueprint $table) {
    $table->id();
    $table->foreignId('kursus_id')->constrained('kursus')->cascadeOnDelete();
    $table->string('nama_peserta');
    $table->string('email_peserta');
    $table->integer('total_bayar');
    $table->timestamps();
});
```
Model `app/Models/Kursus.php` & `app/Models/Pemesanan.php`:
```php
// app/Models/Kursus.php
class Kursus extends Model
{
    protected $table = 'kursus';
    protected $fillable = ['kode', 'judul', 'harga', 'aktif'];

    protected function casts(): array
    {
        return ['harga' => 'integer', 'aktif' => 'boolean'];
    }
}

// app/Models/Pemesanan.php
class Pemesanan extends Model
{
    protected $table = 'pemesanan';
    protected $fillable = ['kursus_id', 'nama_peserta', 'email_peserta', 'total_bayar'];
}
```

### Langkah 2: Controller `app/Http/Controllers/KursusController.php`
```php
<?php

namespace App\Http\Controllers;

use App\Models\Kursus;
use App\Models\Pemesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KursusController extends Controller
{
    public function index(Request $request): View
    {
        $cari = $request->query('cari');

        $daftarKursus = Kursus::where('aktif', true)
            ->when($cari, fn ($q) => $q->where('judul', 'ILIKE', "%{$cari}%"))
            ->orderBy('harga', 'asc')
            ->get();

        $totalNilai = $daftarKursus->sum('harga');

        return view('kursus.index', compact('daftarKursus', 'totalNilai', 'cari'));
    }

    public function show(string $id): View
    {
        $kursus = Kursus::findOrFail($id);

        return view('kursus.show', compact('kursus'));
    }

    public function pesan(Request $request, string $id): RedirectResponse
    {
        $kursus = Kursus::findOrFail($id);

        Pemesanan::updateOrCreate(
            [
                'kursus_id' => $kursus->id,
                'email_peserta' => $request->input('email_peserta'),
            ],
            [
                'nama_peserta' => $request->input('nama_peserta'),
                'total_bayar' => $kursus->harga,
            ]
        );

        return redirect()
            ->route('kursus.show', $kursus->id)
            ->with('sukses', 'Pemesanan kursus berhasil dicatat!');
    }
}
```

### Tebak Dulu!
1. Pada method `index()`, apa fungsi `->when($cari, ...)`? Apa yang terjadi jika URL diakses tanpa `?cari=...`?
2. Jika ada orang membuka `/kursus/9999` yang ID-nya tidak ada di PostgreSQL, apa yang terjadi pada `Kursus::findOrFail($id)`?

**Jawaban:**
1. `->when($cari, ...)` hanya menambahkan kondisi `WHERE judul ILIKE ...` jika `$cari` tidak kosong. Jika diakses tanpa `?cari`, semua kursus aktif ditampilkan.
2. Laravel otomatis menghentikan eksekusi dan mengembalikan halaman **404 Not Found** tanpa kita perlu menulis `if (!$kursus) abort(404);`.

---

## 6. Cek di Browser / Terminal / Database

Uji query di `php artisan tinker`:
```php
App\Models\Kursus::create(['kode' => 'PHP86', 'judul' => 'PHP 8.6 Modern', 'harga' => 150000]);
App\Models\Kursus::create(['kode' => 'PG19', 'judul' => 'PostgreSQL 19', 'harga' => 200000]);

// Cek SQL yang dihasilkan untuk PostgreSQL:
App\Models\Kursus::where('judul', 'ILIKE', '%php%')->toSql();

// Cek hasil query:
App\Models\Kursus::where('aktif', true)->pluck('judul', 'kode');
```
Periksa juga di `psql` (`SELECT * FROM kursus;`) bahwa `created_at` dan `updated_at` terisi otomatis oleh Eloquent.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa memanggil `->get()` atau `->first()` di akhir Query Builder
* **Gejala:** Saat di-`foreach` di Blade, tidak ada data yang tampil atau muncul error saat mengakses properti kolom.
* **Penyebab:** `Kursus::where('aktif', true)` baru mengembalikan objek `Builder` (rencana query), bukan datanya!
* **Versi Benar:** Selalu akhiri dengan `->get()`, `->first()`, `->paginate()`, atau `->count()`.

### Kesalahan 2: Mengira `LIKE` di PostgreSQL bersifat case-insensitive
* **Gejala:** Mencari `"laravel"` tidak menemukan `"Laravel 13"`.
* **Penyebab:** Berbeda dengan MySQL, `LIKE` di PostgreSQL bersifat *case-sensitive*.
* **Versi Benar:** Gunakan `ILIKE` di PostgreSQL: `->where('judul', 'ILIKE', "%{$cari}%")`.

### Kesalahan 3: Menggunakan `find()` tanpa mengecek `null`
* **Gejala:** Error `Attempt to read property "judul" on null` saat ID tidak ditemukan.
* **Penyebab:** `Kursus::find(999)` mengembalikan `null` jika baris tidak ada.
* **Versi Benar:** Gunakan `Kursus::findOrFail($id)` untuk rute detail/edit/hapus agar otomatis menjadi 404.

---

## 8. Keamanan dan Keterkaitan

* **SQL Injection:** Sama seperti prepared statement PDO di Fase 4, Eloquent selalu mengirim nilai filter (`where('judul', 'ILIKE', $input)`) sebagai parameter terikat (`?`), sehingga aman dari SQL injection. Namun **hati-hati** jika kamu memakai `DB::raw()` atau `whereRaw("judul = '$input'")` dengan penggabungan string—jangan pernah menyisipkan input pengguna langsung ke dalam `*Raw()` tanpa binding!
* **Keterkaitan:** Di Materi 69 kita akan mengisi ratusan baris data uji ke tabel menggunakan **Seeder dan Factory**, dan di Fase 8 nanti kita akan mendalami relasi Eloquent (`hasMany`, `belongsTo`) serta masalah performa **N+1 Query**.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Perpustakaan Kampus** (Model `Buku`: `isbn`, `judul`, `penulis`, `tahun_terbit`, `stok`).

1. **Level 1 (Mudah):** Di `php artisan tinker` atau Controller, buat 3 data `Buku` dengan `Buku::create(...)`, lalu ambil semua buku yang `stok > 0` dan urutkan dari `tahun_terbit` terbaru (`orderBy('tahun_terbit', 'desc')`).
2. **Level 2 (Sedang):** Gunakan `Buku::updateOrCreate(...)` untuk memperbarui stok buku berdasarkan `isbn` (jika `isbn` belum ada, buat baru). Lalu hitung rata-rata stok buku menggunakan agregat Eloquent.
3. **Level 3 (Menantang):** Tanpa melihat catatan di atas, ambil semua buku dengan `->get()`, lalu gunakan Collection (`filter`, `map`, `sortByDesc`, `values`) untuk menghasilkan daftar buku terbitan setelah tahun 2020 yang hanya berisi `['judul' => ..., 'status_stok' => 'Tersedia' / 'Habis']`, serta tampilkan SQL mentah dari query `where('judul', 'ILIKE', '%algoritma%')` dengan `toSql()`.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: `Buku::where('stok', '>', 0)->orderBy('tahun_terbit', 'desc')->get();`
* Level 2: Parameter pertama `updateOrCreate` adalah `['isbn' => '...']`. Agregat rata-rata: `Buku::avg('stok')`.
* Level 3: `$buku->filter(fn ($b) => $b->tahun_terbit > 2020)->map(...)`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `Kursus::find($id)` dan `Kursus::findOrFail($id)`?
2. Kapan kita memakai `firstOrCreate()` dan kapan memakai `updateOrCreate()`?
3. Mengapa `Kursus::where('aktif', true)` saja belum mengeksekusi query ke PostgreSQL?
4. Mengapa di PostgreSQL kita disarankan memakai `ILIKE` daripada `LIKE` untuk fitur pencarian teks?
5. **Jelaskan dengan kata-katamu sendiri:** Apa hubungan antara `Collection` di Laravel dengan `array_map`/`array_filter` di PHP Fase 2 dan `.map()`/`.filter()` di JavaScript?

---

## 11. Ringkasan Cepat

1. Eloquent ORM membungkus PDO prepared statement menjadi sintaks OOP yang aman dan ringkas.
2. CRUD dasar: `create()`, `find()` / `findOrFail()`, `update()`, `delete()`, `firstOrCreate()`, `updateOrCreate()`.
3. Akhiri Query Builder dengan `get()`, `first()`, `pluck()`, atau agregat (`count()`, `sum()`, `avg()`).
4. Gunakan `ILIKE` untuk pencarian *case-insensitive* di PostgreSQL.
5. Gunakan Collection (`filter`, `map`, `sum`) untuk mengolah data hasil query di memori PHP.
6. Intip SQL asli dengan `->toSql()` atau `DB::enableQueryLog()`.

---

**Materi Berikutnya:** [69. Seeder dan Factory](./69-seeder-dan-factory.md) — Menguji halaman daftar kursus atau pencarian terasa hampa kalau tabel hanya berisi 2 baris data ketikan manual. Di Materi 69 kita akan belajar mengisi ratusan data dummy realistis secara otomatis dengan **Seeder dan Factory**.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   Buku::where('stok', '>', 0)->orderBy('tahun_terbit', 'desc')->get();
   ```
2. **Level 2:**
   ```php
   Buku::updateOrCreate(
       ['isbn' => '978-602-001'],
       ['judul' => 'Algoritma Lanjut', 'penulis' => 'Andi', 'tahun_terbit' => 2024, 'stok' => 10]
   );
   $rataStok = Buku::avg('stok');
   ```
3. **Level 3:**
   ```php
   $hasil = Buku::all()
       ->filter(fn ($b) => $b->tahun_terbit > 2020)
       ->sortByDesc('tahun_terbit')
       ->map(fn ($b) => [
           'judul' => $b->judul,
           'status_stok' => $b->stok > 0 ? 'Tersedia' : 'Habis',
       ])
       ->values();

   $sql = Buku::where('judul', 'ILIKE', '%algoritma%')->toSql();
   ```
