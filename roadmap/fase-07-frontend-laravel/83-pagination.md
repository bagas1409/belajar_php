# 83. Pagination

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, PHP 8.4+, PostgreSQL, Tailwind CSS v4.

---

## 1. Gambaran Besar

Saat aplikasi masih baru dengan 10 data, memanggil `->get()` di controller terasa baik-baik saja. Namun begitu tabel transaksi berisi 50.000 baris, `->get()` akan memaksa PHP dan PostgreSQL menarik puluhan ribu objek sekaligus ke memori hingga server lambat atau kehabisan RAM, sementara browser membeku merender ribuan baris HTML.

Pagination memecah data besar menjadi halaman-halaman kecil (misal 15 baris per halaman) langsung di level query database. Laravel menyediakan tiga jenis pagination (`paginate`, `simplePaginate`, `cursorPaginate`), tombol navigasi siap pakai bertema Tailwind, serta `withQueryString()` agar filter pencarian tidak hilang saat user berpindah ke halaman 2.

---

## 2. Analogi Dunia Nyata

Bayangkan **kamus tebal 2.000 halaman**:
- **`get()`**: Kamu menyuruh asisten menyalin seluruh isi kamus ke meja sekaligus — meja langsung penuh dan lambat.
- **`paginate(15)`**: Kamu membaca 15 kata per halaman, tahu persis total jumlah halaman (*Halaman 3 dari 120*), dan bisa melompat ke halaman mana saja.
- **`simplePaginate(15)`**: Kamu hanya punya tombol **"Sebelumnya"** dan **"Berikutnya"** tanpa perlu menghitung total halaman (jauh lebih cepat untuk data ratusan ribu baris).
- **`cursorPaginate(15)`**: Seperti memberi **pembatas buku (bookmark)** pada baris terakhir yang baru dibaca — super cepat untuk tabel jutaan baris atau *infinite scroll* karena database tidak perlu menghitung `OFFSET` dari awal.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Membaca 15 baris dengan nomor halaman lengkap | `->paginate(15)` (menjalankan `LIMIT/OFFSET` + `COUNT(*)`) |
| Hanya tombol Sebelumnya / Berikutnya | `->simplePaginate(15)` (tanpa query `COUNT(*)`) |
| Pembatas buku untuk tabel jutaan baris | `->cursorPaginate(15)` (memakai `WHERE id > cursor`) |
| Membawa catatan filter ke halaman 2 | `->withQueryString()` |
| Tampilan tombol halaman bergaya Tailwind | `{{ $items->links() }}` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di SQL Manual (Fase 4) / REST API | Di Laravel Eloquent + Blade | Status & Catatan |
| :--- | :--- | :--- |
| SQL: `LIMIT 15 OFFSET 30` (Fase 4) | Eloquent: `->paginate(15)` | **SAMA** di balik layar (`skip`/`take` atau `LIMIT`/`OFFSET`), tetapi Laravel otomatis membaca `?page=3` dan membuat link halaman. |
| Mengembalikan `data`, `meta`, `links` di REST API | Di Blade: `{{ $items->links() }}`; di API (Fase 8): `return ItemResource::collection($items)` | **SAMA** objek `Paginator`-nya; di Blade dirender jadi HTML, di API jadi JSON. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Memilih `paginate()`, `simplePaginate()`, atau `cursorPaginate()`

