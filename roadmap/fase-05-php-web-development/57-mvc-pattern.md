# 57. MVC Pattern

> **Fase 5: PHP Web Development**  
> **Acuan Versi:** PHP 8.6 & PostgreSQL 19

---

## 1. Gambaran Besar

Sampai materi 56, kita sering mencampur kode koneksi database, logika validasi, pemrosesan `POST`, dan tag HTML `<!DOCTYPE html>` di dalam satu file `.php` yang sama. Untuk aplikasi 1–2 halaman itu masih terasa cepat, tetapi begitu aplikasi tumbuh menjadi puluhan halaman, file "spaghetti" seperti itu sangat sulit dirawat dan rawan bug.

Di materi ini kita memecah satu file besar menjadi pola **MVC (Model-View-Controller)** dengan satu pintu masuk utama (**Front Controller** `public/index.php`) dan **Router** sederhana. Ini adalah jembatan langsung menuju **Laravel** di Fase 6!

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **restoran dengan dapur, pelayan, dan buku menu**.

- **Router** adalah **penjaga pintu depan** yang mengarahkan tamu sesuai keperluannya ("Mau pesan? Silakan ke pelayan meja A; mau bayar? Ke kasir").
- **Controller** adalah **pelayan**: ia menerima pesanan tamu (Request), meminta koki menyiapkan bahan, lalu menyerahkan piring yang sudah rapi ke tamu (Response). Pelayan tidak memasak sendiri!
- **Model** adalah **koki & kepala gudang**: ia yang mengambil bahan dari kulkas (PostgreSQL) dan menerapkan aturan bisnis data.
- **View** adalah **piring saji & tata letak meja**: tugasnya hanya menampilkan makanan dengan cantik (HTML), tanpa mengurusi query SQL.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Pintu masuk utama restoran | **Front Controller** (`public/index.php`) |
| Penjaga pintu yang membagi arah tamu | **Router** (`$routes[$method][$path]`) |
| Pelayan yang menghubungkan tamu & dapur | **Controller** (`app/Controllers/...`) |
| Koki & pengelola gudang data | **Model** (`app/Models/...`) |
| Piring saji berisi tampilan untuk tamu | **View** (`views/...php`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di PHP Native Sebelumnya (Satu File) | Di Pola MVC (Materi 57) | Di Laravel (Fase 6 nanti) |
| :--- | :--- | :--- |
| Banyak file URL (`/login.php`, `/notes.php`) | Satu pintu masuk `public/index.php` + Router | `public/index.php` + `routes/web.php` (**SAMA** polanya!) |
| Query PDO bercampur dengan HTML | Query PDO di `Model`, HTML di `View`, alur di `Controller` | `app/Models/`, `resources/views/`, `app/Http/Controllers/` (**SAMA**!) |
| `require_once` manual tiap file kelas | Autoload PSR-4 (`spl_autoload_register` / Composer) | Composer PSR-4 autoload otomatis (**SAMA**!) |

---

## 4. Konsep Inti, Langkah demi Langkah

### 4.1 Perjalanan Sebuah Request di Arsitektur MVC

```text
[Browser] ──(GET /trips atau POST /trips)──► [public/index.php (Front Controller)]
                                                    │
                                             [Router Sederhana]
                                             Cocokkan Method + Path
                                                    │
         ┌──[Rute tidak ketemu]─────────────────────┤
         ▼                                          ▼
  [404 Page]                           [TripController::index() / store()]
                                                    │
                                            Memanggil TripModel
                                            (Query PostgreSQL via PDO)
                                                    │
                                            Mengembalikan data array
                                                    ▼
                                       [View: views/trips/index.php]
                                       (Render HTML + htmlspecialchars)
                                                    │
                                                    ▼
                                            [Response ke Browser]
```

### 4.2 Struktur Folder MVC Sederhana

```text
fase5/57-mvc/
├── app/
│   ├── Controllers/
│   │   └── TripController.php
│   └── Models/
│       └── TripModel.php
├── core/
│   ├── Database.php
│   ├── Router.php
│   └── View.php
├── views/
│   ├── layout.php
│   └── trips/
│       └── index.php
└── public/
    └── index.php
```

### 4.3 Autoloader PSR-4 Sederhana

Daripada menulis banyak `require_once`, kita daftarkan `spl_autoload_register()` di `public/index.php` (atau memakai `vendor/autoload.php` dari Composer seperti di Fase 3):

```php
<?php

declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefixes = [
        'App\\'  => dirname(__DIR__) . '/app/',
        'Core\\' => dirname(__DIR__) . '/core/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $relative = substr($class, strlen($prefix));
            $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
    }
});
```

---

## 5. Studi Kasus Utama: Refactor "Aplikasi Catatan Perjalanan" ke MVC

Aplikasi catatan perjalanan mencatat destinasi, tanggal, dan kesan perjalanan ke PostgreSQL. Sebelumnya semua logika dan HTML berada di satu file `trips_spaghetti.php`. Sekarang kita refactor menjadi arsitektur MVC yang bersih.

Siapkan tabel PostgreSQL:
```sql
CREATE TABLE travel_trips (
    id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    destination VARCHAR(120) NOT NULL,
    visit_date DATE NOT NULL,
    notes TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

### Versi Sebelum Refactor (Satu File Campur Aduk - Jangan Ditiru untuk Proyek Besar)

Bayangkan file `trips_spaghetti.php` yang langsung menaruh `new PDO(...)`, `if ($_POST)`, `INSERT`, `SELECT`, dan `<!DOCTYPE html>` di satu file panjang. Kalau nanti perlu tambah fitur edit atau API JSON, semua harus dibongkar.

### Versi Setelah Refactor: Arsitektur MVC Lengkap

#### 1. `fase5/57-mvc/core/Database.php`
```php
<?php

declare(strict_types=1);

namespace Core;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(
                'pgsql:host=127.0.0.1;port=5432;dbname=belajar_web',
                'postgres',
                'postgres',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        }
        return self::$pdo;
    }
}
```

#### 2. `fase5/57-mvc/core/Router.php`
```php
<?php

