# 86. Eloquent Relationships

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13 (dengan Pest sebagai default testing framework modern di samping PHPUnit, serta `php artisan install:api` untuk setup Sanctum & `routes/api.php` di `bootstrap/app.php`).

---

## 1. Gambaran Besar

Di database relasional seperti PostgreSQL, data tidak disimpan dalam satu tabel raksasa, melainkan dipecah ke beberapa tabel yang saling terhubung—misalnya tabel `users`, `courses`, `lessons`, `enrollments`, dan `reviews`. Pada Fase 4 kamu sudah memakai `JOIN` SQL secara manual untuk menggabungkan tabel-tabel itu, yang sering kali terasa panjang dan berulang.

Eloquent Relationships menyelesaikan masalah itu dengan cara memetakan hubungan antar tabel langsung ke dalam method di kelas Model PHP. Kalau kamu tidak paham konsep ini, kamu akan terjebak menulis query `JOIN` mentah ke mana-mana atau lebih parah lagi: terkena masalah performa klasik bernama **N+1 query** yang membuat aplikasi terasa lemot saat data sudah ratusan atau ribuan baris.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **kampus dengan sistem kartu perpustakaan dan kelas**.

Setiap mahasiswa punya satu kartu mahasiswa, bisa mengambil banyak mata kuliah, dan satu mata kuliah bisa diambil banyak mahasiswa. Di kampus, petugas administrasi tidak perlu membongkar seluruh lemari arsip setiap kali ditanya "siapa saja yang ikut kelas ini?". Cukup lihat daftar relasi yang sudah tercatat rapi.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Mahasiswa & Kartu Mahasiswa (1 lawan 1) | `hasOne` / `belongsTo` |
| Dosen & Daftar Mata Kuliah yang Diampu (1 lawan banyak) | `hasMany` / `belongsTo` |
| Mahasiswa & Mata Kuliah (banyak lawan banyak) | `belongsToMany` + tabel pivot |
| Daftar Hadir / Nilai di tengah relasi Mahasiswa–Matkul | Kolom tambahan di tabel pivot (`withPivot`) |
| Petugas yang langsung membawa satu map berisi semua data sekaligus | Eager Loading (`with()`, `load()`) |
| Petugas yang bolak-balik ke gudang arsip untuk tiap mahasiswa satu per satu | Masalah N+1 Query (Lazy Loading di dalam loop) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / SQL Fase 4 | Di PHP / Laravel (Eloquent Relationships) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| SQL: `SELECT * FROM lessons WHERE course_id = ?` | `$course->lessons` | **BERBEDA:** Cukup panggil properti relasi, Eloquent menjalankan query otomatis. |
| SQL: `INNER JOIN` / `LEFT JOIN` manual | `Course::with('lessons')->get()` | **SAMA tujuannya, BERBEDA cara:** `with()` menjalankan 2 query cepat (`IN (...)`), bukan 1 `JOIN` raksasa yang menduplikasi baris induk. |
| JS: `course.lessons` (sudah berbentuk array bersarang dari JSON API) | `$course->lessons` (properti) vs `$course->lessons()` (method) | **MENJEBAK!** Memanggil `$course->lessons` mengembalikan `Collection` data; memanggil `$course->lessons()` mengembalikan Query Builder untuk disambung `->where(...)`. |
| Pivot SQL: `JOIN enrollments ON ...` | `belongsToMany(...)->withPivot('enrolled_at')` | **BERBEDA:** Laravel otomatis mengelola tabel perantara (pivot) dengan `attach()`, `sync()`, `detach()`. |

---

## 4. Konsep Inti, Langkah demi Langkah

### Jenis-Jenis Relasi Utama di Eloquent

