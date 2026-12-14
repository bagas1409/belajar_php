# 95. Testing

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13 (dengan **Pest** sebagai default testing framework modern di samping PHPUnit).

---

## 1. Gambaran Besar

Setiap kali kamu menambah fitur baru atau merapikan kode (*refactoring*), selalu ada rasa cemas: "Jangan-jangan perubahanku barusan merusak fitur registrasi atau checkout yang kemarin sudah jalan!" Menguji semuanya secara manual lewat browser dan Postman berulang kali sangat melelahkan dan sering ada skenario yang terlewat.

**Automated Testing** menyelesaikan masalah itu dengan menulis skrip pengujian yang bisa memverifikasi ratusan skenario—registrasi, validasi, otorisasi Policy, transaksi, antrean, hingga endpoint API—dalam hitungan detik lewat satu perintah. Kalau kamu tidak membiasakan menulis test untuk alur kritis, bug baru akan mudah lolos ke tangan pengguna setiap kali kamu melakukan update.

---

## 2. Analogi Dunia Nyata

Bayangkan **pemeriksaan kualitas (QC) otomatis di pabrik mobil sebelum mobil dikirim ke dealer**.

Daripada menyuruh mekanik mengendarai setiap mobil keliling kota satu per satu secara manual setiap kali ada penggantian baut, pabrik punya mesin uji otomatis: dalam 30 detik mesin menekan rem, menguji lampu, mengukur emisi, dan menyalakan alarm jika ada satu hal saja yang gagal.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Menguji satu komponen baut/per secara terpisah | **Unit Test** (`tests/Unit/...`) |
| Menguji satu alur penuh: klik daftar → tersimpan ke DB → kirim email | **Feature Test** (`tests/Feature/...`) |
| Membersihkan bengkel uji agar steril sebelum tes berikutnya | Trait **`RefreshDatabase`** |
| Boneka uji tabrakan pengganti pengemudi asli | **`Factory`** & **`actingAs($user)`** |
| Simulasi pengiriman email tanpa benar-benar mengirim email keluar | **`Mail::fake()`**, **`Queue::fake()`**, **`Event::fake()`** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / Pengujian Manual | Di Laravel 13 (Pest / PHPUnit) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| JS: Vitest / Jest (`test('...', () => { expect(...).toBe(...) })`) | Pest: `test('...', function () { expect(...)->toBe(...); });` | **SAMA persis gayanya!** Laravel modern memakai **Pest** sebagai default karena sintaksnya ringkas seperti Jest/Vitest (di atas fondasi PHPUnit). |
| Uji manual di Postman satu per satu | `$this->actingAs($user)->postJson('/api/v1/orders', ...)` | **BERBEDA:** Test berjalan otomatis dari terminal (`php artisan test`) dan bisa dijalankan berulang kali kapan saja. |
| Uji email dengan mengecek inbox sungguhan | `Mail::fake();` + `Mail::assertQueued(...)` | **MENJEBAK!** Jangan pernah mengirim email atau menagih kartu kredit sungguhan di dalam test; selalu gunakan `::fake()`. |

---

## 4. Konsep Inti, Langkah demi Langkah

### Pest vs PHPUnit di Laravel 13
Saat membuat proyek Laravel 13 baru, **Pest** sudah menjadi pilihan default modern (dan tetap bisa menjalankan test bergaya kelas **PHPUnit** biasa karena Pest dibangun di atas PHPUnit).
- Jalankan seluruh test:
  ```bash
  php artisan test
  ```
- Jalankan file test tertentu:
  ```bash
  php artisan test tests/Feature/OrderApiTest.php
  ```

### Database Testing Terpisah & `RefreshDatabase`
> **PERINGATAN PENTING:** `RefreshDatabase` menghapus dan memigrasi ulang seluruh tabel di database test! Jangan pernah mengarahkan konfigurasi test ke database development utama atau database produksi!

Di file `phpunit.xml` (atau buat `.env.testing`), atur database khusus test—misalnya PostgreSQL database bernama `belajar_testing` (atau SQLite `:memory:` untuk tes super cepat jika tidak memakai fitur khusus PostgreSQL):
```xml
<!-- phpunit.xml -->
<env name="APP_ENV" value="testing"/>
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="belajar_testing"/>
```
Di Pest (`tests/Pest.php`), kamu bisa mengaktifkan `RefreshDatabase` untuk seluruh folder `tests/Feature`:
```php
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');
```

