# 70. Validation

> **Fase 6: LARAVEL FUNDAMENTALS**  
> **Acuan Versi:** PHP 8.6 | PostgreSQL 19 | **Laravel 13**  
> Ikuti struktur & aturan di [00-panduan-umum.md](../00-panduan-umum.md).

---

## 1. Gambaran Besar

Di Fase 2, kamu sudah merasakan betapa panjangnya menulis validasi manual: mengecek `empty()`, `strlen()`, `filter_var()`, mengecek duplikat email ke database, mengumpulkan array `$errors`, lalu mengembalikan pengguna ke form. Kalau setiap form punya 10 kolom, Controller-mu akan tenggelam dalam lautan `if-else`!

Laravel menyediakan sistem **Validation** deklaratif yang sangat elegan: kamu cukup menuliskan daftar aturan seperti `'email' => ['required', 'email', 'unique:peserta,email']` (baik langsung di Controller maupun dipisah ke kelas **Form Request**). Jika gagal, Laravel otomatis menghentikan proses, mengembalikan pengguna ke form beserta pesan error per kolom dan input lama (`old()`), atau—jika request meminta JSON—otomatis membalas dengan status **422 Unprocessable Entity**. Ingat: atribut `required` di HTML hanya kenyamanan UX; **validasi di server tetap wajib hukumnya**.

---

## 2. Analogi Dunia Nyata

Bayangkan **meja verifikasi berkas pendaftaran lomba lari**:
* Peserta menyerahkan formulir. Sebelum formulir masuk ke ruang panitia inti (**Controller**), ada **petugas verifikasi** (**Form Request**) yang membawa daftar periksa:
  * Nama wajib diisi (`required`), teks (`string`), maksimal 100 huruf (`max:100`).
  * Email harus format valid dan belum terdaftar di arsip (`unique`).
  * Ukuran kaos harus salah satu dari `S, M, L, XL` (`in:S,M,L,XL`).
* Jika ada satu saja syarat tidak terpenuhi, petugas langsung mencoret bagian yang salah dengan stabilo merah (`@error`) dan mengembalikan formulirnya tanpa perlu mengganggu panitia inti!

| Bagian Analogi (Verifikasi Berkas) | Bagian Teknis di Laravel 13 |
| :--- | :--- |
| Daftar syarat berkas di kertas | **Validation Rules** (`required`, `email`, `unique`, dll.) |
| Petugas verifikasi terpisah sebelum panitia inti | **Form Request** (`app/Http/Requests/`) |
| Berkas yang sudah lolos dan dicap bersih | **`$request->validated()`** |
| Stabilo merah di kolom yang salah | **`@error('nama_kolom') ... @enderror`** di Blade |
| Penolakan resmi ke aplikasi mobile/API | **HTTP 422 Unprocessable Entity** (JSON) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 2 / React Hook Form / Zod | Di Laravel 13 | Catatan Perbedaan |
| :--- | :--- | :--- |
| Menulis `if (!filter_var($email, FILTER_VALIDATE_EMAIL))` manual | `'email' => ['required', 'email']` | Jauh lebih ringkas, mudah dibaca, dan konsisten. |
| Validasi Zod / Yup di React (client-side) | `$request->validate([...])` atau Form Request | **BERBEDA tujuan**: Validasi React/HTML bisa dilewati lewat Postman/curl; validasi Laravel di server adalah pertahanan wajib! |
| Mengembalikan error JSON `422` secara manual di API | Otomatis oleh Laravel jika header `Accept: application/json` | Tidak perlu `if ($validator->fails()) return response()->json(..., 422)` di setiap endpoint. |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Validasi Cepat di Controller (`$request->validate`)
```php
$validated = $request->validate([
    'nama' => ['required', 'string', 'max:100'],
    'email' => ['required', 'email', 'unique:peserta,email'],
    'kategori_id' => ['required', 'exists:kategori,id'],
    'password' => ['required', 'string', 'min:8', 'confirmed'], // butuh field password_confirmation
    'ukuran_kaos' => ['required', 'in:S,M,L,XL'],
    'tanggal_lahir' => ['required', 'date'],
    'no_hp' => ['required', 'regex:/^08[0-9]{8,11}$/'],
]);
```
* Penjelasan aturan penting:
  * `unique:peserta,email`: mengecek ke tabel `peserta` kolom `email` di PostgreSQL agar tidak kembar.
  * `exists:kategori,id`: memastikan `kategori_id` yang dipilih benar-benar ada di tabel `kategori`.
  * `confirmed`: memastikan ada input `password_confirmation` yang nilainya sama persis dengan `password`.
  * `$validated`: hanya berisi kolom-kolom yang ada di aturan validasi! Sangat aman langsung dikirim ke `Model::create($validated)`.

