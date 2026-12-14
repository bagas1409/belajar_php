# 72. PRAKTIK: Sistem Manajemen Data dengan Laravel

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Proyek

Di proyek praktik akhir Fase 6 ini, kamu akan membangun **Sistem Manajemen Inventaris Barang Lab (SimLab)** menggunakan Laravel 13 dan PostgreSQL 19. Aplikasi ini menggabungkan **seluruh** konsep Fase 6 secara utuh:

### Daftar Fitur Wajib
1. **Autentikasi Manual Blade:** Register, Login (dengan `session()->regenerate()` + `RateLimiter`), dan Logout (`POST` + `@csrf`).
2. **Proteksi Middleware:** Seluruh halaman manajemen data hanya bisa diakses user yang sudah login (`auth`), dan halaman login/register hanya untuk `guest`.
3. **CRUD Dua Entitas Berelasi:**
   * **Kategori (`kategori`):** Daftar, Tambah, Ubah, Hapus.
   * **Barang (`barang`):** Daftar, Tambah, Detail, Ubah, Hapus (setiap barang milik satu `kategori_id`).
4. **Pencarian & Filter:** Mencari barang berdasarkan nama/kode menggunakan `ILIKE` PostgreSQL dan menyaring berdasarkan kategori.
5. **Validasi Form Request:** Memisahkan aturan validasi ke `StoreBarangRequest` dan `UpdateBarangRequest` (termasuk `Rule::unique(...)->ignore(...)`).
6. **Migration, Factory, & Seeder:** Mengisi data awal kategori dan puluhan data barang dummy dengan Faker `id_ID` (dilindungi agar hanya jalan di lingkungan `local`).
7. **Flash Message & Old Input:** Pesan sukses/error yang jelas dan form yang tidak kehilangan isian saat validasi gagal.

---

## 2. Rancangan Database (ERD Teks)

```text
+--------------------+          +-----------------------------------+
|      kategori      |          |              barang               |
+--------------------+          +-----------------------------------+
| PK id (bigint)     | 1      N | PK id (bigint)                    |
|    nama (string)   |<---------| FK kategori_id (bigint, restrict) |
|    slug (string,U) |          |    kode_barang (string, unique)   |
|    created_at      |          |    nama_barang (string)           |
|    updated_at      |          |    stok (integer, default 0)      |
+--------------------+          |    kondisi (string: baik/rusak)   |
                                |    created_at                     |
+--------------------+          |    updated_at                     |
|       users        |          |    deleted_at (softDeletes)       |
+--------------------+          +-----------------------------------+
| PK id (bigint)     |
|    name            |
|    email (unique)  |
|    password (hash) |
+--------------------+
```

---

## 3. Rancangan Struktur Folder

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── KategoriController.php
│   │   └── BarangController.php
│   └── Requests/
│       ├── StoreBarangRequest.php
│       └── UpdateBarangRequest.php
└── Models/
    ├── User.php
    ├── Kategori.php
    └── Barang.php
database/
├── factories/
│   └── BarangFactory.php
├── migrations/
│   ├── ..._create_kategori_table.php
│   └── ..._create_barang_table.php
└── seeders/
    └── DatabaseSeeder.php
resources/views/
├── auth/
│   ├── login.blade.php
│   └── register.blade.php
├── kategori/
│   └── index.blade.php (atau create/edit)
└── barang/
    ├── index.blade.php
    ├── create.blade.php
    ├── edit.blade.php
    └── show.blade.php
routes/web.php
```

---

## 4. Pembagian Milestone

Kerjakan bertahap dari Milestone 1 hingga Milestone 5:

* **Milestone 1 — Setup & Migration:** Buat proyek Laravel 13, sambungkan ke PostgreSQL 19 di `.env`, buat migration `kategori` dan `barang` (beserta `foreignId` + `softDeletes`), lalu `php artisan migrate`.
* **Milestone 2 — Model, Factory, & Seeder:** Buat Model `Kategori` dan `Barang` dengan `$fillable`, `casts()`, dan `SoftDeletes`. Buat `BarangFactory` + `DatabaseSeeder`, lalu uji `php artisan migrate:fresh --seed`.
* **Milestone 3 — Autentikasi & Middleware:** Pasang `AuthController` dan rute `guest` / `auth` di `routes/web.php`. Pastikan halaman `/barang` tidak bisa dibuka sebelum login.
* **Milestone 4 — CRUD Kategori & Barang + Form Request:** Buat `KategoriController`, `BarangController` (`--resource`), `StoreBarangRequest`, dan `UpdateBarangRequest`.
* **Milestone 5 — Pencarian & Uji Coba Menyeluruh:** Tambahkan pencarian `ILIKE` + filter kategori di `BarangController::index`, lalu uji semua alur di browser & PostgreSQL.

---

## 5. Kerangka Kode (Lengkapi Bagian `TODO`)

> **Aturan:** Cobalah lengkapi setiap bagian `TODO` di bawah ini terlebih dahulu sebelum mengintip Kunci Jawaban di bagian paling bawah!

### A. Kerangka Migration (`create_barang_table.php`)
```php
public function up(): void
{
    Schema::create('barang', function (Blueprint $table) {
        $table->id();
        // TODO 1: Tambahkan foreignId 'kategori_id' yang terhubung ke tabel 'kategori' dengan restrictOnDelete()
        // TODO 2: Tambahkan kolom 'kode_barang' (string 30, unique), 'nama_barang' (string 150), 'stok' (integer default 0), 'kondisi' (string 20 default 'baik')
        $table->timestamps();
        // TODO 3: Aktifkan softDeletes()
    });
}
```

### B. Kerangka Model (`app/Models/Barang.php`)
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'barang';

    // TODO 4: Definisikan $fillable untuk: kategori_id, kode_barang, nama_barang, stok, kondisi

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }
}
```

