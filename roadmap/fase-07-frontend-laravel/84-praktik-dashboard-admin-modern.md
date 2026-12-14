# 84. PRAKTIK: Dashboard Admin Modern

> **Fase 7: FRONTEND LARAVEL (PRAKTIK)**  
> **Acuan versi:** Laravel 13, PHP 8.4+, PostgreSQL, Tailwind CSS v4, Alpine.js 3.x + `@alpinejs/focus`, Vite.

---

## 1. Gambaran Proyek

Di proyek praktik ini, kamu akan menggabungkan **seluruh materi Fase 7** (Blade, Components, Layout & Slots, Tailwind CSS v4, Responsive Design, Alpine.js, Modal & Dropdown, Sidebar & Navbar, Form & Table, serta Pagination) untuk membangun **Dashboard Admin Manajemen Produk Toko**.

**Daftar Fitur Wajib:**
1. Layout admin responsif (sidebar bisa buka-tutup di HP, tetap di desktop) dengan penanda menu aktif `request()->routeIs(...)` dan breadcrumb.
2. Navbar dengan dropdown menu pengguna (profil & logout aman dengan `POST` + `@csrf`) serta tombol toggle mode gelap (*dark mode*, opsional).
3. Halaman Ringkasan Dashboard dengan 3 kartu statistik (`Total Produk`, `Stok Menipis`, `Total Kategori`).
4. Halaman Daftar Produk: tabel responsif dengan pencarian (`ILIKE`), filter kategori, pagination (`paginate(10)->withQueryString()`), badge status stok, dan info "Menampilkan x–y dari z".
5. Halaman Tambah & Ubah Produk yang memakai ulang satu partial `_form.blade.php` dengan komponen input/select/textarea/checkbox + `old()` + `@error`.
6. Modal konfirmasi hapus produk (memakai `@alpinejs/focus` `x-trap`, tombol `Escape`, klik luar, dan form `@csrf` + `@method('DELETE')`).
7. Flash message sukses/gagal otomatis setelah aksi CRUD.

---

## 2. Wireframe Teks

### A. Tampilan Desktop (`lg:` ke atas)
```text
+------------------+-----------------------------------------------------+
| TokoAdmin        | [Breadcrumb: Admin / Produk]          [Admin v]     |
+------------------+-----------------------------------------------------+
| MENU UTAMA       |  Data Produk                       [+ Tambah Produk]|
| > Dashboard      |  +-----------------------------------------------+  |
| * Produk (aktif) |  | [Cari produk...   ] [Semua Kategori v] [Filter] |  |
|                  |  +-----------------------------------------------+  |
|                  |  | No | Nama        | Kategori | Stok | Harga | Aksi|
|                  |  | 1  | Kopi Gayo   | Minuman  | 12   | 85rb  | U|H |
|                  |  | 2  | Teh Matcha  | Minuman  | 0    | 65rb  | U|H |
|                  |  +-----------------------------------------------+  |
|                  |  Menampilkan 1-10 dari 42 produk       [< 1 2 3 >]  |
+------------------+-----------------------------------------------------+
```

### B. Tampilan HP (`< 768px`)
```text
+-----------------------------------+
| [=] Admin / Produk      [Admin v] |
+-----------------------------------+
| Data Produk                       |
| [ + Tambah Produk (full width)  ] |
| +-------------------------------+ |
| | [Cari produk...]              | |
| | [Semua Kategori v]            | |
| | [ Filter ]                    | |
| +-------------------------------+ |
| | Kopi Gayo          [Tersedia] | |
| | Minuman • Rp 85.000           | |
| | [Ubah] [Hapus]                | |
| +-------------------------------+ |
| [< Sebelumnya]   [Berikutnya >]   |
+-----------------------------------+
```

---

## 3. Rancangan Database & Struktur Folder

### Tabel PostgreSQL (`products` dan `categories`)
```text
categories (id, name, created_at, updated_at)
    └──< 1-to-many >── products (id, category_id FK, name, price, stock, is_active, description, created_at, updated_at)
```

