# 98. Ujian Akhir: Standar Lulus Seluruh Roadmap PHP

> **Versi acuan:** PHP 8.6, PostgreSQL 19, Laravel 13 (Sanctum, API Resources, Pest, Blade + Tailwind + Alpine.js).

---

## Aturan Ujian Akhir

Selamat! Kamu telah sampai di garis finis roadmap PHP & Laravel. Di ujian akhir ini terdapat **3 tantangan membangun aplikasi Laravel dengan kasus BARU**, **TANPA kerangka kode**—hanya daftar kebutuhan layaknya proyek nyata dari klien atau dosen penguji skripsi.

Pilih **minimal 1 tantangan utama** untuk kamu bangun hingga tuntas (atau kerjakan ketiganya sebagai portofolio unggulan!). Jangan melihat contoh solusi pembanding sebelum kamu menyelesaikannya sendiri.

---

## 1. Tiga Tantangan Aplikasi Laravel (Tanpa Kerangka Kode)

### Tantangan A: Sistem Reservasi Ruangan Rapat Kampus (**RuangKu**)
**Daftar Kebutuhan:**
1. **Peran Pengguna:** `admin` (mengelola gedung & ruangan via Dashboard Blade) dan `dosen/mahasiswa` (memesan ruangan via Web atau REST API `/api/v1`).
2. **Entitas & Relasi:** `Building` → `Room` (kapasitas, fasilitas) → `Reservation` (`user_id`, `room_id`, `start_time`, `end_time`, `purpose`, `status`: `pending`/`approved`/`rejected`).
3. **Aturan Bisnis Kritis (Service + Transaction):**
   - Tidak boleh ada dua reservasi yang jadwalnya **bentrok** pada ruangan yang sama (`DB::transaction()` + `lockForUpdate()` pada baris `Room` sebelum cek bentrok jadwal).
   - Validasi `end_time` harus setelah `start_time`.
4. **Otorisasi & Performa:**
   - Hanya `admin` yang boleh menyetujui/menolak reservasi (`Gate`/`Policy`).
   - Pemesan hanya boleh membatalkan reservasi miliknya sendiri (anti-IDOR).
   - Daftar ruangan aktif di-cache (`Cache::remember`) dan otomatis dibersihkan saat admin mengubah data ruangan.
5. **Background & Testing:**
   - Saat reservasi disetujui, picu Event `ReservationApproved` yang mengirim email notifikasi lewat Queue.
   - Minimal 4 Feature Test Pest (booking sukses, gagal karena jadwal bentrok `422`, anti-IDOR `403`, dan `Event::fake()`).

---

### Tantangan B: Toko Buku Digital dengan Keranjang & Pembayaran Tiruan (**PustakaKita**)
**Daftar Kebutuhan:**
1. **Dashboard Admin (Blade + Tailwind + Alpine.js):** CRUD `Category` & `Book` (judul, penulis, harga, stok, cover upload aman ke `storage/app/public`), lengkap dengan pencarian (`ILIKE` PostgreSQL), pagination, dan modal konfirmasi hapus Alpine.js.
2. **REST API (`/api/v1`) untuk React / Expo:**
   - Auth Sanctum (`register`, `login`, `me`, `logout`).
   - Katalog buku dengan `BookResource` (`whenLoaded('category')`, sembunyikan kolom internal seperti `wholesale_cost`).
   - Endpoint checkout menerima array `items: [{ book_id, qty }]`.
3. **Aturan Bisnis Kritis:**
   - Gunakan `CheckoutService` + `DB::transaction()` + `lockForUpdate()` pada setiap buku yang dibeli (urutkan `book_id` untuk cegah deadlock).
   - Harga total **wajib** dihitung dari database server, bukan dari input JSON client.
4. **Background & Testing:**
   - Buat Job `GenerateInvoicePdfJob` (atau CSV) dan kirim email konfirmasi pesanan lewat antrean setelah transaksi commit.
   - Uji seluruh alur checkout, stok habis (`422`), dan otorisasi riwayat pesanan (`403` jika milik user lain) dengan Pest.

---

