# 85. Ujian Fase 7

> **Fase 7: FRONTEND LARAVEL (UJIAN AKHIR FASE)**  
> **Acuan versi:** Laravel 13, PHP 8.4+, PostgreSQL, Tailwind CSS v4, Alpine.js 3.x, Vite.

Kerjakan seluruh soal dan tantangan berikut tanpa melihat materi sebelumnya terlebih dahulu. Gunakan waktu sekitar 60–90 menit.

---

## Bagian A: Soal Campuran (10 Soal)

1. **(Analisis Kode & Keamanan)** Perhatikan potongan Blade berikut:
   ```blade
   <p>Bio: {!! $user->bio !!}</p>
   ```
   Apa risiko keamanan utama dari baris di atas jika `$user->bio` diisi oleh pengguna? Bagaimana versi perbaikannya jika kita tetap ingin mempertahankan baris baru (`Enter`) dari textarea?

2. **(Pilihan Ganda)** Mengapa error `419 Page Expired` muncul saat pengguna mengirim `<form method="POST">` di Laravel?
   - A. Route tidak ditemukan di `routes/web.php`
   - B. Lupa `@csrf` atau sesi pengguna sudah kedaluwarsa
   - C. Validasi form gagal di controller
   - D. Method controller bukan `POST` melainkan `DELETE`

3. **(Isian Singkat)** Jika kamu punya komponen Blade di `resources/views/components/form/select.blade.php` dan ingin mengirim array `$categories` dari PHP ke prop `options`, bagaimana cara penulisan tag komponennya yang benar agar `$categories` tidak dianggap string biasa?

4. **(Analisis Bug Tailwind CSS v4)** Seorang teman mengeluh: *"Aku sudah tulis `<span class="bg-{{ $statusColor }}-100">Aktif</span>` di Blade, di Inspect Element class `bg-emerald-100` sudah ada di HTML, tapi warnanya tidak muncul sama sekali!"* Jelaskan penyebabnya dan berikan perbaikannya!

5. **(Tailwind v4 & Vite)** Di Tailwind CSS v4 + Laravel 13, kita tidak lagi memakai `tailwind.config.js`. Sebutkan nama file tempat kita menulis `@import "tailwindcss";`, `@source`, dan `@theme`, serta plugin apa yang didaftarkan di `vite.config.js`.

6. **(Alpine.js)** Apa perbedaan perilaku antara `x-show="open"` dan `<template x-if="open">` pada elemen DOM?

7. **(Audit Bug Modal)** Temukan **2 kesalahan** pada kode modal hapus berikut:
   ```blade
   <form :action="deleteUrl" method="DELETE">
       <button type="submit">Hapus</button>
   </form>
   ```

8. **(Sidebar & Flexbox)** Mengapa pada layout admin yang memakai `flex`, container konten utama di sebelah sidebar perlu diberi class `min-w-0`?

9. **(Pagination)** Mengapa `Transaction::latest()->get()->paginate(15)` menghasilkan error, dan method apa yang harus ditambahkan setelah `paginate(15)` agar parameter `?search=...` tidak hilang saat mengklik halaman 2?

10. **(Konseptual)** Kapan sebaiknya kamu memilih `cursorPaginate()` daripada `paginate()` biasa?

---

## Bagian B: Tantangan Kode Tanpa Kerangka (3 Tantangan)

Kerjakan masing-masing tantangan dengan kasus baru berikut dari nol.

### Tantangan 1: Komponen Alert Dinamis + Dismissible (Blade Component + Tailwind v4 + Alpine.js)
**Kebutuhan:**
- Buat komponen `<x-dismissible-alert>` dengan `@props(['type' => 'info'])` untuk tipe `'info'`, `'success'`, dan `'danger'`.
- Warna background dan border dipetakan dengan `match` menggunakan nama class Tailwind **utuh** (tanpa string concatenation).
- Punya tombol tutup `×` di pojok kanan yang menyembunyikan alert secara halus (`x-transition`) menggunakan Alpine.js (`x-data="{ show: true }"`).
- Mendukung `$attributes->merge(...)`.

### Tantangan 2: Form Edit & Tambah Jadwal Dokter (Form Component + `old()` + `@error`)
**Kebutuhan:**
- Buat komponen `<x-form.input>` yang otomatis menampilkan nilai `old($name, $value)` dan pesan `@error($name)` di bawahnya.
- Buat satu partial `_form.blade.php` untuk data jadwal dokter (`doctor_name`, `poli`, `day`, `is_available` checkbox) yang dipakai ulang di `create.blade.php` (`POST`) dan `edit.blade.php` (`PUT`).