### B. Pengecualian `unique` Saat Update Data
Saat mengedit data peserta yang sudah ada, email miliknya sendiri tentu sudah tersimpan di database. Kalau memakai `'unique:peserta,email'` biasa, proses update akan gagal dengan pesan *"email sudah terdaftar"*!
**Solusinya:** gunakan `Rule::unique(...)->ignore(...)`:

```php
use Illuminate\Validation\Rule;

$validated = $request->validate([
    'email' => [
        'required',
        'email',
        Rule::unique('peserta', 'email')->ignore($peserta->id),
    ],
]);
```

### C. Form Request (Cara Rapi Memisahkan Validasi dari Controller)
Agar Controller tetap ramping (*skinny controller*), pindahkan aturan validasi ke **Form Request**:

```powershell
php artisan make:request StorePesertaRequest
```
File dibuat di `app/Http/Requests/StorePesertaRequest.php`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePesertaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Ubah sesuai izin akses (misal cek login/role)
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:peserta,email'],
            'ukuran_kaos' => ['required', Rule::in(['S', 'M', 'L', 'XL'])],
            'tanggal_lahir' => ['required', 'date'],
            'no_hp' => ['required', 'regex:/^08[0-9]{8,11}$/'],
        ];
    }

    // Pesan error kustom bahasa Indonesia
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap peserta wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar sebagai peserta lomba.',
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10–13 digit angka.',
        ];
    }
}
```
Di Controller, cukup ganti `Request $request` menjadi `StorePesertaRequest $request`:
```php
public function store(StorePesertaRequest $request): RedirectResponse
{
    Peserta::create($request->validated());

    return redirect()->route('peserta.create')->with('sukses', 'Pendaftaran berhasil!');
}
```
> **Penting:** Pastikan `authorize()` mengembalikan `true` jika rute itu boleh diakses, karena default-nya `false` (yang akan memicu error `403 This action is unauthorized`).

### D. Validasi untuk Request JSON (Respons 422)
Jika client (seperti Postman, `fetch`, atau aplikasi React/Expo) mengirim request dengan header `Accept: application/json`, Laravel **tidak** melakukan redirect, melainkan otomatis mengembalikan HTTP status **422** dengan JSON terstruktur:
```json
{
  "message": "Nama lengkap peserta wajib diisi. (and 1 more error)",
  "errors": {
    "nama": ["Nama lengkap peserta wajib diisi."],
    "email": ["Email ini sudah terdaftar sebagai peserta lomba."]
  }
}
```

---

## 5. Studi Kasus Utama: Formulir Pendaftaran Peserta Lomba

**Situasi:** Kamu membuat formulir **Pendaftaran Peserta Lomba Lari 10K**. Peserta harus mengisi nama, email (unik), tanggal lahir, nomor HP (format Indonesia `08...`), dan ukuran kaos (`S, M, L, XL`). Jika ada error, pesan error harus tampil tepat di bawah masing-masing kolom dan input lama tidak boleh hilang.

### Langkah 1: Migration & Model `Peserta`
```php
// Migration create_peserta_table
Schema::create('peserta', function (Blueprint $table) {
    $table->id();
    $table->string('nama', 100);
    $table->string('email')->unique();
    $table->date('tanggal_lahir');
    $table->string('no_hp', 15);
    $table->string('ukuran_kaos', 5);
    $table->timestamps();
});
```
Di `app/Models/Peserta.php`:
```php
class Peserta extends Model
{
    protected $table = 'peserta';
    protected $fillable = ['nama', 'email', 'tanggal_lahir', 'no_hp', 'ukuran_kaos'];
}
```

### Langkah 2: Controller `app/Http/Controllers/PesertaController.php`
```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePesertaRequest;
use App\Models\Peserta;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PesertaController extends Controller
{
    public function create(): View
    {
        return view('peserta.create');
    }

    public function store(StorePesertaRequest $request): RedirectResponse
    {
        Peserta::create($request->validated());

        return redirect()
            ->route('peserta.create')
            ->with('sukses', 'Selamat! Pendaftaran lomba berhasil.');
    }
}
```

### Langkah 3: View `resources/views/peserta/create.blade.php`
```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Lomba Lari 10K</title>
</head>
<body>
    <h1>Formulir Pendaftaran Peserta Lomba</h1>

    @if (session('sukses'))
        <p style="color: green;"><strong>{{ session('sukses') }}</strong></p>
    @endif

    <form action="{{ route('peserta.store') }}" method="POST">
        @csrf

        <div>
            <label>Nama Lengkap:</label><br>
            <input type="text" name="nama" value="{{ old('nama') }}">
            @error('nama')
                <div style="color: red; font-size: 0.9em;">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-top: 8px;">
            <label>Email:</label><br>
            <input type="email" name="email" value="{{ old('email') }}">
            @error('email')
                <div style="color: red; font-size: 0.9em;">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-top: 8px;">
            <label>Tanggal Lahir:</label><br>
            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir') }}">
            @error('tanggal_lahir')
                <div style="color: red; font-size: 0.9em;">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-top: 8px;">
            <label>Nomor HP (08...):</label><br>
            <input type="text" name="no_hp" value="{{ old('no_hp') }}">
            @error('no_hp')
                <div style="color: red; font-size: 0.9em;">{{ $message }}</div>
            @enderror
        </div>

        <div style="margin-top: 8px;">
            <label>Ukuran Kaos:</label><br>
            <select name="ukuran_kaos">
                @foreach (['S', 'M', 'L', 'XL'] as $uk)
                    <option value="{{ $uk }}" @selected(old('ukuran_kaos') === $uk)>{{ $uk }}</option>
                @endforeach
            </select>
            @error('ukuran_kaos')
                <div style="color: red; font-size: 0.9em;">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" style="margin-top: 12px;">Daftar Sekarang</button>
    </form>
