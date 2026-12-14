# 81. Sidebar dan Navbar

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, Tailwind CSS v4, Alpine.js 3.x.

---

## 1. Gambaran Besar

Setiap aplikasi admin yang serius butuh kerangka navigasi yang nyaman: sidebar di kiri untuk berpindah antar modul, dan navbar di atas untuk judul, tombol buka-tutup sidebar, serta menu pengguna. Masalahnya, sidebar yang lebar di desktop akan menutupi seluruh layar HP jika tidak bisa disembunyikan, dan pengguna sering bingung sedang berada di menu mana jika tidak ada penanda menu aktif serta breadcrumb.

Di materi ini kita akan merakit kerangka dashboard admin profesional menggunakan Layout Blade (Materi 76), Responsive Design (Materi 78), Alpine.js (Materi 79), dan Dropdown (Materi 80). Kita juga akan mengatur pengelompokan menu, menyembunyikan menu berdasarkan role/izin, dan menandai menu aktif otomatis lewat route Laravel.

---

## 2. Analogi Dunia Nyata

Bayangkan **papan petunjuk dan resepsionis gedung perkantoran**:
- **Sidebar** adalah papan direktori lantai di lobi: dikelompokkan berdasarkan divisi (*Utama*, *Manajemen Data*, *Pengaturan*), punya lampu menyala di lantai tempat kamu berada (**`request()->routeIs(...)`**), dan hanya menampilkan ruang rahasia bagi pemegang kartu akses khusus (**`@can` / `@auth`**). Di lorong sempit (HP), papan ini bisa dilipat dan ditarik keluar saat tombol ditekan.
- **Navbar** adalah meja resepsionis di atas: berisi tombol panggil papan direktori dan kartu identitas pegawai (dropdown profil & logout).
- **Breadcrumb** adalah jejak langkah di dinding (*Admin > Karyawan > Tambah*) agar kamu selalu tahu posisimu.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Papan direktori yang bisa dilipat di HP | Sidebar responsif dengan Alpine `x-data="{ sidebarOpen: false }"` |
| Lampu penanda lantai aktif | `request()->routeIs('admin.users.*')` |
| Kartu akses ruang khusus | `@auth` / `@can('manage-users')` atau cek role user |
| Meja resepsionis atas | Navbar dengan `<x-dropdown>` menu pengguna |
| Jejak langkah di dinding | Komponen atau slot Breadcrumb |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di React Admin / CSS Manual | Di Blade + Tailwind v4 + Alpine.js | Status & Catatan |
| :--- | :--- | :--- |
| React Router: `<NavLink className={({ isActive }) => ...}>` | `request()->routeIs('admin.products.*')` | **SAMA** fungsinya, di Laravel mengecek **nama route** di server saat HTML dirender. |
| React state `const [open, setOpen] = useState(false)` di root layout | `x-data="{ sidebarOpen: false }"` di `<body>` atau pembungkus layout admin | **SAMA**, berlaku untuk sidebar mobile maupun collapse desktop. |
| Menyembunyikan menu berdasarkan `user.role` | `@can('...')` atau `@if(auth()->user()?->role === 'admin')` | **SAMA**, namun ingat validasi server di route/middleware tetap wajib. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Menandai Menu Aktif dengan `request()->routeIs()`

Gunakan wildcard `*` agar menu tetap menyala baik di halaman daftar (`index`), tambah (`create`), maupun ubah (`edit`):

```blade
<a
    href="{{ route('admin.products.index') }}"
    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('admin.products.*') ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
>
    Produk
</a>
```

Penjelasan:
- `request()->routeIs('admin.products.*')`: Mengembalikan `true` jika nama route saat ini berawalan `admin.products.` (misalnya `admin.products.index`, `admin.products.edit`).
- Karena nama class ditulis utuh (`bg-indigo-600 text-white` vs `text-slate-300 ...`), Tailwind v4 mendeteksi semuanya dengan aman.

### 4.2 Sidebar Desktop vs Mobile dengan Alpine.js

Di layar kecil (`< lg`), sidebar disembunyikan di luar layar kiri (`-translate-x-full`) dan muncul melayang (`fixed inset-y-0 left-0 z-40`) saat `sidebarOpen` bernilai `true`. Di layar besar (`lg:`), sidebar selalu terlihat (`lg:static lg:translate-x-0`).

