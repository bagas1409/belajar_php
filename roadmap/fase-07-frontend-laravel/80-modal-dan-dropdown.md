# 80. Modal dan Dropdown

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, Tailwind CSS v4, Alpine.js 3.x + `@alpinejs/focus`.

---

## 1. Gambaran Besar

Di aplikasi web modern, tombol "Hapus" tidak boleh langsung menghapus data hanya dengan satu klik karena berisiko tertekan tidak sengaja. Memakai `confirm('Yakin?')` bawaan browser juga terlihat kaku dan tidak bisa dikustomisasi tampilannya. Selain itu, navbar membutuhkan menu dropdown profil pengguna yang rapi, bisa ditutup saat mengklik area luar atau menekan tombol `Escape`.

Kalau modal dan dropdown dibuat asal-asalan tanpa manajemen fokus dan aksesibilitas, pengguna keyboard (`Tab` / `Escape`) akan kebingungan karena kursor tetap melompat ke elemen di belakang layar gelap modal. Materi ini membungkus Modal dan Dropdown menjadi komponen Blade + Alpine.js yang aman, aksesibel, dan siap dipakai ulang di seluruh aplikasi.

---

## 2. Analogi Dunia Nyata

Bayangkan **ruang rapat tertutup kaca (Modal)** dan **laci meja cepat (Dropdown)**:
- Saat **ruang rapat (Modal)** dibuka, lampu koridor di luar diredupkan (*backdrop*), pintu dikunci agar fokus tetap di dalam ruangan (**`x-trap`** dari `@alpinejs/focus`), dan kamu bisa keluar kapan saja dengan menekan tombol darurat **`Escape`** atau mengetuk kaca luar (**`@click.outside`**).
- Saat **laci meja (Dropdown)** dibuka, daftar opsi muncul tepat di bawah tombol pemicunya, dan otomatis menutup begitu kamu mengklik tempat lain di ruangan.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Pintu ruang rapat tertutup | Komponen `<x-modal>` dengan `x-show` & `x-transition` |
| Fokus tetap di dalam ruangan | `x-trap.noscroll="open"` (plugin `@alpinejs/focus`) |
| Keluar lewat tombol darurat / klik luar | `@keydown.escape.window="open = false"` dan `@click.outside` |
| Penanda ruangan untuk pembaca layar | `role="dialog"`, `aria-modal="true"`, `aria-expanded` |
| Surat perintah resmi penghancuran data | `<form method="POST">` + `@csrf` + `@method('DELETE')` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript / React Biasa | Di Blade + Alpine.js | Status & Catatan |
| :--- | :--- | :--- |
| `window.confirm('Yakin hapus?')` | `<x-modal>` konfirmasi dengan form `DELETE` | **BERBEDA**: Jauh lebih rapi, bisa tampilkan nama item yang dihapus, dan tetap memakai form `@csrf` + `@method('DELETE')`. |
| Library Headless UI / Radix UI di React | Alpine.js + `@alpinejs/focus` (`x-trap`) | **SAMA** tujuannya: mengelola fokus keyboard, `Escape`, dan klik luar secara otomatis. |
| Menulis `document.addEventListener('click', ...)` manual | `@click.outside="open = false"` | **BERBEDA**: Modifier `.outside` sudah built-in di Alpine.js. |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Komponen Dropdown (`resources/views/components/dropdown.blade.php`)

```blade
@props(['align' => 'right'])

@php
    $alignment = $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right';
@endphp

<div x-data="{ open: false }" @keydown.escape.window="open = false" class="relative inline-block text-left">
    <div @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true">
        {{ $trigger }}
    </div>

    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @click.outside="open = false"
        role="menu"
        class="absolute z-30 mt-2 w-48 rounded-lg border border-slate-200 bg-white py-1 shadow-lg {{ $alignment }}"
    >
        {{ $slot }}
    </div>
</div>
```

Penjelasan baris penting:
- `@keydown.escape.window="open = false"`: Menutup dropdown saat tombol `Escape` ditekan dari mana saja.
- `@click.outside="open = false"`: Menutup dropdown jika user mengklik area di luar `<div>` menu.
- `:aria-expanded="open.toString()"`: Memberi tahu pembaca layar (*screen reader*) apakah menu sedang terbuka atau tertutup.

### 4.2 Komponen Modal dengan `@alpinejs/focus` (`resources/views/components/modal.blade.php`)