### Tantangan 3: Daftar Pesanan dengan Filter, Pagination, dan Modal Batal (Fullstack Blade + Alpine)
**Kebutuhan:**
- Di `OrderController@index`: filter berdasarkan `search` (`order_code` memakai `ILIKE`) dan `status`, lalu `paginate(10)->withQueryString()`.
- Di view: tampilkan form filter `GET`, tabel responsif (`overflow-x-auto`) dengan nomor urut berkelanjutan antarhalaman (`firstItem() + $loop->index`), baris `@empty`, serta info `"Menampilkan x–y dari z"`.
- Sediakan **satu** `<x-modal>` di luar `@foreach` untuk membatalkan pesanan (`PATCH` ke `route('orders.cancel', ...)` dengan `@csrf` + `@method('PATCH')`), lengkap dengan tombol Escape dan klik luar.

---

## Rubrik Penilaian

| Aspek | Bobot | Kriteria Lulus (Minimal 75%) |
| :--- | :---: | :--- |
| Bagian A (10 Soal) | 30% | Menjawab benar minimal 7 dari 10 soal, termasuk paham XSS, CSRF, dan jebakan class dinamis Tailwind v4. |
| Tantangan 1 (Komponen) | 20% | `@props`, `$attributes->merge`, `match` class utuh, dan Alpine `x-show` + `x-transition` berjalan benar. |
| Tantangan 2 (Form Reuse) | 25% | Satu `_form.blade.php` dipakai di Create & Edit, `old()` & `@error` tampil tepat, `@csrf` + `@method('PUT')` lengkap. |
| Tantangan 3 (Table + Modal) | 25% | Query `ILIKE` + `paginate()->withQueryString()`, nomor urut lanjut, satu modal di luar loop dengan `@csrf` + `@method('PATCH')`. |

---

<details>
<summary>Kunci Jawaban Bagian A & Contoh Solusi Pembanding Bagian B</summary>

### Kunci Jawaban Bagian A
1. **Risiko XSS:** Tag `<script>` atau event HTML berbahaya di `$user->bio` akan dieksekusi browser. Perbaikan: `{{ $user->bio }}`, atau jika butuh baris baru: `{!! nl2br(e($user->bio)) !!}`.
2. **B** (Lupa `@csrf` atau sesi sudah kedaluwarsa).
3. `<x-form.select name="..." label="..." :options="$categories" />` (wajib memakai titik dua `:` di depan `options`).
4. Tailwind CSS v4 memindai teks file Blade secara statis sebelum PHP berjalan, jadi string terpotong `bg-{{ $statusColor }}-100` tidak pernah dibuat di CSS. Perbaikan: petakan dengan `match` memakai nama class utuh (`'active' => 'bg-emerald-100'`).
5. Ditulis di `resources/css/app.css`, dan plugin `@tailwindcss/vite` didaftarkan di `vite.config.js`.
6. `x-show="open"` hanya menyembunyikan elemen dengan CSS `display: none;` (tetap di DOM), sedangkan `<template x-if="open">` menambah/menghapus elemen dari DOM.
7. (1) `method="DELETE"` tidak didukung form HTML — harus `method="POST"` ditambah `@method('DELETE')`; (2) Lupa `@csrf`.
8. Karena elemen `flex-1` secara default punya `min-width: auto`, sehingga tabel lebar di dalamnya bisa mendorong seluruh container melebar keluar layar. `min-w-0` membatasi lebar agar tetap pas.
9. `get()` mengembalikan `Collection`, dan `Collection` tidak punya method `paginate()`. Hapus `get()` lalu panggil `->paginate(15)->withQueryString()`.
10. Saat tabel berukuran sangat besar (ratusan ribu hingga jutaan baris) atau untuk *infinite scroll*, karena `cursorPaginate()` memakai `WHERE id > cursor` tanpa `COUNT(*)` dan `OFFSET` yang lambat.

### Contoh Solusi Pembanding Bagian B

**Tantangan 1 (`resources/views/components/dismissible-alert.blade.php`):**
```blade
@props(['type' => 'info'])

@php
    $styles = match ($type) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'danger'  => 'border-red-200 bg-red-50 text-red-800',
        default   => 'border-sky-200 bg-sky-50 text-sky-800',
    };
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    x-transition
    {{ $attributes->merge(['class' => "flex items-center justify-between rounded-lg border p-4 text-sm {$styles}"]) }}
>
    <div>{{ $slot }}</div>
    <button type="button" @click="show = false" aria-label="Tutup" class="ml-4 font-bold opacity-70 hover:opacity-100">
        &times;
    </button>
</div>
```

**Tantangan 2 (`resources/views/schedules/_form.blade.php`):**
```blade
<div class="space-y-4">
    <x-form.input label="Nama Dokter" name="doctor_name" :value="$schedule?->doctor_name" required />
    <x-form.input label="Poli" name="poli" :value="$schedule?->poli" required />
    <x-form.input label="Hari Praktik" name="day" :value="$schedule?->day" required />
    <label class="inline-flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $schedule?->is_available ?? true))>
        <span>Tersedia</span>
    </label>
</div>
```