### Struktur File yang Akan Kamu Buat/Lengkapi
```text
app/Http/Controllers/Admin/
├── DashboardController.php
└── ProductController.php
resources/views/
├── components/
│   ├── layouts/admin.blade.php
│   ├── admin/nav-link.blade.php
│   ├── form/ (input, select, textarea, checkbox)
│   ├── alert.blade.php
│   ├── badge.blade.php
│   ├── button.blade.php
│   ├── dropdown.blade.php
│   ├── modal.blade.php
│   └── stat-card.blade.php
└── admin/
    ├── dashboard.blade.php
    └── products/
        ├── _form.blade.php
        ├── index.blade.php
        ├── create.blade.php
        └── edit.blade.php
```

---

## 4. Rancangan Alur & Milestone Pengerjaan

Kerjakan berurutan agar tidak bingung:
- **Milestone 1:** Migration + Model `Category` & `Product` + Seeder 30 produk dummy di PostgreSQL.
- **Milestone 2:** Konfigurasi Tailwind CSS v4 (`resources/css/app.css`) + Alpine.js & `@alpinejs/focus` (`resources/js/app.js`) + komponen UI dasar (`alert`, `badge`, `button`, `dropdown`, `modal`, `stat-card`, `form/*`).
- **Milestone 3:** Layout `<x-layouts.admin>` (sidebar responsif, navbar dropdown, breadcrumb, flash message) dan halaman `DashboardController` + `admin/dashboard.blade.php`.
- **Milestone 4:** `ProductController` (index dengan pencarian/filter/paginate, create, store, edit, update, destroy) + seluruh view `admin/products/*` + modal konfirmasi hapus.
- **Milestone 5 (Opsional + Uji):** Tambahkan toggle Dark Mode dengan Alpine.js di navbar dan uji seluruh alur di HP (375px) serta Desktop (1280px).

---

## 5. Kerangka Kode (`TODO` untuk Kamu Lengkapi)

### Kerangka 1: `resources/css/app.css` & `resources/js/app.js`
Pastikan di `resources/css/app.css`:
- Memakai `@import "tailwindcss";`
- Memiliki `@source` ke folder views Blade dan pagination Laravel.
- Memiliki `[x-cloak] { display: none !important; }`.
- (Opsional dark mode) Memiliki `@custom-variant dark (&:where(.dark, .dark *));`.

Pastikan di `resources/js/app.js` sudah memanggil `Alpine.plugin(focus)` sebelum `Alpine.start()`.

### Kerangka 2: `app/Http/Controllers/Admin/ProductController.php`
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::orderBy('name')->get();

        $products = Product::query()
            ->with('category')
            // TODO 1: Tambahkan filter ->when($request->filled('search'), ...) menggunakan ILIKE pada kolom name
            // TODO 2: Tambahkan filter ->when($request->filled('category_id'), ...)
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::pluck('name', 'id');
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        // TODO 3: Validasi name, category_id, price (integer >= 0), stock (integer >= 0), description (nullable)
        // TODO 4: Simpan Product baru dengan 'is_active' => $request->boolean('is_active')
        // TODO 5: Redirect ke route('admin.products.index') dengan flash message 'success'
    }

    public function edit(Product $product): View
    {
        $categories = Category::pluck('name', 'id');
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        // TODO 6: Validasi dan perbarui $product (ingat boolean is_active), lalu redirect + flash 'success'
    }

    public function destroy(Product $product): RedirectResponse
    {
        // TODO 7: Hapus $product dan redirect back/index dengan flash 'success'
    }
}
```

### Kerangka 3: `resources/views/admin/products/index.blade.php`
```blade
<x-layouts.admin title="Kelola Produk">
    <x-slot:breadcrumb>
        <ol class="flex items-center gap-2">
            <li><a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-600">Admin</a></li>
            <li>/</li>
            <li class="font-medium text-slate-800">Produk</li>
        </ol>
    </x-slot:breadcrumb>

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-slate-900">Daftar Produk</h1>
        <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-indigo-700">
            + Tambah Produk
        </a>
    </div>

    {{-- TODO 8: Buat form pencarian & filter GET (input search + select category_id + tombol Filter & Reset) --}}

    {{-- TODO 9: Bungkus daftar produk dengan x-data="{ deleteUrl: '', productName: '' }" --}}
    <div>
        {{-- Versi HP: Kartu (md:hidden) --}}
        <div class="space-y-3 md:hidden">
            {{-- TODO 10: Loop @forelse ($products as $product) dalam bentuk kartu + tombol Ubah & Hapus --}}
        </div>

        {{-- Versi Desktop: Tabel (hidden md:block) --}}
        <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    {{-- TODO 11: Loop @forelse ($products as $product), nomor urut berkelanjutan, badge stok, tombol Ubah, tombol Hapus ($dispatch open-modal) --}}
                </tbody>
            </table>
        </div>

        {{-- TODO 12: Tampilkan info "Menampilkan x–y dari z" dan {{ $products->links() }} --}}

        {{-- TODO 13: Pasang SATU <x-modal name="delete-product" title="Hapus Produk"> berisi form @csrf + @method('DELETE') --}}
    </div>