### Unit Test vs Feature Test
- **Unit Test (`tests/Unit/`):** Menguji fungsi/kelas terisolasi tanpa database atau HTTP request (misalnya menguji `MembershipService::calculatePrice()`).
- **Feature Test (`tests/Feature/`):** Menguji alur lengkap dari HTTP route → middleware → controller → validasi → policy → database → response JSON/Blade. **Untuk aplikasi Laravel, 80–90% test kamu sebaiknya adalah Feature Test!**

### `actingAs`, `Sanctum::actingAs`, dan `::fake()`
- Untuk test route Web: `$this->actingAs($user)->get('/dashboard')`
- Untuk test route API Sanctum: `Sanctum::actingAs($user)` (dari `Laravel\Sanctum\Sanctum`)
- Untuk memalsukan antrean/event/email agar tidak benar-benar jalan saat test:
  ```php
  Queue::fake();
  Mail::fake();
  Event::fake([OrderCreated::class]);
  ```
  Lalu verifikasi apakah terpanggil:
  ```php
  Mail::assertQueued(OrderConfirmationMail::class);
  Queue::assertPushed(GenerateMonthlyReportJob::class);
  Event::assertDispatched(OrderCreated::class);
  ```

### Kebiasaan Test-First (TDD) Secara Konsep
*Test-Driven Development* (TDD) bekerja dengan siklus **Red → Green → Refactor**: tulis test yang gagal dulu (*Red*) sesuai spesifikasi fitur, tulis kode paling sederhana agar test lulus (*Green*), lalu rapikan kodenya (*Refactor*). Bahkan jika tidak selalu menulis test lebih dulu, membiasakan menulis test untuk setiap bug yang ditemukan memastikan bug itu tidak pernah kembali lagi.

---

## 5. Studi Kasus Utama: Menguji Registrasi, Pembuatan Pesanan, Policy, dan API

**Situasi:**
Kita ingin memastikan 4 hal penting di aplikasi toko online kita aman dan bebas bug: (1) user baru bisa registrasi lewat API dan mendapat token, (2) membuat pesanan mengurangi stok, mencatat transaksi ke database, dan memicu event `OrderCreated`, (3) validasi input kosong mengembalikan `422`, dan (4) user lain tidak bisa melihat pesanan milik orang lain (`403` anti-IDOR).

### Tebak dulu
1. Jika di dalam test kita menulis `Event::fake()`, apakah Listener yang mendengar `OrderCreated` (misalnya pengiriman email) akan ikut dijalankan?
2. Jika `Product::factory()->create(['stock' => 5])` dipanggil di dalam test yang memakai `RefreshDatabase`, apakah data produk itu masih ada di tabel setelah test selesai?

> **Jawaban Tebak Dulu:**
> 1. **Tidak.** `Event::fake()` mencegat event agar hanya dicatat di memori untuk diverifikasi lewat `Event::assertDispatched(...)` tanpa menjalankan Listener-nya.
> 2. **Tidak tersisa.** `RefreshDatabase` membungkus tiap test dalam transaksi database lalu melakukan rollback setelah test selesai, sehingga database selalu bersih untuk test berikutnya.

### Implementasi Lengkap (`tests/Feature/OrderFlowTest.php`)