#### a. One-to-One (`hasOne` dan `belongsTo`)
Satu `User` punya satu `InstructorProfile`. Model yang menyimpan foreign key (`user_id`) memakai `belongsTo`, sedangkan pemiliknya memakai `hasOne`.

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Model
{
    public function instructorProfile(): HasOne
    {
        return $this->hasOne(InstructorProfile::class);
    }
}
```
Penjelasan baris per baris:
- `declare(strict_types=1);` mengaktifkan pengecekan tipe ketat PHP.
- `public function instructorProfile(): HasOne` mendefinisikan method relasi dengan return type `HasOne`.
- `$this->hasOne(InstructorProfile::class)` memberi tahu Laravel bahwa tabel `instructor_profiles` memiliki kolom `user_id` yang merujuk ke `users.id`.

#### b. One-to-Many (`hasMany` dan `belongsTo`)
Satu `Course` punya banyak `Lesson`. Sebaliknya, satu `Lesson` dimiliki oleh satu `Course`.

```php
// Di app/Models/Course.php
public function lessons(): HasMany
{
    return $this->hasMany(Lesson::class);
}

// Di app/Models/Lesson.php
public function course(): BelongsTo
{
    return $this->belongsTo(Course::class);
}
```
Penjelasan:
- `hasMany(Lesson::class)` berarti satu kursus bisa memiliki banyak baris di tabel `lessons`.
- `belongsTo(Course::class)` berarti tabel `lessons` menyimpan kolom `course_id`.

#### c. Many-to-Many (`belongsToMany`) dan Tabel Pivot
Satu `User` (siswa) bisa mendaftar ke banyak `Course`, dan satu `Course` bisa diikuti banyak `User`. Hubungan ini membutuhkan **tabel pivot** (misalnya `course_user` atau `enrollments`) yang menyimpan `user_id` dan `course_id`, ditambah kolom ekstra seperti `enrolled_at` atau `progress`.

```php
// Di app/Models/User.php
public function enrolledCourses(): BelongsToMany
{
    return $this->belongsToMany(Course::class, 'enrollments')
        ->withPivot(['status', 'enrolled_at'])
        ->withTimestamps();
}
```
Penjelasan:
- Parameter kedua `'enrollments'` menentukan nama tabel pivot (jika tidak diisi, Laravel menebak `course_user` sesuai urutan abjad).
- `withPivot(['status', 'enrolled_at'])` wajib ditambahkan agar kolom ekstra pada tabel pivot bisa dibaca lewat `$course->pivot->status`.
- `withTimestamps()` otomatis mengisi `created_at` dan `updated_at` di tabel pivot.

Cara memanipulasi data pivot:
```php
// Menambahkan relasi tanpa menghapus yang sudah ada
$user->enrolledCourses()->attach($courseId, [
    'status' => 'active',
    'enrolled_at' => now(),
]);

// Menghapus relasi tertentu
$user->enrolledCourses()->detach($courseId);

// Menyelaraskan relasi (yang tidak ada di array akan dihapus, yang baru ditambahkan)
$user->enrolledCourses()->sync([1, 3, 5]);
```

#### d. `hasManyThrough` (Relasi Melewati Perantara)
Misalnya satu `Category` punya banyak `Course`, dan tiap `Course` punya banyak `Lesson`. Kalau ingin langsung mengambil semua `Lesson` dalam satu `Category`:

```php
// Di app/Models/Category.php
public function lessons(): HasManyThrough
{
    return $this->hasManyThrough(Lesson::class, Course::class);
}
```

#### e. Pengantar Polymorphic Relationship (`morphMany` / `morphTo`)
Kadang satu model bisa dimiliki oleh lebih dari satu model lain. Contoh: `Review` bisa diberikan untuk `Course` atau untuk `InstructorProfile` (atau `Video` dan `Article`). Di tabel `reviews`, kita cukup memakai sepasang kolom `reviewable_id` dan `reviewable_type` menggunakan `$table->morphs('reviewable')` di migration.

```php
// Di app/Models/Review.php
public function reviewable(): MorphTo
{
    return $this->morphTo();
}

