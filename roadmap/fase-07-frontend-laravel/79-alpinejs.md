# 79. Alpine.js

> **Fase 7: FRONTEND LARAVEL**  
> **Acuan versi:** Laravel 13, Alpine.js 3.x (`alpinejs` + `@alpinejs/focus`), Vite.

---

## 1. Gambaran Besar

Halaman Blade yang dirender dari server bersifat statis di browser: kalau kamu ingin membuat tab yang berpindah isi, accordion yang bisa buka-tutup, atau penghitung karakter teks secara langsung saat mengetik, PHP tidak bisa melakukannya tanpa me-reload halaman. Menulis `document.querySelector` dan `addEventListener` secara manual dengan JavaScript murni juga cepat membuat kode berantakan dan sulit dirawat.

Alpine.js adalah library JavaScript super ringan yang memberikan perilaku reaktif langsung di dalam HTML Blade dengan sintaks mirip Tailwind/Vue. Kamu tidak perlu membangun proyek SPA terpisah atau mengorbankan kesederhanaan Blade hanya demi interaktivitas UI seperti modal, dropdown, tab, dan sidebar.

---

## 2. Analogi Dunia Nyata

Bayangkan **rumah yang sudah jadi dibangun (HTML dari Blade)**:
- Kalau kamu ingin memasang saklar lampu pintar dan gorden otomatis di ruang tamu, kamu tidak perlu **merobohkan rumah dan membangunnya ulang dengan kerangka baja baru** (seperti memigrasi seluruh halaman ke React SPA).
- Kamu cukup memasang **modul otomasi kecil (`x-data`)** tepat di saklar atau gorden yang butuh bergerak. Bagian rumah lain tetap kokoh sebagai HTML biasa dari server.

| Bagian Analogi | Bagian Teknis Asli |
| :--- | :--- |
| Rumah yang sudah jadi dari server | HTML hasil render Blade |
| Kotak kendali pintar di satu area | Atribut `x-data="{ open: false }"` pada elemen pembungkus |
| Tombol saklar | `x-on:click="..."` atau singkatnya `@click="..."` |
| Lampu menyala/mati sesuai saklar | `x-show="open"` atau `x-if="open"` |
| Kabel penghubung input dan teks | `x-model="pesan"` |

---

## 3. Peta dari yang Sudah Kamu Tahu

Kamu sudah mengenal **`useState` dan event handler di React**.

| Di React (SPA / Client) | Di Alpine.js 3.x (Di dalam Blade) | Status & Catatan |
| :--- | :--- | :--- |
| `const [open, setOpen] = useState(false)` | `x-data="{ open: false }"` | **SAMA** sebagai state lokal komponen. |
| `onClick={() => setOpen(!open)}` | `@click="open = !open"` (atau `x-on:click`) | **SAMA**, di Alpine mutasi variabel langsung memicu update UI. |
| `className={active ? 'bg-blue-500' : ''}` | `:class="active ? 'bg-blue-500' : ''"` (atau `x-bind:class`) | **SAMA**, pakai titik dua `:` untuk atribut dinamis. |
| `value={text} onChange={e => setText(e.target.value)}` | `x-model="text"` | **BERBEDA**: `x-model` melakukan *two-way binding* otomatis. |
| `{open && <Box />}` (menghapus dari DOM) | `<template x-if="open"><Box /></template>` | **SAMA** menghapus dari DOM, sedangkan `x-show="open"` hanya menyembunyikan via CSS `display: none`. |
| Mengambil DOM via `useRef` | `x-ref="inputNama"` lalu `$refs.inputNama.focus()` | **SAMA**. |

### Kapan Alpine.js Cukup vs Kapan Butuh Framework SPA (React)?
- **Alpine.js cukup** untuk 90% kebutuhan aplikasi Blade/CRUD/Dashboard: dropdown, modal, sidebar mobile, tab, accordion, notifikasi toast, filter cepat, preview gambar upload.
- **Butuh SPA (React/Vue)** jika aplikasimu punya state global sangat kompleks yang saling terkait di satu layar tanpa reload (misalnya editor desain grafis seperti Canva, spreadsheet interaktif penuh, atau aplikasi chat real-time kaya fitur).

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Memasang Alpine.js 3.x + `@alpinejs/focus` via npm + Vite

Di terminal proyek Laravel, instal Alpine dan plugin `focus` (yang nanti dipakai di Materi 80 untuk modal):

```bash
npm install alpinejs @alpinejs/focus
```

Lalu daftarkan di `resources/js/app.js`:

```js
import './bootstrap';
import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';

Alpine.plugin(focus);
window.Alpine = Alpine;

Alpine.start();
```

