# 97. PRAKTIK: Aplikasi Fullstack Siap Deployment

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13 (`php artisan install:api` untuk Sanctum & `routes/api.php`, Pest sebagai testing framework).

---

## 1. Gambaran Proyek: **KampusTix** (Manajemen Event & Tiket Kampus)

Kita akan membangun satu aplikasi **full-stack Laravel + PostgreSQL** yang menyatukan seluruh ilmu dari Fase 1 hingga Fase 8:
1. **Dashboard Admin (Blade + Tailwind CSS + Alpine.js):** Admin mengelola acara (`Event`), memantau kuota tiket, melihat daftar pemesanan, dan mengekspor laporan.
2. **REST API `/api/v1` (Sanctum + API Resources):** Digunakan oleh mahasiswa melalui aplikasi frontend **React** atau aplikasi mobile **Expo** untuk melihat daftar acara, memesan tiket secara aman (*anti-race condition*), dan melihat riwayat tiket miliknya.

---

## 2. Daftar Fitur Lengkap

- **Autentikasi & Otorisasi:**
  - Login/Logout Admin di Web Blade (session + CSRF).
  - Register, Login, `/me`, Logout di REST API (Sanctum Bearer Token).
  - **Policy (`OrderPolicy`, `EventPolicy`)** untuk mencegah celah IDOR.
- **Manajemen Data & Performa:**
  - Relasi Eloquent (`User`, `Event`, `TicketOrder`) + pencegahan N+1 (`with`, `withCount`, `Model::preventLazyLoading`).
  - **Caching** daftar event aktif di beranda/API (`Cache::remember`) + invalidasi otomatis via `EventObserver`.
- **Transaksi & Proses Latar Belakang:**
  - **Service Layer (`TicketBookingService`)** dengan `DB::transaction()` + `lockForUpdate()` agar kuota tiket tidak pernah minus saat dipesan bersamaan.
  - **Event (`TicketBooked`)** & **Queued Listener (`SendETicketEmail`)** untuk mengirim e-ticket lewat antrean (`QUEUE_CONNECTION=database`).
- **Kualitas & Siap Tayang:**
  - **Feature Test Pest** untuk alur kritis (register, booking, stok habis, anti-IDOR).
  - **Seeder** (Admin, Mahasiswa, Event awal).
  - Dokumentasi API (daftar endpoint / Postman collection), `README.md`, dan checklist deployment produksi.

---

## 3. Rancangan Database (ERD Teks PostgreSQL)

```text
+------------------+       1:N       +-----------------------+
|      users       |---------------->|        events         |
+------------------+                 +-----------------------+
| id (PK)          |                 | id (PK)               |
| name             |                 | organizer_id (FK->id)  |
| email (UNIQUE)   |                 | title                 |
| password         |                 | slug (UNIQUE)         |
| role (admin/user)|                 | event_date            |
| timestamps       |                 | price (int)           |
+------------------+                 | quota (int)           |
        |                            | is_published (bool)   |
        | 1:N                        | timestamps            |
        v                            +-----------------------+
+-----------------------+                       ^
|     ticket_orders     |                       | 1:N
+-----------------------+-----------------------+
| id (PK)               |
| user_id (FK->users)   |
| event_id (FK->events) |
| quantity (int)        |
| total_price (int)     |
| booking_code (UNIQUE) |
| status (paid/cancelled)|
| timestamps            |
+-----------------------+
```

---

## 4. Rancangan Struktur Folder

```text
app/
├── Events/TicketBooked.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/EventController.php        # Dashboard Blade Admin
│   │   └── Api/V1/
│   │       ├── AuthController.php           # Sanctum Register/Login/Me/Logout
│   │       ├── EventController.php          # Katalog Event API (Cached)
│   │       └── OrderController.php          # Booking & Riwayat Tiket API
│   ├── Requests/StoreBookingRequest.php
│   └── Resources/
│       ├── EventResource.php
│       └── TicketOrderResource.php
├── Listeners/SendETicketEmail.php           # ShouldQueue + afterCommit
├── Mail/ETicketMail.php
├── Models/ (User, Event, TicketOrder)
├── Observers/EventObserver.php              # Invalidasi Cache
├── Policies/TicketOrderPolicy.php           # Anti-IDOR
└── Services/TicketBookingService.php        # DB::transaction + lockForUpdate
```