### Tantangan C: Sistem Absensi & Pengajuan Cuti Karyawan (**HadirPro**)
**Daftar Kebutuhan:**
1. **Multi-role & Dashboard:** `hr_admin` mengelola data `Department` dan `Employee` lewat Dashboard Blade responsif; `employee` melakukan check-in/check-out harian dan mengajukan cuti lewat REST API (`/api/v1`).
2. **Entitas & Relasi:** `Department`, `User`, `Attendance` (`user_id`, `date`, `check_in_at`, `check_out_at`), `LeaveRequest` (`user_id`, `start_date`, `end_date`, `days_count`, `reason`, `status`).
3. **Aturan Bisnis Kritis:**
   - Satu karyawan hanya boleh memiliki 1 record absensi per tanggal (pasang `unique(['user_id', 'date'])` di PostgreSQL).
   - Saat `hr_admin` menyetujui `LeaveRequest`, potong `annual_leave_quota` milik karyawan di dalam `DB::transaction()` + `lockForUpdate()`, dan pastikan kuota tidak boleh minus.
4. **Otorisasi, Cache, & Testing:**
   - `LeaveRequestPolicy` memastikan karyawan hanya bisa melihat/membatalkan pengajuan cutinya sendiri (anti-IDOR), sedangkan `hr_admin` bisa melihat dan menyetujui semua pengajuan.
   - Cache rekap statistik kehadiran bulanan per departemen.
   - Tulis Feature Test Pest untuk: check-in 2x di hari yang sama ditolak, kuota cuti terpotong saat disetujui, dan uji anti-IDOR.

---

## 2. Rubrik Penilaian Standar Lulus

Gunakan rubrik berikut untuk menilai hasil kerjamu secara jujur (skor maksimal 100; **standar lulus minimal 80**):

| Kriteria Penilaian | Bobot | Indikator Lulus |
| :--- | :---: | :--- |
| **1. Arsitektur & Service Layer** | 10 | Controller tipis; logika bisnis kompleks (booking/checkout/cuti) berada di `app/Services/` tanpa objek HTTP `Request`. |
| **2. Migration & Relasi PostgreSQL** | 10 | Foreign key, `unique` constraint, `casts()`, dan relasi Eloquent (`hasMany`, `belongsTo`, dll.) tepat. |
| **3. Validasi Input** | 10 | Memakai Form Request / validasi server lengkap; API mengembalikan `422` konsisten per kolom. |
| **4. Otorisasi & Anti-IDOR** | 15 | Seluruh resource milik user dilindungi `Policy` (`$this->authorize` / `->can()`); tidak ada celah IDOR. |
| **5. Bebas N+1 Query** | 10 | `Model::preventLazyLoading(! app()->isProduction())` aktif dan lolos; memakai `with()`, `load()`, `whenLoaded()`. |
| **6. Database Transaction & Concurrency** | 15 | Operasi saldo/stok/jadwal memakai `DB::transaction()` + `lockForUpdate()` yang benar. |
| **7. REST API & API Resources** | 10 | Sanctum token berfungsi, status code tepat (`200/201/204/401/403/404/422`), tidak membocorkan model mentah. |
| **8. Automated Testing (Pest)** | 10 | Minimal 4–5 Feature Test mencakup alur sukses, gagal validasi, dan anti-IDOR (`php artisan test` hijau semua). |
| **9. Keamanan & Konfigurasi Produksi** | 5 | `.env` di `.gitignore`, `.env.example` tersedia, tidak ada `env()` di luar `config/`, ada panduan/checklist produksi. |
| **10. Tampilan Blade Responsif** | 5 | Dashboard admin memakai Layout/Component Blade, Tailwind responsif, `@csrf`, dan modal/interaktivitas Alpine.js. |

---

## 3. Contoh Solusi Pembanding (Ringkasan Kunci Tantangan A: **RuangKu**)

Gunakan ini **hanya sebagai pembanding** setelah kamu selesai membangun aplikasimu sendiri:

1. **Cek Bentrok Jadwal Aman Race Condition (`app/Services/ReservationService.php`):**
   ```php
   public function create(User $user, int $roomId, Carbon $start, Carbon $end, string $purpose): Reservation
   {
       if ($end->lte($start)) {
           throw new DomainException('Waktu selesai harus setelah waktu mulai.');
       }

       return DB::transaction(function () use ($user, $roomId, $start, $end, $purpose): Reservation {
           // Kunci baris Room agar tidak ada 2 request mengecek bentrok jadwal di waktu yang sama!
           $room = Room::lockForUpdate()->findOrFail($roomId);

           $hasConflict = Reservation::where('room_id', $room->id)
               ->whereIn('status', ['pending', 'approved'])
               ->where(function ($q) use ($start, $end) {
                   $q->where('start_time', '<', $end)
                     ->where('end_time', '>', $start);
               })
               ->exists();

           if ($hasConflict) {
               throw new DomainException('Ruangan sudah dipesan pada rentang waktu tersebut.');
           }

           return Reservation::create([
               'user_id' => $user->id,
               'room_id' => $room->id,
               'start_time' => $start,
               'end_time' => $end,
               'purpose' => $purpose,
               'status' => 'pending',
           ]);
       }, attempts: 3);
   }
   ```
   *(Rumus bentrok interval waktu: dua rentang `[start1, end1]` dan `[start2, end2]` saling tumpang tindih jika `start1 < end2` DAN `end1 > start2`.)*

