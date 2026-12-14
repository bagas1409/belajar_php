# 91. Database Transactions

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Bayangkan proses transfer saldo Rp 500.000 dari Dompet A ke Dompet B. Ada dua query: mengurangi saldo Dompet A, lalu menambah saldo Dompet B. Apa yang terjadi jika pengurangan saldo A berhasil, tetapi tepat sebelum menambah saldo B listrik server mati atau database error? Saldo A hilang, saldo B tidak bertambah!

Masalah kedua yang lebih licik adalah **race condition**: dua request datang di milidetik yang persis sama saat stok barang sisa 1, dan keduanya mengira stok masih 1 sehingga stok terjual jadi `-1`! **Database Transaction** dan **Pessimistic Locking (`lockForUpdate`)** menyelesaikan kedua masalah ini agar data keuangan dan stok selalu akurat 100%.

---

## 2. Analogi Dunia Nyata

Bayangkan **loket teller bank dengan bilik kaca tertutup**.

Saat kamu mau mentransfer uang dari rekening A ke rekening B, teller tidak langsung menyerahkan uang di tengah jalan. Semua catatan transfer dimasukkan ke dalam satu amplop tertutup: kalau di tengah proses ternyata rekening B dibekukan, seluruh isi amplop dibatalkan (**Rollback**) dan saldo A utuh kembali. Selain itu, selama teller mengurus rekening A, buku tabungan A dikunci di meja teller (**`lockForUpdate`**) agar teller lain di sebelah tidak bisa menarik uang dari rekening yang sama di detik yang sama.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Satu amplop proses: berhasil semua atau batal semua | **Atomicity** (`DB::transaction`) |
| Membatalkan seluruh amplop karena ada 1 langkah gagal | **Rollback** otomatis saat terjadi Exception |
| Mengesahkan amplop ke buku besar bank | **Commit** saat closure selesai tanpa error |
| Mengunci buku tabungan di meja agar teller lain menunggu giliran | **Pessimistic Locking** (`lockForUpdate()`) |
| Dua teller menarik saldo terakhir di milidetik yang sama | **Race Condition** |
| Nomor resi unik agar klik tombol 2x tidak transfer 2x | **Idempotency Key** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 4 (PostgreSQL Manual) | Di Laravel (Eloquent & `DB` Facade) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| `BEGIN; ... COMMIT;` / `ROLLBACK;` | `DB::transaction(function () { ... });` | **BERBEDA:** `DB::transaction()` otomatis melakukan `COMMIT` jika sukses dan `ROLLBACK` jika ada Exception. Jauh lebih aman dari `DB::beginTransaction()` manual! |
| `SELECT ... FOR UPDATE` | `Wallet::lockForUpdate()->findOrFail($id)` | **SAMA:** Wajib dijalankan **di dalam** blok `DB::transaction()`, jika di luar maka lock langsung lepas seketika! |
| Double-click submit di Frontend (`disabled={isLoading}`) | `Idempotency-Key` di backend | **MENJEBAK!** Mematikan tombol di React hanya mencegah klik tidak sengaja, tapi jaringan lambat/retry mobile tetap bisa mengirim 2 request identik ke server. |

---

## 4. Konsep Inti, Langkah demi Langkah

### `DB::transaction()` dan Rollback Otomatis
Gunakan `DB::transaction(Closure $callback, int $attempts = 1)`:

```php
use Illuminate\Support\Facades\DB;

DB::transaction(function () use ($fromId, $toId, $amount) {
    // 1. Semua query di sini berada dalam satu transaksi PostgreSQL
    // 2. Jika ada Exception dilempar di baris mana pun, SEMUA query di atasnya dibatalkan (ROLLBACK)
    // 3. Jika sampai akhir tanpa error, semua disimpan permanen (COMMIT)
});
```
> **Aturan emas:** Jangan pernah menangkap Exception di dalam `DB::transaction()` tanpa melemparnya kembali (`throw $e`), karena kalau kamu menelan exception-nya di dalam closure, Laravel mengira proses berhasil dan tetap melakukan `COMMIT`!

### Memperagakan Race Condition (Tanpa Lock vs Dengan `lockForUpdate`)
Misalnya stok tiket konser tinggal **1**. Dua pembeli (User A dan User B) menekan tombol beli di saat bersamaan:

**Tanpa `lockForUpdate()` (BERBAHAYA):**
1. Request A membaca `stock` → hasilnya `1` (cukup!).
2. Di milidetik yang sama, sebelum A sempat menyimpan, Request B juga membaca `stock` → hasilnya masih `1` (cukup!).
3. Request A mengurangi stok (`1 - 1 = 0`).
4. Request B juga mengurangi stok (`0 - 1 = -1` atau malah menimpa menjadi `0`!). **Dua orang berhasil membeli 1 tiket yang sama!**

