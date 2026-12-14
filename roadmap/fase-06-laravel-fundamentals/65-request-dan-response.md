# 65. Request dan Response

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di Fase 5, saat ingin membaca data form atau mengirim jawaban ke browser, kamu harus berhadapan langsung dengan `$_GET`, `$_POST`, `$_FILES`, `header('Location: ...')`, `http_response_code()`, dan ingat untuk selalu menulis `exit;` setelah redirect. Itu rawan lupa dan berantakan kalau proyek mulai membesar.

Di Laravel, seluruh informasi permintaan dari browser dibungkus rapi ke dalam satu objek **`Illuminate\Http\Request`**, dan seluruh balasan dari server dibungkus ke dalam objek **`Response`** (HTML/View, Redirect + Flash Message, JSON, atau unduhan file). Kalau kamu tidak menguasai method-method penting pada `Request` dan `Response`, kamu akan kesulitan mengambil input yang aman, mempertahankan isi form saat terjadi error (*old input*), atau mengembalikan status HTTP yang tepat untuk frontend.

---

## 2. Analogi Dunia Nyata

Bayangkan **loket layanan pengaduan warga di kelurahan**:
* **Request (`$request`)** adalah **map formulir pengaduan** yang diserahkan warga ke petugas: di dalamnya ada nama pengadu (input body), nomor kategori di amplop (query string), lampiran foto bukti (file), dan alamat rumah pengadu (IP).
* **Response** adalah **jawaban resmi petugas**: bisa berupa surat tanda terima (View HTML), pengarahan ke loket lain sambil menitipkan pesan singkat di kertas tempel (*Redirect + Flash Message*), ringkasan data terstruktur untuk aplikasi HP (*JSON Response*), atau menyerahkan berkas PDF untuk dibawa pulang (*File Download*).

| Bagian Analogi (Loket Pengaduan) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Mengambil isi kolom tertentu dari map formulir | `$request->input()`, `$request->only()`, `$request->except()` |
| Membaca catatan di URL (`?status=baru`) | `$request->query('status')` |
| Mengecek apakah warga melampirkan foto bukti | `$request->hasFile('bukti')` & `$request->file('bukti')` |
| Mengembalikan warga ke formulir dengan isian lama tetap tertulis | `redirect()->back()->withInput()` & `old('nama')` |
| Kertas tempel pesan sukses/gagal yang hanya dibaca sekali | `->with('sukses', '...')` (**Flash Message**) |
| Mengirimkan berkas PDF untuk diunduh | `response()->download($path)` |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 5 (PHP Web Manual) | Di Laravel 13 | Catatan Perbedaan |
| :--- | :--- | :--- |
| `$_GET['cari'] ?? ''` | `$request->query('cari', '')` | Tidak memicu *Undefined array key* jika key tidak ada; bisa langsung beri nilai default. |
| `$_POST['judul'] ?? ''` | `$request->input('judul')` | Membaca input dari form POST maupun JSON body secara seragam! |
| `header('Location: /adu'); exit;` | `return redirect()->route('adu.index');` | Tidak perlu `exit;` manual; alur eksekusi langsung berhenti saat `return`. |
| `$_SESSION['flash'] = 'Berhasil';` + hapus manual | `return redirect()->back()->with('sukses', 'Berhasil');` | Laravel otomatis menyimpan flash message di session hanya untuk 1 request berikutnya. |
| `header('Content-Type: application/json'); echo json_encode(...);` | `return response()->json($data, 201);` | Otomatis mengatur header `Content-Type: application/json` dan status code HTTP. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membaca Data dari Objek `Request`
Cukup ketik `Request $request` di parameter method Controller:

```php
public function simpan(Request $request)
{
    // 1. Mengambil satu input (bisa dari POST body atau query string)
    $judul = $request->input('judul', 'Tanpa Judul');

    // 2. Mengambil khusus dari query string URL (?kategori=jalan)
    $kategori = $request->query('kategori');

    // 3. Mengambil HANYA kolom tertentu (aman dari input liar!)
    $dataAman = $request->only(['judul', 'kategori', 'isi']);

    // 4. Mengambil semua KECUALI kolom tertentu
    $tanpaToken = $request->except(['_token']);

    // 5. Mengecek keberadaan input / file
    if ($request->has('judul') && $request->filled('isi')) {
        // 'has' mengecek key ada; 'filled' mengecek key ada DAN tidak kosong
    }

    // 6. Info pengakses & user login
    $ip = $request->ip();
    $user = $request->user(); // null jika belum login

    // 7. File upload
    if ($request->hasFile('lampiran')) {
        $file = $request->file('lampiran');
        $namaAsli = $file->getClientOriginalName();
    }
}
```