```blade
<aside
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
    class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-200 transition-transform duration-200 lg:static lg:translate-x-0"
>
    {{-- Isi menu sidebar --}}
</aside>
```

### 4.3 Menampilkan Menu Sesuai Role (`@auth` / `@can`)

```blade
@auth
    @if (auth()->user()->role === 'admin')
        <p class="mt-6 mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
            Khusus Admin
        </p>
        <a href="{{ route('admin.users.index') }}" class="...">Kelola Pengguna</a>
    @endif
@endauth
```
*(Jika aplikasi memakai Laravel Gate/Policy — dibahas lengkap di Fase 8 — kamu bisa mengganti `if` tersebut dengan `@can('manage-users') ... @endcan`.)*

### 4.4 Perjalanan Sebuah Request Layout Admin

```text
Request ke /admin/products
  → Middleware auth memastikan user sudah login
  → Controller merender view('admin.products.index') yang memakai <x-layouts.admin>
  → Blade mengevaluasi request()->routeIs('admin.products.*') → bernilai true → menu "Produk" diberi class aktif
  → Blade mengevaluasi @auth / role → menu khusus admin ikut dirender atau dilewati
  → HTML dikirim ke browser → Alpine mengendalikan buka-tutup sidebar di HP dan dropdown profil
```

---

## 5. Studi Kasus Utama: Kerangka Dashboard Admin Lengkap

Cerita: Kita akan merakit kerangka layout admin di `resources/views/components/layouts/admin.blade.php` yang punya:
- Sidebar dengan 2 grup menu (*Menu Utama* dan *Pengaturan*) + penanda aktif `request()->routeIs()`.
- Tombol toggle sidebar di HP (disertai backdrop gelap saat terbuka di HP).
- Navbar dengan slot breadcrumb dan dropdown profil user.

### Langkah 1: Komponen Link Sidebar (`resources/views/components/admin/nav-link.blade.php`)

```blade
@props([
    'href',
    'active' => false,
])

<a
    href="{{ $href }}"
    {{ $attributes->merge([
        'class' => 'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ' .
            ($active
                ? 'bg-indigo-600 text-white'
                : 'text-slate-300 hover:bg-slate-800 hover:text-white')
    ]) }}
>
    {{ $slot }}
</a>
```

### Langkah 2: Layout Admin (`resources/views/components/layouts/admin.blade.php`)

```blade
@props(['title' => 'Dashboard Admin'])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} — Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-800">
    <div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="flex min-h-screen">
        {{-- Backdrop HP saat sidebar terbuka --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
        ></div>

        {{-- Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 flex w-64 shrink-0 flex-col bg-slate-900 p-4 text-slate-200 transition-transform duration-200 lg:static lg:translate-x-0"
        >
            <div class="mb-6 flex items-center justify-between px-2">
                <a href="{{ route('admin.dashboard') }}" class="text-lg font-bold text-white">
                    TokoAdmin
                </a>
                <button type="button" @click="sidebarOpen = false" class="text-slate-400 lg:hidden" aria-label="Tutup menu">
                    &times;
                </button>
            </div>

            <nav class="flex-1 space-y-6">
                <div>
                    <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Menu Utama
                    </p>
                    <div class="space-y-1">
                        <x-admin.nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">
                            Dashboard
                        </x-admin.nav-link>
                        <x-admin.nav-link :href="route('admin.employees.index')" :active="request()->routeIs('admin.employees.*')">
                            Karyawan
                        </x-admin.nav-link>
                    </div>
                </div>

                @auth
                    @if ((auth()->user()->role ?? 'admin') === 'admin')
                        <div>
                            <p class="mb-2 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                Pengaturan
                            </p>
                            <div class="space-y-1">
                                <x-admin.nav-link :href="route('admin.settings')" :active="request()->routeIs('admin.settings')">
                                    Sistem
                                </x-admin.nav-link>
                            </div>
                        </div>
                    @endif
                @endauth
            </nav>
        </aside>

        {{-- Area Kanan: Navbar + Konten --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden"
                        aria-label="Buka menu"
                    >
                        &#9776;
                    </button>

                    {{-- Breadcrumb --}}
                    <nav aria-label="Breadcrumb" class="text-sm text-slate-500">
                        @isset($breadcrumb)
                            {{ $breadcrumb }}
                        @else
                            <span class="font-medium text-slate-800">{{ $title }}</span>
                        @endisset
                    </nav>
                </div>

                {{-- Menu Pengguna di Navbar --}}
                <x-dropdown align="right">
                    <x-slot:trigger>
                        <button type="button" class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            <span>{{ auth()->user()->name ?? 'Admin' }}</span>
                            <span class="text-xs">&#9662;</span>
                        </button>
                    </x-slot:trigger>

                    <a href="#" role="menuitem" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Profil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" role="menuitem" class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                            Keluar
                        </button>
                    </form>
                </x-dropdown>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @if (session('success'))
                    <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
```