| Metode | Query SQL yang Dijalankan | Kelebihan & Kekurangan | Kapan Dipakai? |
| :--- | :--- | :--- | :--- |
| `paginate(15)` | `SELECT ... LIMIT 15 OFFSET ...` **+** `SELECT COUNT(*)` | Menampilkan nomor halaman `1, 2, 3 ...` dan total data (`total()`). Agak berat jika tabel jutaan baris karena `COUNT(*)`. | Dashboard admin standar (ribuan–puluhan ribu baris). |
| `simplePaginate(15)` | `SELECT ... LIMIT 16 OFFSET ...` (tanpa `COUNT(*)`) | Lebih cepat karena tidak menghitung total seluruh tabel. Hanya ada tombol *Previous* & *Next*. | Data besar yang tidak butuh nomor halaman loncat. |
| `cursorPaginate(15)` | `SELECT ... WHERE id > ? ORDER BY id LIMIT 16` | Kecepatan konstan meski di halaman ke-10.000! Tidak bisa loncat ke halaman acak (`?page=50`), dan wajib ada `orderBy` kolom unik. | Tabel jutaan baris, log aktivitas, atau *infinite scroll* API. |

### 4.2 Menampilkan Link & Info "Menampilkan x–y dari z"

Di controller:
```php
$transactions = Transaction::query()
    ->latest('id')
    ->paginate(15)
    ->withQueryString();
```

Di Blade:
```blade
<div class="mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row">
    <p class="text-sm text-slate-600">
        Menampilkan
        <span class="font-semibold">{{ $transactions->firstItem() ?? 0 }}</span>–<span class="font-semibold">{{ $transactions->lastItem() ?? 0 }}</span>
        dari
        <span class="font-semibold">{{ $transactions->total() }}</span>
        data
    </p>

    <div>
        {{ $transactions->links() }}
    </div>
</div>
```

Penjelasan:
- **`withQueryString()`**: Wajib dipanggil jika halaman punya parameter filter/sort seperti `?search=lunas&sort=amount`. Tanpa ini, mengklik halaman `2` akan membuka `?page=2` dan **menghilangkan** filter `search=lunas`.
- `firstItem()`, `lastItem()`, `total()`: Helper bawaan `LengthAwarePaginator` (`paginate()`) untuk mencetak info rentang data dalam bahasa Indonesia yang rapi.

### 4.3 Menyesuaikan Tampilan Pagination Tailwind

Secara default Laravel sudah memakai template pagination Tailwind. Pastikan di `resources/css/app.css` ada `@source` ke folder pagination Laravel (sudah kita pasang di Materi 77):
```css
@source '../../vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php';
```
Jika ingin mengubah teks/warna tombol paginasi sepenuhnya (misalnya menerjemahkan *"Showing ... results"* bawaan Laravel), jalankan:
```bash
php artisan vendor:publish --tag=laravel-pagination
```
Laravel akan menyalin file view pagination ke `resources/views/vendor/pagination/tailwind.blade.php` yang bebas kamu edit.

### 4.4 Perjalanan Sebuah Request Pagination

```text
User klik halaman "2" pada ?search=kopi&page=2
  → Laravel membaca parameter page=2
  → Eloquent menjalankan SELECT COUNT(*) (untuk paginate) & SELECT ... WHERE ... LIMIT 15 OFFSET 15
  → Data 15 baris dikirim ke Blade
  → {{ $items->links() }} merender tombol 1, [2], 3 dengan URL yang tetap membawa ?search=kopi
```

---

## 5. Studi Kasus Utama: Tabel Ribuan Data Transaksi

Cerita: Halaman laporan transaksi punya 5.000 baris data di PostgreSQL. Kita akan menambahkan pencarian kode invoice + filter status, pagination 15 baris per halaman dengan `withQueryString()`, serta informasi "Menampilkan x–y dari z".