---

## 5. Daftar Endpoint REST API (`/api/v1`)

| Method | Endpoint | Auth | Fungsi | Status Sukses |
| :--- | :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/register` | Publik | Daftar akun mahasiswa & dapat token | `201` |
| `POST` | `/api/v1/login` | Publik | Login & dapat token Sanctum | `200` |
| `GET` | `/api/v1/me` | Sanctum | Lihat profil user login | `200` |
| `POST` | `/api/v1/logout` | Sanctum | Hapus token aktif | `204` |
| `GET` | `/api/v1/events` | Publik | Daftar event aktif (cached, paginated) | `200` |
| `GET` | `/api/v1/events/{event}` | Publik | Detail event | `200` / `404` |
| `GET` | `/api/v1/orders` | Sanctum | Riwayat pesanan milik user login | `200` |
| `POST` | `/api/v1/orders` | Sanctum | Pesan tiket (transaksional + lock) | `201` / `422` |
| `GET` | `/api/v1/orders/{order}` | Sanctum | Detail tiket (dilindungi Policy anti-IDOR) | `200` / `403` |

---

## 6. Milestone Pengerjaan & Kerangka TODO

Kerjakan bertahap dari Milestone 1 hingga Milestone 7. **Lengkapi bagian `TODO` terlebih dahulu sebelum mengintip kunci jawaban di bagian paling bawah!**

### Milestone 1: Setup Proyek, API, & Database
1. Buat proyek Laravel 13 dan arahkan `.env` ke PostgreSQL 19.
2. Jalankan `php artisan install:api` untuk memasang Sanctum dan `routes/api.php`.
3. Aktifkan `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider::boot()`.
4. Buat migration untuk `events`, `ticket_orders`, dan tambahkan kolom `role` (default `'user'`) pada tabel `users`.

### Milestone 2: Model, Relasi, & Seeder
Lengkapi relasi di `Event` dan `TicketOrder`, serta buat `DatabaseSeeder` berisi 1 akun admin (`admin@kampustix.id`) dan 5 event contoh.

### Milestone 3: Service Layer + Transaksi (`TicketBookingService`)
Lengkapi kerangka di `app/Services/TicketBookingService.php`:
```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\TicketBooked;
use App\Models\Event;
use App\Models\TicketOrder;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketBookingService
{
    public function book(User $user, int $eventId, int $quantity): TicketOrder
    {
        // TODO 1: Validasi $quantity minimal 1 (lempar DomainException jika tidak valid).

        // TODO 2: Bungkus proses dengan DB::transaction(..., attempts: 3).
        //   - Ambil $event dengan lockForUpdate()->findOrFail($eventId).
        //   - Cek apakah $event->is_published === true, jika tidak lempar DomainException.
        //   - Cek apakah $event->quota >= $quantity, jika kurang lempar DomainException.
        //   - Kurangi $event->quota dengan decrement('quota', $quantity).
        //   - Hitung $totalPrice = $event->price * $quantity (selalu dari harga server!).
        //   - Buat record TicketOrder dengan booking_code unik ('TIX-' . Str::upper(Str::random(8))).

        // TODO 3: Panggil TicketBooked::dispatch($order) setelah transaksi, lalu return $order.
    }
}
```

### Milestone 4: Policy Anti-IDOR, Event, & Queued Listener
1. Buat `TicketOrderPolicy` (`view` hanya boleh jika `$user->id === $order->user_id || $user->role === 'admin'`).
2. Buat Event `TicketBooked` dan Listener `SendETicketEmail` (`implements ShouldQueue`, `$afterCommit = true`).

### Milestone 5: API Resources, Caching, & Controller API
Lengkapi kerangka `app/Http/Controllers/Api/V1/OrderController.php` dan `EventController.php`:
```php
// TODO 4 (EventController@index):
// Gunakan Cache::remember('api.events.published', now()->addMinutes(10), ...)
// untuk mengambil event published dengan withCount('orders'), lalu kembalikan EventResource::collection(...).
// Buat EventObserver untuk menghapus cache 'api.events.published' saat event disimpan/dihapus.

