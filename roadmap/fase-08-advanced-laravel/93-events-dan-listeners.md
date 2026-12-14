# 93. Events dan Listeners

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Bayangkan ketika sebuah pesanan baru berhasil dibuat (`OrderCreated`), sistem harus melakukan empat hal susulan: mengirim email konfirmasi, mencatat log aktivitas audit, mengirim notifikasi ke admin, dan memperbarui poin loyalitas pelanggan. Kalau keempat hal itu ditulis berderet di dalam `OrderService`, method checkout jadi sangat panjang dan setiap ada fitur baru (misalnya integrasi WhatsApp), kamu harus mengedit kode checkout inti yang sudah stabil.

**Events dan Listeners** memisahkan "apa yang baru saja terjadi" (**Event**) dari "reaksi apa saja yang harus dilakukan" (**Listener**). Jika kamu tidak paham pola ini, kode inti aplikasi kamu akan saling terikat erat (*tightly coupled*) dan sulit dikembangkan tanpa merusak fitur yang sudah ada.

---

## 2. Analogi Dunia Nyata

Bayangkan **bel pengumuman di restoran atau sistem radio satpam**.

Ketika seorang koki selesai memasak pesanan, ia cukup menekan bel dan berteriak "Pesanan #102 Selesai!" (**Event**). Koki tidak perlu ikut berlari mengantar makanan, mencetak struk, atau membersihkan meja. Pelayan (**Listener 1**), kasir (**Listener 2**), dan bagian audit (**Listener 3**) masing-masing mendengar pengumuman itu dan langsung menjalankan tugasnya sendiri-sendiri.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Pengumuman "Pesanan #102 dibuat!" | Kelas `Event` (`OrderCreated`) |
| Pelayan, kasir, dan petugas audit yang bereaksi | Kelas `Listener` (`SendOrderEmail`, `LogOrderActivity`, `NotifyAdmin`) |
| Pelayan mengerjakan tugasnya di belakang tanpa menahan koki | Queued Listener (`implements ShouldQueue`) |
| Kamera CCTV otomatis di tiap pintu gudang | Model `Observer` (`OrderObserver`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / React / Fase Sebelumnya | Di Laravel (Events & Listeners) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| JS Browser: `window.dispatchEvent(...)` & `addEventListener(...)` | `OrderCreated::dispatch($order)` & kelas `Listener` | **SAMA konsepnya (Pub/Sub):** Satu Event bisa didengar oleh banyak Listener independen. |
| Service memanggil 5 fungsi sekaligus secara berurutan | Service cukup memanggil `OrderCreated::dispatch($order)` | **BERBEDA:** Service utama jadi bersih dan tidak perlu tahu siapa saja yang mendengarkan. |
| Mendaftarkan manual di `EventServiceProvider` (Laravel versi lama) | **Auto-discovery** di Laravel 11–13 | **BARU:** Cukup buat kelas Listener dengan type-hint `handle(OrderCreated $event)`, Laravel otomatis menghubungkannya! |

---

## 4. Konsep Inti, Langkah demi Langkah

### Membuat Event dan Listener
Buat satu Event dan beberapa Listener dengan Artisan:
```bash
php artisan make:event OrderCreated
php artisan make:listener SendOrderConfirmationEmail --event=OrderCreated
php artisan make:listener LogOrderActivity --event=OrderCreated
```

**Kelas Event (`app/Events/OrderCreated.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Order $order,
    ) {}
}
```
Penjelasan:
- Event hanyalah wadah data ringan yang membawa objek `$order`. Tidak ada logika bisnis di dalamnya.

### Auto-Discovery di Laravel 13
Di Laravel 13, kamu **tidak perlu** lagi mendaftarkan mapping `$listen = [...]` secara manual. Selama file Listener berada di `app/Listeners/` dan method `handle()`-nya memberi type-hint Event yang dituju, Laravel otomatis menemukannya!

### Listener Biasa vs Listener Masuk Antrean (`ShouldQueue`)
- **Listener Sinkron (tanpa `ShouldQueue`):** Langsung jalan di dalam request saat itu juga. Cocok untuk hal super cepat seperti menulis log atau memperbarui statistik ringan.
- **Listener Antrean (`implements ShouldQueue`):** Otomatis masuk ke Queue (materi 92) sehingga tidak memperlambat request pengguna! Cocok untuk mengirim email atau memanggil webhook notifikasi.

```php
<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderCreated;
use App\Mail\OrderConfirmationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmationEmail implements ShouldQueue
{
    use InteractsWithQueue;

    public bool $afterCommit = true;

    public function handle(OrderCreated $event): void
    {
        Mail::to($event->order->user->email)
            ->send(new OrderConfirmationMail($event->order));
    }
}
```
*(Perhatikan `public bool $afterCommit = true;`: memastikan email baru dikirim setelah transaksi database pembuatan order selesai di-commit!)*

### Pengantar Model Observer (`make:observer`)
Selain Event buatan sendiri, Eloquent Model juga punya event bawaan seperti `creating`, `created`, `updating`, `updated`, `deleted`. Jika kamu ingin melakukan aksi otomatis setiap kali model tertentu dibuat/diubah (misal otomatis membuat `slug` atau membersihkan cache), gunakan **Observer**:
```bash
php artisan make:observer ProductObserver --model=Product
```
Lalu daftarkan dengan atribut PHP 8 `#[ObservedBy([ProductObserver::class])]` tepat di atas kelas `Product`!

### Kapan Memakai Event vs Memanggil Service Langsung?
**Jangan berlebihan memakai Event!**
- **Pakai pemanggilan Service langsung** jika langkah itu adalah bagian *wajib dan inti* dari proses utama (misalnya mengurangi stok saat checkout—itu wajib berhasil di dalam `DB::transaction()`, jangan dilempar ke event yang terpisah!).
- **Pakai Event** untuk efek samping (*side effects*) yang berdiri sendiri, seperti kirim email konfirmasi, catat log audit, kirim notifikasi Telegram/Slack ke admin, atau tambah poin bonus.

---

## 5. Studi Kasus Utama: Reaksi Berantai Setelah Pesanan Dibuat

**Situasi:**
Setelah `CheckoutService` selesai menyimpan pesanan ke PostgreSQL (termasuk mengurangi stok di dalam transaksi DB), kita ingin tiga reaksi terjadi: (1) kirim email konfirmasi ke pembeli (lewat antrean), (2) catat jejak audit ke tabel/file log, dan (3) kirim notifikasi ke admin.

### Tebak dulu
1. Mengapa pengurangan stok produk tetap kita taruh di dalam `CheckoutService` (`DB::transaction`), sedangkan pengiriman email & notifikasi kita taruh di Listener `OrderCreated`?
2. Bagaimana cara mengecek daftar semua Event dan Listener yang terhubung otomatis di Laravel 13?

> **Jawaban Tebak Dulu:**
> 1. Pengurangan stok adalah aturan inti yang harus atomik bersama pembuatan order (jika stok gagal, order harus batal/rollback). Email dan notifikasi adalah efek samping yang tidak boleh membatalkan pesanan jika server email sedang gangguan.
> 2. Jalankan perintah `php artisan event:list` di terminal!

### Implementasi Lengkap

**1. Dispatch Event di akhir `CheckoutService::process()` (`app/Services/CheckoutService.php`):**
```php
$order = DB::transaction(function () use ($user, $payload): Order {
    // ... validasi stok, kurangi stok, simpan Order & OrderItem ...
    return $order;
});

// Dipanggil setelah transaksi selesai, atau listener memakai $afterCommit = true
OrderCreated::dispatch($order);

return $order;
```

**2. Listener Audit Log (`app/Listeners/LogOrderActivity.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderCreated;
use Illuminate\Support\Facades\Log;

class LogOrderActivity
{
    public function handle(OrderCreated $event): void
    {
        Log::channel('daily')->info('Pesanan baru dibuat', [
            'order_id' => $event->order->id,
            'user_id' => $event->order->user_id,
            'total_amount' => $event->order->total_amount,
        ]);
    }
}
```

**3. Listener Notifikasi Admin via Queue (`app/Listeners/NotifyAdminNewOrder.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\OrderCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class NotifyAdminNewOrder implements ShouldQueue
{
    public bool $afterCommit = true;

    public function handle(OrderCreated $event): void
    {
        // Di aplikasi nyata: kirim notifikasi email/Slack/Firebase ke admin
        Log::info("Notifikasi Admin: Ada pesanan baru #{$event->order->id}");
    }
}
```

**Cara menjalankan:**
```bash
php artisan event:list
php artisan queue:work
```

---

## 6. Cek di Browser / Terminal / Database

1. **Verifikasi Auto-Discovery:**
   ```bash
   php artisan event:list
   ```
   Output terminal akan menampilkan:
   ```text
   App\Events\OrderCreated ....................................................
     ⇂ App\Listeners\LogOrderActivity
     ⇂ App\Listeners\NotifyAdminNewOrder (ShouldQueue)
     ⇂ App\Listeners\SendOrderConfirmationEmail (ShouldQueue)
   ```
2. **Cek file log:** Buka `storage/logs/laravel-YYYY-MM-DD.log` setelah membuat pesanan untuk memastikan `LogOrderActivity` mencatat ID pesanan.

---

## 7. Kesalahan Umum

1. **Membuat Event & Listener untuk hal yang cuma punya 1 aksi inti**
   - **Salah:** Membuat `UserPasswordValidateEvent` dan `ValidatePasswordListener` untuk logika yang cuma dipakai di satu tempat.
   - **Gejala:** Alur kode sulit dilacak karena melompat-lompat antar file tanpa alasan.
   - **Benar:** Gunakan Event hanya untuk efek samping (*side effects*) atau saat ada lebih dari satu reaksi terpisah.

2. **Mengubah data di Model Observer yang memicu event `updated` tanpa henti (Infinite Loop)**
   - **Salah:** Di dalam `ProductObserver::updated(Product $product)`, memanggil `$product->update([...])`.
   - **Gejala:** Memory habis / infinite loop karena `update()` memicu `updated()` lagi selamanya!
   - **Benar:** Gunakan `$product->saveQuietly()` atau ubah atribut di event `updating` (sebelum disimpan).

3. **Lupa `$afterCommit = true` pada Queued Listener**
   - **Salah:** Dispatch Event di dalam `DB::transaction()` ke Listener yang mengimplementasikan `ShouldQueue` tanpa `$afterCommit = true`.
   - **Gejala:** Error acak `ModelNotFoundException` di worker karena job dieksekusi sebelum database selesai commit.
   - **Benar:** Tambahkan `public bool $afterCommit = true;` di Listener atau dispatch Event setelah `DB::transaction()` selesai.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Hati-hati saat mencatat objek ke Log dalam Listener (`LogOrderActivity`). Jangan pernah melakukan `Log::info('User login', $user->toArray())` jika di dalamnya ada field sensitif atau token. Selalu pilih field spesifik (`order_id`, `user_id`, `total_amount`).
- **Keterkaitan:** Pada materi berikutnya (**94. Caching**), Model Observer atau Event sangat sering dipakai untuk menghapus cache lama (*cache invalidation*) secara otomatis setiap kali data produk atau kategori berubah!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Pendaftaran Siswa Kursus** (`StudentEnrolled` event).

- **Level 1 (Mudah):** Buat Event `StudentEnrolled` yang menerima `User $student` dan `Course $course` di constructor.
- **Level 2 (Sedang):** Buat dua Listener: `SendWelcomeCourseEmail` (pakai `ShouldQueue` dan `$afterCommit = true`) dan `IncrementCourseStudentCount` (sinkron). Pastikan keduanya terdeteksi di `php artisan event:list`.
- **Level 3 (Menantang):** Tanpa kerangka kode, buat `CourseObserver` dengan method `creating` yang otomatis mengisi kolom `slug` dari `$course->title` menggunakan `Str::slug(...)`, lalu daftarkan dengan atribut `#[ObservedBy]` di model `Course`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: `php artisan make:event StudentEnrolled`
- Level 2: `php artisan make:listener SendWelcomeCourseEmail --event=StudentEnrolled`
- Level 3: `use Illuminate\Database\Eloquent\Attributes\ObservedBy;` di atas `class Course extends Model`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan peran antara `Event` dan `Listener`?
2. Bagaimana cara Laravel 13 menghubungkan Event dan Listener tanpa kita menulis daftarnya di `EventServiceProvider`?
3. Jelaskan dengan kata-katamu sendiri: kapan sebaiknya memakai Event/Listener dan kapan lebih baik memanggil method Service secara langsung?
4. Mengapa menambahkan `implements ShouldQueue` pada Listener sangat berguna untuk Listener pengirim email?
5. Apa bahayanya memanggil `$model->update(...)` di dalam method `updated()` milik sebuah Model Observer?

---

## 11. Ringkasan Cepat

- **Event** adalah pengumuman fakta yang sudah terjadi (`OrderCreated`); **Listener** adalah reaksinya.
- Laravel 13 menggunakan **auto-discovery**: Listener di `app/Listeners/` otomatis terhubung berdasarkan type-hint di `handle()`.
- Cek seluruh koneksi Event–Listener dengan `php artisan event:list`.
- Tambahkan `implements ShouldQueue` dan `public bool $afterCommit = true;` agar Listener berat berjalan di antrean setelah DB commit.
- Gunakan **Model Observer** (`#[ObservedBy]`) untuk hook otomatis pada siklus hidup model (`creating`, `updated`, `deleted`).
- Jangan over-engineering: logika bisnis inti yang wajib atomik tetap taruh di Service + `DB::transaction`.
- **Materi berikutnya:** **94. Caching** — mempercepat halaman beranda yang berat dan membersihkan cache otomatis saat data berubah.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1 (`app/Events/StudentEnrolled.php`):**
```php
class StudentEnrolled
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User $student,
        public readonly Course $course,
    ) {}
}
```

**Level 2 (`app/Listeners/SendWelcomeCourseEmail.php`):**
```php
class SendWelcomeCourseEmail implements ShouldQueue
{
    public bool $afterCommit = true;

    public function handle(StudentEnrolled $event): void
    {
        Mail::to($event->student->email)->send(new CourseWelcomeMail($event->course));
    }
}
```

**Level 3 (`app/Observers/CourseObserver.php` & `Course.php`):**
```php
// CourseObserver.php
public function creating(Course $course): void
{
    if (empty($course->slug)) {
        $course->slug = Str::slug($course->title);
    }
}

// Course.php
#[ObservedBy([CourseObserver::class])]
class Course extends Model
{
    // ...
}
```

</details>