### Langkah 1: Controller (`app/Http/Controllers/Admin/TransactionController.php`)

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $transactions = Transaction::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('invoice_code', 'ILIKE', '%' . $request->string('search') . '%');
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.transactions.index', compact('transactions'));
    }
}
```

### Langkah 2: View (`resources/views/admin/transactions/index.blade.php`)

```blade
<x-layouts.admin title="Laporan Transaksi">
    <h1 class="mb-4 text-2xl font-bold text-slate-900">Riwayat Transaksi</h1>

    <form method="GET" action="{{ route('admin.transactions.index') }}" class="mb-4 flex flex-col gap-3 sm:flex-row">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Cari kode invoice..."
            class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
        >
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua Status</option>
            <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
            <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
        </select>
        <x-button type="submit">Cari</x-button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">No</th>
                    <th class="px-4 py-3">Invoice</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($transactions as $trx)
                    <tr>
                        <td class="px-4 py-3 text-slate-500">
                            {{ $transactions->firstItem() + $loop->index }}
                        </td>
                        <td class="px-4 py-3 font-medium">{{ $trx->invoice_code }}</td>
                        <td class="px-4 py-3">Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <x-badge>{{ $trx->status }}</x-badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                            Belum ada transaksi ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($transactions->hasPages())
        <div class="mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row">
            <p class="text-sm text-slate-600">
                Menampilkan {{ $transactions->firstItem() }}–{{ $transactions->lastItem() }}
                dari {{ $transactions->total() }} transaksi
            </p>
            <div>
                {{ $transactions->links() }}
            </div>
        </div>
    @endif