// Di app/Models/Course.php
public function reviews(): MorphMany
{
    return $this->morphMany(Review::class, 'reviewable');
}
```

#### f. Properti vs Method, `withCount`, dan `whereHas`
- **Properti** (`$course->lessons`): menjalankan query (jika belum di-load) dan mengembalikan `Collection`.
- **Method** (`$course->lessons()`): mengembalikan objek `HasMany` (Query Builder), sehingga bisa disaring dulu:
  ```php
  $publishedLessons = $course->lessons()->where('is_published', true)->get();
  ```
- **`withCount('lessons')`**: menghitung jumlah relasi tanpa mengambil seluruh baris datanya. Menghasilkan atribut `$course->lessons_count`.
- **`whereHas('lessons', fn ($q) => ...)`**: menyaring `Course` berdasarkan kondisi pada relasinya (misalnya hanya ambil kursus yang punya minimal satu materi berstatus published).

---

### Masalah N+1 Query dan Cara Memperbaikinya

Ini adalah jebakan performa paling sering di Eloquent.

**Perjalanan sebuah request (Kasus N+1 vs Eager Loading):**
1. Browser mengirim `GET /courses`.
2. Route mengarah ke `CourseController@index`.
3. **Jika kena N+1 (buruk):**
   - Laravel menjalankan **1 query**: `SELECT * FROM courses;` (misal ada 50 kursus).
   - Di Blade `@foreach ($courses as $course)`, kita memanggil `$course->instructor->name`.
   - Untuk tiap kursus, Laravel menjalankan **1 query tambahan**: `SELECT * FROM users WHERE id = ?;` sebanyak 50 kali! Total = **51 query**!
4. **Jika memakai Eager Loading (`with`):**
   - Laravel menjalankan **1 query**: `SELECT * FROM courses;`.
   - Lalu langsung **1 query lagi**: `SELECT * FROM users WHERE id IN (1, 2, 3, ...);`.
   - Total hanya **2 query**, mau kursusnya 50 atau 5.000!
5. **Kasus gagal:** Jika relasi tidak ada (misal `course` punya `instructor_id` yang null), memanggil `$course->instructor->name` langsung akan memicu error PHP `Attempt to read property "name" on null`. Gunakan null-safe operator `$course->instructor?->name ?? 'Tanpa Instruktur'`.

**Cara mendeteksi N+1 secara otomatis di mode lokal:**
Di `app/Providers/AppServiceProvider.php` dalam method `boot()`:
```php
use Illuminate\Database\Eloquent\Model;

public function boot(): void
{
    Model::preventLazyLoading(! app()->isProduction());
}
```
Dengan baris ini, setiap kali kamu tidak sengaja memicu lazy loading (N+1) di lokal, Laravel langsung melempar `LazyLoadingViolationException` sehingga ketahuan seketika!

---

## 5. Studi Kasus Utama: Platform Kursus Online

**Situasi:**
Kita sedang membangun halaman katalog dan detail kursus untuk **platform kursus online**. Di dalamnya ada `User` (bisa jadi instruktur atau siswa), `Course`, `Lesson`, `Enrollment` (pivot), dan `Review` (polymorphic). Halaman daftar kursus sempat lambat karena menampilkan nama instruktur, jumlah materi, dan rata-rata rating tiap kursus.

### Tebak dulu
1. Jika ada 20 kursus dan di controller kita menulis `$courses = Course::all();`, lalu di Blade kita mengakses `$course->instructor->name` dan `$course->lessons->count()`, kira-kira berapa total query SQL yang dikirim ke PostgreSQL?
2. Bagaimana cara mendapatkan jumlah `lessons` tanpa harus mengunduh seluruh isi kolom tabel `lessons` ke memori PHP?

> **Jawaban Tebak Dulu:**
> 1. Totalnya adalah **1 + 20 + 20 = 41 query!** (1 query ambil 20 kursus, 20 query ambil instruktur satu per satu, 20 query ambil seluruh lesson satu per satu).
> 2. Gunakan `Course::withCount('lessons')`, maka PostgreSQL hanya menghitung di level database (`COUNT(*)`) dan mengembalikan angka di `$course->lessons_count`.

### Implementasi Bertahap

**Langkah 1: Migration utama (`database/migrations/2026_01_10_000001_create_course_platform_tables.php`)**
```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('duration_minutes')->default(10);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('active');
            $table->timestamp('enrolled_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'course_id']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reviewable');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('courses');
    }
};
```

**Langkah 2: Model dengan relasi lengkap (`app/Models/Course.php`)**
```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Course extends Model
{
    protected $fillable = ['instructor_id', 'title', 'slug', 'is_published'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('sort_order');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments')
            ->withPivot(['status', 'enrolled_at'])
            ->withTimestamps();
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }
}
```

**Langkah 3: Controller — Versi Awal (Bermasalah N+1) vs Versi Rapi (`app/Http/Controllers/CourseController.php`)**

Versi dasar (JANGAN dipakai di produksi, hanya untuk peragaan):
```php
// BURUK: memicu N+1 query saat view mengakses $course->instructor dan $course->lessons
public function index()
{
    $courses = Course::where('is_published', true)->get();
    return view('courses.index', compact('courses'));
}
```

Versi rapi (Eager Loading + `withCount` + `withAvg` + `whereHas`):
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $courses = Course::query()
            ->with(['instructor:id,name'])
            ->withCount(['lessons', 'students'])
            ->withAvg('reviews', 'rating')
            ->where('is_published', true)
            ->whereHas('lessons')
            ->latest()
            ->paginate(12);

        return view('courses.index', compact('courses'));
    }

    public function show(Course $course): View
    {
        // Route Model Binding sudah mengambil $course, gunakan load() untuk eager loading susulan
        $course->load([
            'instructor:id,name',
            'lessons',
            'reviews.user:id,name',
        ]);

        return view('courses.show', compact('course'));
    }
}
```
Penjelasan:
- `with(['instructor:id,name'])` hanya memilih kolom `id` dan `name` agar hemat memori (kolom `id` wajib ikut saat memilih kolom spesifik pada relasi!).
- `load([...])` dipakai di `show()` karena objek `$course` sudah terlanjur diambil oleh Route Model Binding sebelum masuk ke method controller.