```blade
@props([
    'name',
    'title' => 'Konfirmasi',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
>
    {{-- Latar gelap (Backdrop) --}}
    <div
        x-show="open"
        x-transition.opacity
        @click="open = false"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"
    ></div>

    {{-- Kotak Modal dengan x-trap.noscroll --}}
    <div
        x-show="open"
        x-trap.noscroll="open"
        x-transition
        @click.stop
        class="relative z-10 w-full max-w-md rounded-xl bg-white p-6 shadow-xl"
    >
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-slate-900">{{ $title }}</h3>
            <button
                type="button"
                @click="open = false"
                aria-label="Tutup modal"
                class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
            >
                &times;
            </button>
        </div>

        <div>
            {{ $slot }}
        </div>
    </div>
</div>
```

Penjelasan:
- `x-trap.noscroll="open"`: Fitur dari `@alpinejs/focus`. Saat `open` bernilai `true`, tombol `Tab` hanya berputar di dalam kotak modal (tidak melompat ke halaman di belakangnya), dan `.noscroll` mengunci scroll halaman belakang.
- `@click="open = false"` pada backdrop + `@click.stop` pada kotak modal: Mengklik area gelap di luar kotak menutup modal, sedangkan mengklik di dalam kotak tidak menutupnya.
- `x-on:open-modal.window`: Membuka modal dari tombol mana pun cukup dengan `$dispatch('open-modal', 'nama-modal')`.

### 4.3 Perjalanan Sebuah Request Hapus lewat Modal

```text
User klik tombol "Hapus" di baris data
  → Alpine memicu $dispatch('open-modal', 'confirm-delete')
  → Modal terbuka (client-side, tanpa request ke server)
  → User klik "Ya, Hapus" (tombol submit di dalam modal)
  → Browser mengirim POST ke /items/{id} dengan _token (@csrf) & _method=DELETE (@method('DELETE'))
  → Laravel Router mengarahkan ke ItemController@destroy
  → Data dihapus di PostgreSQL → Redirect + flash message sukses
```

---

## 5. Studi Kasus Utama: Konfirmasi Hapus Data dan Menu Pengguna di Navbar

Cerita: Di halaman admin daftar kategori produk, kita butuh **Dropdown Menu Pengguna** di pojok kanan navbar (berisi link Profil dan Logout) serta satu **Modal Konfirmasi Hapus** yang bisa dipakai ulang untuk menghapus kategori mana pun tanpa membuat 100 modal di dalam loop.

### Langkah 1: Route & Controller Sederhana (`routes/web.php`)

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/demo-modal-dropdown', function () {
    $categories = [
        (object) ['id' => 1, 'name' => 'Elektronik'],
        (object) ['id' => 2, 'name' => 'Peralatan Rumah'],
        (object) ['id' => 3, 'name' => 'Buku & Alat Tulis'],
    ];

    return view('demo-modal-dropdown', compact('categories'));
});

Route::delete('/categories/{id}', function (int $id) {
    return back()->with('success', "Kategori #{$id} berhasil dihapus.");
})->name('categories.destroy');
```

### Langkah 2: View (`resources/views/demo-modal-dropdown.blade.php`)

```blade
<x-layouts.public title="Modal & Dropdown">
    {{-- Navbar dengan Dropdown Menu Pengguna --}}
    <div class="mb-6 flex items-center justify-between rounded-xl border border-slate-200 bg-white px-5 py-3">
        <span class="font-bold text-slate-800">Manajemen Kategori</span>

        <x-dropdown align="right">
            <x-slot:trigger>
                <button type="button" class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium hover:bg-slate-50">
                    <span>Admin Toko</span>
                    <span class="text-xs">&#9662;</span>
                </button>
            </x-slot:trigger>

            <a href="#" role="menuitem" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Profil Saya</a>
            <a href="#" role="menuitem" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-100">Pengaturan</a>
            <hr class="my-1 border-slate-100">
            <form method="POST" action="#">
                @csrf
                <button type="submit" role="menuitem" class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                    Keluar
                </button>
            </form>
        </x-dropdown>
    </div>

    @if (session('success'))
        <x-alert type="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif

    {{-- Satu State Pemegang Target Hapus untuk Seluruh Tabel --}}
    <div x-data="{ deleteUrl: '', itemName: '' }">
        <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white">
            @foreach ($categories as $category)
                <div class="flex items-center justify-between px-5 py-3">
                    <span class="font-medium text-slate-800">{{ $category->name }}</span>
                    <x-button
                        variant="danger"
                        @click="
                            deleteUrl = @js(route('categories.destroy', $category->id));
                            itemName = @js($category->name);
                            $dispatch('open-modal', 'delete-category');
                        "
                    >
                        Hapus
                    </x-button>
                </div>
            @endforeach
        </div>

        {{-- Satu Modal Dipakai Ulang untuk Semua Baris --}}
        <x-modal name="delete-category" title="Konfirmasi Hapus">
            <p class="text-sm text-slate-600">
                Apakah kamu yakin ingin menghapus kategori <strong x-text="itemName"></strong>? Tindakan ini tidak bisa dibatalkan.
            </p>

            <form :action="deleteUrl" method="POST" class="mt-6 flex justify-end gap-2">
                @csrf
                @method('DELETE')

                <button
                    type="button"
                    @click="$dispatch('close-modal', 'delete-category')"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Batal
                </button>
                <x-button type="submit" variant="danger">Ya, Hapus</x-button>
            </form>
        </x-modal>
    </div>
