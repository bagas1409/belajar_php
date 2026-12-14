# 89. REST API

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13 (`php artisan install:api` untuk Sanctum & `routes/api.php` di `bootstrap/app.php`).

---

## 1. Gambaran Besar

Selama ini kamu membangun halaman web dengan Blade yang merender HTML di server. Namun bagaimana kalau aplikasi kamu juga ingin dipakai oleh frontend **React** yang terpisah, atau aplikasi mobile **React Native / Expo** yang kamu pelajari sebelumnya? Mereka tidak butuh HTML, melainkan data **JSON**.

REST API di Laravel menyelesaikan kebutuhan itu dengan menyediakan endpoint JSON dan sistem autentikasi berbasis **token** (Laravel Sanctum) alih-alih session/cookie. Kalau kamu tidak paham perbedaan cara kerja API dan Web—seperti token vs CSRF, status code HTTP yang tepat, dan aturan CORS—aplikasi React/Expo kamu akan terus gagal terhubung dengan error `401`, `419`, atau diblokir browser.

---

## 2. Analogi Dunia Nyata

Bayangkan **kartu tamu hotel vs gelang tiket festival**.

Saat menginap di hotel (Web Blade), resepsionis mencatat kamu di buku tamu (**Session**) dan memberimu kunci kamar berbentuk cookie yang otomatis terbaca di pintu. Sedangkan di festival musik (REST API), tidak ada buku tamu yang mengingat sesi per browser—kamu cukup menukar tiket di loket (`POST /login`) untuk mendapat **gelang barcode (Bearer Token)**, lalu setiap masuk wahana kamu cukup menunjukkan gelang itu di tanganmu.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Loket penukaran gelang | Endpoint `POST /api/v1/login` (Laravel Sanctum) |
| Gelang barcode di tangan | Header `Authorization: Bearer <token>` |
| Melepas/memotong gelang saat pulang | Endpoint `POST /api/v1/logout` (`currentAccessToken()->delete()`) |
| Daftar tamu yang boleh masuk VIP | `config/cors.php` (`allowed_origins` whitelist) |
| Penjaga gerbang menghitung berapa kali kamu masuk per menit | Rate Limiting (`throttle`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Web Laravel (Blade) / JS | Di REST API Laravel (Sanctum) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| `routes/web.php` + Session + Cookie | `routes/api.php` + Bearer Token (`Sanctum`) | **BERBEDA:** API bersifat *stateless* (tanpa session & tanpa CSRF token untuk token-based auth). |
| Error `419 Page Expired` kalau lupa `@csrf` | Tidak pakai `@csrf`, melainkan header `Authorization: Bearer ...` | **MENJEBAK!** Jangan pernah mengirim token Sanctum lewat URL query (`?token=...`); selalu taruh di header `Authorization`. |
| Mengembalikan `view(...)` atau `redirect(...)` | Mengembalikan `response()->json(...)` + HTTP Status Code | **BERBEDA:** Gunakan status code standar (`200`, `201`, `204`, `401`, `403`, `404`, `422`). |
| React di browser vs Expo di HP | Browser kena **CORS**; Expo/Postman **TIDAK kena CORS** | **MENJEBAK!** Jika endpoint sukses di Postman tapi gagal di React web, 90% penyebabnya konfigurasi CORS! |

---

## 4. Konsep Inti, Langkah demi Langkah

### Mengaktifkan API & Sanctum di Laravel 13
Sejak Laravel 11–13, proyek baru tidak menyertakan `routes/api.php` dan Sanctum secara default agar ringan. Kamu cukup menjalankan satu perintah:

```bash
php artisan install:api
```
Perintah ini otomatis:
1. Menginstal `laravel/sanctum` dan menerbitkan migration `personal_access_tokens`.
2. Membuat file `routes/api.php`.
3. Mendaftarkan `api: __DIR__.'/../routes/api.php'` di dalam `bootstrap/app.php` (yang otomatis memberi prefix URL `/api`).

Jangan lupa jalankan migrasi dan pasang trait `HasApiTokens` di `app/Models/User.php`:
```bash
php artisan migrate
```
```php
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
}
```

### Perbedaan Request Web vs Request API
- **Web (`routes/web.php`):** Memakai `Session` di server dan `Cookie` di browser. Karena browser otomatis mengirim cookie di setiap request, web butuh perlindungan `@csrf` (jika lupa → `419`).
- **API (`routes/api.php`):** Memakai `Authorization: Bearer 1|abcxyz...`. Token dikirim eksplisit oleh kode JavaScript/Expo di header, sehingga tidak rentan CSRF tradisional dan tidak butuh session.
- **Header wajib dari client:** Selalu sertakan `Accept: application/json` agar saat validasi gagal atau error terjadi, Laravel membalas JSON (bukan me-redirect ke halaman HTML `/login`).

### HTTP Status Code yang Tepat
| Kode | Arti | Kapan Dipakai |
| :--- | :--- | :--- |
| `200 OK` | Sukses umum | `GET` daftar/detail, `PUT`/`PATCH` update, `POST /login` |
| `201 Created` | Data baru berhasil dibuat | `POST` membuat task baru atau `POST /register` |
| `204 No Content` | Sukses tanpa isi body | `DELETE` menghapus data atau `POST /logout` |
| `401 Unauthorized` | Belum login / token salah | Token kosong, salah, atau sudah dicabut |
| `403 Forbidden` | Sudah login, tapi tidak berhak | Ditolak oleh Policy (misal edit task milik orang lain) |
| `404 Not Found` | Data tidak ditemukan | ID task tidak ada di database |
| `422 Unprocessable` | Validasi input gagal | Judul kosong, format email salah |

### Versioning (`/api/v1`) dan Rate Limiting
Membungkus route dengan prefix `v1` mencegah aplikasi mobile versi lama rusak saat kita mengubah format API di masa depan:
```php
Route::prefix('v1')->group(function () {
    // Endpoint versi 1
});
```
Untuk membatasi spam (misal maksimal 60 request per menit per user/IP), gunakan middleware `throttle:api` (atau buat aturan khusus di `AppServiceProvider::boot()`):
```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```

### Konfigurasi CORS (Cross-Origin Resource Sharing)
Browser melarang frontend `http://localhost:5173` (React/Vite) membaca API dari `http://127.0.0.1:8000` kecuali server API mengizinkannya. Jalankan `php artisan config:publish cors` jika `config/cors.php` belum ada, lalu atur whitelist origin secara ketat (JANGAN memakai `'*'` di produksi jika memakai credentials):

```php
// config/cors.php
return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    'allowed_origins' => [
        'http://localhost:5173',
        'https://app.domainkamu.com',
    ],
    'allowed_headers' => ['*'],
    'supports_credentials' => false, // true jika pakai SPA cookie auth
];
```
> **Catatan Expo / Mobile:** Aplikasi React Native / Expo berjalan di luar browser, sehingga **tidak terkena aturan CORS**. CORS hanya diberlakukan oleh web browser (Chrome, Firefox, Safari).

### Perjalanan Sebuah Request API (Sukses vs Gagal)
1. Aplikasi React/Expo mengirim `POST /api/v1/tasks` dengan header `Accept: application/json` dan `Authorization: Bearer <token>`.
2. Laravel mengecek middleware `throttle:api` → lanjut ke `auth:sanctum`.
3. **Jika gagal:** Token tidak valid → Laravel langsung balas `401 Unauthorized` dengan JSON `{"message": "Unauthenticated."}`.
4. **Jika sukses:** Token cocok di tabel `personal_access_tokens` → `TaskController@store` memvalidasi input → jika input kosong balas `422`, jika valid simpan ke PostgreSQL → balas `201 Created` beserta data JSON.

---

## 5. Studi Kasus Utama: API Manajemen Tugas untuk React & Expo

**Situasi:**
Kita membangun backend REST API manajemen tugas (`/api/v1`) yang nantinya dikonsumsi oleh aplikasi frontend React (web) dan Expo (mobile). User bisa mendaftar, login untuk mendapat token Sanctum, melihat profil (`/me`), mengelola tugas miliknya (CRUD via `apiResource`), dan logout.

### Tebak dulu
1. Mengapa di `routes/api.php` kita memakai `Route::apiResource('tasks', TaskController::class)` alih-alih `Route::resource(...)`?
2. Jika client lupa mengirim header `Accept: application/json` saat menembak `GET /api/v1/me` tanpa token, apa yang biasanya dilakukan Laravel?

> **Jawaban Tebak Dulu:**
> 1. `apiResource` tidak membuat route `create` dan `edit`, karena dua route itu hanya berguna untuk menampilkan halaman form HTML di Blade—API tidak punya form HTML.
> 2. Tanpa `Accept: application/json`, Laravel mengira request datang dari browser biasa dan mencoba me-redirect ke route bernama `login` (yang sering menyebabkan error `Route [login] not defined` atau membalas HTML!).

### Implementasi Lengkap

**Langkah 1: Controller Auth API (`app/Http/Controllers/Api/V1/AuthController.php`)**
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'], // Otomatis di-hash oleh cast 'hashed' di model User
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:50'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $tokenName = $credentials['device_name'] ?? 'api-token';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }
}
```

**Langkah 2: Controller Task API (`app/Http/Controllers/Api/V1/TaskController.php`)**
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): JsonResponse
    {
        $tasks = $request->user()
            ->tasks()
            ->latest()
            ->paginate(15);

        return response()->json($tasks);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'is_completed' => ['sometimes', 'boolean'],
        ]);

        $task = $request->user()->tasks()->create($validated);

        return response()->json(['data' => $task], 201);
    }

    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return response()->json(['data' => $task]);
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:150'],
            'is_completed' => ['sometimes', 'boolean'],
        ]);

        $task->update($validated);

        return response()->json(['data' => $task]);
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);
        $task->delete();

        return response()->json(null, 204);
    }
}
```