</body>
</html>
```

### Tebak Dulu!
1. Jika seseorang mengubah `<option value="XL">` menjadi `<option value="XXXL">` lewat Inspect Element di browser lalu mengirim form, apakah data `'XXXL'` akan lolos masuk ke PostgreSQL?
2. Jika kita mengirim `POST /peserta` lewat Postman dengan header `Accept: application/json` dan body kosong, HTTP status code apa yang dikembalikan Laravel?

**Jawaban:**
1. Tidak akan lolos! Karena di server ada aturan `Rule::in(['S', 'M', 'L', 'XL'])` yang menolak nilai `'XXXL'`—itulah mengapa **validasi server wajib** meskipun di HTML sudah ada `<select>` atau `required`.
2. Status **422 Unprocessable Entity** dalam format JSON berisi rincian error per kolom.

---

## 6. Cek di Browser / Terminal / Database

1. Jalankan `php artisan migrate`, lalu `php artisan serve`.
2. Buka `http://127.0.0.1:8000/peserta/create`.
3. Klik **Daftar Sekarang** dalam keadaan kosong → pesan error muncul tepat di bawah tiap kolom.
4. Isi valid kecuali Nomor HP (`12345`) → semua input lain tetap terisi (`old()`), hanya Nomor HP yang menampilkan pesan error regex.
5. Isi valid semua → pesan sukses hijau tampil, dan cek di `psql` (`SELECT * FROM peserta;`) bahwa data tersimpan.

---

## 7. Kesalahan Umum

### Kesalahan 1: Lupa mengubah `authorize()` menjadi `true` di Form Request
* **Gejala:** Saat submit form, muncul halaman **403 This action is unauthorized** padahal validasi sudah benar.
* **Penyebab:** File hasil `make:request` secara default memiliki `return false;` pada method `authorize()`.
* **Versi Benar:** Ubah menjadi `return true;` (atau logika otorisasi yang sesuai).

### Kesalahan 2: Lupa mengecualikan ID saat validasi `unique` pada form Edit/Update
* **Gejala:** Pengguna tidak bisa memperbarui namanya sendiri jika tidak mengganti email, karena muncul error *"Email sudah digunakan"*.
* **Penyebab:** Aturan `unique:peserta,email` menganggap email milik baris itu sendiri sebagai duplikat.
* **Versi Benar:** Gunakan `Rule::unique('peserta', 'email')->ignore($peserta->id)`.

### Kesalahan 3: Mengandalkan `required` di HTML tanpa validasi di Laravel
* **Gejala:** Data rusak, kosong, atau nilai ilegal masuk ke PostgreSQL lewat Postman/curl/Inspect Element.
* **Penyebab:** Validasi HTML/JS di browser bisa dimatikan oleh pengguna.
* **Versi Benar:** Selalu validasi semua input di server menggunakan `$request->validate()` atau Form Request.

---

## 8. Keamanan dan Keterkaitan

* **Validasi vs Sanitasi vs Escaping:** Ingat kembali pembedaan dari Fase 2: **Validasi** memeriksa kelayakan data sebelum masuk ke database (`StorePesertaRequest`); **Escaping** mengamankan data saat ditampilkan ke HTML (`{{ $peserta->nama }}` di Blade untuk mencegah XSS). Selain itu, `$request->validated()` hanya mengembalikan field yang ada di `rules()`, sehingga sekaligus melindungi dari serangan **Mass Assignment**!
* **Keterkaitan:** Di Materi 71 (*Authentication*), validasi akan dipakai untuk form Register dan Login, dan di Fase 8 (*API Resources*) format error **422** ini akan langsung dikonsumsi oleh form React/Expo.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Formulir **Pembuatan Akun & Profil Karyawan**.

