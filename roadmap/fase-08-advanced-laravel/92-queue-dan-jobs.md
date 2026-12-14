# 92. Queue dan Jobs

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Mengirim 100 email pemberitahuan atau membuat laporan PDF/CSV berisi 50.000 baris membutuhkan waktu beberapa detik hingga menit. Jika kamu menaruh proses itu langsung di dalam Controller, browser pengguna akan berputar-putar menunggu lalu berakhir dengan error **504 Gateway Timeout** sebelum halaman sempat tampil.

**Queue (Antrean) dan Jobs** menyelesaikan masalah ini dengan memindahkan tugas lambat ke latar belakang (*background*). Controller cukup mencatat "titipan tugas" ke tabel antrean dalam hitungan milidetik, langsung membalas "Sedang diproses!" ke pengguna, lalu pekerja terpisah (`queue:work`) yang menyelesaikannya pelan-pelan di belakang layar.

---

## 2. Analogi Dunia Nyata

Bayangkan **loket layanan pembuatan paspor atau bengkel servis**.

Saat kamu menyerahkan berkas ke petugas loket (Controller), petugas tidak menyuruhmu berdiri 3 jam di depan loket sambil menunggu paspor selesai dicetak dan dijilid. Petugas cukup memasukkan berkasmu ke **keranjang antrean (Queue)**, memberimu nomor resi, dan kamu bisa langsung pulang dalam 10 detik. Di ruang belakang, ada **staf pencetak (Worker)** yang mengambil berkas dari keranjang satu per satu sampai selesai.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Berkas tugas yang harus dikerjakan | Kelas `Job` (`GenerateSalesReportJob`) |
| Keranjang antrean berkas | Queue Driver (`database` / `redis`) |
| Memasukkan berkas ke keranjang | `GenerateSalesReportJob::dispatch(...)` |
| Staf ruang belakang yang memproses antrean | Worker (`php artisan queue:work`) |
| Berkas rusak yang dipindahkan ke kotak merah | Tabel `failed_jobs` & `php artisan queue:retry` |
| Manajer yang memastikan staf tetap bekerja kalau pingsan | **Supervisor** (di server produksi Linux) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / PHP Biasa | Di Laravel (Queue & Jobs) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| JS: `async/await` di browser (masih jalan di tab user) | `Job::dispatch()` (berjalan di proses PHP terpisah di server) | **BERBEDA:** Di web request PHP, begitu response dikirim ke browser, proses selesai—tidak ada `setTimeout` latar belakang tanpa Queue. |
| Menaruh `Mail::send(...)` langsung di Controller | `Mail::to($user)->queue(new WelcomeMail($user))` | **MENJEBAK!** `Mail::send` memblokir response 1–3 detik menunggu SMTP; `Mail::queue` hanya butuh ~2 milidetik. |
| `QUEUE_CONNECTION=sync` | `QUEUE_CONNECTION=database` (atau `redis`) | **MENJEBAK!** Jika `.env` masih `sync`, Job tetap dijalankan langsung di dalam request (tidak masuk antrean sungguhan)! |

---

## 4. Konsep Inti, Langkah demi Langkah

### Driver Antrean: `database` vs `redis`
Di file `.env` Laravel 13, nilai default `QUEUE_CONNECTION` adalah `database` (dan tabel `jobs` serta `failed_jobs` sudah tersedia di migration bawaan).
- **`sync`**: Tidak antre sama sekali (langsung jalan di request). Cocok hanya jika butuh debug instan.
- **`database`**: Menyimpan daftar tugas di tabel PostgreSQL `jobs`. Sangat bagus dan cukup untuk belajar hingga aplikasi skala kecil-menengah.
- **`redis`**: Menyimpan antrean di memori RAM (Redis). Sangat cepat dan direkomendasikan untuk produksi berskala besar atau trafik tinggi.