**Langkah 3: Daftarkan Route di `routes/api.php`**
```php
<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\TaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::apiResource('tasks', TaskController::class);
    });
});
```

**Cara menjalankan:**
```bash
php artisan serve
```
Lalu uji di **Postman** atau terminal (`curl`):
```bash
# Login dan ambil token
curl -X POST http://127.0.0.1:8000/api/v1/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"budi@example.com","password":"password123"}'
```

---

## 6. Cek di Browser / Terminal / Database

1. **Cek seluruh endpoint API yang terdaftar:**
   ```bash
   php artisan route:list --path=api
   ```
   Pastikan muncul `api/v1/login`, `api/v1/tasks`, dll., lengkap dengan middleware `auth:sanctum`.
2. **Uji di Postman:**
   - Set tab **Headers**: `Accept: application/json`.
   - Untuk endpoint terproteksi, masuk tab **Authorization** → pilih **Bearer Token** → tempel token dari hasil login.
   - Pastikan saat mengirim data kosong ke `POST /api/v1/tasks`, status yang kembali adalah `422 Unprocessable Content`.
3. **Cek tabel token di PostgreSQL:**
   ```sql
   SELECT id, tokenable_id, name, last_used_at FROM personal_access_tokens;
   ```

---

## 7. Kesalahan Umum