### C. Kerangka Form Request (`app/Http/Requests/UpdateBarangRequest.php`)
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        // TODO 5: Ubah agar mengizinkan request
    }

    public function rules(): array
    {
        return [
            'kategori_id' => ['required', 'exists:kategori,id'],
            // TODO 6: Buat aturan 'kode_barang' wajib, string, maks 30, dan unique di tabel 'barang' dengan mengabaikan ID barang saat ini ($this->route('barang'))
            'nama_barang' => ['required', 'string', 'max:150'],
            'stok' => ['required', 'integer', 'min:0'],
            'kondisi' => ['required', Rule::in(['baik', 'rusak'])],
        ];
    }
}
```

### D. Kerangka Controller (`app/Http/Controllers/BarangController.php`)
```php
public function index(Request $request): View
{
    $cari = $request->query('cari');
    $kategoriId = $request->query('kategori_id');

    $daftarBarang = Barang::with('kategori')
        // TODO 7: Tambahkan ->when($cari, ...) untuk mencari nama_barang atau kode_barang dengan ILIKE di PostgreSQL
        // TODO 8: Tambahkan ->when($kategoriId, ...) untuk memfilter berdasarkan kategori_id
        ->latest()
        ->get();

    $daftarKategori = Kategori::orderBy('nama')->get();

    return view('barang.index', compact('daftarBarang', 'daftarKategori', 'cari', 'kategoriId'));
}

public function store(StoreBarangRequest $request): RedirectResponse
{
    // TODO 9: Simpan data menggunakan Barang::create($request->validated())
    // TODO 10: Redirect ke route('barang.index') dengan flash message 'sukses'
}
```

### E. Kerangka `routes/web.php`
```php
// TODO 11: Kelompokkan rute login & register di dalam middleware 'guest'
// TODO 12: Kelompokkan Route::resource('kategori', ...) dan Route::resource('barang', ...) serta POST /logout di dalam middleware 'auth'
```

---

## 6. Daftar Periksa Pengujian Sebelum Selesai

- [ ] `php artisan migrate:fresh --seed` berjalan tanpa error di PostgreSQL 19.
- [ ] Membuka `/barang` tanpa login otomatis diarahkan ke `/login`.
- [ ] Salah login 5 kali berturut-turut memicu pesan throttle.
- [ ] Menambah barang dengan `kode_barang` kembar ditolak oleh validasi `StoreBarangRequest`.
- [ ] Mengedit barang tanpa mengubah `kode_barang` berhasil disimpan (`Rule::unique()->ignore()`).
- [ ] Pencarian kata kunci huruf kecil menemukan data huruf kapital (`ILIKE`).
- [ ] Menghapus barang mengisi kolom `deleted_at` di PostgreSQL (*Soft Delete*).

---

## 7. Kunci Jawaban Lengkap (Terpisah)

<details>
<summary>Buka Kunci Jawaban Lengkap Setelah Mencoba Sendiri</summary>

### 1. Migration `create_barang_table.php`
```php
public function up(): void
{
    Schema::create('barang', function (Blueprint $table) {
        $table->id();
        $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
        $table->string('kode_barang', 30)->unique();
        $table->string('nama_barang', 150);
        $table->integer('stok')->default(0);
        $table->string('kondisi', 20)->default('baik');
        $table->timestamps();
        $table->softDeletes();
    });
}
```

### 2. Model `app/Models/Barang.php`
```php
protected $fillable = [
    'kategori_id',
    'kode_barang',
    'nama_barang',
    'stok',
    'kondisi',
];
```

### 3. `app/Http/Requests/UpdateBarangRequest.php`
```php
public function authorize(): bool
{
    return true;
}

public function rules(): array
{
    return [
        'kategori_id' => ['required', 'exists:kategori,id'],
        'kode_barang' => [
            'required',
            'string',
            'max:30',
            Rule::unique('barang', 'kode_barang')->ignore($this->route('barang')),
        ],
        'nama_barang' => ['required', 'string', 'max:150'],
        'stok' => ['required', 'integer', 'min:0'],
        'kondisi' => ['required', Rule::in(['baik', 'rusak'])],
    ];
}
```

### 4. `app/Http/Controllers/BarangController.php` (`index` & `store`)
```php
public function index(Request $request): View
{
    $cari = $request->query('cari');
    $kategoriId = $request->query('kategori_id');

    $daftarBarang = Barang::with('kategori')
        ->when($cari, function ($query) use ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama_barang', 'ILIKE', "%{$cari}%")
                  ->orWhere('kode_barang', 'ILIKE', "%{$cari}%");
            });
        })
        ->when($kategoriId, fn ($q) => $q->where('kategori_id', $kategoriId))
        ->latest()
        ->get();

    $daftarKategori = Kategori::orderBy('nama')->get();

    return view('barang.index', compact('daftarBarang', 'daftarKategori', 'cari', 'kategoriId'));
}

public function store(StoreBarangRequest $request): RedirectResponse
{
    Barang::create($request->validated());

    return redirect()
        ->route('barang.index')
        ->with('sukses', 'Barang baru berhasil ditambahkan.');
}
```

### 5. `routes/web.php`
```php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\KategoriController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('barang.index'));

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::resource('kategori', KategoriController::class)->except(['show']);
    Route::resource('barang', BarangController::class);
});
```

</details>

---

**Materi Berikutnya:** [73. Ujian Fase 6](./73-ujian-fase-6.md) — Setelah menyelesaikan proyek praktik SimLab, uji penguasaan seluruh materi Fase 6 melalui Ujian Fase 6 sebelum melangkah ke Fase 7 (Frontend Laravel).