**Dengan `lockForUpdate()` (AMAN):**
1. Request A masuk `DB::transaction()`, menjalankan `Ticket::lockForUpdate()->findOrFail($id)`. PostgreSQL mengunci baris tiket tersebut.
2. Request B masuk `DB::transaction()`, mencoba menjalankan `lockForUpdate()` pada baris yang sama. PostgreSQL menahan Request B (menunggu) sampai Request A selesai `COMMIT`.
3. Request A selesai mengubah stok jadi `0` dan `COMMIT`.
4. Barulah Request B boleh membaca baris tersebut: stok sekarang terbaca `0` → Request B langsung melempar `DomainException('Tiket habis!')` dan batal!

### Deadlock dan Retry Otomatis
**Deadlock** terjadi ketika Request 1 mengunci Dompet A dan menunggu Dompet B, sementara di saat bersamaan Request 2 mengunci Dompet B dan menunggu Dompet A. Keduanya saling menunggu selamanya sampai PostgreSQL memutus salah satunya dengan error deadlock.

Dua cara mengatasinya di Laravel:
1. **Retry otomatis:** Beri parameter kedua pada `DB::transaction(..., attempts: 3)` agar Laravel otomatis mengulang transaksi jika terjadi deadlock.
2. **Urutkan penguncian ID (mencegah deadlock sejak awal):** Saat mengunci 2 baris (Dompet A dan Dompet B), selalu kunci dari ID terkecil dulu (`min($fromId, $toId)` lalu `max($fromId, $toId)`).

### Konsep Idempotensi (Idempotency Key)
Bagaimana jika koneksi internet HP Expo terputus tepat setelah server memproses transfer, lalu aplikasi mobile mengirim ulang request yang sama? Server harus tahu itu adalah retry dari aksi yang sama, bukan transfer baru!

Caranya: Client mengirim header `Idempotency-Key: uuid-v4-unik` pada setiap aksi pembayaran/transfer. Server menyimpan key tersebut di tabel `idempotency_keys` (dengan `unique` constraint) di dalam `DB::transaction` yang sama. Jika key sudah pernah diproses, server langsung mengembalikan hasil yang tersimpan tanpa memotong saldo lagi.

---

## 5. Studi Kasus Utama: Transfer Saldo Antar Dompet

**Situasi:**
Kita membuat fitur **transfer saldo antar dompet** (`Wallet`). Aturan: pengirim harus punya saldo cukup, tidak boleh transfer ke dompet sendiri, nominal harus positif, dan sistem harus kebal terhadap *race condition* maupun *deadlock* jika dua orang saling transfer di detik yang sama.

### Tebak dulu
1. Jika kita menulis `Wallet::lockForUpdate()->find($id)` di **luar** `DB::transaction()`, apakah baris tersebut tetap terkunci sampai controller selesai?
2. Dalam skenario A transfer ke B dan B transfer ke A di milidetik yang sama, bagaimana cara mengurutkan `lockForUpdate()` agar tidak pernah terjadi deadlock?

> **Jawaban Tebak Dulu:**
> 1. **Tidak!** Di PostgreSQL, lock `FOR UPDATE` otomatis dilepas segera setelah statement/transaksi berakhir. Jika di luar transaksi, lock-nya langsung lepas detik itu juga.
> 2. Kunci kedua dompet berdasarkan urutan ID terkecil ke terbesar (`sort([$fromId, $toId])`), sehingga kedua request selalu mengantre di pintu yang sama.

### Implementasi Lengkap