### Langkah 3: Contoh Halaman dengan Breadcrumb (`resources/views/admin/employees-preview.blade.php`)

```blade
<x-layouts.admin title="Data Karyawan">
    <x-slot:breadcrumb>
        <ol class="flex items-center gap-2">
            <li><a href="{{ route('admin.dashboard') }}" class="hover:text-indigo-600">Admin</a></li>
            <li>/</li>
            <li class="font-medium text-slate-800">Karyawan</li>
        </ol>
    </x-slot:breadcrumb>

    <x-card title="Daftar Karyawan">
        <p class="text-sm text-slate-600">Konten tabel karyawan akan kita bangun di Materi 82.</p>
    </x-card>
</x-layouts.admin>
```

*(Pastikan nama route `admin.dashboard`, `admin.employees.index`, `admin.settings`, dan `logout` terdaftar di `routes/web.php`.)*

**Tebak dulu:**
1. Mengapa pada pembungkus area kanan kita menuliskan `class="flex min-w-0 flex-1 flex-col"` (khususnya `min-w-0`)?
2. Jika kamu membuka `/admin/employees/5/edit` dengan nama route `admin.employees.edit`, apakah link "Karyawan" di sidebar tetap menyala aktif?

*Jawaban:*
1. Dalam Flexbox, elemen `flex-1` secara default punya `min-width: auto`, sehingga jika di dalamnya ada tabel lebar ber-`overflow-x-auto`, area kanan bisa ikut melebar keluar layar. `min-w-0` memaksa area kanan tetap pas selebar sisa layar.
2. Ya, karena kita memakai `request()->routeIs('admin.employees.*')` yang mencocokkan semua route berawalan `admin.employees.`.

**Cara menjalankan:**
Jalankan `php artisan serve` dan `npm run dev`, lalu uji halaman di ukuran desktop dan ukuran HP (375px) lewat DevTools.

---

## 6. Cek di Browser / Terminal / Database

1. **Uji Sidebar HP:** Kecilkan layar ke 375px di DevTools. Sidebar harus tersembunyi. Klik tombol `☰` di navbar → sidebar meluncur masuk dari kiri dan muncul backdrop gelap. Klik area gelap atau tekan `Escape` → sidebar menutup kembali.
2. **Uji Menu Aktif:** Buka halaman `/admin` dan `/admin/employees`, pastikan warna latar `bg-indigo-600` berpindah sesuai halaman aktif.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa `min-w-0` pada Area Konten Utama di Sebelah Sidebar
- **Gejala:** Ketika di dalam `<main>` ada tabel lebar dengan `overflow-x-auto`, seluruh halaman ikut meluber ke kanan.
- **Penyebab:** Flex child dengan `flex-1` tidak mau menyusut lebih kecil dari isi di dalamnya tanpa `min-w-0`.
- **Versi benar:** Selalu tambahkan `min-w-0` pada `div` pembungkus area kanan (`flex min-w-0 flex-1 flex-col`).

### Kesalahan 2: Menulis `request()->is('admin/employees')` Tanpa Wildcard `*`
- **Gejala:** Menu menyala di `/admin/employees`, tetapi mati saat masuk ke `/admin/employees/create`.
- **Penyebab:** Pencocokan eksak tidak mencakup sub-halaman.
- **Versi benar:** Gunakan `request()->routeIs('admin.employees.*')`.