**Cara menjalankan:**
```bash
php artisan migrate
php artisan serve
```
Buka `http://127.0.0.1:8000/courses`.

---

## 6. Cek di Browser / Terminal / Database

1. **Uji lewat `php artisan tinker` dan Query Log:**
   ```php
   DB::enableQueryLog();
   $courses = \App\Models\Course::with('instructor')->get();
   foreach ($courses as $c) { echo $c->instructor->name; }
   dd(DB::getQueryLog());
   ```
   Output terminal akan menampilkan tepat 2 query:
   ```text
   array:2 [
     0 => array:3 [
       "query" => "select * from "courses""
       ...
     ]
     1 => array:3 [
       "query" => 'select * from "users" where "users"."id" in (1, 2)'
       ...
     ]
   ]
   ```
2. **Cek struktur tabel di PostgreSQL (`psql`):**
   ```sql
   \d enrollments
   ```
   Pastikan `UNIQUE ("user_id", "course_id")` dan foreign key sudah terbentuk.

---

## 7. Kesalahan Umum

1. **Melupakan `id` / foreign key saat membatasi kolom di `with()`**
   - **Salah:** `Course::with('instructor:name')->get();`
   - **Gejala:** `$course->instructor` selalu bernilai `null` padahal datanya ada di database.
   - **Penyebab:** Eloquent mencocokkan relasi menggunakan kunci `id`. Tanpa `id` di daftar select, Eloquent tidak bisa memasangkan hasilnya.
   - **Benar:** `Course::with('instructor:id,name')->get();`

2. **Menganggap `$course->lessons()` sama dengan `$course->lessons`**
   - **Salah:** `@foreach ($course->lessons() as $lesson)`
   - **Gejala:** Error atau tidak ada data yang tampil di loop.
   - **Penyebab:** `lessons()` mengembalikan objek Query Builder (`HasMany`), bukan `Collection` data.
   - **Benar:** `@foreach ($course->lessons as $lesson)` (atau `$course->lessons()->get()`).

3. **Menggunakan `attach()` berulang kali tanpa cek duplikat di pivot**
   - **Salah:** Memanggil `$user->enrolledCourses()->attach($courseId)` saat user klik tombol daftar dua kali.
   - **Gejala:** Error PostgreSQL `SQLSTATE[23505]: Unique violation` jika ada unique constraint, atau data ganda di tabel pivot.
   - **Benar:** Gunakan `syncWithoutDetaching([$courseId => ['status' => 'active']])` agar aman jika dipanggil lebih dari sekali.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Saat mengizinkan user melihat atau mengubah relasi (misal `$user->enrolledCourses`), jangan pernah menerima `user_id` langsung dari request form/JSON tanpa verifikasi. Selalu ambil dari `auth()->id()` agar tidak terjadi celah IDOR.