1. **Level 1 (Mudah):** Buat aturan validasi menggunakan `$request->validate()` untuk `nama` (wajib, string, maks 80), `email` (wajib, format email, unik di tabel `karyawan`), dan `password` (wajib, minimal 8 karakter, harus dikonfirmasi dengan `password_confirmation`).
2. **Level 2 (Sedang):** Pindahkan aturan validasi di atas ke Form Request bernama `UpdateKaryawanRequest` untuk proses **edit** karyawan (password boleh kosong `nullable`, dan `email` unik tetapi mengabaikan ID karyawan yang sedang diedit lewat `$this->route('karyawan')`). Tambahkan pesan error kustom bahasa Indonesia di `messages()`.
3. **Level 3 (Menantang):** Tanpa melihat kode di atas, buat endpoint `POST /cek-voucher` yang menerima JSON (`kode_voucher` wajib, string, harus ada di tabel `voucher` kolom `kode`, dan `jumlah_belanja` wajib integer minimal `50000`). Uji dengan Postman/curl memakai header `Accept: application/json` dan buktikan respons `422` saat input salah.

<details>
<summary>Petunjuk (Hint)</summary>

* Level 1: Gunakan `'confirmed'` untuk password.
* Level 2: `Rule::unique('karyawan', 'email')->ignore($this->route('karyawan'))`.
* Level 3: Gunakan `'exists:voucher,kode'` dan `'integer', 'min:50000'`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa validasi di sisi server tetap wajib meskipun input HTML sudah diberi atribut `required` dan `type="email"`?
2. Apa keuntungan memakai **Form Request** dibandingkan menulis `$request->validate()` langsung di dalam Controller?
3. Apa fungsi `$request->validated()` dan mengapa ia lebih aman daripada `$request->all()`?
4. Bagaimana cara menulis aturan `unique` agar tidak menolak email milik sendiri saat proses **update** data?
5. **Jelaskan dengan kata-katamu sendiri:** Apa perbedaan respons Laravel saat validasi gagal pada form web biasa dibandingkan request JSON (`Accept: application/json`)?

---

## 11. Ringkasan Cepat

1. Validasi server wajib untuk menjaga integritas dan keamanan data.
2. Gunakan `$request->validate([...])` atau pisahkan ke **Form Request** (`php artisan make:request`).
3. Aturan umum: `required`, `string`, `max`, `email`, `unique`, `exists`, `confirmed`, `in`, `date`, `regex`.
4. Saat update, pakai `Rule::unique('tabel', 'kolom')->ignore($id)`.
5. Pastikan `authorize()` di Form Request mengembalikan `true` dan ubah pesan di `messages()`.
6. Tampilkan error di Blade dengan `@error('kolom') {{ $message }} @enderror` + `old('kolom')`.
7. Request JSON yang gagal validasi otomatis mendapat HTTP status **422**.

---

**Materi Berikutnya:** [71. Authentication](./71-authentication.md) — Sekarang form dan validasi sudah dikuasai. Saatnya membangun sistem **Login, Register, dan Logout** yang aman menggunakan `Auth` facade Laravel, regenerasi session, dan pembatasan percobaan login (*throttle*).

---

### Kunci Jawaban Latihan Bertingkat

1. **Level 1:**
   ```php
   $validated = $request->validate([
       'nama' => ['required', 'string', 'max:80'],
       'email' => ['required', 'email', 'unique:karyawan,email'],
       'password' => ['required', 'string', 'min:8', 'confirmed'],
   ]);
   ```
2. **Level 2:**
   ```php
   public function authorize(): bool { return true; }

   public function rules(): array
   {
       return [
           'nama' => ['required', 'string', 'max:80'],
           'email' => ['required', 'email', Rule::unique('karyawan', 'email')->ignore($this->route('karyawan'))],
           'password' => ['nullable', 'string', 'min:8', 'confirmed'],
       ];
   }

   public function messages(): array
   {
       return [
           'nama.required' => 'Nama karyawan wajib diisi.',
           'email.unique' => 'Email sudah dipakai karyawan lain.',
       ];
   }
   ```
3. **Level 3:**
   ```php
   Route::post('/cek-voucher', function (Request $request) {
       $data = $request->validate([
           'kode_voucher' => ['required', 'string', 'exists:voucher,kode'],
           'jumlah_belanja' => ['required', 'integer', 'min:50000'],
       ]);

       return response()->json(['valid' => true, 'data' => $data]);
   });
   ```
