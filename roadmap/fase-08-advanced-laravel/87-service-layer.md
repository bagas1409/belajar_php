# 87. Service Layer

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Saat aplikasi masih kecil, menaruh validasi, query database, perhitungan diskon, dan pengiriman email langsung di dalam Controller terasa cepat dan praktis. Namun ketika fitur makin kompleks, satu method Controller bisa membengkak menjadi 150 baris lebih—istilahnya **"Fat Controller"** (controller gemuk).

Service Layer menyelesaikan masalah ini dengan memindahkan logika bisnis murni ke dalam kelas tersendiri (biasanya di `app/Services`). Kalau kamu tidak paham pola ini, kode kamu akan sulit dibaca, susah dipakai ulang di tempat lain (misal antara Web Blade, REST API, dan Artisan Command), dan hampir mustahil diuji secara terpisah.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **restoran cepat saji yang ramai**.

Kasir di depan hanya bertugas menerima pesanan pelanggan, mengecek apakah pesanan lengkap, meneruskannya ke dapur, lalu menyerahkan struk/hasilnya ke pelanggan. Kasir tidak pernah ikut memotong bawang, menggoreng ayam, atau mengecek stok gudang di depan meja kasir. Dapur adalah tempat seluruh proses inti bekerja.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Pelanggan | Browser / Aplikasi Mobile (Client) |
| Kasir di meja depan | Controller (menerima Request, memanggil dapur, mengirim Response) |
| Koki / Dapur | Service Class (menjalankan aturan bisnis, hitung harga, potong stok, simpan order) |
| Resep standar / kontrak kerja dapur | Interface (dari Fase 3) |
| Manajer yang otomatis memasangkan koki yang tepat | Service Container Laravel (Dependency Injection) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 3 (OOP) / Aplikasi JS | Di Laravel (Service Layer) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| Fase 3: `new OrderService(new Mailer())` manual | Type hint `OrderService $service` di constructor/method Controller | **BERBEDA:** Service Container Laravel otomatis membuatkan objeknya (Dependency Injection / Auto-wiring). |
| JS/React: Custom hooks atau file `utils/checkout.js` | `app/Services/CheckoutService.php` | **SAMA tujuannya:** Memisahkan logika inti dari lapisan tampilan/HTTP. |
| Fase 6: Menulis semua logika di `Controller@store` | Controller hanya validasi (FormRequest) → panggil Service → return Response | **MENJEBAK:** Jangan masukkan objek `Illuminate\Http\Request` ke dalam Service agar Service bisa dipakai juga di CLI/Queue! |

---

## 4. Konsep Inti, Langkah demi Langkah

### Tugas Controller vs Tugas Service
- **Controller** hanya mengurus HTTP: menerima input yang sudah tervalidasi, memanggil Service, lalu mengembalikan `view()`, `redirect()`, atau `response()->json()`.
- **Service** mengurus aturan bisnis: menghitung total harga, memvalidasi stok, menyimpan beberapa model sekaligus, memicu event, dan melempar domain exception jika aturan bisnis dilanggar. Service **tidak boleh tahu** apakah pemanggilnya datang dari browser, API JSON, atau terminal!

### Dependency Injection lewat Service Container
Di Laravel, kamu tidak perlu menulis `new CheckoutService()` di dalam controller. Cukup tulis sebagai parameter di constructor atau method controller:

```php
public function store(CheckoutRequest $request, CheckoutService $checkoutService): RedirectResponse
{
    $order = $checkoutService->process($request->user(), $request->validated());

    return redirect()->route('orders.show', $order)->with('success', 'Pesanan berhasil dibuat.');
}
```
Penjelasan baris per baris:
- `CheckoutRequest $request` otomatis memvalidasi request HTTP sebelum masuk ke method.
- `CheckoutService $checkoutService` otomatis di-instantiate oleh Laravel Service Container.
- `$request->validated()` mengirim array data bersih (bukan objek `$request`) ke dalam service.

### Menghubungkan Interface dari Fase 3 dengan Service Container
Misalnya untuk pembayaran, kita punya interface `PaymentGateway` (Fase 3) dengan implementasi `MidtransGateway` atau `FakePaymentGateway` untuk testing.