2. **Policy Anti-IDOR (`ReservationPolicy.php`):**
   - `view` / `cancel`: `$user->id === $reservation->user_id || $user->role === 'admin'`.
   - `approve`: `$user->role === 'admin'`.

3. **Test Pest Kunci (`ReservationTest.php`):**
   - Buat 1 reservasi pukul `09:00 - 11:00`, lalu uji `postJson` baru pukul `10:00 - 12:00` → pastikan status `422`!
   - Uji `DELETE /api/v1/reservations/{id}` oleh user lain → pastikan `403 Forbidden`.

---

## 4. Penutup Akhir Roadmap PHP & Laravel

### Rangkuman Perjalananmu (Fase 1 sampai Fase 8)
Kamu memulai perjalanan ini dari nol—mungkin belum pernah menyentuh satu baris PHP pun:
- **Fase 1–2 (PHP Fundamental & Intermediate):** Mengenal cara kerja server, sintaks dasar, array, fungsi, form handling, validasi, dan manipulasi file.
- **Fase 3 (PHP OOP):** Menguasai class, object, encapsulation, inheritance, polymorphism, interface, namespace, dan PSR-4 autoload.
- **Fase 4–5 (PostgreSQL & PHP Web):** Menulis query SQL aman dengan PDO Prepared Statements, memahami session, password hashing, upload file, hingga membangun pola MVC dari nol.
- **Fase 6–7 (Laravel Fundamentals & Frontend):** Membangun fitur cepat dengan Migration, Eloquent, Form Request, Auth, Blade Components, Tailwind CSS, dan Alpine.js.
- **Fase 8 (Advanced Laravel):** Menguasai Eloquent Relationships bebas N+1, Service Layer, Policies anti-IDOR, REST API Sanctum + API Resources, Database Transactions + `lockForUpdate`, Queue & Jobs, Events & Listeners, Caching, Automated Testing dengan Pest, hingga siap Deployment ke server produksi!

### Daftar Periksa "Standar Lulus" Seluruh Roadmap
- [ ] Bisa membangun aplikasi Laravel + PostgreSQL dari nol tanpa bergantung pada starter kit ajaib.
- [ ] Paham membedakan kapan memakai Blade (SSR) dan kapan membuka REST API Sanctum untuk React / Expo.
- [ ] Selalu menerapkan pertahanan keamanan dasar secara otomatis di kepala: Prepared Statement/Eloquent (anti-SQLi), `{{ }}` (anti-XSS), `@csrf` (anti-CSRF), `Policy` (anti-IDOR), `APP_DEBUG=false` di produksi.
- [ ] Mampu mendeteksi dan memperbaiki masalah performa klasik (N+1 query, tugas lambat di request, query berulang tanpa cache).
- [ ] Terbiasa menulis test otomatis (`php artisan test`) untuk alur bisnis paling kritis.

### Kesalahan yang Paling Sering Terjadi di Proyek Nyata
1. Terlalu cepat memakai library tambahan yang rumit sebelum memahami alur dasar Request → Controller → Service → Model.
2. Mengabaikan *race condition* pada stok/saldo dan baru sadar setelah data di database minus.
3. Meng-upload aplikasi ke server produksi dengan `APP_DEBUG=true` dan `php artisan serve`.

### Langkah Lanjut Setelah Lulus
1. **Integrasikan dengan Frontend:** Hubungkan REST API Laravel yang baru kamu bangun di Fase 8 ini dengan aplikasi web **React (TanStack Query + Axios)** atau aplikasi mobile **Expo** untuk menjadi proyek portofolio full-stack unggulan atau tugas akhir/skripsi.
2. **Publikasikan ke GitHub & Server:** Tulis `README.md` yang rapi, sertakan screenshot dashboard, link Postman Collection, dan deploy versi live-nya agar bisa langsung dilihat oleh dosen atau rekruter.

Selamat atas ketekunanmu menuntaskan seluruh 98 materi di roadmap ini. Selamat berkarya dan membangun aplikasi hebat!