</x-layouts.admin>
```

---

## 6. Cek di Browser Sebelum Melihat Kunci Jawaban

Pastikan semua poin ini lolos sebelum membuka kunci jawaban:
1. Halaman `/admin` menampilkan 3 kartu statistik yang tersusun 1 kolom di HP dan 3 kolom di desktop.
2. Pencarian dan filter kategori bekerja, lalu saat klik halaman 2 pagination, parameter filter di URL **tidak hilang**.
3. Form Tambah dan Ubah memvalidasi data di server; jika salah, `old()` mempertahankan isian dan pesan error merah tampil di bawah input yang salah.
4. Klik Hapus membuka modal dengan `x-trap` (tombol `Tab` terkunci di modal), bisa ditutup dengan `Escape` atau klik luar, dan klik "Ya, Hapus" benar-benar menghapus data di PostgreSQL.

---

**Materi berikutnya:** [85. Ujian Fase 7](./85-ujian-fase-7.md). Setelah menyelesaikan praktik dashboard admin ini, uji pemahamanmu di Ujian Fase 7 sebelum melangkah ke Fase 8 (Advanced Laravel).

---

<details>
<summary>Kunci Jawaban Lengkap (Buka Setelah Mencoba Sendiri)</summary>

### 1. `app/Http/Controllers/Admin/DashboardController.php`
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'total_products' => Product::count(),
            'low_stock' => Product::where('stock', '<=', 5)->count(),
            'total_categories' => Category::count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}
```

### 2. `resources/views/admin/dashboard.blade.php`
```blade
<x-layouts.admin title="Dashboard">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-card title="Total Produk">
            <p class="text-3xl font-bold text-slate-900">{{ $stats['total_products'] }}</p>
        </x-card>
        <x-card title="Stok Menipis (≤ 5)">
            <p class="text-3xl font-bold text-amber-600">{{ $stats['low_stock'] }}</p>
        </x-card>
        <x-card title="Total Kategori">
            <p class="text-3xl font-bold text-indigo-600">{{ $stats['total_categories'] }}</p>
        </x-card>
    </div>
</x-layouts.admin>
```

### 3. `app/Http/Controllers/Admin/ProductController.php`
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::orderBy('name')->get();

        $products = Product::query()
            ->with('category')
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'ILIKE', '%' . $request->string('search') . '%');
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->integer('category_id'));
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->pluck('name', 'id');
        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        Product::create($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name')->pluck('name', 'id');
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $product->update($validated);

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }
}
```

### 4. `resources/views/admin/products/_form.blade.php`, `create.blade.php`, `edit.blade.php`
`_form.blade.php`:
```blade
<div class="space-y-4">
    <x-form.input label="Nama Produk" name="name" :value="$product?->name" required />
    <x-form.select label="Kategori" name="category_id" :options="$categories" :value="$product?->category_id" required />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-form.input label="Harga (Rp)" name="price" type="number" min="0" :value="$product?->price" required />
        <x-form.input label="Stok" name="stock" type="number" min="0" :value="$product?->stock" required />
    </div>

    <x-form.textarea label="Deskripsi" name="description" :value="$product?->description" />
    <x-form.checkbox label="Produk Aktif" name="is_active" :checked="$product?->is_active ?? true" />