Di `app/Providers/AppServiceProvider.php`:
```php
public function register(): void
{
    $this->app->bind(PaymentGateway::class, MidtransGateway::class);
}
```
Sekarang, setiap Service yang meminta `PaymentGateway` di constructor-nya otomatis menerima `MidtransGateway` saat berjalan normal, dan bisa diganti dengan mock saat testing!

### Kapan Service Layer Berlebihan?
Jangan membuat Service hanya untuk membungkus satu baris CRUD sederhana seperti `Post::create($data)`. Itu namanya *over-engineering* (lapisan tanpa manfaat). Gunakan Service Layer hanya ketika:
1. Ada proses bisnis dengan banyak langkah (misalnya checkout, transfer saldo, pendaftaran bertingkat).
2. Logika yang sama perlu dipanggil dari beberapa tempat (Controller Web + Controller API + Artisan Command/Job).

---

## 5. Studi Kasus Utama: Proses Checkout Toko Online

**Situasi:**
Kita membangun fitur **checkout toko online**. Saat pengguna menekan tombol bayar, sistem harus: mengecek apakah keranjang tidak kosong, memastikan stok setiap produk cukup, menghitung total + ongkir, membuat data `Order` beserta `OrderItem`, mengurangi stok produk, memanggil `PaymentGateway`, lalu mengosongkan keranjang.

### Tebak dulu
1. Apa masalah yang muncul kalau `CheckoutService::process()` menerima parameter `Request $request` alih-alih `User $user` dan `array $data`?
2. Jika suatu hari kita membuat fitur "Checkout otomatis untuk langganan bulanan" yang berjalan lewat background job (tanpa HTTP request), bisakah `CheckoutService` dipakai ulang?

> **Jawaban Tebak Dulu:**
> 1. Service menjadi terikat pada protokol HTTP. Kalau ada bug di cara membaca input atau kita mau memanggilnya dari CLI/Queue/Test unit, kita terpaksa membuat objek `Request` palsu.
> 2. Ya, sangat bisa! Karena inputnya hanya `User` dan `array $data`, background job maupun unit test bisa langsung memanggilnya.

### Implementasi Bertahap

**Langkah 1: Interface Kontrak Pembayaran (`app/Contracts/PaymentGateway.php`)**
```php
<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Order;

interface PaymentGateway
{
    public function charge(Order $order, string $method): string;
}
```

**Langkah 2: Implementasi Sederhana (`app/Services/DummyPaymentGateway.php`)**
```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use Illuminate\Support\Str;

class DummyPaymentGateway implements PaymentGateway
{
    public function charge(Order $order, string $method): string
    {
        return 'PAY-' . Str::upper(Str::random(10));
    }
}
```

**Langkah 3: Binding di `app/Providers/AppServiceProvider.php`**
```php
public function register(): void
{
    $this->app->bind(
        \App\Contracts\PaymentGateway::class,
        \App\Services\DummyPaymentGateway::class
    );
}
```

**Langkah 4: Service Class (`app/Services/CheckoutService.php`)**
```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        private readonly PaymentGateway $paymentGateway,
    ) {}

    /**
     * @param  array{shipping_address: string, payment_method: string, items: array<int, array{product_id: int, qty: int}>}  $payload
     */
    public function process(User $user, array $payload): Order
    {
        if (empty($payload['items'])) {
            throw new DomainException('Keranjang belanja tidak boleh kosong.');
        }

        return DB::transaction(function () use ($user, $payload): Order {
            $totalAmount = 0;
            $orderItemsData = [];

            foreach ($payload['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                if ($product->stock < $item['qty']) {
                    throw new DomainException("Stok produk {$product->name} tidak mencukupi.");
                }

                $subtotal = $product->price * $item['qty'];
                $totalAmount += $subtotal;

                $product->decrement('stock', $item['qty']);

                $orderItemsData[] = [
                    'product_id' => $product->id,
                    'quantity' => $item['qty'],
                    'unit_price' => $product->price,
                ];
            }

            $order = Order::create([
                'user_id' => $user->id,
                'shipping_address' => $payload['shipping_address'],
                'total_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            $order->items()->createMany($orderItemsData);

            $paymentReference = $this->paymentGateway->charge($order, $payload['payment_method']);

            $order->update([
                'payment_reference' => $paymentReference,
                'status' => 'paid',
            ]);

            return $order->load('items.product');
        });
    }
}
```
Penjelasan:
- Constructor promotion (`private readonly PaymentGateway $paymentGateway`) menyuntikkan kontrak pembayaran secara otomatis.
- Jika stok kurang, `DomainException` dilempar dan transaksi database otomatis di-rollback.