1. **Lupa header `Accept: application/json` di client/Postman**
   - **Salah:** Mengirim `POST /api/v1/tasks` tanpa `Accept: application/json`.
   - **Gejala:** Saat validasi gagal atau belum login, Laravel membalas halaman HTML error atau `Route [login] not defined`.
   - **Penyebab:** Tanpa header tersebut, Laravel menganggap pengirim adalah browser web biasa.
   - **Benar:** Selalu kirim `Accept: application/json` dari Axios/Fetch/Postman.

2. **Memakai `allowed_origins => ['*']` bersamaan dengan `supports_credentials => true`**
   - **Salah:** Mengisi `allowed_origins` dengan wildcard `*` sambil mengaktifkan cookie credentials.
   - **Gejala:** Browser menolak response dengan error CORS di Console (`The value of the 'Access-Control-Allow-Origin' header in the response must not be the wildcard '*'...`).
   - **Penyebab:** Spesifikasi keamanan browser melarang wildcard `*` jika credentials/cookie diizinkan.
   - **Benar:** Tulis daftar origin secara eksplisit (`['http://localhost:5173']`).

3. **Mengirim pesan error login yang berbeda antara email salah dan password salah**
   - **Salah:** Membalas `"Email tidak terdaftar"` vs `"Password salah"`.
   - **Gejala:** Penyerang bisa menebak email mana yang terdaftar di sistem (user enumeration).
   - **Benar:** Selalu gunakan pesan seragam `"Email atau password salah."` dengan status `401`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Pasang rate limiter lebih ketat di endpoint `/login` (misal `throttle:10,1` = maksimal 10 kali per menit) untuk mencegah serangan *brute-force* password. Jangan lupa cabut token saat logout (`currentAccessToken()->delete()`).