```php
<?php

declare(strict_types=1);

use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;

test('user dapat mendaftar lewat API dan menerima token sanctum', function () {
    $response = $this->postJson('/api/v1/register', [
        'name' => 'Ani Wijaya',
        'email' => 'ani@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['message', 'user' => ['id', 'name', 'email'], 'token']);

    $this->assertDatabaseHas('users', [
        'email' => 'ani@example.com',
    ]);
});

test('registrasi gagal dengan status 422 jika email sudah terdaftar', function () {
    User::factory()->create(['email' => 'ani@example.com']);

    $response = $this->postJson('/api/v1/register', [
        'name' => 'Ani Lain',
        'email' => 'ani@example.com',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['email']);
});

test('user yang login dapat membuat pesanan, stok berkurang, dan event OrderCreated terpicu', function () {
    Event::fake([OrderCreated::class]);

    $user = User::factory()->create();
    $product = Product::factory()->create([
        'price' => 50_000,
        'stock' => 10,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/v1/orders', [
        'shipping_address' => 'Jl. Sudirman No. 5',
        'payment_method' => 'bank_transfer',
        'items' => [
            ['product_id' => $product->id, 'qty' => 2],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.total_amount', 100_000);

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'stock' => 8,
    ]);

    Event::assertDispatched(OrderCreated::class);
});

test('user lain dilarang melihat detail pesanan orang lain (anti IDOR)', function () {
    $pemilik = User::factory()->create();
    $orangLain = User::factory()->create();
    $order = Order::factory()->create(['user_id' => $pemilik->id]);

    Sanctum::actingAs($orangLain);

    $this->getJson("/api/v1/orders/{$order->id}")
        ->assertForbidden();
});
```

*(Catatan: Untuk membandingkan, jika menggunakan **PHPUnit** klasik, formatnya berupa class `OrderFlowTest extends TestCase` dengan method `public function test_user_can_register(): void`. Pest dan PHPUnit sama-sama dijalankan dengan `php artisan test`.)*

**Cara menjalankan:**
```bash
php artisan test
```

---

## 6. Cek di Browser / Terminal / Database

1. **Jalankan seluruh test di terminal:**
   ```bash
   php artisan test
   ```
   Output yang diharapkan:
   ```text
   PASS  Tests\Feature\OrderFlowTest
   ✓ user dapat mendaftar lewat API dan menerima token sanctum     0.18s
   ✓ registrasi gagal dengan status 422 jika email sudah terdaftar  0.04s
   ✓ user yang login dapat membuat pesanan, stok berkurang, dan ... 0.06s
   ✓ user lain dilarang melihat detail pesanan orang lain (anti IDOR) 0.03s

   Tests:    4 passed (11 assertions)
   Duration: 0.42s
   ```
2. **Debug jika ada test gagal:** Tambahkan `$response->dump()` tepat sebelum `->assert...()` untuk melihat isi persis JSON/HTML yang dikembalikan server!

---

## 7. Kesalahan Umum

1. **Memakai `DB_DATABASE` utama untuk testing**
   - **Salah:** Menjalankan `RefreshDatabase` saat `phpunit.xml` masih mengarah ke database lokal yang penuh data manual.
   - **Gejala:** Seluruh data latihan di database lokal tiba-tiba hilang terhapus!
   - **Benar:** Selalu siapkan database khusus `belajar_testing` di PostgreSQL dan atur di `phpunit.xml` atau `.env.testing`.

2. **Mengirim `post()` biasa alih-alih `postJson()` saat menguji API**
   - **Salah:** `$this->post('/api/v1/register', [])`
   - **Gejala:** Saat validasi gagal, Laravel me-redirect (`302`) alih-alih mengembalikan `422`, sehingga `assertUnprocessable()` gagal.
   - **Benar:** Gunakan `postJson()`, `getJson()`, `putJson()`, `deleteJson()` karena otomatis menyertakan header `Accept: application/json`.

3. **Memanggil `Event::fake()` tanpa argumen saat masih butuh Observer berjalan**
   - **Salah:** Memanggil `Event::fake();` (kosong) padahal model `Product` butuh `ProductObserver` untuk mengisi `slug` otomatis.
   - **Gejala:** `slug` bernilai `null` dan gagal disimpan ke PostgreSQL!
   - **Benar:** Sebutkan event spesifik yang ingin di-fake: `Event::fake([OrderCreated::class]);`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Test untuk **Policy / anti-IDOR** (`assertForbidden()`) adalah salah satu test paling bernilai tinggi. Setiap kali kamu membuat endpoint baru, biasakan langsung menulis 1 test yang memastikan user lain mendapat `403`.
- **Keterkaitan:** Sebelum kode dirilis ke server internet di materi berikutnya (**96. Deployment**), seluruh suite `php artisan test` wajib lulus 100% hijau sebagai gerbang terakhir sebelum aplikasi ditayangkan.

---

## 9. Latihan Bertingkat

**Kasus Baru:** API **Artikel Blog** (`/api/v1/articles`) dengan fitur buat artikel, validasi judul wajib diisi, dan otorisasi hapus hanya untuk pemilik.