**Langkah 5: Controller yang Ramping (`app/Http/Controllers/CheckoutController.php`)**
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Services\CheckoutService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    public function store(CheckoutRequest $request, CheckoutService $checkoutService): RedirectResponse
    {
        try {
            $order = $checkoutService->process($request->user(), $request->validated());

            return redirect()
                ->route('orders.show', $order)
                ->with('success', "Pesanan #{$order->id} berhasil dibayar.");
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['checkout' => $e->getMessage()]);
        }
    }
}
```

**Cara menjalankan:**
Uji langsung lewat `php artisan tinker` atau server lokal `php artisan serve`:
```bash
php artisan serve
```

---

## 6. Cek di Browser / Terminal / Database

1. **Menguji Service secara terpisah via `php artisan tinker`:**
   ```php
   $user = \App\Models\User::first();
   $service = app(\App\Services\CheckoutService::class);
   $order = $service->process($user, [
       'shipping_address' => 'Jl. Merdeka No. 10',
       'payment_method' => 'bank_transfer',
       'items' => [['product_id' => 1, 'qty' => 2]],
   ]);
   dd($order->toArray());
   ```
   Perhatikan bahwa kita bisa menguji seluruh proses checkout dari terminal tanpa perlu membuka browser atau membuat HTTP request palsu!

2. **Verifikasi stok & order di PostgreSQL:**
   ```sql
   SELECT id, name, stock FROM products WHERE id = 1;
   SELECT id, status, total_amount, payment_reference FROM orders ORDER BY id DESC LIMIT 1;
   ```

---

## 7. Kesalahan Umum

1. **Mengembalikan `redirect()` atau `response()->json()` dari dalam Service**
   - **Salah:** `if ($stock < 1) return response()->json(['error' => 'Habis'], 422);` di dalam Service.
   - **Gejala:** Service rusak jika dipanggil oleh controller Web (Blade) atau Queue Job.
   - **Penyebab:** Mencampur logika bisnis dengan lapisan HTTP Response.
   - **Benar:** Lempar Exception (misal `DomainException`), lalu biarkan Controller yang mengubahnya menjadi redirect atau JSON.

2. **Membungkus `Model::create()` sederhana menjadi Service**
   - **Salah:** Membuat `CategoryService::create($data)` yang isinya cuma `return Category::create($data);`.
   - **Gejala:** Terlalu banyak file boilerplate tanpa nilai tambah.
   - **Penyebab:** Salah kaprah menganggap semua hal wajib lewat Service.
   - **Benar:** CRUD sederhana cukup langsung di Controller (atau Action kecil jika perlu).

3. **Membuat Service dengan `new CheckoutService(...)` di dalam Controller**
   - **Salah:** `$service = new CheckoutService(new DummyPaymentGateway());`
   - **Gejala:** Sulit di-mock saat testing dan melanggar prinsip Dependency Injection.
   - **Penyebab:** Tidak memanfaatkan Service Container Laravel.
   - **Benar:** Suntikkan lewat parameter constructor atau method controller (`CheckoutService $service`).

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Jangan pernah mempercayai harga (`price`) yang dikirim dari form/client! Selalu ambil harga asli produk langsung dari database di dalam Service (`$product->price`) seperti pada contoh di atas agar user tidak bisa memanipulasi harga di DevTools menjadi Rp 1.
- **Keterkaitan:** Pada materi **91 (Database Transactions)** kita akan membedah lebih dalam bagian `DB::transaction` dan `lockForUpdate` yang tadi kita pakai di `CheckoutService`. Sebelum itu, di materi **88 (Policies dan Gates)** kita akan belajar bagaimana memastikan hanya user yang berhak yang boleh mengakses atau membatalkan order tersebut.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Pendaftaran Anggota Gym** (`MembershipService`). Aturan bisnis: user memilih paket (`monthly` Rp 250.000 atau `yearly` Rp 2.400.000), boleh memasukkan kode promo `SEHAT10` (diskon 10%), lalu sistem membuat record di tabel `memberships` dengan `expires_at` otomatis.

- **Level 1 (Mudah):** Buat kelas `app/Services/MembershipService.php` dengan method `calculatePrice(string $plan, ?string $promoCode): int`.
- **Level 2 (Sedang):** Tambahkan method `register(User $user, string $plan, ?string $promoCode): Membership` yang mengecek apakah user masih punya membership aktif; jika ya, lempar `DomainException`. Jika tidak, simpan membership baru.
- **Level 3 (Menantang):** Buat Controller web yang memanggil `MembershipService` lewat Dependency Injection, menangani `DomainException` menjadi flash error, dan pastikan tidak ada logika perhitungan harga di Controller.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Gunakan ekspresi `match ($plan)` dari PHP 8 untuk menentukan harga dasar.
- Level 2: Cek dengan `$user->memberships()->where('expires_at', '>', now())->exists()`.
- Level 3: Gunakan `try { ... } catch (DomainException $e) { return back()->withErrors(...); }`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa `Request $request` sebaiknya tidak dikirim masuk ke dalam method Service?
2. Bagaimana cara Service Container Laravel tahu kelas mana yang harus diberikan saat kita melakukan type hint pada sebuah Interface (`PaymentGateway`)?
3. Jelaskan dengan kata-katamu sendiri: kapan sebaiknya kita membuat Service Layer, dan kapan sebaiknya tidak perlu?
4. Apa keuntungan utama memisahkan `CheckoutService` dari `CheckoutController` jika nanti aplikasi kita juga butuh REST API untuk aplikasi mobile?
5. Bagaimana cara Service memberi tahu Controller bahwa ada aturan bisnis yang gagal (misalnya stok habis) tanpa mengembalikan `redirect()`?

---

## 11. Ringkasan Cepat

- Service Layer menjaga Controller tetap tipis (hanya urus HTTP) dan logika bisnis tetap terpusat di `app/Services`.
- Jangan kirim objek HTTP `Request` atau kembalikan `Response` di dalam Service; gunakan array/DTO dan Exception.
- Manfaatkan Laravel Service Container (Dependency Injection) alih-alih `new ServiceClass()` secara manual.
- Gabungkan dengan Interface (`app()->bind(...)`) saat ada ketergantungan eksternal seperti Payment Gateway atau SMS API.
- Jangan over-engineering: CRUD satu baris tidak butuh Service Layer.
- Selalu hitung angka sensitif (harga, diskon, total) di dalam Service berdasarkan data server, bukan input client.
- **Materi berikutnya:** **88. Policies dan Gates** — setelah logika bisnis rapi di Service, kita harus memastikan tidak ada user yang bisa memanggil aksi atau melihat data milik user lain.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1 & 2 (`app/Services/MembershipService.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Membership;
use App\Models\User;
use DomainException;

