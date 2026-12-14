# 88. Policies dan Gates

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Middleware `auth` hanya mengecek apakah pengguna sudah login (autentikasi). Masalahnya, setelah login, apakah user A boleh mengedit atau menghapus artikel milik user B? Jika kamu tidak mengecek kepemilikan atau hak akses di setiap aksi, aplikasi kamu terbuka lebar terhadap serangan **IDOR (Insecure Direct Object Reference)**.

Laravel menyediakan **Gates** dan **Policies** sebagai sistem otorisasi terpusat untuk menjawab pertanyaan "apakah user ini boleh melakukan aksi X terhadap data Y?". Tanpa pemahaman ini, kamu akan menaruh ratusan `if ($user->id !== $post->user_id)` yang tercecer di controller dan view, yang sangat rawan terlewat di salah satu endpoint.

---

## 2. Analogi Dunia Nyata

Bayangkan **satpam dan aturan kunci akses di gedung perkantoran**.

Saat masuk lobi, kamu menunjukkan ID Card untuk membuktikan siapa dirimu (Autentikasi). Namun saat ingin masuk ruang server atau membuka loker karyawan, ada aturan hak akses: "Hanya pemilik loker yang boleh membuka lokernya sendiri, kecuali Kepala Keamanan yang punya kunci master." Aturan per ruangan/benda itulah **Policy**, sedangkan aturan umum seperti "apakah orang ini boleh masuk area VIP?" adalah **Gate**.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Tunjukkan ID Card di lobi | Autentikasi (`auth` middleware) |
| Aturan umum: "Boleh lihat laporan keuangan?" | `Gate` (tidak terikat model spesifik) |
| Aturan khusus benda: "Boleh edit Artikel #5?" | `Policy` (terikat ke model seperti `ArticlePolicy`) |
| Kunci master Kepala Keamanan | `Gate::before` untuk role `admin` |
| Ditolak masuk ruangan ("Akses Ditolak") | HTTP Status `403 Forbidden` |
| Orang iseng mengganti nomor loker di kunci | Celah IDOR (mengganti ID di URL `/articles/2/edit`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Fase 5 (PHP Native) / Frontend | Di Laravel (Policies & Gates) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| Fase 5: `if ($article['user_id'] !== $_SESSION['user_id']) exit('403');` | `$this->authorize('update', $article)` atau `Gate::authorize('update', $article)` | **SAMA tujuannya, BERBEDA tempat:** Di Laravel terpusat di kelas `ArticlePolicy` sehingga bisa dipakai di Controller, Route, dan Blade sekaligus. |
| React: Menyembunyikan tombol Edit `{isOwner && <EditBtn />}` | Blade: `@can('update', $article) ... @endcan` | **MENJEBAK!** Menyembunyikan tombol di UI/Blade BUKAN keamanan. Server (Controller/Route) tetap wajib mengecek Policy! |
| Fase 6: Route middleware `auth` | Route middleware `->can('update', 'article')` | **BERBEDA:** `auth` cek status login; `can` cek izin spesifik pada model. |

---

## 4. Konsep Inti, Langkah demi Langkah

### Gate vs Policy
- **Gate:** Berupa closure sederhana di `AppServiceProvider`. Cocok untuk izin global yang tidak terikat ke satu Model database tertentu (misalnya `view-admin-dashboard`).
- **Policy:** Berupa kelas khusus yang terikat ke satu Model (misalnya `Article` → `ArticlePolicy`), berisi method standar untuk aksi CRUD: `viewAny`, `view`, `create`, `update`, `delete`.

### Membuat Gate
Di `app/Providers/AppServiceProvider.php` dalam method `boot()`:
```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::define('access-admin-panel', function (User $user): bool {
        return in_array($user->role, ['admin', 'editor'], true);
    });
}
```

### Membuat Policy
Jalankan perintah artisan:
```bash
php artisan make:policy ArticlePolicy --model=Article
```
Laravel otomatis mendaftarkan `ArticlePolicy` untuk model `Article` selama mengikuti konvensi penamaan (`App\Models\Article` → `App\Policies\ArticlePolicy`).

### `Gate::before` untuk Admin (Superuser)
Jika `admin` boleh melakukan semua hal tanpa harus menulis `if ($user->role === 'admin')` di setiap method Policy:
```php
// Di AppServiceProvider::boot()
Gate::before(function (User $user, string $ability): ?bool {
    if ($user->role === 'admin') {
        return true;
    }

    return null; // Kembalikan null agar tetap lanjut mengecek Policy biasa
});
```
> **Penting:** Kembalikan `null`, bukan `false`! Jika mengembalikan `false`, maka user non-admin akan langsung ditolak tanpa sempat mengecek Policy.

### Cara Mengecek Izin di Controller, Route, dan Blade
1. **Di Controller (per method):**
   ```php
   Gate::authorize('update', $article);
   // atau jika controller extends AuthorizesRequests (atau memakai trait):
   $this->authorize('update', $article);
   ```
   *(Catatan Laravel 11–13: Controller dasar di `app/Http/Controllers/Controller.php` bersifat kosong secara default; kamu bisa menggunakan `Gate::authorize(...)` langsung atau menambahkan trait `AuthorizesRequests` di base `Controller` agar `$this->authorize()` dan `$this->authorizeResource()` tersedia.)*
2. **Otomatis untuk Resource Controller:**
   ```php
   public function __construct()
   {
       $this->authorizeResource(Article::class, 'article');
   }
   ```
   Ini otomatis memetakan: `index` → `viewAny`, `show` → `view`, `create/store` → `create`, `edit/update` → `update`, `destroy` → `delete`.
3. **Di Route:**
   ```php
   Route::put('/articles/{article}', [ArticleController::class, 'update'])
       ->can('update', 'article');
   ```
4. **Di Blade:**
   ```blade
   @can('update', $article)
       <a href="{{ route('articles.edit', $article) }}">Edit Artikel</a>
   @endcan

   @cannot('delete', $article)
       <span class="text-xs text-gray-400">Hanya penulis/admin yang bisa hapus</span>
   @endcannot
   ```

### Perjalanan Sebuah Request (Otorisasi Gagal vs Berhasil)
1. User Budi (id: 2, role: `author`) mengirim `DELETE /articles/10` (artikel milik Ani, `user_id: 1`).
2. Route menjalankan middleware `auth` (lolos karena Budi sudah login) lalu masuk `ArticleController@destroy`.
3. Laravel menjalankan `Gate::authorize('delete', $article)`.
4. `Gate::before` mengecek: apakah Budi admin? Bukan (`return null`).
5. `ArticlePolicy@delete` mengecek: apakah `$user->id === $article->user_id` (`2 === 1`)? **Salah (`false`)**.
6. Laravel langsung menghentikan eksekusi dan mengembalikan halaman/JSON **403 Forbidden**. Data di database aman tidak terhapus.

### Respons `403` vs `404`
- **`403 Forbidden`**: Data ada, tapi user tidak punya izin mengaksesnya (umum untuk dashboard internal).
- **`404 Not Found`**: Kadang untuk data sangat rahasia, kita tidak ingin penyerang tahu bahwa ID tersebut ada. Di Policy, kamu bisa mengembalikan `Response::denyAsNotFound()` (dari `Illuminate\Auth\Access\Response`) agar tampil sebagai 404.

---

## 5. Studi Kasus Utama: Sistem Artikel (Penulis, Editor, Admin)

**Situasi:**
Kita membangun sistem manajemen artikel dengan tiga role: `author` (hanya boleh edit/hapus artikel miliknya sendiri), `editor` (boleh mengedit semua artikel untuk dikoreksi, tapi tidak boleh menghapus artikel orang lain), dan `admin` (boleh melakukan semuanya).

### Tebak dulu
1. Awalnya developer hanya memasang middleware `auth` di route `/articles/{article}/edit`. Apa yang terjadi jika Author B mengetik langsung URL `/articles/1/edit` (milik Author A) di address bar browser?
2. Jika `ArticlePolicy::update()` mengembalikan `false` untuk Editor, padahal di `Gate::before()` hanya Admin yang di-bypass, bagaimana agar Editor tetap bisa mengedit?

> **Jawaban Tebak Dulu:**
> 1. **Terjadi celah IDOR!** Author B bisa melihat form edit dan bahkan menimpa isi artikel milik Author A karena tidak ada pemeriksaan kepemilikan.
> 2. Aturan khusus Editor ditulis langsung di dalam method `ArticlePolicy::update()` (`return $user->role === 'editor' || $user->id === $article->user_id;`).

### Implementasi Bertahap

**Langkah 1: Celah IDOR (Contoh Kode Berbahaya — JANGAN DITIRU)**
```php
// CELAH IDOR: siapa pun yang sudah login bisa mengedit artikel ID berapa saja!
public function update(Request $request, Article $article): RedirectResponse
{
    $article->update($request->validate([
        'title' => 'required|string|max:200',
        'body' => 'required|string',
    ]));

    return redirect()->route('articles.index');
}
```

**Langkah 2: Perbaikan dengan `app/Policies/ArticlePolicy.php`**
```php
<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Article $article): bool
    {
        return $article->is_published || $user->id === $article->user_id || $user->role === 'editor';
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['author', 'editor'], true);
    }

    public function update(User $user, Article $article): bool
    {
        if ($user->role === 'editor') {
            return true;
        }

        return $user->id === $article->user_id;
    }

    public function delete(User $user, Article $article): bool
    {
        // Editor tidak boleh menghapus artikel milik orang lain, hanya pemilik (atau admin via Gate::before)
        return $user->id === $article->user_id;
    }
}
```

**Langkah 3: Daftarkan `Gate::before` di `app/Providers/AppServiceProvider.php`**
```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::before(function (User $user, string $ability): ?bool {
        return $user->role === 'admin' ? true : null;
    });
}
```

**Langkah 4: Terapkan di `app/Http/Controllers/ArticleController.php`**
```php
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArticleController extends Controller
{
    use AuthorizesRequests;

    public function __construct()
    {
        $this->authorizeResource(Article::class, 'article');
    }

    public function edit(Article $article): View
    {
        return view('articles.edit', compact('article'));
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string'],
        ]);

        $article->update($validated);

        return redirect()->route('articles.index')->with('success', 'Artikel diperbarui.');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $article->delete();

        return redirect()->route('articles.index')->with('success', 'Artikel dihapus.');
    }
}
```

**Cara menjalankan:**
```bash
php artisan serve
```
Login sebagai `author` (user_id = 2), lalu coba akses `GET /articles/1/edit` (artikel milik user_id = 1). Hasilnya langsung layar **403 | THIS ACTION IS UNAUTHORIZED**.

---

## 6. Cek di Browser / Terminal / Database

1. **Uji Policy cepat lewat `php artisan tinker`:**
   ```php
   $authorB = \App\Models\User::find(2);
   $articleMilikA = \App\Models\Article::find(1);
   $authorB->can('update', $articleMilikA); // false
   $authorB->can('delete', $articleMilikA); // false
   ```
2. **Cek daftar route dan middleware otorisasi:**
   ```bash
   php artisan route:list --path=articles
   ```
3. **Di Browser:** Buka DevTools → tab **Network**, saat mencoba mengirim `DELETE /articles/1` sebagai user lain, periksa status code yang dikembalikan server harus `403`.

---

## 7. Kesalahan Umum

1. **Mengembalikan `false` di `Gate::before` untuk non-admin**
   - **Salah:** `Gate::before(fn (User $user) => $user->role === 'admin');`
   - **Gejala:** Semua user selain admin selalu mendapat error 403 di seluruh halaman, bahkan untuk artikel miliknya sendiri!
   - **Penyebab:** Ekspresi tersebut mengembalikan `false` jika bukan admin, sehingga Laravel langsung menganggap akses ditolak dan tidak melanjutkan ke Policy.
   - **Benar:** Kembalikan `null` jika bukan admin (`$user->role === 'admin' ? true : null`).

2. **Hanya memasang `@can` di Blade tanpa `$this->authorize` di Controller**
   - **Salah:** Tombol "Hapus" disembunyikan dengan `@can('delete', $article)`, tapi method `destroy()` di controller tidak ada pengecekan Policy.
   - **Gejala:** Penyerang tetap bisa menghapus data lewat `curl` atau Postman dengan menembak URL `DELETE /articles/5`.
   - **Benar:** Selalu lindungi sisi server (Controller / Route) dengan Policy. `@can` di Blade hanya untuk kerapian tampilan.

3. **Salah nama parameter di `authorizeResource`**
   - **Salah:** Route-nya `/posts/{post}`, tapi menulis `$this->authorizeResource(Post::class, 'article')`.
   - **Gejala:** Semua aksi mendapat 403 Forbidden karena Laravel gagal mencocokkan parameter route.
   - **Benar:** Nama parameter kedua harus sama persis dengan nama parameter di route (`'post'`).

---

## 8. Keamanan dan Keterkaitan

- **Keamanan (IDOR):** Celah IDOR adalah salah satu temuan keamanan paling umum di aplikasi web (peringkat atas OWASP). Memakai Policy + `authorizeResource()` di Laravel memastikan setiap endpoint CRUD otomatis terlindungi dari akses ilegal lintas pengguna.
- **Keterkaitan:** Di materi berikutnya (**89. REST API**), Policy ini akan tetap bekerja secara otomatis untuk request API! Bedanya, saat ditolak Policy, Laravel akan otomatis mengembalikan JSON `403 Forbidden` alih-alih halaman HTML.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Manajemen Tugas (Task)** pada sebuah tim. Model `Task` punya kolom `user_id` (pembuat) dan `assigned_to` (penerima tugas).

- **Level 1 (Mudah):** Buat `TaskPolicy` dengan `php artisan make:policy TaskPolicy --model=Task` dan izinkan method `view` hanya untuk pembuat (`user_id`) atau penerima tugas (`assigned_to`).
- **Level 2 (Sedang):** Di method `delete`, hanya pembuat tugas (`user_id`) yang boleh menghapusnya; penerima tugas (`assigned_to`) hanya boleh melihat dan mengubah status (`update`), tidak boleh menghapus.
- **Level 3 (Menantang):** Tanpa kerangka kode, buat fitur "Tandai Selesai" (`POST /tasks/{task}/complete`) dengan custom method policy `complete` di `TaskPolicy`, lindungi route-nya memakai middleware `->can(...)`, dan tampilkan tombolnya di Blade menggunakan `@can`.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: `return $user->id === $task->user_id || $user->id === $task->assigned_to;`
- Level 2: `delete` hanya cek `$user->id === $task->user_id`.
- Level 3: Di `TaskPolicy` buat `public function complete(User $user, Task $task): bool`, lalu di `routes/web.php` pasang `->can('complete', 'task')`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan utama antara `Gate` dan `Policy`? Kapan memilih salah satu?
2. Mengapa `Gate::before` harus mengembalikan `null` (bukan `false`) ketika kondisi tidak terpenuhi?
3. Jelaskan dengan kata-katamu sendiri: apa itu serangan IDOR dan bagaimana Policy mencegahnya?
4. Apakah menyembunyikan tombol hapus dengan `@can('delete', $item)` di Blade sudah cukup untuk mengamankan fitur hapus? Mengapa?
5. Apa perbedaan respons `403` dan `404` pada kasus penolakan otorisasi?

---

## 11. Ringkasan Cepat

- **Gate** untuk izin umum tanpa model (`Gate::define`); **Policy** untuk izin spesifik pada Model (`make:policy --model=...`).
- Gunakan `Gate::before` untuk akses superuser (`admin`), dan **wajib** kembalikan `null` untuk role lain.
- Gunakan `Gate::authorize()`, `$this->authorize()`, atau `$this->authorizeResource()` di Controller untuk mencegah celah IDOR.
- `@can` / `@cannot` di Blade hanya mengatur tampilan UI, bukan pengganti otorisasi di server.
- Untuk method custom di luar CRUD (seperti `publish` atau `approve`), buat method baru di Policy dan pasang `->can('namaMethod', 'paramRoute')`.
- **Materi berikutnya:** **89. REST API** — sekarang kita siap membuka endpoint API dengan Laravel Sanctum yang aman dari IDOR berkat Policy yang baru saja kita pelajari.

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1 & 2 (`app/Policies/TaskPolicy.php`):**
```php
<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->id === $task->user_id || $user->id === $task->assigned_to;
    }

    public function update(User $user, Task $task): bool
    {
        return $user->id === $task->user_id || $user->id === $task->assigned_to;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    public function complete(User $user, Task $task): bool
    {
        return $user->id === $task->assigned_to && ! $task->is_completed;
    }
}
```

**Level 3 (`routes/web.php` & Blade):**
```php
Route::post('/tasks/{task}/complete', [TaskController::class, 'complete'])
    ->middleware(['auth'])
    ->can('complete', 'task')
    ->name('tasks.complete');
```
Di Blade:
```blade
@can('complete', $task)
    <form method="POST" action="{{ route('tasks.complete', $task) }}">
        @csrf
        <button type="submit">Tandai Selesai</button>
    </form>
@endcan
```

</details>