</x-layouts.admin>
```

**Tebak dulu:**
1. Mengapa di kolom nomor urut kita menulis `{{ $transactions->firstItem() + $loop->index }}` bukan `{{ $loop->iteration }}`?
2. Apa yang terjadi jika user sedang memfilter `?status=paid` di halaman 1, lalu mengklik halaman `2` **tanpa** `withQueryString()` di controller?

*Jawaban:*
1. Jika memakai `$loop->iteration`, halaman 2 akan mengulang nomor dari `1, 2, 3...` lagi. Dengan `firstItem() + $loop->index`, halaman 2 melanjutkan nomor dari `16, 17, 18...`.
2. URL berpindah ke `?page=2` tanpa `status=paid`, sehingga filter hilang dan semua transaksi (termasuk `pending`) kembali muncul.

---

## 6. Cek di Browser / Terminal / Database

1. **Uji `withQueryString()`:** Filter status `Lunas`, klik halaman 2 di bawah tabel, lalu periksa address bar browser: harus tertulis `?status=paid&page=2`.
2. **Cek Query SQL di Tinker:** Jalankan `php artisan tinker`, lalu `DB::enableQueryLog(); App\Models\Transaction::paginate(15); DB::getQueryLog();` untuk melihat bahwa Laravel benar-benar menjalankan `LIMIT 15 OFFSET 0` dan `COUNT(*)`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa `withQueryString()` Setelah `paginate()`
- **Gejala:** Filter pencarian bekerja di halaman 1, tetapi begitu klik halaman 2, hasil kembali menampilkan semua data tanpa filter.
- **Versi benar:** Selalu rangkai `->paginate(15)->withQueryString()`.

### Kesalahan 2: Memanggil `->total()` pada `simplePaginate()` atau `cursorPaginate()`
- **Kode salah:** `$items = Item::simplePaginate(15);` lalu di Blade memanggil `{{ $items->total() }}`.
- **Gejala:** Error `Method Illuminate\Pagination\Paginator::total does not exist.`
- **Penyebab:** `simplePaginate` dan `cursorPaginate` sengaja tidak menjalankan `COUNT(*)`, jadi tidak tahu total baris.
- **Versi benar:** Gunakan `->paginate()` jika butuh `total()` dan `lastItem()`.

### Kesalahan 3: Memanggil `->get()` Sebelum `->paginate()`
- **Kode salah:** `Transaction::latest()->get()->paginate(15)`
- **Gejala:** Error `Method Illuminate\Database\Eloquent\Collection::paginate does not exist.`
- **Penyebab:** `paginate()` adalah method Query Builder / Eloquent Builder, bukan Collection.
- **Versi benar:** Ganti `->get()` dengan `->paginate(15)` (jangan panggil `get()` sama sekali).

---

## 8. Keamanan dan Keterkaitan

- **Validasi batas `per_page` jika user boleh memilih jumlah baris:** Jika nanti kamu memberi dropdown "Tampilkan 10 / 25 / 50 baris", **wajib whitelist** angkanya di controller (misal `in_array($perPage, [10, 25, 50]) ? $perPage : 15`). Jika tidak, penyerang bisa mengirim `?per_page=1000000` untuk melumpuhkan server (*Denial of Service*).
- **Keterkaitan:** Pagination yang sama persis (`paginate` / `cursorPaginate`) akan kamu pakai lagi di **Fase 8 (REST API & API Resources)** untuk mengirim data berhalaman ke aplikasi React/Expo.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Halaman **Log Aktivitas Sistem** (`activity_logs` berisi `id`, `user_name`, `action`, `created_at`) dengan ratusan ribu baris.

### Level 1 (Mudah)
Ubah query `ActivityLog::latest('id')->get()` menjadi `paginate(20)->withQueryString()` dan tampilkan `{{ $logs->links() }}` di bawah tabel.

### Level 2 (Sedang)
Tampilkan nomor urut berkelanjutan antarhalaman (`firstItem() + $loop->index`) dan teks `"Menampilkan x–y dari z log"` hanya ketika `$logs->total() > 0`.

### Level 3 (Menantang)
Ganti menjadi `cursorPaginate(25)->withQueryString()` tanpa kerangka kode:
- Pastikan `orderByDesc('id')` terpasang agar cursor stabil.
- Hapus pemanggilan `total()`/`firstItem()` dari Blade (karena cursor pagination tidak memilikinya) dan ganti nomor urut menjadi ID log atau timestamp.
- Jelaskan dalam 2 kalimat komentar Blade mengapa halaman log besar lebih cocok memakai `cursorPaginate`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Jangan panggil `->get()` lagi.
- Level 2: Bungkus blok info dengan `@if ($logs->total() > 0)`.
- Level 3: `cursorPaginate(25)` tetap mendukung `{{ $logs->links() }}` dan `withQueryString()`, hanya tanpa nomor halaman dan `total()`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan utama antara `paginate()`, `simplePaginate()`, dan `cursorPaginate()` dari sisi query SQL dan tampilan tombolnya?
2. Mengapa `->withQueryString()` penting saat menggabungkan pagination dengan fitur pencarian dan filter?
3. Mengapa memanggil `Transaction::all()->paginate(10)` menghasilkan error?
4. Apa risiko keamanan jika kita menerima `?per_page=...` langsung dari input user ke `->paginate($request->per_page)` tanpa whitelist?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara memastikan nomor urut di kolom pertama tabel tetap berlanjut (`16, 17, 18...`) saat berpindah ke halaman 2?

---

## 11. Ringkasan Cepat

- Jangan pernah memanggil `->get()` sebelum `->paginate()`; `paginate()` menggantikan `get()`.
- Pilih `paginate()` untuk admin standar, `simplePaginate()` jika tidak butuh total halaman, dan `cursorPaginate()` untuk data sangat besar / *infinite scroll*.
- Selalu rangkai `->withQueryString()` agar parameter pencarian, filter, dan sort tidak hilang saat ganti halaman.
- Tampilkan tombol navigasi dengan `{{ $items->links() }}`.
- Hitung nomor urut berkelanjutan dengan `{{ $items->firstItem() + $loop->index }}`.
- Pastikan `@source` ke folder view pagination Laravel tercantum di `resources/css/app.css` agar gaya Tailwind v4 terbaca.

---

**Materi berikutnya:** [84. PRAKTIK: Dashboard admin modern](./84-praktik-dashboard-admin-modern.md). Seluruh komponen frontend Laravel (Blade, Components, Layout, Tailwind v4, Responsif, Alpine.js, Modal/Dropdown, Sidebar/Navbar, Form/Table, dan Pagination) sudah lengkap. Sekarang saatnya menggabungkan semuanya menjadi satu proyek Dashboard Admin Modern!