- **Keterkaitan:** Di materi berikutnya (**87. Service Layer**), logika pendaftaran kursus atau checkout yang melibatkan banyak relasi sekaligus akan kita pindahkan dari controller ke kelas Service agar controller tetap ramping dan mudah diuji.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Perpustakaan Kampus** (`Author`, `Book`, `Member`, tabel pivot `loans` dengan kolom `borrowed_at` dan `returned_at`).

- **Level 1 (Mudah):** Buat method relasi `books()` di model `Author` (`hasMany`) dan `author()` di model `Book` (`belongsTo`).
- **Level 2 (Sedang):** Buat relasi many-to-many antara `Member` dan `Book` melalui tabel `loans` yang menyertakan kolom pivot `borrowed_at` dan `returned_at`. Tampilkan daftar buku yang sedang dipinjam (`returned_at` masih `null`).
- **Level 3 (Menantang):** Tanpa kerangka kode, buat query di controller untuk menampilkan semua `Author` beserta jumlah buku mereka (`withCount`), hanya untuk penulis yang memiliki minimal 1 buku yang sedang dipinjam oleh anggota, tanpa terkena N+1 query.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Pastikan nama foreign key standar `author_id` ada di tabel `books`.
- Level 2: Gunakan `->withPivot(['borrowed_at', 'returned_at'])` dan `->wherePivotNull('returned_at')`.
- Level 3: Gabungkan `withCount('books')` dan `whereHas('books.loans', ...)`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan hasil yang dikembalikan `$user->courses` dan `$user->courses()`?
2. Mengapa `Model::preventLazyLoading()` sangat disarankan diaktifkan pada environment lokal?
3. Jelaskan dengan kata-katamu sendiri: apa itu masalah N+1 query dan bagaimana cara Eager Loading menyelesaikannya di balik layar?
4. Kapan kamu harus menggunakan `load()` alih-alih `with()`?
5. Jika tabel `enrollments` punya kolom tambahan `grade`, apa yang terjadi jika kamu lupa menambahkan `->withPivot('grade')` di definisi relasi?

---

## 11. Ringkasan Cepat

- `hasOne` / `hasMany` dipasang di model induk; `belongsTo` dipasang di model yang menyimpan kolom foreign key.
- `belongsToMany` menghubungkan banyak-ke-banyak via tabel pivot; pakai `withPivot()` untuk membaca kolom ekstra.
- Gunakan `syncWithoutDetaching()` atau `sync()` untuk mencegah duplikasi baris pivot.
- Selalu gunakan **Eager Loading** (`with()` di awal query, `load()` pada model yang sudah ada) untuk membunuh masalah N+1.
- Aktifkan `Model::preventLazyLoading(! app()->isProduction())` agar N+1 langsung ketahuan saat development.
- Gunakan `withCount()` untuk menghitung jumlah relasi di level database tanpa memuat semua model anak.
- **Materi berikutnya:** **87. Service Layer** — karena setelah relasi antar model kompleks terbentuk, controller akan cepat menjadi gemuk jika semua logika bisnis ditulis langsung di sana.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1:**
```php
// Author.php
public function books(): HasMany
{
    return $this->hasMany(Book::class);
}

// Book.php
public function author(): BelongsTo
{
    return $this->belongsTo(Author::class);
}
```

**Level 2:**
```php
// Member.php
public function activeBorrowedBooks(): BelongsToMany
{
    return $this->belongsToMany(Book::class, 'loans')
        ->withPivot(['borrowed_at', 'returned_at'])
        ->wherePivotNull('returned_at');
}
```

**Level 3:**
```php
$authors = Author::query()
    ->withCount('books')
    ->whereHas('books.members', function ($query) {
        $query->whereNull('loans.returned_at');
    })
    ->get();
```
*(Catatan: karena `withCount('books')` menghitung langsung via SQL dan kita tidak meloop relasi lain tanpa `with()`, tidak ada N+1 query yang terjadi.)*

</details>