### B. Old Input (`withInput()` dan `old()`)
Saat pengguna mengisi formulir panjang lalu ada kesalahan (misal lupa mengisi satu kolom), jangan biarkan formulir kembali kosong!
* Di Controller: `return redirect()->back()->withInput();`
* Di View Blade: `<input type="text" name="judul" value="{{ old('judul') }}">`
Helper `old('judul')` otomatis mengambil nilai input dari request sebelumnya, dan otomatis di-escape oleh `{{ }}`.

### C. Jenis-Jenis Response di Laravel 13
1. **View HTML:**
   ```php
   return view('pengaduan.create', ['judulHalaman' => 'Form Pengaduan']);
   ```
2. **Redirect dengan Flash Message:**
   ```php
   return redirect()
       ->route('pengaduan.create')
       ->with('sukses', 'Pengaduan berhasil dikirim!');
   ```
   Di Blade, tampilkan dengan:
   ```html
   @if (session('sukses'))
       <div style="color: green;">{{ session('sukses') }}</div>
   @endif
   ```
3. **JSON Response dengan Status Code & Header Kustom:**
   ```php
   return response()
       ->json(['status' => 'diterima', 'tiket' => 'ADU-001'], 201)
       ->header('X-Versi-API', '1.0');
   ```
4. **Download File:**
   ```php
   $path = storage_path('app/panduan-layanan.pdf');
   return response()->download($path, 'Panduan-Pengaduan.pdf');
   ```

### D. Perjalanan Request & Response (Post-Redirect-Get)
```text
1. Browser mengirim POST /pengaduan (isi form + @csrf)
   │
   ▼
2. Controller membaca $request->only([...])
   │
   ├─ Jika gagal (misal isi kosong):
   │     return redirect()->back()->withInput()->with('error', 'Isi wajib diisi!')
   │     → Browser redirect 302 ke form, kolom tetap terisi lewat old()
   │
   └─ Jika berhasil:
         return redirect()->route('pengaduan.create')->with('sukses', 'Terkirim!')
         → Browser redirect 302 (Pola PRG, aman jika di-refresh!)
```

---

## 5. Studi Kasus Utama: Formulir Pengaduan Layanan Publik

**Situasi:** Kamu membuat halaman **Pengaduan Layanan Publik** di mana warga bisa mengirim laporan, melihat pesan sukses lewat flash message, mempertahankan isian jika ada kolom kosong (`old()`), serta mengecek status tiket dalam format JSON.

### Langkah 1: Buat Controller `app/Http/Controllers/PengaduanController.php`
```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaduanController extends Controller
{
    public function create(): View
    {
        return view('pengaduan.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->only(['nama', 'kategori', 'isi']);

        if (empty(trim($data['nama'] ?? '')) || empty(trim($data['isi'] ?? ''))) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Nama dan isi pengaduan wajib diisi!');
        }

        $kodeTiket = 'ADU-' . random_int(100, 999);

        return redirect()
            ->route('pengaduan.create')
            ->with('sukses', "Pengaduan dari {$data['nama']} diterima! Kode tiket: {$kodeTiket}");
    }

    public function cekTiket(Request $request, string $kode): JsonResponse
    {
        return response()->json([
            'kode_tiket' => $kode,
            'status' => 'Sedang diproses',
            'dicek_dari_ip' => $request->ip(),
        ], 200);
    }
}
```