### Membuat dan Menjalankan Job
Buat kelas Job baru:
```bash
php artisan make:job GenerateMonthlyReportJob
```
Setiap Job yang ingin masuk antrean mengimplementasikan `ShouldQueue` dan memakai trait `Queueable`:
```php
<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GenerateMonthlyReportJob implements ShouldQueue
{
    use Queueable;

    // Coba ulang maksimal 3 kali jika gagal
    public int $tries = 3;

    // Jeda tunggu sebelum mencoba ulang (detik): 10 detik, lalu 30 detik, lalu 60 detik
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly User $user,
        public readonly string $month,
    ) {}

    public function handle(): void
    {
        // Simulasi pembuatan CSV berat
        $csvContent = "Bulan,Total\n{$this->month},15000000\n";
        $filename = "reports/laporan-{$this->month}-user-{$this->user->id}.csv";

        Storage::disk('local')->put($filename, $csvContent);

        Log::info("Laporan {$filename} selesai dibuat untuk user #{$this->user->id}");
    }
}
```
Penjelasan:
- `$tries = 3` dan `$backoff = [10, 30, 60]` memberi ketahanan otomatis jika jaringan/database sempat berkedip.
- Properti `$user` di constructor otomatis di-serialize oleh Laravel sebagai ID saja di tabel `jobs`, lalu diambil ulang dari database saat worker menjalankannya.

### Menjalankan Worker di Lokal vs Produksi
Di terminal terpisah saat belajar di lokal:
```bash
php artisan queue:work
```
> **Penting:** Jika kamu mengubah kode di dalam kelas Job, worker `queue:work` **tidak otomatis memuat kode baru**! Kamu harus menekan `Ctrl+C` dan menjalankan ulang `php artisan queue:work` (atau gunakan `php artisan queue:listen` saat development).

Di **server produksi (VPS Linux)**, kita tidak bisa membiarkan terminal terbuka manual. Kita memakai **Supervisor** (secara konsep, sebuah program pengawas proses di Linux) yang bertugas menjalankan `php artisan queue:work` terus-menerus dan otomatis menyalakannya lagi jika worker crash atau server restart.

### Menangani Tugas Gagal (`failed_jobs`)
Jika setelah 3 kali percobaan (`$tries`) Job masih melempar error, Laravel memindahkannya ke tabel `failed_jobs`.
- Lihat daftar job yang gagal: `php artisan queue:failed`
- Jalankan ulang satu job gagal: `php artisan queue:retry <id>`
- Jalankan ulang semua job gagal: `php artisan queue:retry all`

### Antrean Khusus Email (`Mail::queue`)
Untuk mengirim email tanpa membuat Job manual:
```php
Mail::to($user)->queue(new InvoicePaidMail($order));
```
Atau langsung tambahkan `implements ShouldQueue` pada kelas `Mailable` (`InvoicePaidMail`), maka setiap pemanggilan `Mail::to($user)->send(...)` otomatis masuk antrean!

---

## 5. Studi Kasus Utama: Pengiriman Email Massal & Pembuatan Laporan CSV

**Situasi:**
Admin menekan tombol "Ekspor Laporan Penjualan & Kirim Pengumuman Promo" di dashboard. Ada 500 pelanggan yang harus dikirimi email dan sebuah file CSV laporan bulanan yang harus dirangkai. Jika dilakukan langsung di controller, halaman akan timeout. Kita pindahkan keduanya ke Queue.

### Tebak dulu
1. Mengapa saat menjalankan `GenerateMonthlyReportJob::dispatch($user, '2026-12')` di controller, file CSV belum langsung muncul di folder `storage/app/private/reports/` sebelum kita menjalankan `php artisan queue:work`?
2. Jika `GenerateMonthlyReportJob::dispatch(...)` dipanggil di dalam `DB::transaction()`, apa risiko yang bisa terjadi jika worker terlalu cepat mengambil job sebelum transaksi database di-commit?

> **Jawaban Tebak Dulu:**
> 1. Karena dengan `QUEUE_CONNECTION=database`, `dispatch()` hanya menulis satu baris tugas ke tabel `jobs`. Tugas baru benar-benar dieksekusi saat `php artisan queue:work` berjalan.
> 2. Worker bisa gagal menemukan data baru (misal Order ID baru) karena transaksi belum selesai di-commit! Solusinya: tambahkan `->afterCommit()` saat dispatch (`Job::dispatch(...)->afterCommit()`).

### Implementasi Lengkap

