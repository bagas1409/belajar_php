# 82. Form dan Table

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, PHP 8.4+, Tailwind CSS v4, Alpine.js 3.x.

---

## 1. Gambaran Besar

Halaman admin hampir selalu berkutat pada dua hal: menampilkan daftar data dalam tabel (lengkap dengan pencarian, filter, pengurutan, dan badge status) serta form untuk menambah atau mengubah data. Jika setiap halaman tambah dan edit ditulis terpisah dari nol, kode form akan terduplikasi dua kali dan rawan lupa menampilkan `old()` atau pesan error validasi per kolom.

Materi ini menunjukkan cara membangun komponen form yang lengkap (`input`, `select`, `textarea`, `checkbox`, penampil error otomatis), memakai ulang satu partial `_form.blade.php` untuk Create dan Edit, serta merakit tabel data interaktif yang terhubung rapi dengan query string URL.

---

## 2. Analogi Dunia Nyata

Bayangkan **formulir pendaftaran dan buku induk pegawai di kantor HRD**:
- **Satu cetakan formulir (`_form.blade.php`)** bisa dipakai untuk **pegawai baru** (kotak masih kosong) maupun **pembaruan data pegawai lama** (kotak otomatis terisi data lama). Jika ada tulisan yang salah isi saat dikembalikan petugas, **catatan lama tidak dihapus (`old()`)** dan diberi stabilo merah tepat di kolom yang salah (`@error`).
- **Buku induk (Table)** dilengkapi kotak pencarian, filter departemen, dan kepala kolom yang bisa diklik untuk mengurutkan A–Z atau Z–A. Pencarian dicatat di alamat URL (*query string*) agar halaman tetap sama walau di-refresh atau link-nya dibagikan ke rekan kerja.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Cetakan formulir ganda (baru & ubah) | Partial `_form.blade.php` dengan `old('name', $employee->name ?? '')` |
| Stabilo merah di kolom yang salah | Direktif `@error($name) ... @enderror` di komponen input |
| Pencarian & filter yang bisa di-bookmark | Form `method="GET"` yang mengirim `?search=...&department=...` |
| Kepala kolom untuk mengurutkan data | Parameter `?sort=name&dir=asc` di link `<th>` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di React / PHP Native (Fase 2 & 6) | Di Blade Component Form & Table | Status & Catatan |
| :--- | :--- | :--- |
| PHP Native Fase 2: `htmlspecialchars($_POST['name'] ?? '')` | `old('name', $employee->name ?? '')` | **SAMA** konsep *sticky form*, di Laravel otomatis terisi dari session flash setelah validasi gagal. |
| React: menyimpan filter & sort di `useState` | Menyimpan filter & sort di **URL Query String** (`request('search')`) | **BERBEDA**: Query string tidak hilang saat halaman di-refresh dan bekerja langsung dengan query Eloquent di server. |
| Duplikasi form Create dan Edit | Satu partial `_form.blade.php` di-`@include` oleh `create.blade.php` dan `edit.blade.php` | **SAMA** prinsip DRY (*Don't Repeat Yourself*). |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Komponen Form dengan `old()` dan `@error` Otomatis

Mari tingkatkan komponen `<x-form.input>` agar otomatis membaca `old()`, menampilkan border merah saat error, dan mencetak pesan error tepat di bawah input:

```blade
{{-- resources/views/components/form/input.blade.php --}}
@props([
    'label',
    'name',
    'type' => 'text',
    'value' => null,
])

@php
    $hasError = $errors->has($name);
    $borderClass = $hasError
        ? 'border-red-500 focus:border-red-500'
        : 'border-slate-300 focus:border-indigo-500';
@endphp

<div>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-slate-700">
        {{ $label }}
    </label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ old($name, $value) }}"
        {{ $attributes->merge([
            'class' => "w-full rounded-lg border px-3 py-2 text-sm focus:outline-none {$borderClass}"
        ]) }}
    >
    @error($name)
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
```

Untuk `<x-form.select>`, `<x-form.textarea>`, dan `<x-form.checkbox>` polanya sama persis:
- **Select:** Cek `old($name, $value) == $optionValue ? 'selected' : ''`.
- **Textarea:** Taruh `{{ old($name, $value) }}` di antara `<textarea>...</textarea>` (bukan di atribut `value`).
- **Checkbox:** Gunakan `@checked(old($name, $checked))`.

### 4.2 Memakai Ulang Satu Form untuk Create dan Edit

Di `create.blade.php`:
```blade
<form action="{{ route('admin.employees.store') }}" method="POST" class="space-y-4">
    @csrf
    @include('admin.employees._form', ['employee' => null])
    <x-button type="submit">Simpan Karyawan</x-button>
</form>
```

Di `edit.blade.php`:
```blade
<form action="{{ route('admin.employees.update', $employee) }}" method="POST" class="space-y-4">
    @csrf
    @method('PUT')
    @include('admin.employees._form', ['employee' => $employee])
    <x-button type="submit">Perbarui Data</x-button>
</form>
```

### 4.3 Pencarian, Filter, dan Pengurutan Aman lewat Query String

Di controller, **wajib pakai whitelist** untuk nama kolom `sort` dan arah `dir` agar tidak terjadi SQL Injection:

```php
$allowedSorts = ['name', 'department', 'joined_at'];
$sort = in_array($request->query('sort'), $allowedSorts, true)
    ? $request->query('sort')
    : 'name';
$dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
```

### 4.4 Pengantar Aksi Massal (*Bulk Action*)

Jika tabel memiliki checkbox di setiap baris untuk menghapus banyak data sekaligus:
1. Bungkus tabel dengan `x-data="{ selected: [] }"` di Alpine.js.
2. Checkbox header memakai `@change="selected = $event.target.checked ? @js($employees->pluck('id')) : []"`.
3. Checkbox tiap baris memakai `x-model="selected"` dengan `value="{{ $emp->id }}"`.
4. Tombol "Hapus Terpilih" hanya muncul jika `selected.length > 0` dan memicu `<x-modal>` konfirmasi sebelum mengirim array `ids[]` ke server.

### 4.5 Perjalanan Sebuah Request Filter & Submit Form

```text
[Filter Tabel]
User ketik "Budi" & pilih "IT" → Form GET kirim /admin/employees?search=Budi&department=IT
  → Controller filter query Eloquent → Render ulang tabel + nilai filter tetap terisi dari request()

[Submit Form Gagal Validasi]
User kirim form Create dengan email tidak valid → Controller $request->validate() gagal
  → Laravel redirect back + simpan input lama ke session (old) & pesan error ($errors)
  → Komponen <x-form.input> otomatis menampilkan nilai old() + pesan error merah di bawah kolom email
```

---

## 5. Studi Kasus Utama: Manajemen Data Karyawan

Cerita: Kita membangun modul **Manajemen Data Karyawan** di area admin dengan komponen form lengkap (`input`, `select`, `textarea`, `checkbox`), partial `_form.blade.php` bersama untuk Create & Edit, serta tabel data dengan pencarian, filter departemen, pengurutan kolom, status badge, dan pesan kosong.

### Langkah 1: Komponen Select, Textarea, dan Checkbox

`resources/views/components/form/select.blade.php`:
```blade
@props(['label', 'name', 'options' => [], 'value' => null, 'placeholder' => '-- Pilih --'])

<div>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}</label>
    <select
        id="{{ $name }}"
        name="{{ $name }}"
        {{ $attributes->merge(['class' => 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none']) }}
    >
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected((string) old($name, $value) === (string) $optValue)>
                {{ $optLabel }}
            </option>
        @endforeach
    </select>
    @error($name)
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
```

`resources/views/components/form/textarea.blade.php`:
```blade
@props(['label', 'name', 'value' => null])

<div>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-slate-700">{{ $label }}</label>
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        {{ $attributes->merge(['rows' => 3, 'class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none']) }}
    >{{ old($name, $value) }}</textarea>
    @error($name)
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
```

`resources/views/components/form/checkbox.blade.php`:
```blade
@props(['label', 'name', 'checked' => false])

<label class="inline-flex items-center gap-2 text-sm text-slate-700">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="1"
        @checked(old($name, $checked))
        {{ $attributes->merge(['class' => 'rounded border-slate-300 text-indigo-600 focus:ring-indigo-500']) }}
    >
    <span>{{ $label }}</span>
</label>
```

### Langkah 2: Partial Form Bersama (`resources/views/admin/employees/_form.blade.php`)

```blade
<div class="space-y-4">
    <x-form.input label="Nama Lengkap" name="name" :value="$employee?->name" required />
    <x-form.input label="Email Kantor" name="email" type="email" :value="$employee?->email" required />

    <x-form.select
        label="Departemen"
        name="department"
        :options="['IT' => 'Teknologi Informasi', 'HR' => 'Human Resources', 'FIN' => 'Keuangan']"
        :value="$employee?->department"
        required
    />

    <x-form.textarea label="Catatan" name="notes" :value="$employee?->notes" />

    <x-form.checkbox label="Status Karyawan Aktif" name="is_active" :checked="$employee?->is_active ?? true" />
</div>
```

### Langkah 3: Controller Pencarian, Filter, dan Sort (`app/Http/Controllers/Admin/EmployeeController.php`)

```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $allowedSorts = ['name', 'department', 'created_at'];
        $sort = in_array($request->query('sort'), $allowedSorts, true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $employees = Employee::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = $request->string('search')->toString();
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'ILIKE', "%{$term}%")
                      ->orWhere('email', 'ILIKE', "%{$term}%");
                });
            })
            ->when($request->filled('department'), function ($query) use ($request) {
                $query->where('department', $request->string('department')->toString());
            })
            ->orderBy($sort, $dir)
            ->get();

        return view('admin.employees.index', compact('employees', 'sort', 'dir'));
    }
}
```
*(Perhatikan kita memakai `ILIKE` agar pencarian di PostgreSQL tidak sensitif huruf besar/kecil!)*

### Langkah 4: Tabel Data Karyawan (`resources/views/admin/employees/index.blade.php`)

```blade
<x-layouts.admin title="Data Karyawan">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-slate-900">Data Karyawan</h1>
        <a href="{{ route('admin.employees.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-indigo-700">
            + Tambah Karyawan
        </a>
    </div>

    {{-- Form Pencarian & Filter (GET) --}}
    <form method="GET" action="{{ route('admin.employees.index') }}" class="mb-4 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row">
        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Cari nama atau email..."
            class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
        >
        <select name="department" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Departemen</option>
            <option value="IT" @selected(request('department') === 'IT')>IT</option>
            <option value="HR" @selected(request('department') === 'HR')>HR</option>
            <option value="FIN" @selected(request('department') === 'FIN')>Keuangan</option>
        </select>
        <div class="flex gap-2">
            <x-button type="submit">Filter</x-button>
            <a href="{{ route('admin.employees.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                Reset
            </a>
        </div>
    </form>

    {{-- Tabel Data --}}
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">
                        <a href="{{ route('admin.employees.index', array_merge(request()->query(), ['sort' => 'name', 'dir' => ($sort === 'name' && $dir === 'asc') ? 'desc' : 'asc'])) }}" class="hover:text-indigo-600">
                            Nama {{ $sort === 'name' ? ($dir === 'asc' ? '↑' : '↓') : '' }}
                        </a>
                    </th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">
                        <a href="{{ route('admin.employees.index', array_merge(request()->query(), ['sort' => 'department', 'dir' => ($sort === 'department' && $dir === 'asc') ? 'desc' : 'asc'])) }}" class="hover:text-indigo-600">
                            Departemen {{ $sort === 'department' ? ($dir === 'asc' ? '↑' : '↓') : '' }}
                        </a>
                    </th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($employees as $emp)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $emp->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $emp->email }}</td>
                        <td class="px-4 py-3">{{ $emp->department }}</td>
                        <td class="px-4 py-3">
                            <x-badge class="{{ $emp->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $emp->is_active ? 'Aktif' : 'Nonaktif' }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.employees.edit', $emp) }}" class="text-indigo-600 hover:underline">Ubah</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                            Tidak ada data karyawan yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.admin>
```

**Tebak dulu:**
1. Mengapa pada link pengurutan `<th>` kita memakai `array_merge(request()->query(), ['sort' => 'name', ...])` alih-alih hanya menulis `['sort' => 'name']`?
2. Jika checkbox `is_active` tidak dicentang user saat form di-submit, apa isi `$request->input('is_active')` di controller?

*Jawaban:*
1. Agar parameter `search` dan `department` yang sedang aktif di URL tidak ikut hilang saat user mengklik judul kolom untuk mengurutkan data.
2. `null` (HTML tidak mengirim input checkbox yang tidak dicentang). Di controller, gunakan `$request->boolean('is_active')` agar otomatis menjadi `true` atau `false`.

---

## 6. Cek di Browser / Terminal / Database

1. **Uji `old()` dan `@error`:** Buka form Create, kosongkan email atau isi format salah, lalu submit. Pastikan isian Nama & Departemen yang benar tidak hilang, dan pesan error merah muncul tepat di bawah kolom Email.
2. **Uji URL Query String:** Ketik `"budi"` di pencarian dan pilih departemen `IT`, klik Filter. Perhatikan URL berubah menjadi `?search=budi&department=IT`. Lalu klik header kolom `Nama` → URL menjadi `?search=budi&department=IT&sort=name&dir=desc`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Memakai Parameter `$sort` Langsung ke `orderBy()` Tanpa Whitelist
- **Kode salah:** `$query->orderBy($request->query('sort', 'name'))`
- **Gejala:** Rawan error database atau celah SQL Injection jika user mengubah `?sort=...` di URL secara manual.
- **Versi benar:** Selalu saring dengan `in_array($sort, $allowedSorts, true)`.

### Kesalahan 2: Lupa `request()->boolean('is_active')` untuk Checkbox di Controller
- **Kode salah:** `$employee->update($request->validated());` ketika checkbox tidak dicentang saat Edit.
- **Gejala:** Status `is_active` yang tadinya `true` gagal berubah menjadi `false` karena browser tidak mengirim field checkbox yang tidak dicentang.
- **Versi benar:** Set eksplisit `'is_active' => $request->boolean('is_active')` saat menyimpan/update.

### Kesalahan 3: Menulis `value="..."` di Tag `<textarea>`
- **Kode salah:** `<textarea name="notes" value="{{ old('notes') }}"></textarea>`
- **Gejala:** Kotak textarea selalu tampil kosong.
- **Versi benar:** Taruh di dalam tag: `<textarea name="notes">{{ old('notes', $value) }}</textarea>`.

---

## 8. Keamanan dan Keterkaitan

- **SQL Injection di `orderBy`:** Nama kolom tidak bisa di-bind sebagai parameter SQL biasa, jadi **whitelist `in_array(..., true)`** adalah pertahanan wajib.
- **XSS di Pencarian:** `value="{{ request('search') }}"` aman karena `{{ }}` otomatis meng-escape karakter berbahaya.
- **Keterkaitan:** Tabel kita saat ini masih memakai `->get()` yang memuat seluruh baris sekaligus. Jika data karyawan atau transaksi sudah ribuan baris, halaman akan lambat — itulah masalah yang akan diselesaikan di **Materi 83 (Pagination)**.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Halaman **Manajemen Inventaris Barang** (`items` berisi `code`, `name`, `category`, `condition` (`baik`/`rusak`), `is_available`).

### Level 1 (Mudah)
Gunakan komponen `<x-form.input>`, `<x-form.select>`, dan `<x-form.checkbox>` untuk membuat partial `_form.blade.php` barang inventaris yang mendukung nilai `$item` saat edit maupun `null` saat create.

### Level 2 (Sedang)
Buat form pencarian & filter `GET` di atas tabel inventaris dengan filter `search` (nama/kode) dan `condition` (`baik`/`rusak`), pastikan nilai filter tetap terpilih setelah submit memakai `request('...')` dan `@selected(...)`.

### Level 3 (Menantang)
Tambahkan fitur **Pengurutan Kolom Aman** pada controller dan header tabel inventaris (`code`, `name`, `condition`) tanpa kerangka kode:
- Validasi kolom sort dengan whitelist di controller.
- Pertahankan query string `search` dan `condition` saat link sort diklik.
- Tampilkan baris `@empty` yang informatif jika hasil pencarian tidak ditemukan.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Gunakan `$item?->name` sebagai prop `:value`.
- Level 2: `@selected(request('condition') === 'baik')`.
- Level 3: Gunakan `array_merge(request()->query(), ['sort' => 'code', 'dir' => ...])` di `route()`.

</details>

---

## 10. Cek Pemahaman

1. Bagaimana cara memakai satu file partial `_form.blade.php` untuk halaman Create dan Edit sekaligus?
2. Mengapa checkbox di HTML tidak mengirim nilai saat tidak dicentang, dan bagaimana cara menanganinya di controller Laravel?
3. Mengapa kita menggunakan `ILIKE` di PostgreSQL untuk fitur pencarian?
4. Apa fungsi `array_merge(request()->query(), [...])` pada link pengurutan kolom di `<th>`?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana `old($name, $value)` bekerja saat halaman pertama kali dibuka (Edit) vs saat validasi form gagal?

---

## 11. Ringkasan Cepat

- Bungkus `<input>`, `<select>`, `<textarea>`, dan `<checkbox>` menjadi komponen Blade dengan `old()` dan `@error($name)` bawaan.
- Pakai satu partial `_form.blade.php` untuk Create (`$model = null`) dan Edit (`$model = $item`).
- Gunakan form `method="GET"` untuk pencarian dan filter agar URL bisa di-refresh/bookmark.
- Selalu gunakan **whitelist** (`in_array`) sebelum memasukkan parameter `sort` dan `dir` ke `orderBy()`.
- Pertahankan parameter filter saat klik sort dengan `array_merge(request()->query(), [...])`.
- Tangani checkbox dengan `$request->boolean('nama_field')` di controller.

---

**Materi berikutnya:** [83. Pagination](./83-pagination.md). Tabel kita sudah punya pencarian, filter, dan sort; sekarang kita akan mengganti `->get()` menjadi pagination agar tabel ribuan baris tetap super cepat dan rapi.