### Langkah 2: Buat View `resources/views/pengaduan/create.blade.php`
```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengaduan Layanan Publik</title>
</head>
<body>
    <h1>Formulir Pengaduan Layanan Publik</h1>

    @if (session('error'))
        <p style="color: red;"><strong>{{ session('error') }}</strong></p>
    @endif

    @if (session('sukses'))
        <p style="color: green;"><strong>{{ session('sukses') }}</strong></p>
    @endif

    <form action="{{ route('pengaduan.store') }}" method="POST">
        @csrf
        <div>
            <label>Nama Pelapor:</label><br>
            <input type="text" name="nama" value="{{ old('nama') }}">
        </div>
        <div style="margin-top: 8px;">
            <label>Kategori:</label><br>
            <select name="kategori">
                <option value="jalan" @selected(old('kategori') === 'jalan')>Jalan Rusak</option>
                <option value="lampu" @selected(old('kategori') === 'lampu')>Lampu Jalan</option>
            </select>
        </div>
        <div style="margin-top: 8px;">
            <label>Isi Pengaduan:</label><br>
            <textarea name="isi" rows="4">{{ old('isi') }}</textarea>
        </div>
        <button type="submit" style="margin-top: 10px;">Kirim Pengaduan</button>
    </form>
</body>
</html>
```

### Langkah 3: Daftarkan Route di `routes/web.php`
```php
use App\Http\Controllers\PengaduanController;
use Illuminate\Support\Facades\Route;

Route::get('/pengaduan', [PengaduanController::class, 'create'])->name('pengaduan.create');
Route::post('/pengaduan', [PengaduanController::class, 'store'])->name('pengaduan.store');
Route::get('/pengaduan/tiket/{kode}', [PengaduanController::class, 'cekTiket'])->name('pengaduan.cek');
```

### Tebak Dulu!
1. Jika warga mengisi Nama = `"Budi"` tapi mengosongkan Isi Pengaduan lalu klik Kirim, apakah input Nama kembali kosong?
2. Jika setelah berhasil mengirim pengaduan (muncul pesan hijau), warga menekan tombol Refresh (F5) di browser, apakah pesan hijau tetap muncul atau hilang?

**Jawaban:**
1. Tidak kosong! Karena `->withInput()` menyimpan input sebelumnya ke session dan `value="{{ old('nama') }}"` menampilkannya kembali.
2. Hilang! Karena flash message (`->with('sukses', ...)`) hanya bertahan untuk **satu kali** request setelah redirect. Dan karena pola PRG (*Post-Redirect-Get*), form tidak terkirim ulang saat F5.

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan `php artisan serve`, buka `http://127.0.0.1:8000/pengaduan`.
2. Buka DevTools → tab **Network**, centang **Preserve log**.
3. Submit form dengan isi kosong → perhatikan di Network ada `POST /pengaduan` berstatus `302 Found`, diikuti `GET /pengaduan` berstatus `200 OK`.
4. Buka `http://127.0.0.1:8000/pengaduan/tiket/ADU-123` → lihat di Network tab **Response** bahwa `Content-Type` adalah `application/json`.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa `@csrf` di dalam `<form method="POST">`
* **Gejala:** Muncul halaman error **419 Page Expired** saat tombol Submit ditekan.
* **Penyebab:** Middleware CSRF bawaan Laravel menolak request `POST` yang tidak menyertakan token CSRF valid.
* **Versi Benar:** Selalu tulis `@csrf` di dalam setiap tag `<form method="POST">`.

### Kesalahan 2: Lupa kata kunci `return` di depan `redirect()`
* **Gejala:** Halaman tampil kosong atau terus mengeksekusi baris kode di bawahnya tanpa berpindah halaman.
* **Penyebab:** Menulis `redirect()->route('pengaduan.create');` tanpa `return`. Di Laravel, `redirect()` hanya membuat objek response; jika tidak di-`return`, response itu tidak pernah dikirim!
* **Versi Benar:** Selalu tulis `return redirect()->route(...);`.

### Kesalahan 3: Memakai `$request->all()` secara membabi buta
* **Gejala:** Pengguna nakal bisa menyisipkan field tambahan (misalnya `is_admin=1`) lewat DevTools.
* **Penyebab:** `$request->all()` mengambil seluruh input yang dikirim client tanpa menyaring kolom yang diizinkan.
* **Versi Benar:** Gunakan `$request->only([...])` atau (lebih baik lagi, di Materi 70) `$request->validated()`.

---

## 8. Keamanan dan Keterkaitan