// TODO 5 (OrderController@store):
// Panggil TicketBookingService::book(), tangkap DomainException menjadi respons JSON 422,
// dan jika sukses kembalikan TicketOrderResource dengan status 201.

// TODO 6 (OrderController@show):
// Terapkan $this->authorize('view', $order) agar aman dari IDOR!
```

### Milestone 6: Dashboard Admin Blade + Tailwind + Alpine.js
Buat layout admin di `resources/views/layouts/admin.blade.php` (sidebar, navbar, flash message) dan halaman daftar + tambah event (`admin/events/index.blade.php`) lengkap dengan **modal konfirmasi hapus memakai Alpine.js** (`x-data`, `@click`, `@method('DELETE')`).

### Milestone 7: Testing (Pest), Dokumentasi, & Persiapan Deploy
1. Tulis minimal 4 Feature Test di `tests/Feature/BookingApiTest.php`:
   - `Queue::fake()` / `Event::fake()` saat booking berhasil (`201`) dan kuota berkurang.
   - Booking gagal (`422`) ketika kuota tidak cukup.
   - Anti-IDOR: user B mendapat `403` saat mengakses `GET /api/v1/orders/{orderMilikA}`.
   - Test validasi input registrasi (`422`).
2. Siapkan file `README.md` (cara instalasi lokal, akun seeder, cara jalankan `queue:work`, dan daftar endpoint atau link export Postman Collection) serta pastikan `.env.example` lengkap.

---

## 7. Daftar Periksa: Siap Demo untuk Dosen / Skripsi / Portofolio

Sebelum mempresentasikan atau mengumpulkan proyek ini, pastikan seluruh poin berikut tercentang:

- [ ] **Arsitektur & Kode Bersih:** Controller ramping, logika booking ada di `TicketBookingService`, tidak ada `env()` di luar `config/`.
- [ ] **Bebas N+1 Query:** `Model::preventLazyLoading(! app()->isProduction())` aktif dan tidak ada error saat seluruh halaman & endpoint dibuka.
- [ ] **Keamanan Terjamin:**
  - [ ] Tidak ada IDOR (uji langsung dengan 2 akun berbeda di Postman/Browser).
  - [ ] Semua form Blade punya `@csrf`; API memakai token Sanctum.
  - [ ] Validasi server aktif dan mengembalikan `422` per kolom yang konsisten.
  - [ ] `.env` tidak ikut ter-commit ke GitHub (hanya `.env.example`).
- [ ] **Integritas Data & Performa:**
  - [ ] Booking tiket memakai `DB::transaction()` + `lockForUpdate()`.
  - [ ] Pengiriman e-ticket berjalan via Queue (`php artisan queue:work` berjalan mulus saat demo!).
  - [ ] Daftar event di-cache dan otomatis ter-update saat admin menambah/mengedit event.
- [ ] **Automated Test Hijau:** `php artisan test` lulus 100% tanpa test yang di-skip.
- [ ] **Tampilan & Dokumentasi:** Dashboard admin responsif di layar HP & desktop, `README.md` jelas, dan Postman Collection tersedia untuk demo API.

---

## 8. Kunci Jawaban Lengkap (Terpisah)

<details>
<summary>Klik untuk membuka Kunci Jawaban Lengkap Milestone 3, 4, 5, dan 7</summary>

### Kunci `app/Services/TicketBookingService.php` (Milestone 3)
```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Events\TicketBooked;
use App\Models\Event;
use App\Models\TicketOrder;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketBookingService
{
    public function book(User $user, int $eventId, int $quantity): TicketOrder
    {
        if ($quantity < 1) {
            throw new DomainException('Jumlah tiket minimal 1.');
        }

        $order = DB::transaction(function () use ($user, $eventId, $quantity): TicketOrder {
            $event = Event::lockForUpdate()->findOrFail($eventId);

            if (! $event->is_published) {
                throw new DomainException('Acara ini belum dibuka untuk umum.');
            }

            if ($event->quota < $quantity) {
                throw new DomainException("Kuota tidak mencukupi. Sisa kuota: {$event->quota}.");
            }

            $event->decrement('quota', $quantity);

            return TicketOrder::create([
                'user_id' => $user->id,
                'event_id' => $event->id,
                'quantity' => $quantity,
                'total_price' => $event->price * $quantity,
                'booking_code' => 'TIX-' . Str::upper(Str::random(8)),
                'status' => 'paid',
            ]);
        }, attempts: 3);

        TicketBooked::dispatch($order);

        return $order->load('event:id,title,event_date');
    }
}
```

### Kunci `app/Policies/TicketOrderPolicy.php` (Milestone 4)
```php
<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TicketOrder;
use App\Models\User;