</div>
```

`create.blade.php`:
```blade
<x-layouts.admin title="Tambah Produk">
    <x-card title="Tambah Produk Baru" class="max-w-2xl">
        <form action="{{ route('admin.products.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('admin.products._form', ['product' => null])
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</a>
                <x-button type="submit">Simpan</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
```

`edit.blade.php`:
```blade
<x-layouts.admin title="Ubah Produk">
    <x-card title="Ubah Produk: {{ $product->name }}" class="max-w-2xl">
        <form action="{{ route('admin.products.update', $product) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('admin.products._form', ['product' => $product])
            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</a>
                <x-button type="submit">Perbarui</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.admin>
```

### 5. `resources/views/admin/products/index.blade.php`
```blade
<x-layouts.admin title="Kelola Produk">
    <x-slot:breadcrumb>
        <ol class="flex items-center gap-2">
            <li><a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-600">Admin</a></li>
            <li>/</li>
            <li class="font-medium text-slate-800">Produk</li>
        </ol>
    </x-slot:breadcrumb>

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-slate-900">Daftar Produk</h1>
        <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-center text-sm font-semibold text-white hover:bg-indigo-700">
            + Tambah Produk
        </a>
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}" class="mb-4 flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama produk..." class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <select name="category_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2">
            <x-button type="submit">Filter</x-button>
            <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <div x-data="{ deleteUrl: '', productName: '' }">
        <div class="space-y-3 md:hidden">
            @forelse ($products as $product)
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $product->name }}</p>
                            <p class="text-xs text-slate-500">{{ $product->category?->name ?? '-' }} • Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                        </div>
                        <x-badge class="{{ $product->stock > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                            Stok: {{ $product->stock }}
                        </x-badge>
                    </div>
                    <div class="mt-3 flex gap-3 text-sm">
                        <a href="{{ route('admin.products.edit', $product) }}" class="text-indigo-600 hover:underline">Ubah</a>
                        <button type="button" @click="deleteUrl = @js(route('admin.products.destroy', $product)); productName = @js($product->name); $dispatch('open-modal', 'delete-product')" class="text-red-600 hover:underline">
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <p class="rounded-xl border bg-white p-6 text-center text-sm text-slate-500">Produk tidak ditemukan.</p>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto rounded-xl border border-slate-200 bg-white md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3">Stok</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($products as $product)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 text-slate-500">{{ $products->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $product->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $product->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                <x-badge class="{{ $product->stock > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $product->stock > 0 ? $product->stock . ' pcs' : 'Habis' }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right space-x-3">
                                <a href="{{ route('admin.products.edit', $product) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                <button type="button" @click="deleteUrl = @js(route('admin.products.destroy', $product)); productName = @js($product->name); $dispatch('open-modal', 'delete-product')" class="text-red-600 hover:underline">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Produk tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="mt-4 flex flex-col items-center justify-between gap-3 sm:flex-row">
                <p class="text-sm text-slate-600">
                    Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} produk
                </p>
                <div>{{ $products->links() }}</div>
            </div>
        @endif

        <x-modal name="delete-product" title="Konfirmasi Hapus">
            <p class="text-sm text-slate-600">
                Yakin ingin menghapus produk <strong x-text="productName"></strong>?
            </p>
            <form :action="deleteUrl" method="POST" class="mt-6 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="$dispatch('close-modal', 'delete-product')" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</button>
                <x-button type="submit" variant="danger">Ya, Hapus</x-button>
            </form>
        </x-modal>
    </div>
</x-layouts.admin>
```

</details>