- **Keterkaitan:** Di controller API tadi kita masih mengembalikan model `$task` mentah (`response()->json(['data' => $task])`). Di materi berikutnya (**90. API Resources**), kita akan membungkus output JSON agar kolom sensitif tidak bocor dan format error/pagination konsisten untuk React dan Expo.

---

## 9. Latihan Bertingkat

**Kasus Baru:** API **Catatan Keuangan Harian** (`Transaction`: `id`, `user_id`, `type` ['income'|'expense'], `amount`, `note`).

- **Level 1 (Mudah):** Buat route group `/api/v1` di `routes/api.php` dengan `apiResource('transactions', TransactionController::class)` yang dilindungi `auth:sanctum`.
- **Level 2 (Sedang):** Buat endpoint `GET /api/v1/transactions/summary` yang mengembalikan JSON total pemasukan (`total_income`), total pengeluaran (`total_expense`), dan saldo (`balance`) milik user yang sedang login.
- **Level 3 (Menantang):** Tanpa kerangka kode, tambahkan endpoint `POST /api/v1/logout-all` yang menghapus **semua** token Sanctum milik user tersebut (berguna saat HP hilang) dan kembalikan status `204`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Gunakan `Route::prefix('v1')->middleware('auth:sanctum')->group(...)`.
- Level 2: Gunakan `where('type', 'income')->sum('amount')` pada relasi `$request->user()->transactions()`.
- Level 3: Gunakan `$request->user()->tokens()->delete();` (jamak `tokens()`, bukan `currentAccessToken()`).

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan utama cara kerja autentikasi di `routes/web.php` dan `routes/api.php`?
2. Mengapa aplikasi mobile Expo tidak terkena error CORS, sedangkan aplikasi React di browser sering terkena CORS?
3. Jelaskan dengan kata-katamu sendiri: kapan API harus mengembalikan status `401`, `403`, dan `422`?
4. Apa fungsi perintah `php artisan install:api` di Laravel 13?
5. Mengapa kita tetap perlu memanggil `$this->authorize('update', $task)` di `TaskController` API meskipun route sudah dilindungi `auth:sanctum`?

---

## 11. Ringkasan Cepat

- Jalankan `php artisan install:api` di Laravel 13 untuk mengaktifkan `routes/api.php` dan Laravel Sanctum.
- API bersifat *stateless*: pakai header `Authorization: Bearer <token>` dan `Accept: application/json`, bukan session/CSRF.
- Gunakan `apiResource` dan prefix versi (`/api/v1`) agar kontrak API rapi dan aman untuk pembaruan aplikasi mobile.
- Pilih status code tepat: `200` OK, `201` Created, `204` No Content, `401` Unauthenticated, `403` Forbidden, `404` Not Found, `422` Validation Error.
- Atur whitelist origin di `config/cors.php` untuk web React; aplikasi Expo tidak terkena CORS.
- Lindungi endpoint `/login` dengan rate limiting (`throttle:10,1`).
- **Materi berikutnya:** **90. API Resources** — agar respons JSON kita tidak membocorkan kolom database mentah dan seragam saat dikonsumsi axios / TanStack Query.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1 & 3 (`routes/api.php`):**
```php
Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    Route::get('/transactions/summary', [TransactionController::class, 'summary']);
    Route::apiResource('transactions', TransactionController::class);
    Route::post('/logout-all', [AuthController::class, 'logoutAll']);
});
```

**Level 2 (`TransactionController@summary`):**
```php
public function summary(Request $request): JsonResponse
{
    $income = (int) $request->user()->transactions()->where('type', 'income')->sum('amount');
    $expense = (int) $request->user()->transactions()->where('type', 'expense')->sum('amount');

    return response()->json([
        'total_income' => $income,
        'total_expense' => $expense,
        'balance' => $income - $expense,
    ]);
}
```

**Level 3 (`AuthController@logoutAll`):**
```php
public function logoutAll(Request $request): JsonResponse
{
    $request->user()->tokens()->delete();

    return response()->json(null, 204);
}
```

</details>