**Service Transfer (`app/Services/WalletTransferService.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Transaction;
use App\Models\Wallet;
use DomainException;
use Illuminate\Support\Facades\DB;

class WalletTransferService
{
    public function transfer(int $fromWalletId, int $toWalletId, int $amount): Transaction
    {
        if ($amount <= 0) {
            throw new DomainException('Nominal transfer harus lebih dari 0.');
        }

        if ($fromWalletId === $toWalletId) {
            throw new DomainException('Tidak dapat mentransfer ke dompet yang sama.');
        }

        // Parameter ke-2 (3): otomatis retry hingga 3x jika terjadi deadlock
        return DB::transaction(function () use ($fromWalletId, $toWalletId, $amount): Transaction {
            // Urutkan ID terkecil dulu untuk mencegah deadlock
            $orderedIds = [$fromWalletId, $toWalletId];
            sort($orderedIds);

            $wallets = Wallet::whereIn('id', $orderedIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $sender = $wallets->get($fromWalletId);
            $receiver = $wallets->get($toWalletId);

            if (! $sender || ! $receiver) {
                throw new DomainException('Dompet pengirim atau penerima tidak ditemukan.');
            }

            if ($sender->balance < $amount) {
                throw new DomainException('Saldo tidak mencukupi.');
            }

            $sender->decrement('balance', $amount);
            $receiver->increment('balance', $amount);

            return Transaction::create([
                'from_wallet_id' => $sender->id,
                'to_wallet_id' => $receiver->id,
                'amount' => $amount,
                'status' => 'completed',
            ]);
        }, attempts: 3);
    }
}
```
Penjelasan baris per baris:
- `sort($orderedIds)` + `->orderBy('id')` memastikan PostgreSQL selalu mengunci baris dengan ID lebih kecil terlebih dahulu, menghilangkan risiko deadlock.
- `->lockForUpdate()` mengunci kedua baris dompet hingga transaksi selesai.
- `->keyBy('id')` mempermudah pengambilan `$wallets->get($fromWalletId)` tanpa loop.
- `attempts: 3` memberi jaring pengaman retry otomatis jika ada deadlock dari query lain.

---

## 6. Cek di Browser / Terminal / Database

1. **Uji `DB::transaction` di `php artisan tinker`:**
   ```php
   $service = app(\App\Services\WalletTransferService::class);
   // Misal saldo wallet 1 adalah 100.000, coba transfer 500.000:
   try {
       $service->transfer(1, 2, 500_000);
   } catch (\DomainException $e) {
       echo $e->getMessage(); // Saldo tidak mencukupi.
   }
   ```
   Cek saldo di database: kedua wallet tetap utuh.
2. **Simulasi Race Condition di terminal (2 proses paralel):**
   Kamu bisa mengetes endpoint transfer/pembelian stok dengan 2 request bersamaan (misal lewat Postman Runner atau `curl` paralel di dua tab terminal) dan memastikan total saldo seluruh dompet di PostgreSQL tetap sama:
   ```sql
   SELECT SUM(balance) FROM wallets;
   ```
   Jika `SUM(balance)` berubah setelah ribuan transfer paralel, berarti ada celah *race condition*.

---

## 7. Kesalahan Umum

1. **Memakai `DB::beginTransaction()` manual tapi lupa `DB::rollBack()` di blok `catch`**
   - **Salah:** Menulis `DB::beginTransaction()` lalu terjadi error sebelum `DB::commit()` tanpa `try-catch`.
   - **Gejala:** Koneksi database menggantung dengan transaksi terbuka yang mengunci tabel lain.
   - **Benar:** Selalu gunakan `DB::transaction(function () { ... })` agar commit dan rollback ditangani otomatis.

2. **Menangkap Exception di dalam `DB::transaction()` tanpa melempar ulang**
   - **Salah:**
     ```php
     DB::transaction(function () {
         try {
             $sender->decrement('balance', 100);
             throw new Exception('Gagal!');
         } catch (Exception $e) {
             Log::error($e->getMessage()); // Ditelan!
         }
     });
     ```
   - **Gejala:** Saldo `$sender` tetap berkurang permanen karena Laravel tidak melihat exception keluar dari closure!
   - **Benar:** Jangan tangkap exception di dalam closure (biarkan keluar, tangkap di luar `DB::transaction`), atau panggil `throw $e;` di dalam `catch`.

3. **Mengirim email atau HTTP call pihak ketiga yang lambat di dalam `DB::transaction()`**
   - **Salah:** Memanggil `Mail::send(...)` atau API eksternal di dalam blok transaksi yang sedang memegang `lockForUpdate()`.
   - **Gejala:** Baris database terkunci selama 3–5 detik menunggu server email, menyebabkan antrean request lain macet (*timeout*).
   - **Benar:** Taruh pengiriman email/notifikasi **di luar** `DB::transaction()` atau kirim ke Queue (`afterCommit()`).

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Dalam sistem keuangan, *race condition* sering dieksploitasi oleh penyerang menggunakan skrip otomatis yang mengirim 20 request penarikan saldo dalam 10 milidetik untuk menguras saldo melebihi batas. `DB::transaction` + `lockForUpdate()` menutup celah tersebut di level database.
- **Keterkaitan:** Tadi kita menyebut bahwa pengiriman email atau tugas berat jangan ditaruh di dalam transaksi yang mengunci baris database. Di materi berikutnya (**92. Queue dan Jobs**), kita akan belajar cara melempar tugas lambat ke latar belakang dengan aman (termasuk opsi `afterCommit`).

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Pemesanan Kursi Bioskop** (`Seat`: `id`, `seat_number`, `is_booked` boolean; `Booking`: `id`, `user_id`, `seat_id`).

- **Level 1 (Mudah):** Buat `BookingService::book(int $userId, int $seatId)` menggunakan `DB::transaction()` yang mengecek `if ($seat->is_booked)` → lempar `DomainException`.
- **Level 2 (Sedang):** Tambahkan `lockForUpdate()` saat mengambil `$seat` agar dua penonton yang mengklik kursi `A1` di detik yang sama tidak mendapatkan kursi yang sama.
- **Level 3 (Menantang):** Tanpa kerangka kode, perluas method tersebut agar bisa memesan **banyak kursi sekaligus** (`array $seatIds`), mengunci seluruh kursi yang diminta berurutan berdasarkan `id`, memastikan semua kursi tersedia sebelum mengubah statusnya menjadi `is_booked = true` (jika 1 kursi saja sudah terisi, batalkan semua), dan buat retry `attempts: 3`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Gunakan `DB::transaction(function () use (...) { ... });`.
- Level 2: `$seat = Seat::lockForUpdate()->findOrFail($seatId);`
- Level 3: Gunakan `Seat::whereIn('id', $seatIds)->orderBy('id')->lockForUpdate()->get();` lalu cek `if ($seats->contains('is_booked', true))`.

</details>

---

## 10. Cek Pemahaman

1. Apa arti sifat *atomicity* dalam transaksi database?
2. Mengapa `lockForUpdate()` tidak berguna jika dipanggil di luar blok `DB::transaction()`?
3. Jelaskan dengan kata-katamu sendiri: bagaimana *race condition* terjadi pada stok barang sisa 1, dan bagaimana `lockForUpdate()` mencegahnya?
4. Apa yang terjadi jika kamu menangkap `Exception` di dalam `DB::transaction()` dan tidak melemparnya ulang?
5. Mengapa kita tidak boleh memanggil layanan eksternal yang lambat (seperti mengirim email SMTP) di dalam blok transaksi yang sedang mengunci baris database?

---

## 11. Ringkasan Cepat

- Gunakan `DB::transaction(fn () => ..., attempts: 3)` untuk memastikan semua query sukses bersama atau rollback bersama.
- Jangan menelan Exception di dalam `DB::transaction()` jika ingin rollback berjalan.
- Pakai `lockForUpdate()` di dalam transaksi untuk menghentikan *race condition* pada saldo atau stok terakhir.
- Urutkan penguncian beberapa baris berdasarkan `id` terkecil ke terbesar untuk mencegah *deadlock*.
- Jaga agar transaksi database singkat: jangan taruh pengiriman email atau HTTP call lambat di dalamnya.
- Gunakan konsep `Idempotency-Key` pada API pembayaran agar retry jaringan tidak memproses transaksi dua kali.
- **Materi berikutnya:** **92. Queue dan Jobs** — tempat yang tepat untuk menjalankan tugas lambat (seperti kirim email dan buat PDF) di luar request dan transaksi database.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1 & 2:**
```php
public function book(int $userId, int $seatId): Booking
{
    return DB::transaction(function () use ($userId, $seatId): Booking {
        $seat = Seat::lockForUpdate()->findOrFail($seatId);

        if ($seat->is_booked) {
            throw new DomainException("Kursi {$seat->seat_number} sudah dipesan.");
        }

        $seat->update(['is_booked' => true]);

        return Booking::create([
            'user_id' => $userId,
            'seat_id' => $seat->id,
        ]);
    });
}
```

**Level 3:**
```php
public function bookMultiple(int $userId, array $seatIds): Collection
{
    sort($seatIds);

    return DB::transaction(function () use ($userId, $seatIds): Collection {
        $seats = Seat::whereIn('id', $seatIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($seats->count() !== count(array_unique($seatIds))) {
            throw new DomainException('Sebagian kursi tidak ditemukan.');
        }

        if ($seats->contains('is_booked', true)) {
            throw new DomainException('Salah satu kursi sudah dipesan orang lain.');
        }

        Seat::whereIn('id', $seatIds)->update(['is_booked' => true]);

        return $seats->map(fn (Seat $seat) => Booking::create([
            'user_id' => $userId,
            'seat_id' => $seat->id,
        ]));
    }, attempts: 3);
}
```

</details>