**Controller (`app/Http/Controllers/Admin/ReportController.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateMonthlyReportJob;
use App\Jobs\SendPromoEmailJob;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function export(Request $request): RedirectResponse
    {
        $month = $request->validate(['month' => ['required', 'date_format:Y-m']])['month'];

        GenerateMonthlyReportJob::dispatch($request->user(), $month);

        return back()->with('success', 'Laporan sedang dibuat di latar belakang. Cek beberapa saat lagi.');
    }

    public function blastPromo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string'],
        ]);

        // Ambil user per batch (chunk) agar RAM tidak meledak
        User::where('role', 'customer')
            ->select(['id', 'name', 'email'])
            ->chunkById(100, function ($customers) use ($validated) {
                foreach ($customers as $customer) {
                    SendPromoEmailJob::dispatch($customer, $validated['subject'], $validated['message']);
                }
            });

        return back()->with('success', 'Pengiriman email massal telah dimasukkan ke antrean.');
    }
}
```

**Job Kirim Email (`app/Jobs/SendPromoEmailJob.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\PromoBlastMail;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendPromoEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly User $customer,
        public readonly string $subjectLine,
        public readonly string $messageBody,
    ) {}

    public function handle(): void
    {
        Mail::to($this->customer->email)
            ->send(new PromoBlastMail($this->customer, $this->subjectLine, $this->messageBody));
    }
}
```

**Cara menjalankan:**
1. Pastikan `.env` memiliki `QUEUE_CONNECTION=database`.
2. Jalankan migrasi (`php artisan migrate`) agar tabel `jobs` dan `failed_jobs` ada.
3. Buka dua terminal:
   - Terminal 1: `php artisan serve`
   - Terminal 2: `php artisan queue:work --tries=3`

---

## 6. Cek di Browser / Terminal / Database

1. **Lihat antrean yang menunggu di PostgreSQL:**
   ```sql
   SELECT id, queue, attempts, available_at FROM jobs;
   ```
   Sebelum `queue:work` dijalankan, baris tugas akan terlihat di tabel `jobs`. Begitu worker memprosesnya, baris itu hilang.
2. **Pantau proses worker di Terminal 2:**
   ```text
   INFO  Processing jobs from the [default] queue.
   2026-12-13 10:15:01 App\Jobs\GenerateMonthlyReportJob ...... RUNNING
   2026-12-13 10:15:01 App\Jobs\GenerateMonthlyReportJob ...... 18.42ms DONE
   ```
3. **Jika ada error di Job:** Cek `storage/logs/laravel.log` dan jalankan `php artisan queue:failed`.

---

## 7. Kesalahan Umum

1. **Lupa me-restart `php artisan queue:work` setelah mengedit kode Job**
   - **Salah:** Mengubah logika di `handle()` lalu langsung menguji ulang tanpa restart worker.
   - **Gejala:** Worker tetap menjalankan kode versi lama yang tersimpan di memori PHP!
   - **Benar:** Tekan `Ctrl+C` dan jalankan ulang `php artisan queue:work` (atau gunakan `php artisan queue:restart` di script deployment).

2. **Mengirim ratusan ribu model ke Job atau lupa `chunkById()` saat blast email**
   - **Salah:** `foreach (User::all() as $user)` saat data ada 50.000 user.
   - **Gejala:** PHP kehabisan memori (`Allowed memory size exhausted`).
   - **Benar:** Gunakan `chunkById(100, ...)` agar Laravel mengambil 100 user per batch.

3. **Menaruh `QUEUE_CONNECTION=sync` di produksi**
   - **Salah:** Membiarkan `sync` karena malas menyalakan worker di server.
   - **Gejala:** Setiap kali kirim email atau ekspor laporan, request HTTP pengguna macet dan timeout.
   - **Benar:** Gunakan `database` atau `redis` dan jalankan worker dengan Supervisor.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Jangan pernah mengirim data rahasia mentah (seperti password atau nomor kartu kredit) sebagai argumen constructor Job, karena argumen Job disimpan dalam bentuk JSON/serialized di tabel `jobs` database. Cukup kirim ID atau model (`User $user`).
- **Keterkaitan:** Queue sering bekerja berpasangan dengan **Events dan Listeners** (materi **93** berikutnya). Misalnya saat `OrderCreated` terjadi, beberapa Listener (seperti kirim email dan notifikasi) bisa otomatis masuk ke Queue agar tidak memperlambat checkout.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi **Galeri Foto** yang mengompres/membuat *thumbnail* gambar ukuran besar setelah user mengunggah foto.

- **Level 1 (Mudah):** Buat Job `ProcessImageThumbnailJob` dengan `php artisan make:job` yang menerima `int $photoId` di constructor dan menulis log `"Memproses thumbnail foto #{$this->photoId}"` di `handle()`.
- **Level 2 (Sedang):** Atur `$tries = 3` dan `backoff()` mengembalikan `[5, 15, 30]`, lalu dispatch Job tersebut dengan jeda tunda 10 detik (`->delay(now()->addSeconds(10))`) dan pastikan hanya jalan setelah transaksi database commit (`->afterCommit()`).
- **Level 3 (Menantang):** Tanpa kerangka kode, buat method `failed(Throwable $exception): void` di dalam Job tersebut untuk mengubah kolom `status` foto di database menjadi `'failed'` jika semua percobaan retry habis, lalu uji dengan sengaja melempar Exception di `handle()`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Pastikan `implements ShouldQueue` ada di deklarasi class.
- Level 2: `ProcessImageThumbnailJob::dispatch($photo->id)->delay(now()->addSeconds(10))->afterCommit();`
- Level 3: Laravel otomatis memanggil method `public function failed(Throwable $exception): void` pada Job saat seluruh `$tries` gagal.

</details>

---

## 10. Cek Pemahaman

1. Mengapa proses lambat seperti pengiriman email massal dan pembuatan PDF tidak boleh dijalankan langsung di dalam Controller HTTP?
2. Apa perbedaan `QUEUE_CONNECTION=sync` dan `QUEUE_CONNECTION=database`?
3. Jelaskan dengan kata-katamu sendiri: apa fungsi tabel `failed_jobs` dan perintah `php artisan queue:retry`?
4. Mengapa kita perlu me-restart `php artisan queue:work` setiap kali mengubah kode Job atau melakukan deployment?
5. Apa fungsi `->afterCommit()` saat melakukan `dispatch()` dari dalam blok `DB::transaction()`?

---

## 11. Ringkasan Cepat

- Gunakan **Queue & Jobs** untuk memindahkan tugas lambat (email, PDF/CSV, pemrosesan file, webhook) ke latar belakang.
- Pakai `QUEUE_CONNECTION=database` untuk belajar/skala kecil-menengah, dan `redis` untuk skala besar.
- Buat job dengan `php artisan make:job`, jalankan worker dengan `php artisan queue:work`.
- Atur `$tries` dan `$backoff` agar tugas tahan terhadap gangguan jaringan sementara.
- Gunakan `php artisan queue:failed` dan `queue:retry` untuk memantau serta mengulang job yang gagal.
- Gunakan `->afterCommit()` jika Job di-dispatch dari dalam `DB::transaction()`.
- Di server produksi, gunakan **Supervisor** agar worker otomatis hidup kembali jika mati.
- **Materi berikutnya:** **93. Events dan Listeners** — memisahkan reaksi berantai ("setelah X terjadi, lakukan A, B, C") secara rapi tanpa mengotori Service utama.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1, 2, & 3 (`app/Jobs/ProcessImageThumbnailJob.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Photo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcessImageThumbnailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $photoId,
    ) {}

    public function backoff(): array
    {
        return [5, 15, 30];
    }

    public function handle(): void
    {
        Log::info("Memproses thumbnail foto #{$this->photoId}");
        // Logika resize gambar di sini...
    }

    public function failed(Throwable $exception): void
    {
        Photo::where('id', $this->photoId)->update(['status' => 'failed']);
        Log::error("Thumbnail foto #{$this->photoId} gagal total: {$exception->getMessage()}");
    }
}
```
**Dispatch (Level 2):**
```php
ProcessImageThumbnailJob::dispatch($photo->id)
    ->delay(now()->addSeconds(10))
    ->afterCommit();
```

</details>