**Tantangan 3 (`OrderController@index` & View ringkas):**
```php
public function index(Request $request): View
{
    $orders = Order::query()
        ->when($request->filled('search'), fn ($q) => $q->where('order_code', 'ILIKE', '%' . $request->string('search') . '%'))
        ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
        ->latest('id')
        ->paginate(10)
        ->withQueryString();

    return view('orders.index', compact('orders'));
}
```
```blade
<div x-data="{ cancelUrl: '', orderCode: '' }">
    <div class="overflow-x-auto rounded-xl border bg-white">
        <table class="min-w-full divide-y text-sm">
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="px-4 py-3">{{ $orders->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3">{{ $order->order_code }}</td>
                        <td class="px-4 py-3">{{ $order->status }}</td>
                        <td class="px-4 py-3">
                            <button type="button" @click="cancelUrl = @js(route('orders.cancel', $order)); orderCode = @js($order->order_code); $dispatch('open-modal', 'cancel-order')">
                                Batalkan
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="p-6 text-center text-slate-500">Tidak ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-sm">Menampilkan {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} dari {{ $orders->total() }}</p>
    {{ $orders->links() }}

    <x-modal name="cancel-order" title="Batalkan Pesanan">
        <p class="text-sm">Batalkan pesanan <strong x-text="orderCode"></strong>?</p>
        <form :action="cancelUrl" method="POST" class="mt-4 flex justify-end gap-2">
            @csrf
            @method('PATCH')
            <button type="button" @click="$dispatch('close-modal', 'cancel-order')">Tutup</button>
            <x-button type="submit" variant="danger">Ya, Batalkan</x-button>
        </form>
    </x-modal>
</div>
```

</details>

---

## Penutup Fase 7

### Rangkuman Fase 7
Di Fase 7 ini kamu sudah menguasai seluruh lapisan frontend resmi berbasis server di Laravel 13:
- **Blade Template & Components:** Menulis tampilan aman dari XSS (`{{ }}`), memecah UI menjadi `<x-...>` dengan `@props`, `$slot`, dan `$attributes->merge()`, serta menyusun layout publik/admin dengan named slots dan `@stack`/`@push`.
- **Tailwind CSS v4 + Vite:** Integrasi modern lewat `@tailwindcss/vite` dan `@import "tailwindcss";` / `@theme` / `@source` di `resources/css/app.css` tanpa `tailwind.config.js`.
- **Responsive Design & Alpine.js 3.x:** Desain *mobile-first* yang nyaman di HP dan desktop, ditambah interaktivitas ringan (tab, accordion, dropdown, modal aksesibel dengan `@alpinejs/focus`, dan sidebar responsif).
- **CRUD UI Lengkap:** Form reusable dengan `old()` + `@error`, tabel pencarian/filter/sort aman, dan pagination efisien (`paginate`, `simplePaginate`, `cursorPaginate`, `withQueryString`).

### Daftar Periksa "Standar Lulus" Fase 7
- [ ] Saya selalu memakai `{{ }}` untuk data user dan hanya memakai `{!! !!}` jika HTML benar-benar aman.
- [ ] Saya tidak pernah lupa `@csrf` dan `@method('PUT'/'PATCH'/'DELETE')` di form maupun modal hapus.
- [ ] Saya selalu menulis nama class Tailwind secara **utuh** (tidak dirakit dari string dinamis PHP).
- [ ] Saya bisa membuat komponen Blade dengan `@props`, `$slot`, dan `$attributes->merge()`.
- [ ] Saya bisa membuat modal & dropdown Alpine.js dengan `Escape`, klik luar, dan `x-trap`.
- [ ] Saya bisa menggabungkan pencarian/filter, `paginate()->withQueryString()`, dan layout admin responsif di HP maupun desktop.

### Kesalahan yang Paling Sering Terjadi di Fase 7
1. Merakit class Tailwind secara dinamis (`bg-{{ $color }}-500`) sehingga warna tidak pernah ter-generate.
2. Lupa `@csrf` atau `@method('DELETE')` di dalam form modal konfirmasi hapus.
3. Lupa `withQueryString()` pada `paginate()`, membuat filter hilang saat pindah ke halaman 2.
4. Lupa `npm run dev` saat ngoding atau lupa `npm run build` sebelum menayangkan aplikasi.

### Apa yang Akan Dipelajari di Fase 8 (Advanced Laravel)?
Selamat! Aplikasi Laravel-mu sekarang sudah punya tampilan admin modern yang kokoh. Di **Fase 8: Advanced Laravel**, kita akan masuk ke arsitektur backend tingkat lanjut: relasi Eloquent mendalam & masalah N+1, Service Layer, Policies & Gates, membangun **REST API** dengan Laravel Sanctum & API Resources untuk dikonsumsi aplikasi React/Expo, Database Transactions, Queue & Jobs, Events, Caching, Testing, hingga Deployment ke server produksi!