</x-layouts.public>
```

**Tebak dulu:**
1. Mengapa di dalam form modal kita menulis `:action="deleteUrl"` (memakai titik dua `:`) dan bukan `action="deleteUrl"`?
2. Mengapa kita meletakkan `<x-modal>` **di luar** `@foreach`, bukan di dalam `@foreach`?

*Jawaban:*
1. Karena `deleteUrl` adalah variabel Alpine.js. Dengan `:action`, Alpine mengisi atribut `action` HTML secara dinamis sesuai tombol baris mana yang baru saja diklik.
2. Jika ditaruh di dalam `@foreach` dengan 100 baris data, HTML akan berisi 100 kotak modal yang berat dan menduplikasi event listener. Satu modal di luar loop jauh lebih ringan dan rapi.

**Cara menjalankan:**
Pastikan `@alpinejs/focus` sudah terpasang dan terdaftar di `resources/js/app.js`, jalankan `php artisan serve` dan `npm run dev`, lalu buka `http://127.0.0.1:8000/demo-modal-dropdown`.

---

## 6. Cek di Browser / Terminal / Database

1. **Uji Keyboard & Fokus:** Klik tombol "Hapus", lalu tekan tombol `Tab` berkali-kali. Perhatikan kursor fokus hanya berputar antara tombol tutup (`×`), tombol "Batal", dan tombol "Ya, Hapus" — tidak pernah keluar ke belakang layar gelap. Tekan `Escape` untuk memastikan modal langsung menutup.
2. **Uji Tab Network saat Submit Modal:** Klik "Ya, Hapus", buka DevTools → tab **Network**, pastikan request yang terkirim bertipe `POST` dengan payload `_token` dan `_method: DELETE` serta mendapat respons redirect `302`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa `@alpinejs/focus` saat Memakai `x-trap`
- **Gejala:** Fokus tombol `Tab` masih bisa keluar ke elemen di belakang modal dan scroll halaman belakang masih bergerak.
- **Penyebab:** Plugin `@alpinejs/focus` belum di-install atau lupa baris `Alpine.plugin(focus);` sebelum `Alpine.start();` di `resources/js/app.js`.
- **Versi benar:** Pastikan `Alpine.plugin(focus)` dipanggil **sebelum** `Alpine.start()`.

### Kesalahan 2: Lupa `@csrf` atau `@method('DELETE')` di Form Modal
- **Gejala:** Klik "Ya, Hapus" memunculkan error **419 Page Expired** atau **405 Method Not Allowed**.
- **Penyebab:** Form di dalam modal tetap tunduk pada aturan keamanan CSRF dan method spoofing Laravel.
- **Versi benar:** Selalu tulis `@csrf` dan `@method('DELETE')` di dalam `<form :action="deleteUrl" method="POST">`.

### Kesalahan 3: Dropdown Tertutup Saat Mengklik Isi Menu atau Tidak Bisa Ditutup Klik Luar
- **Gejala:** Mengklik area di luar dropdown tidak menutup menu, atau dropdown terpotong di dalam tabel.
- **Penyebab:** Lupa `@click.outside="open = false"` atau pembungkus dropdown di dalam elemen ber-`overflow-hidden`.
- **Versi benar:** Tambahkan `@click.outside="open = false"` dan beri `z-30` atau `z-50` pada menu dropdown.