- **Level 1 (Mudah):** Tulis Feature Test Pest yang memastikan tamu (belum login) yang memanggil `POST /api/v1/articles` mendapat status `401 Unauthorized` (`assertUnauthorized()`).
- **Level 2 (Sedang):** Tulis test bahwa user yang login mengirim `title` kosong mendapat `422` (`assertJsonValidationErrors(['title'])`), lalu jika valid mendapat `201` dan tersimpan di tabel `articles`.
- **Level 3 (Menantang):** Tanpa kerangka kode, tulis test anti-IDOR yang memastikan User B mendapat `403` saat mencoba `DELETE /api/v1/articles/{id}` milik User A, dan pastikan data artikel masih ada di database (`assertDatabaseHas`).

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: `$this->postJson('/api/v1/articles', [])->assertUnauthorized();`
- Level 2: Gunakan `Sanctum::actingAs($user)`.
- Level 3: Buat `$article = Article::factory()->create(['user_id' => $userA->id]);`, lalu `Sanctum::actingAs($userB);`, lalu `$this->deleteJson("/api/v1/articles/{$article->id}")->assertForbidden();`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara Unit Test dan Feature Test, dan mana yang paling banyak ditulis untuk aplikasi web Laravel?
2. Mengapa kita wajib memisahkan database di `phpunit.xml` / `.env.testing` saat memakai `RefreshDatabase`?
3. Jelaskan dengan kata-katamu sendiri: apa fungsi `Queue::fake()`, `Mail::fake()`, dan `Event::fake()` di dalam test?
4. Mengapa untuk menguji endpoint REST API kita harus memakai `postJson()` alih-alih `post()`?
5. Bagaimana cara memverifikasi secara otomatis bahwa fitur kita bebas dari celah IDOR menggunakan Pest?

---

## 11. Ringkasan Cepat

- Laravel 13 memakai **Pest** sebagai default testing modern (tetap kompatibel dengan **PHPUnit**); jalankan dengan `php artisan test`.
- Wajib gunakan database terpisah di `phpunit.xml` / `.env.testing` sebelum memakai `RefreshDatabase`.
- Gunakan `Factory` untuk membuat data dummy uji dan `Sanctum::actingAs($user)` / `$this->actingAs($user)` untuk simulasi login.
- Gunakan `postJson`/`getJson`/`deleteJson` untuk menguji endpoint API dan periksa dengan `assertCreated`, `assertUnprocessable`, `assertForbidden`, `assertDatabaseHas`.
- Gunakan `Queue::fake()`, `Mail::fake()`, dan `Event::fake([...])` agar test cepat dan tidak mengirim email/antrean sungguhan.
- Selalu tulis test anti-IDOR (`assertForbidden()`) untuk setiap endpoint yang mengakses data milik user.
- **Materi berikutnya:** **96. Deployment** — setelah seluruh test hijau, saatnya menayangkan aplikasi Laravel + PostgreSQL kamu ke server produksi yang aman di internet!

---

<details>
<summary>Kunci Jawaban Latihan</summary>

```php
<?php

use App\Models\Article;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Level 1
test('tamu tidak bisa membuat artikel', function () {
    $this->postJson('/api/v1/articles', ['title' => 'Test'])
        ->assertUnauthorized();
});

// Level 2
test('validasi judul wajib diisi dan artikel tersimpan jika valid', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/articles', ['title' => ''])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title']);

    $this->postJson('/api/v1/articles', [
        'title' => 'Belajar Pest di Laravel 13',
        'body' => 'Isi artikel lengkap.',
    ])->assertCreated();

    $this->assertDatabaseHas('articles', [
        'title' => 'Belajar Pest di Laravel 13',
        'user_id' => $user->id,
    ]);
});

// Level 3
test('user lain tidak bisa menghapus artikel milik orang lain', function () {
    $pemilik = User::factory()->create();
    $penyerang = User::factory()->create();
    $article = Article::factory()->create(['user_id' => $pemilik->id]);

    Sanctum::actingAs($penyerang);

    $this->deleteJson("/api/v1/articles/{$article->id}")
        ->assertForbidden();

    $this->assertDatabaseHas('articles', ['id' => $article->id]);
});
```

</details>