* **CSRF & 419 Page Expired:** Tag `@csrf` menghasilkan input tersembunyi `_token` yang dicocokkan dengan session server. Ini melindungi pengguna dari serangan *Cross-Site Request Forgery* (situs jahat diam-diam mengirim form atas nama korban).
* **Keterkaitan:** Di Materi 70 (*Validation*), kita akan mengganti pengecekan `if (empty(...))` manual pada `$request` menjadi `$request->validate(...)` dan *Form Request* yang jauh lebih elegan. Di Fase 8 (*REST API*), `response()->json()` akan menjadi makanan sehari-hari untuk berkomunikasi dengan React/Expo.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Halaman **Pencarian & Unduh Katalog Produk**.

1. **Level 1 (Mudah):** Buat method `cari(Request $request)` di `KatalogController` yang membaca query string `?q=...` dan `?kategori=...` (default `'semua'`), lalu mengembalikan teks `"Mencari '{q}' di kategori '{kategori}'"`.
2. **Level 2 (Sedang):** Buat route `POST /kontak` yang menerima `nama` dan `pesan`. Jika `pesan` kurang dari 5 karakter (`strlen`), kembalikan ke halaman sebelumnya dengan `withInput()` dan flash message `'error'`. Jika valid, redirect ke `/kontak` dengan flash message `'sukses'`.
3. **Level 3 (Menantang):** Tanpa melihat contoh di atas, buat endpoint `/api-mini/ringkasan` yang menerima query `?format=json` atau `?format=teks`. Jika `json`, kembalikan `response()->json(['total' => 42], 200)` dengan header `X-Sumber: Katalog`. Jika selain `json`, kembalikan `response('Total: 42', 200)->header('Content-Type', 'text/plain')`.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: `$request->query('q', '')` dan `$request->query('kategori', 'semua')`.
* Level 2: `return redirect()->back()->withInput()->with('error', '...');`.
* Level 3: Gunakan `if ($request->query('format') === 'json')`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan `$request->input('nama')` dan `$request->query('nama')`?
2. Mengapa kita harus menghindari `$request->all()` dan lebih disarankan memakai `$request->only([...])`?
3. Apa fungsi `->withInput()` dan `old('nama')`?
4. Mengapa error **419 Page Expired** muncul saat mengirim form POST di Laravel?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana cara kerja *flash message* (`->with('sukses', ...)`) dan mengapa ia tidak muncul lagi saat halaman di-refresh?

---

## 11. Ringkasan Cepat

1. `Request $request` membungkus semua input (`input()`, `query()`, `only()`, `except()`, `has()`, `filled()`, `file()`, `ip()`, `user()`).
2. Hindari `$request->all()`; biasakan `$request->only([...])` atau hasil validasi.
3. `redirect()->back()->withInput()` + `old('field')` menjaga isian form tetap ada saat gagal.
4. `->with('key', 'pesan')` membuat flash message yang otomatis hilang setelah dibaca sekali.
5. Selalu pakai `return` sebelum `view()`, `redirect()`, `response()->json()`, atau `response()->download()`.
6. Wajib sertakan `@csrf` di setiap form `POST/PUT/PATCH/DELETE` agar tidak terkena error `419`.

---

**Materi Berikutnya:** [66. Migration](./66-migration.md) — Sejauh ini kita baru bermain dengan array sementara. Sekarang saatnya menyentuh **PostgreSQL 19** dengan cara profesional menggunakan **Migration** untuk membangun dan mengubah struktur tabel database secara terstruktur.

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   public function cari(Request $request): string
   {
       $q = $request->query('q', '');
       $kategori = $request->query('kategori', 'semua');

       return "Mencari '" . e($q) . "' di kategori '" . e($kategori) . "'";
   }
   ```
2. **Level 2:**
   ```php
   Route::post('/kontak', function (Request $request) {
       $pesan = trim((string) $request->input('pesan', ''));

       if (strlen($pesan) < 5) {
           return redirect()->back()->withInput()->with('error', 'Pesan minimal 5 karakter.');
       }

       return redirect('/kontak')->with('sukses', 'Pesan terkirim!');
   });
   ```
3. **Level 3:**
   ```php
   Route::get('/api-mini/ringkasan', function (Request $request) {
       if ($request->query('format') === 'json') {
           return response()
               ->json(['total' => 42], 200)
               ->header('X-Sumber', 'Katalog');
       }

       return response('Total: 42', 200)
           ->header('Content-Type', 'text/plain');
   });
   ```