---

## 8. Keamanan dan Keterkaitan

- **Modal konfirmasi hanyalah pengaman UX, bukan otorisasi:** Penyerang tetap bisa mengirim request `DELETE /categories/1` langsung lewat Postman/cURL tanpa pernah membuka modal. Jadi di controller (`destroy`), tetap wajib cek autentikasi dan kepemilikan/role user!
- **Gunakan `@js(...)`** saat melempar nama item (`$category->name`) ke ekspresi `@click` agar nama yang mengandung tanda kutip seperti `Buku "Laskar"` tidak merusak JavaScript.
- **Keterkaitan:** Komponen `<x-dropdown>` dan `<x-modal>` ini akan langsung kita pasang ke **Sidebar & Navbar Admin (Materi 81)** serta **Tabel Data Karyawan (Materi 82)**.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Halaman **Daftar Anggota Klub** (`members` berisi `id`, `name`, `email`).

### Level 1 (Mudah)
Buat dropdown menu "Aksi Cepat" di atas halaman memakai `<x-dropdown>` yang berisi link "Tambah Anggota" dan "Ekspor Daftar". Uji klik di luar dan tombol `Escape`.

### Level 2 (Sedang)
Buat tombol "Reset Password" pada setiap baris anggota yang membuka `<x-modal name="reset-password" title="Reset Password">` menggunakan `$dispatch('open-modal', 'reset-password')`.

### Level 3 (Menantang)
Lengkapi kasus Level 2 tanpa kerangka kode dengan syarat:
- Hanya ada **satu** `<x-modal>` di luar `@foreach`.
- Saat tombol "Hapus Anggota" di baris mana pun diklik, modal menampilkan teks `"Hapus anggota [Nama Anggota] ([Email])?"`.
- Tombol konfirmasi di modal mengirim `DELETE` ke `route('members.destroy', ...)` lengkap dengan `@csrf` dan `@method('DELETE')`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Pastikan ada `<x-slot:trigger>` di dalam `<x-dropdown>`.
- Level 2: Pastikan `name` di `<x-modal>` sama persis dengan argumen kedua `$dispatch('open-modal', '...')`.
- Level 3: Simpan `deleteUrl`, `memberName`, dan `memberEmail` di `x-data` pembungkus tabel.

</details>

---

## 10. Cek Pemahaman

1. Apa fungsi `x-trap.noscroll="open"` pada komponen modal, dan plugin apa yang harus dipasang agar direktif ini bekerja?
2. Mengapa kita menggunakan `@click.stop` pada kotak dialog modal dan `@click="open = false"` pada backdrop gelapnya?
3. Mengapa lebih baik meletakkan **satu** `<x-modal>` di luar loop `@foreach` daripada satu modal di setiap baris?
4. Atribut ARIA apa saja yang sebaiknya ada di dropdown dan modal agar ramah pembaca layar (*screen reader*)?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana alur pengiriman data dari tombol "Hapus" di baris tabel sampai request `DELETE` benar-benar diterima oleh controller Laravel?

---

## 11. Ringkasan Cepat

- Gunakan `@click.outside="open = false"` dan `@keydown.escape.window="open = false"` pada dropdown dan modal.
- Pasang `@alpinejs/focus` dan pakai `x-trap.noscroll="open"` agar fokus `Tab` terkunci di dalam modal.
- Gunakan `role="dialog"`, `aria-modal="true"`, dan `:aria-expanded` untuk aksesibilitas dasar.
- Gunakan `$dispatch('open-modal', 'nama')` untuk memicu modal dari mana saja, dan satu modal untuk banyak baris data.
- Form hapus di dalam modal tetap wajib memakai `method="POST"`, `:action="..."`, `@csrf`, dan `@method('DELETE')`.
- Bungkus nilai PHP dengan `@js(...)` sebelum memasukkannya ke event `@click` Alpine.

---

**Materi berikutnya:** [81. Sidebar dan Navbar](./81-sidebar-dan-navbar.md). Komponen `<x-dropdown>` yang baru kita buat akan kita pasang langsung ke Navbar dashboard admin bersama Sidebar yang responsif dan menu aktif otomatis.