Penjelasan:
- `Alpine.plugin(focus)`: Mengaktifkan direktif `x-trap` untuk menjebak fokus keyboard di dalam modal.
- `window.Alpine = Alpine`: Memudahkan inspeksi di Console browser jika perlu.
- `Alpine.start()`: Menghidupkan Alpine di seluruh halaman yang memuat `@vite(['resources/css/app.css', 'resources/js/app.js'])`.

### 4.2 Direktif Dasar Alpine.js

1. **`x-data`**: Mendefinisikan state dan fungsi lokal untuk elemen itu beserta anak-anaknya.
2. **`x-show` vs `x-if`**:
   - `x-show="open"` menyembunyikan elemen dengan `style="display: none;"`. Elemen tetap ada di DOM (cocok untuk dropdown/tab yang sering dibuka-tutup).
   - `<template x-if="open">...</template>` benar-benar menambah/menghapus elemen dari DOM (wajib dibungkus tag `<template>`).
3. **`x-transition`**: Menambahkan animasi halus saat `x-show` berubah.
4. **`x-cloak`**: Mencegah elemen yang seharusnya tersembunyi berkedip sesaat sebelum Alpine selesai dimuat. Tambahkan di `resources/css/app.css`:
   ```css
   [x-cloak] { display: none !important; }
   ```
5. **`$dispatch('nama-event', data)`**: Mengirim custom event dari satu komponen Alpine ke komponen Alpine lain di halaman yang sama (misalnya tombol hapus mengirim event ke modal konfirmasi).

### 4.3 Perjalanan Sebuah Request dengan Alpine.js

```text
1. Browser meminta halaman ke Laravel → Blade merender HTML + atribut x-data/x-show
2. Browser menerima HTML → CSS [x-cloak] menyembunyikan elemen tertutup agar tidak berkedip
3. Vite memuat resources/js/app.js → Alpine.start() berjalan, membaca x-data, mengaktifkan event listener
4. User klik tombol @click="open = true" → Alpine mengubah DOM di browser secara instan TANPA request ke server
```

---

## 5. Studi Kasus Utama: Komponen Interaktif di Halaman Blade (Tab, Accordion, Penghitung Karakter)

Cerita: Halaman bantuan dan umpan balik pengguna membutuhkan 3 widget interaktif ringan tanpa reload: Tab informasi, Accordion FAQ, dan form umpan balik dengan penghitung karakter langsung.

### Langkah 1: Tambahkan `[x-cloak]` di `resources/css/app.css`

Pastikan baris ini ada di `resources/css/app.css`:
```css
[x-cloak] {
    display: none !important;
}
```

### Langkah 2: Halaman Interaktif (`resources/views/alpine-demo.blade.php`)