### Kesalahan 3: Mengandalkan `@if` di Sidebar Sebagai Satu-satunya Pengaman Role
- **Gejala:** Link tidak muncul di sidebar, tetapi user biasa tetap bisa membuka `/admin/settings` dengan mengetik URL-nya langsung di address bar.
- **Penyebab:** Menyembunyikan menu di Blade tidak memblokir route di server.
- **Versi benar:** Pasang middleware role/permission di `routes/web.php` atau Policy di controller.

---

## 8. Keamanan dan Keterkaitan

- **Tombol Keluar (Logout) wajib memakai `<form method="POST">` + `@csrf`:** Jangan pernah membuat link logout dengan `<a href="/logout">` (`GET`), karena penyerang bisa memaksa user ter-logout otomatis lewat tag `<img src="https://app.test/logout">`.
- **Keterkaitan:** Kerangka `<x-layouts.admin>` ini sudah siap menampung halaman CRUD lengkap. Di **Materi 82 (Form dan Table)** kita akan mengisi bagian `<main>` dengan form dan tabel manajemen data karyawan.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Kerangka admin untuk **Sistem Perpustakaan Kampus** dengan menu: *Beranda* (`lib.dashboard`), *Buku* (`lib.books.*`), *Peminjaman* (`lib.loans.*`), dan grup *Laporan* (`lib.reports.*`).

### Level 1 (Mudah)
Buat komponen `<x-admin.nav-link>` dan gunakan untuk 2 link (*Beranda* dan *Buku*) dengan `request()->routeIs(...)`.

### Level 2 (Sedang)
Tambahkan pengelompokan menu (*Sirkulasi* dan *Laporan*), di mana grup *Laporan* hanya tampil jika user memiliki role `'kepala_perpus'` (`auth()->user()?->role === 'kepala_perpus'`).

### Level 3 (Menantang)
Buat komponen `<x-breadcrumb :items="[...]" />` tanpa kerangka kode dengan syarat:
- Menerima array `$items`, misalnya `[['label' => 'Beranda', 'url' => '/lib'], ['label' => 'Buku']]`.
- Item yang punya `'url'` dirender sebagai `<a>`, item terakhir (tanpa `'url'`) dirender tebal sebagai halaman aktif.
- Dipisahkan oleh tanda `/` secara otomatis menggunakan `$loop->last`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Gunakan `:active="request()->routeIs('lib.books.*')"`.
- Level 2: Bungkus grup Laporan dengan `@auth @if(...) ... @endif @endauth`.
- Level 3: Loop `$items` dengan `@foreach`, cek `@if (!$loop->last) <span>/</span> @endif`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa pada layout admin dengan Flexbox kita perlu memberi `min-w-0` pada container konten utama di sebelah sidebar?
2. Apa keuntungan memakai `request()->routeIs('admin.employees.*')` dibandingkan mencocokkan URL string secara manual?
3. Mengapa tombol "Keluar" (Logout) di dropdown navbar harus menggunakan `<form method="POST">` dan `@csrf`, bukan tag `<a>` biasa?
4. Bagaimana cara memastikan sidebar di HP bisa ditutup dengan menekan tombol `Escape` maupun mengklik area gelap di luar sidebar?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana satu kode sidebar yang sama bisa tampil melayang (*drawer*) di HP dan tetap menetap di sebelah kiri pada layar desktop?

---

## 11. Ringkasan Cepat

- Gunakan `x-data="{ sidebarOpen: false }"` untuk mengontrol sidebar mobile.
- Gabungkan `-translate-x-full` (sembunyi di HP) dengan `lg:static lg:translate-x-0` (tampil tetap di desktop).
- Selalu beri `min-w-0 flex-1` pada container utama agar tabel lebar tidak merusak layout flex.
- Tandai menu aktif dengan `request()->routeIs('nama.grup.*')`.
- Kelompokkan menu dengan label grup dan saring tampilan sensitif memakai `@auth` / `@can` (tetap wajib dilindungi middleware di route!).
- Buat tombol logout selalu menggunakan `<form method="POST">` + `@csrf`.

---

**Materi berikutnya:** [82. Form dan Table](./82-form-dan-table.md). Kerangka dashboard admin sudah berdiri kokoh; di materi berikutnya kita akan mengisi isinya dengan komponen Form yang mendukung `old()` dan error validasi, serta Tabel data dengan pencarian, filter, dan pengurutan.