declare(strict_types=1);

namespace Core;

final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, array $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $uriPath): void
    {
        $method = strtoupper($method);
        if (!isset($this->routes[$method][$uriPath])) {
            http_response_code(404);
            echo '<h1>404 - Halaman tidak ditemukan</h1>';
            return;
        }

        [$controllerClass, $action] = $this->routes[$method][$uriPath];
        $controller = new $controllerClass();
        $controller->$action();
    }
}
```

#### 3. `fase5/57-mvc/core/View.php`
```php
<?php

declare(strict_types=1);

namespace Core;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        $viewPath = dirname(__DIR__) . '/views/' . $template . '.php';
        if (!is_file($viewPath)) {
            throw new \RuntimeException("View tidak ditemukan: {$template}");
        }

        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        require dirname(__DIR__) . '/views/layout.php';
    }
}
```

#### 4. `fase5/57-mvc/app/Models/TripModel.php`
```php
<?php

declare(strict_types=1);

namespace App\Models;

use Core\Database;
use PDO;

final class TripModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        return $this->db
            ->query('SELECT id, destination, visit_date, notes FROM travel_trips ORDER BY visit_date DESC, id DESC')
            ->fetchAll();
    }

    public function create(string $destination, string $visitDate, string $notes): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO travel_trips (destination, visit_date, notes) VALUES (:dest, :dt, :notes) RETURNING id'
        );
        $stmt->execute([
            'dest'  => $destination,
            'dt'    => $visitDate,
            'notes' => $notes,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function deleteById(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM travel_trips WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
```

#### 5. `fase5/57-mvc/app/Controllers/TripController.php`
```php
<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\TripModel;
use Core\View;

final class TripController
{
    private TripModel $trips;

    public function __construct()
    {
        $this->trips = new TripModel();
    }

    public function index(): void
    {
        $items = $this->trips->all();
        $error = $_SESSION['_flash_error'] ?? null;
        unset($_SESSION['_flash_error']);

        View::render('trips/index', [
            'title' => 'Catatan Perjalanan',
            'items' => $items,
            'error' => $error,
        ]);
    }

    public function store(): void
    {
        $dest = trim((string) ($_POST['destination'] ?? ''));
        $date = trim((string) ($_POST['visit_date'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        if ($dest === '' || $date === '' || $notes === '') {
            $_SESSION['_flash_error'] = 'Semua kolom catatan perjalanan wajib diisi.';
            header('Location: /trips');
            exit;
        }

        $this->trips->create($dest, $date, $notes);
        header('Location: /trips');
        exit;
    }

    public function destroy(): void
    {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->trips->deleteById($id);
        }
        header('Location: /trips');
        exit;
    }
}
```

#### 6. `fase5/57-mvc/views/layout.php` & `fase5/57-mvc/views/trips/index.php`

`views/layout.php`:
```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($title ?? 'Aplikasi MVC', ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body style="font-family: sans-serif; max-width: 720px; margin: 24px auto;">
    <?= $content ?>
</body>
</html>
```

`views/trips/index.php`:
```php
<h1>Catatan Perjalanan</h1>

<?php if (!empty($error)): ?>
    <p style="color: red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form method="POST" action="/trips">
    <div><input type="text" name="destination" placeholder="Destinasi (mis. Yogyakarta)" required></div>
    <div><input type="date" name="visit_date" required></div>
    <div><textarea name="notes" placeholder="Cerita singkat perjalanan..." required></textarea></div>
    <button type="submit">Simpan Catatan</button>
</form>

<hr>

<ul>
    <?php foreach ($items as $trip): ?>
        <li>
            <strong><?= htmlspecialchars($trip['destination'], ENT_QUOTES, 'UTF-8') ?></strong>
            (<?= htmlspecialchars($trip['visit_date'], ENT_QUOTES, 'UTF-8') ?>)<br>
            <?= htmlspecialchars($trip['notes'], ENT_QUOTES, 'UTF-8') ?>
            <form method="POST" action="/trips/delete" style="display:inline;">
                <input type="hidden" name="id" value="<?= (int) $trip['id'] ?>">
                <button type="submit">Hapus</button>
            </form>
        </li>
    <?php endforeach; ?>
</ul>
```

#### 7. `fase5/57-mvc/public/index.php` (Front Controller)
```php
<?php

declare(strict_types=1);

session_start();

spl_autoload_register(function (string $class): void {
    $prefixes = [
        'App\\'  => dirname(__DIR__) . '/app/',
        'Core\\' => dirname(__DIR__) . '/core/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
    }
});

use App\Controllers\TripController;
use Core\Router;

$router = new Router();
$router->get('/', [TripController::class, 'index']);
$router->get('/trips', [TripController::class, 'index']);
$router->post('/trips', [TripController::class, 'store']);
$router->post('/trips/delete', [TripController::class, 'destroy']);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $uriPath);
```

Jalankan server dengan document root ke `public/`:
```powershell
php -S localhost:8000 -t fase5/57-mvc/public
```

> **Tebak dulu:**
> 1. Ketika kamu membuka `http://localhost:8000/trips`, file mana yang pertama kali dijalankan PHP?
> 2. Di bagian mana query `SELECT` PostgreSQL berada? Di `index.php`, `TripController`, `TripModel`, atau `views/trips/index.php`?
>
> **Jawaban:**
> 1. `public/index.php` (Front Controller), karena PHP built-in server diarahkan ke `-t fase5/57-mvc/public` dan semua rute non-file diarahkan ke `index.php`.
> 2. Di `app/Models/TripModel.php`! Controller hanya memanggil `$this->trips->all()`, dan View hanya menerima `$items` untuk dicetak.

---

## 6. Cek di Browser / Terminal / Database

1. Buka `http://localhost:8000/trips`, tambahkan satu catatan perjalanan, lalu cek di `psql`:
   ```sql
   SELECT * FROM travel_trips;
   ```
2. Buka `http://localhost:8000/tidak-ada` dan pastikan router mengembalikan status `404` di tab Network.

---

## 7. Kesalahan Umum

### 1. Menaruh Query SQL di dalam File View (`views/*.php`)
- **Gejala:** View menjadi sulit dibaca, dan pola MVC rusak karena tampilan ikut mengakses database.
- **Versi Benar:** View hanya boleh menerima variabel array/objek dari Controller dan melakukan looping + `htmlspecialchars()`.

### 2. Menjalankan `php -S` di Folder Root Proyek, Bukan `public/`
- **Gejala:** File `app/Models/TripModel.php` atau `core/Database.php` (yang berisi kredensial database!) bisa diakses langsung lewat URL browser!
- **Versi Benar:** Selalu arahkan document root ke folder `public/` (`php -S localhost:8000 -t public`).

### 3. Mengambil `$_SERVER['REQUEST_URI']` Tanpa `parse_url(..., PHP_URL_PATH)`
- **Gejala:** Rute `/trips?sukses=1` gagal dicocokkan oleh router karena query string `?sukses=1` ikut terbawa.
- **Versi Benar:** Selalu ekstrak path saja dengan `parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)`.

---

## 8. Keamanan dan Keterkaitan

- **Isolasi Kode:** Dengan menaruh `app/`, `core/`, dan `views/` di luar `public/`, kode sumber dan konfigurasi tidak pernah bisa diakses langsung oleh browser.
- **Keterkaitan:** Struktur yang baru saja kamu bangun (`public/index.php` → `Router` → `Controller` → `Model` → `View`) adalah **versi mini dari Laravel** yang akan langsung kamu pakai mulai **Fase 6 (Laravel Fundamentals)**!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Aplikasi "Daftar Acara Kampus" (`events`: `id`, `title`, `event_date`, `location`) dengan pola MVC.

1. **Level 1 (Mudah):** Buat `EventModel` dengan method `all()` yang mengambil semua acara dari PostgreSQL.
2. **Level 2 (Sedang):** Buat `EventController` dengan `index()` dan `store()`, lalu daftarkan rute `GET /events` dan `POST /events` di `Router`.
3. **Level 3 (Menantang):** Tambahkan dukungan parameter dinamis sederhana di `Router` (misalnya `/events/delete/5` dengan `preg_match('#^/events/delete/(\d+)$#', $uriPath, $matches)`) untuk menghapus acara berdasarkan ID di URL.

<details>
<summary>Petunjuk (Hint)</summary>

- Di `Router::dispatch()`, jika rute statis tidak ditemukan, kamu bisa loop rute regex atau mengecek pola `preg_match` dan mengirim `$matches[1]` sebagai argumen ke method controller: `$controller->$action((int) $matches[1])`.

</details>

<details>
<summary>Kunci Jawaban & Penjelasan</summary>

Contoh penambahan dukungan regex sederhana di `Router::dispatch()`:
```php
foreach ($this->routes[$method] ?? [] as $pattern => [$controllerClass, $action]) {
    $regex = '#^' . preg_replace('/\{[a-zA-Z_]+\}/', '(\d+)', $pattern) . '$#';
    if (preg_match($regex, $uriPath, $matches)) {
        array_shift($matches);
        $controller = new $controllerClass();
        $controller->$action(...$matches);
        return;
    }
}
```
Dengan pola ini, `$router->post('/events/delete/{id}', [EventController::class, 'destroy']);` bisa langsung memanggil `destroy(string $id)`.

</details>

---

## 10. Cek Pemahaman

1. Apa peran **Front Controller** (`public/index.php`) dalam arsitektur MVC?
2. Mengapa folder `app/` dan `core/` harus berada di luar folder `public/`?
3. Jelaskan tanggung jawab masing-masing dari **Model**, **View**, dan **Controller**.
4. Mengapa kita memakai `parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)` sebelum mencocokkan rute di `Router`?
5. **Jelaskan dengan kata-katamu sendiri:** Apa keuntungan memisahkan satu file PHP besar menjadi pola MVC?

---

## 11. Ringkasan Cepat

- **Front Controller** (`public/index.php`) adalah satu-satunya titik masuk semua request web.
- **Router** memetakan HTTP Method + URL Path ke Controller dan method yang tepat.
- **Model** mengurus data dan query PostgreSQL (PDO + prepared statement).
- **Controller** menjembatani Request, validasi, Model, dan View.
- **View** hanya bertugas merender HTML dengan `htmlspecialchars()`.
- Pola MVC PHP native ini adalah fondasi langsung untuk memahami Laravel di Fase 6.

---

**Materi berikutnya:** [58. PRAKTIK: Aplikasi Manajemen Pengguna dengan Login dan Dashboard](58-praktik-aplikasi-manajemen-pengguna-dengan-login-dan-dashboard.md) — kita gabungkan seluruh materi Fase 5 (Request/Response, Session, Password Hashing, Auth/AuthZ, CSRF, Upload Foto Profil, Error Handling, dan MVC) dalam satu proyek utuh!