```blade
<x-layouts.public title="Demo Alpine.js">
    <div class="space-y-8">
        {{-- 1. Widget Tab + $dispatch notifikasi --}}
        <x-card title="1. Informasi Layanan (Tab)">
            <div x-data="{ tab: 'umum' }">
                <div class="flex gap-2 border-b border-slate-200 pb-2">
                    <button
                        type="button"
                        @click="tab = 'umum'"
                        :class="tab === 'umum' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700'"
                        class="rounded-md px-3 py-1.5 text-sm font-medium"
                    >
                        Umum
                    </button>
                    <button
                        type="button"
                        @click="tab = 'jadwal'"
                        :class="tab === 'jadwal' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700'"
                        class="rounded-md px-3 py-1.5 text-sm font-medium"
                    >
                        Jam Operasional
                    </button>
                </div>

                <div x-show="tab === 'umum'" x-transition class="pt-3 text-sm text-slate-600">
                    Layanan akademik tersedia untuk seluruh mahasiswa aktif.
                </div>
                <div x-show="tab === 'jadwal'" x-cloak x-transition class="pt-3 text-sm text-slate-600">
                    Senin – Jumat, pukul 08.00 – 16.00 WIB.
                </div>
            </div>
        </x-card>

        {{-- 2. Widget Accordion FAQ --}}
        <x-card title="2. Pertanyaan Umum (Accordion)">
            <div x-data="{ openFaq: null }" class="divide-y divide-slate-200">
                @foreach ([1 => 'Bagaimana cara reset password?', 2 => 'Berapa lama proses verifikasi?'] as $id => $question)
                    <div class="py-3">
                        <button
                            type="button"
                            @click="openFaq = (openFaq === {{ $id }} ? null : {{ $id }})"
                            class="flex w-full items-center justify-between text-left text-sm font-semibold text-slate-800"
                        >
                            <span>{{ $question }}</span>
                            <span x-text="openFaq === {{ $id }} ? '−' : '+'"></span>
                        </button>
                        <div x-show="openFaq === {{ $id }}" x-cloak x-transition class="mt-2 text-sm text-slate-600">
                            Silakan hubungi admin atau cek menu profil akun kamu.
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        {{-- 3. Penghitung Karakter + x-ref + $dispatch --}}
        <x-card title="3. Kotak Saran (Penghitung Karakter)">
            <div x-data="{ message: '', max: 100 }">
                <textarea
                    x-ref="inputSaran"
                    x-model="message"
                    maxlength="100"
                    rows="3"
                    placeholder="Tulis saran singkat..."
                    class="w-full rounded-lg border border-slate-300 p-3 text-sm focus:border-indigo-500 focus:outline-none"
                ></textarea>

                <div class="mt-2 flex items-center justify-between text-xs">
                    <span :class="message.length >= 90 ? 'font-bold text-red-600' : 'text-slate-500'">
                        <span x-text="message.length"></span> / <span x-text="max"></span> karakter
                    </span>
                    <button
                        type="button"
                        @click="message = ''; $refs.inputSaran.focus(); $dispatch('notify', 'Teks saran dibersihkan!')"
                        class="text-indigo-600 hover:underline"
                    >
                        Bersihkan
                    </button>
                </div>
            </div>

            {{-- Pendengar event $dispatch --}}
            <div
                x-data="{ notice: '' }"
                @notify.window="notice = $event.detail; setTimeout(() => notice = '', 2500)"
                x-show="notice !== ''"
                x-cloak
                x-transition
                class="mt-3 rounded bg-emerald-50 p-2 text-xs text-emerald-700"
            >
                <span x-text="notice"></span>
            </div>
        </x-card>
    </div>
</x-layouts.public>
```

**Tebak dulu:**
1. Mengapa pada tab kedua (`tab === 'jadwal'`) kita menambahkan `x-cloak`, sedangkan di tab pertama tidak perlu?
2. Apa yang terjadi saat tombol "Bersihkan" diklik pada kotak saran?

*Jawaban:*
1. Tab kedua awalnya bernilai `false` (tersembunyi). Tanpa `x-cloak`, saat halaman baru dimuat sebelum JS Alpine berjalan, isi tab kedua akan sempat berkedip muncul sesaat lalu hilang.
2. Variabel `message` dikosongkan (`''`), kursor otomatis fokus kembali ke textarea lewat `$refs.inputSaran.focus()`, dan event `notify` dikirim ke window sehingga kotak pesan hijau muncul selama 2,5 detik.

**Cara menjalankan:**
Pastikan `php artisan serve` dan `npm run dev` aktif, lalu buka `http://127.0.0.1:8000/alpine-demo` (daftarkan `Route::view('/alpine-demo', 'alpine-demo');` di `routes/web.php`).

---

## 6. Cek di Browser / Terminal / Database

1. **Console DevTools:** Ketik `window.Alpine` di tab Console. Jika terpasang benar, akan tampil objek Alpine (bukan `undefined`).
2. **Tab Elements:** Klik tombol tab atau accordion sambil melihat panel Elements di DevTools — perhatikan atribut `style="display: none;"` otomatis berubah tanpa ada request baru di tab Network.

---

## 7. Kesalahan Umum

### Kesalahan 1: Menulis `x-if` Langsung di `<div>` Bukan `<template>`
- **Kode salah:** `<div x-if="open">Konten</div>`
- **Gejala:** Konten tetap tampil terus atau muncul warning di Console browser.
- **Penyebab:** `x-if` di Alpine.js **wajib** diletakkan pada tag `<template>`.
- **Versi benar:** `<template x-if="open"><div>Konten</div></template>`.

### Kesalahan 2: Lupa Memanggil `Alpine.start()` atau Mengimpor Alpine Dua Kali
- **Gejala:** Semua klik `@click` tidak bereaksi sama sekali, atau state berjalan aneh dua kali.
- **Penyebab:** `resources/js/app.js` belum memanggil `Alpine.start()`, atau kamu menaruh `<script src="...cdn...">` padahal sudah import di `app.js`.
- **Versi benar:** Gunakan satu sumber saja (npm + `resources/js/app.js` lewat Vite).

### Kesalahan 3: Mencampur Sintaks Blade dan JavaScript Tanpa Hati-hati
- **Kode salah:** `@click="alert({{ $nama }})"` (tanpa tanda kutip string JS).
- **Gejala:** Error JavaScript `SyntaxError` atau `ReferenceError` di Console.
- **Versi benar:** Gunakan `@js($nama)` milik Blade (`@click="alert(@js($nama))"`) agar string PHP dikonversi aman menjadi literal JavaScript.