class TicketOrderPolicy
{
    public function view(User $user, TicketOrder $order): bool
    {
        return $user->id === $order->user_id || $user->role === 'admin';
    }
}
```

### Kunci `app/Http/Controllers/Api/V1/OrderController.php` (Milestone 5)
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\TicketOrderResource;
use App\Models\TicketOrder;
use App\Services\TicketBookingService;
use DomainException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()
            ->ticketOrders()
            ->with('event:id,title,event_date')
            ->latest()
            ->paginate(10);

        return TicketOrderResource::collection($orders);
    }

    public function store(StoreBookingRequest $request, TicketBookingService $bookingService): JsonResponse
    {
        try {
            $order = $bookingService->book(
                $request->user(),
                (int) $request->validated('event_id'),
                (int) $request->validated('quantity')
            );

            return (new TicketOrderResource($order))
                ->response()
                ->setStatusCode(201);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(TicketOrder $order): TicketOrderResource
    {
        $this->authorize('view', $order);

        return new TicketOrderResource($order->load('event:id,title,event_date'));
    }
}
```

### Kunci `tests/Feature/BookingApiTest.php` (Milestone 7)
```php
<?php

use App\Events\TicketBooked;
use App\Models\Event;
use App\Models\TicketOrder;
use App\Models\User;
use Illuminate\Support\Facades\Event as EventFacade;
use Laravel\Sanctum\Sanctum;

test('user dapat memesan tiket, kuota berkurang, dan event TicketBooked terpicu', function () {
    EventFacade::fake([TicketBooked::class]);

    $user = User::factory()->create();
    $event = Event::factory()->create(['price' => 25_000, 'quota' => 10, 'is_published' => true]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/orders', [
        'event_id' => $event->id,
        'quantity' => 3,
    ])
        ->assertCreated()
        ->assertJsonPath('data.total_price', 75_000);

    $this->assertDatabaseHas('events', ['id' => $event->id, 'quota' => 7]);
    EventFacade::assertDispatched(TicketBooked::class);
});

test('pemesanan gagal 422 jika kuota tidak mencukupi', function () {
    $user = User::factory()->create();
    $event = Event::factory()->create(['quota' => 2, 'is_published' => true]);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/orders', [
        'event_id' => $event->id,
        'quantity' => 5,
    ])->assertUnprocessable();
});

test('user lain dilarang melihat tiket milik orang lain (anti IDOR)', function () {
    $pemilik = User::factory()->create();
    $orangLain = User::factory()->create();
    $order = TicketOrder::factory()->create(['user_id' => $pemilik->id]);

    Sanctum::actingAs($orangLain);

    $this->getJson("/api/v1/orders/{$order->id}")->assertForbidden();
});
```

</details>