class MembershipService
{
    public function calculatePrice(string $plan, ?string $promoCode = null): int
    {
        $basePrice = match ($plan) {
            'monthly' => 250_000,
            'yearly' => 2_400_000,
            default => throw new DomainException('Paket membership tidak valid.'),
        };

        if ($promoCode === 'SEHAT10') {
            return (int) ($basePrice * 0.9);
        }

        return $basePrice;
    }

    public function register(User $user, string $plan, ?string $promoCode = null): Membership
    {
        $hasActive = $user->memberships()->where('expires_at', '>', now())->exists();

        if ($hasActive) {
            throw new DomainException('Anda masih memiliki paket membership aktif.');
        }

        $price = $this->calculatePrice($plan, $promoCode);
        $expiresAt = $plan === 'yearly' ? now()->addYear() : now()->addMonth();

        return $user->memberships()->create([
            'plan' => $plan,
            'price_paid' => $price,
            'expires_at' => $expiresAt,
        ]);
    }
}
```

**Level 3 (`app/Http/Controllers/MembershipController.php`):**
```php
public function store(StoreMembershipRequest $request, MembershipService $service): RedirectResponse
{
    try {
        $service->register(
            $request->user(),
            $request->validated('plan'),
            $request->validated('promo_code')
        );

        return redirect()->route('dashboard')->with('success', 'Membership aktif!');
    } catch (DomainException $e) {
        return back()->withInput()->withErrors(['plan' => $e->getMessage()]);
    }
}
```

</details>