---

## 8. Keamanan dan Keterkaitan

- **XSS pada data dinamis di `x-data`:** Jika kamu memasukkan data dari database ke dalam `x-data="{ name: '...' }"`, **jangan** menulis `'{{ $user->name }}'` karena tanda kutip di nama user bisa memecah JS. Selalu gunakan helper Blade **`@js($user->name)`** (misal `x-data="{ name: @js($user->name) }"`).
- **Keterkaitan:** Seluruh direktif Alpine yang kita pelajari di sini (`x-data`, `x-show`, `@click`, `x-transition`, `$dispatch`, dan plugin `focus`) akan langsung kita pakai untuk membangun **Modal dan Dropdown di Materi 80** serta **Sidebar dan Navbar di Materi 81**.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Widget interaktif untuk **Halaman Checkout Toko** (berbeda dari FAQ/saran).

### Level 1 (Mudah)
Buat tombol "Lihat Rincian Ongkir" menggunakan `x-data="{ showDetail: false }"` yang menampilkan dan menyembunyikan `<div x-show="showDetail" x-cloak x-transition>` berisi rincian biaya kirim.

### Level 2 (Sedang)
Buat pemilih jumlah barang (*quantity stepper*) menggunakan `x-data="{ qty: 1, price: 25000 }"`:
- Tombol `−` mengurangi `qty` (tidak boleh kurang dari 1).
- Tombol `+` menambah `qty`.
- Tampilkan total harga secara langsung (`qty * price`) memakai `x-text`.

### Level 3 (Menantang)
Buat widget **Copy Kode Promo** tanpa kerangka kode dengan syarat:
- Memiliki input/kode `"DISKON20"` yang disalin ke clipboard saat tombol "Salin Kode" diklik (`navigator.clipboard.writeText(...)`).
- Teks tombol berubah menjadi `"Tersalin!"` selama 2 detik, lalu kembali menjadi `"Salin Kode"`.
- Gunakan `x-cloak` dan `x-data` dengan rapi.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: Gunakan `@click="showDetail = !showDetail"`.
- Level 2: `@click="if (qty > 1) qty--"` dan `x-text="(qty * price).toLocaleString('id-ID')"`.
- Level 3: Di `x-data`, simpan `copied: false`. Saat diklik: `navigator.clipboard.writeText('DISKON20'); copied = true; setTimeout(() => copied = false, 2000)`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `x-show="open"` dan `<template x-if="open">`? Kapan memilih masing-masing?
2. Untuk apa aturan CSS `[x-cloak] { display: none !important; }` ditambahkan di `resources/css/app.css`?
3. Bagaimana cara mengirim pesan atau memicu aksi di komponen Alpine lain yang terpisah di halaman yang sama?
4. Mengapa `@js($variabel)` lebih aman daripada `'{{ $variabel }}'` saat mengirim data PHP ke dalam `x-data`?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan Alpine.js sudah cukup untuk aplikasi Laravel-mu, dan kapan sebaiknya kamu mempertimbangkan framework SPA seperti React?

---

## 11. Ringkasan Cepat

- Pasang Alpine.js 3.x dan plugin focus via `npm install alpinejs @alpinejs/focus`, lalu jalankan `Alpine.start()` di `resources/js/app.js`.
- `x-data` mendefinisikan state lokal; `@click` (singkatan `x-on:click`) menangani event.
- `:` (singkatan `x-bind:`) mengikat atribut dinamis; `x-model` mengikat nilai input dua arah.
- `x-show` menyembunyikan via CSS (cocok untuk tab/dropdown); `x-if` (wajib di `<template>`) menghapus dari DOM.
- Tambahkan `[x-cloak] { display: none !important; }` di CSS dan atribut `x-cloak` agar tidak berkedip saat loading.
- Gunakan `x-ref` + `$refs` untuk mengakses elemen DOM, dan `$dispatch` untuk komunikasi antar komponen.
- Gunakan `@js($data)` saat menyisipkan data PHP ke ekspresi Alpine.

---

**Materi berikutnya:** [80. Modal dan Dropdown](./80-modal-dan-dropdown.md). Sekarang Alpine.js dan `@alpinejs/focus` sudah terpasang; di materi berikutnya kita akan membangun komponen Modal konfirmasi hapus (lengkap dengan `@method('DELETE')`, `@csrf`, tombol Escape, dan `x-trap`) serta Dropdown menu pengguna.
