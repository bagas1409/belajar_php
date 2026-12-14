# 47. PRAKTIK: Aplikasi CRUD Produk dengan PHP dan PostgreSQL

> **Fase 4: Database PostgreSQL — Proyek Praktik Akhir Fase**  
> **Versi acuan:** PHP 8.6 & PostgreSQL 19 (kompatibel PostgreSQL 15–18).  
> **Prasyarat:** Seluruh materi Fase 2 (Form, PRG, Validasi, Layout `require_once`), Fase 3 (OOP, Interface, Namespace), dan Fase 4 (Materi 36–46: DDL, Relasi, JOIN, Index, PDO, Prepared Statements).

---

## 1. Gambaran Besar & Daftar Fitur

Saatnya menggabungkan seluruh ilmu PostgreSQL + PDO + OOP PHP ke dalam satu aplikasi web nyata: **Manajemen Katalog Produk Toko**. Tidak seperti proyek CRUD JSON di Fase 2, kali ini data tersimpan rapi di PostgreSQL dengan relasi tabel, aman dari SQL Injection, dan memakai arsitektur OOP yang bersih.

**Daftar Fitur Wajib:**
1. **Relasi 2 Tabel:** `kategori` (1) → `produk` (Banyak) dengan Foreign Key `ON DELETE RESTRICT`.
2. **CRUD Lengkap:** Tambah produk, lihat daftar produk (dengan nama kategori lewat `JOIN`), ubah produk, dan hapus produk (lewat `POST`, bukan `GET`!).
3. **Pencarian, Filter, Sort, & Pagination:**
   - Pencarian kata kunci (`ILIKE`).
   - Filter berdasarkan `kategori_id`.
   - Urutkan kolom (`nama`, `harga`, `stok`, `id`) dengan **whitelist** agar kebal SQL Injection.
   - Pagination (`LIMIT` & `OFFSET`, misal 5 produk per halaman) yang menjaga parameter filter/pencarian tetap menempel.
4. **Validasi & Keamanan:** Validasi server-side lengkap, *sticky form*, PRG (*Post/Redirect/Get*) + pesan status sukses/gagal, `htmlspecialchars()` di semua output, dan **Prepared Statements di mana-mana**.
5. **Arsitektur OOP + Layout Bersama:** Kelas `Database` (koneksi PDO), `ProdukRepositoryInterface` & `PostgresProdukRepository` (OOP Fase 3), serta `includes/header.php` & `includes/footer.php`.

---

## 2. Rancangan Database (ERD Teks & SQL)

### ERD Teks
```text
[kategori] 1 --------< * [produk]
  - id (PK)                - id (PK)
  - nama (UNIQUE)          - kategori_id (FK -> kategori.id, ON DELETE RESTRICT)
                           - nama
                           - harga
                           - stok
                           - dibuat_pada
```

### Skema SQL (`database/schema.sql`)
Jalankan di database `katalog_produk_db` (`CREATE DATABASE katalog_produk_db;`):

```sql
DROP TABLE IF EXISTS produk;
DROP TABLE IF EXISTS kategori;

CREATE TABLE kategori (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE produk (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    kategori_id BIGINT NOT NULL REFERENCES kategori(id) ON DELETE RESTRICT,
    nama VARCHAR(150) NOT NULL,
    harga INTEGER NOT NULL CHECK (harga >= 0),
    stok INTEGER NOT NULL DEFAULT 0 CHECK (stok >= 0),
    dibuat_pada TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_produk_kategori_id ON produk (kategori_id);

INSERT INTO kategori (nama) VALUES ('Elektronik'), ('Aksesoris'), ('Perlengkapan Kantor');

INSERT INTO produk (kategori_id, nama, harga, stok) VALUES
(1, 'Monitor LED 24 Inch', 1850000, 12),
(1, 'SSD NVMe 512GB', 650000, 25),
(2, 'Mouse Wireless Silent', 145000, 40),
(2, 'Keyboard Mekanikal TKL', 480000, 15),
(3, 'Kursi Kerja Ergonomis', 1400000, 7),
(3, 'Lampu Meja Belajar LED', 175000, 30),
(2, 'Kabel USB-C Braided', 55000, 60);
```

---

## 3. Rancangan Struktur Folder & Alur Request

```text
fase4/crud-produk/
├── config/
│   └── database.php          # Kredensial DB (host, port, dbname, user, pass)
├── includes/
│   ├── header.php            # Layout atas bersama + helper escape e()
│   └── footer.php            # Layout bawah bersama
├── src/
│   ├── Database.php          # Kelas pembungkus koneksi PDO
│   ├── ProdukRepositoryInterface.php
│   ├── PostgresProdukRepository.php
│   └── ValidatorProduk.php   # Validasi input server-side
└── public/
    ├── index.php             # Daftar produk + cari + filter + sort + pagination
    ├── form.php              # Form tambah & ubah produk (1 file atau terpisah)
    └── hapus.php             # Endpoint POST untuk menghapus produk + PRG
```

**Alur Request:**
- `GET /index.php?q=...&kategori=...&sort=...&page=...` → `PostgresProdukRepository::cariDanPaginasi()` → `JOIN kategori` + `WHERE` dinamis + `ORDER BY` whitelist + `LIMIT/OFFSET` → tampilkan tabel.
- `POST /form.php` → validasi `ValidatorProduk` → jika gagal tampilkan error + *sticky form*; jika sukses `simpan()` / `perbarui()` dengan Prepared Statement → `header('Location: index.php?pesan=...')` + `exit`.
- `POST /hapus.php` → validasi ID → `hapus($id)` → redirect + `exit`.

---

## 4. Peta Milestone Pengerjaan

Kerjakan bertahap. Jangan lanjut ke milestone berikutnya sebelum milestone aktif berjalan mulus!

- **Milestone 1 — Fondasi Database & OOP Koneksi:** Buat database `katalog_produk_db`, jalankan `schema.sql`, buat `config/database.php` dan `src/Database.php`. Uji koneksi singkat.
- **Milestone 2 — Repository & Daftar Produk (Read + JOIN):** Buat `ProdukRepositoryInterface`, `PostgresProdukRepository`, layout `header.php`/`footer.php`, dan tampilkan seluruh produk beserta nama kategorinya di `public/index.php`.
- **Milestone 3 — Pencarian, Filter, Sort, & Pagination:** Tambahkan parameter `?q=`, `?kategori=`, `?sort=`, `?dir=`, dan `?page=` di `index.php` serta `COUNT(*)` untuk menghitung total halaman.
- **Milestone 4 — Tambah & Ubah Produk (Create & Update + Validasi):** Lengkapi `ValidatorProduk.php` dan `public/form.php` dengan PRG (`Location` + `exit`).
- **Milestone 5 — Hapus Produk & Uji Keamanan:** Lengkapi `public/hapus.php` (wajib metode `POST`), lalu uji coba SQL Injection pada kotak pencarian dan URL `?sort=`.

---

## 5. Kerangka Kode dengan `TODO` (Kerjakan Sendiri Dulu!)

Di bawah ini adalah kerangka file inti. Bagian bertanda `// TODO:` sengaja dikosongkan agar kamu melatih ingatan dan pemahamanmu.

### A. `config/database.php` & `src/Database.php`

```php
<?php
// File: config/database.php
declare(strict_types=1);

return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '5432',
    'dbname' => getenv('DB_NAME') ?: 'katalog_produk_db',
    'user' => getenv('DB_USER') ?: 'postgres',
    'pass' => getenv('DB_PASS') ?: 'postgres',
];
```

```php
<?php
// File: src/Database.php
declare(strict_types=1);

namespace App;

use PDO;

class Database
{
    private static ?PDO $koneksi = null;

    public static function koneksi(array $config): PDO
    {
        if (self::$koneksi === null) {
            // TODO 1: Buat DSN pgsql dan instance new PDO(...) dengan 3 opsi wajib:
            // ERRMODE_EXCEPTION, FETCH_ASSOC, EMULATE_PREPARES => false
        }

        return self::$koneksi;
    }
}
```

### B. `src/ProdukRepositoryInterface.php` & `src/PostgresProdukRepository.php`

```php
<?php
// File: src/ProdukRepositoryInterface.php
declare(strict_types=1);

namespace App;

interface ProdukRepositoryInterface
{
    public function semuaKategori(): array;
    public function cariPaginasi(string $q, ?int $kategoriId, string $sort, string $dir, int $limit, int $offset): array;
    public function hitungTotal(string $q, ?int $kategoriId): int;
    public function cariById(int $id): ?array;
    public function tambah(array $data): int;
    public function perbarui(int $id, array $data): bool;
    public function hapus(int $id): bool;
}
```

```php
<?php
// File: src/PostgresProdukRepository.php
declare(strict_types=1);

namespace App;

use PDO;

class PostgresProdukRepository implements ProdukRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function semuaKategori(): array
    {
        return $this->pdo->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();
    }

    public function cariPaginasi(string $q, ?int $kategoriId, string $sort, string $dir, int $limit, int $offset): array
    {
        // TODO 2: Whitelist $sort (hanya 'p.id', 'p.nama', 'p.harga', 'p.stok') dan $dir ('ASC'/'DESC')
        // TODO 3: Bangun WHERE dinamis secara aman (untuk $q via ILIKE dan $kategoriId jika tidak null)
        // TODO 4: Jalankan SELECT p.*, k.nama AS nama_kategori FROM produk p JOIN kategori k ...
        //         Ikat :limit dan :offset dengan PDO::PARAM_INT!
        return [];
    }

    public function hitungTotal(string $q, ?int $kategoriId): int
    {
        // TODO 5: Hitung total baris dengan filter yang sama agar pagination akurat
        return 0;
    }

    public function cariById(int $id): ?array
    {
        // TODO 6: Prepared statement SELECT * FROM produk WHERE id = :id
        return null;
    }

    public function tambah(array $data): int
    {
        // TODO 7: Prepared statement INSERT INTO produk (...) VALUES (...) RETURNING id
        return 0;
    }

    public function perbarui(int $id, array $data): bool
    {
        // TODO 8: Prepared statement UPDATE produk SET ... WHERE id = :id
        return false;
    }

    public function hapus(int $id): bool
    {
        // TODO 9: Prepared statement DELETE FROM produk WHERE id = :id
        return false;
    }
}
```

### C. `includes/header.php` & `includes/footer.php`

```php
<?php
// File: includes/header.php
declare(strict_types=1);

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= e($judulHalaman ?? 'Katalog Produk') ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 960px; margin: 2rem auto; padding: 0 1rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; }
        th { background: #f4f4f5; }
        .alert-ok { background: #dcfce7; color: #166534; padding: 10px; border-radius: 6px; margin-bottom: 1rem; }
        .alert-err { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 6px; margin-bottom: 1rem; }
        .pagination a { margin-right: 6px; text-decoration: none; padding: 4px 8px; border: 1px solid #ccc; }
        .pagination strong { margin-right: 6px; padding: 4px 8px; background: #2563eb; color: #fff; }
    </style>
</head>
<body>
    <nav style="margin-bottom: 1.5rem;">
        <a href="index.php"><strong>Katalog Produk</strong></a> |
        <a href="form.php">+ Tambah Produk</a>
    </nav>
```

```php
<?php
// File: includes/footer.php
?>
</body>
</html>
```

### D. `public/index.php` (Kerangka)

```php
<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ProdukRepositoryInterface.php';
require_once __DIR__ . '/../src/PostgresProdukRepository.php';

use App\Database;
use App\PostgresProdukRepository;

$config = require __DIR__ . '/../config/database.php';
$pdo = Database::koneksi($config);
$repo = new PostgresProdukRepository($pdo);

// TODO 10: Baca query string q, kategori, sort, dir, page (minimal 1), perPage = 5
// Ambil $semuaKategori, $daftarProduk, dan $totalData, lalu hitung $totalHalaman

$judulHalaman = 'Daftar Produk';
require __DIR__ . '/../includes/header.php';
?>
<h1>Daftar Produk</h1>

<!-- TODO 11: Tampilkan pesan sukses/error dari $_GET['pesan'] jika ada -->
<!-- TODO 12: Form GET pencarian (q), dropdown kategori, dropdown sort & dir -->
<!-- TODO 13: Tabel produk (No, Nama, Kategori, Harga, Stok, Aksi Edit & Form POST Hapus) -->
<!-- TODO 14: Link pagination yang tetap mempertahankan parameter q, kategori, sort, dir -->

<?php require __DIR__ . '/../includes/footer.php'; ?>
```

---

## 6. Cek di Browser & Database

Jalankan aplikasi dari folder proyek:
```powershell
php -S localhost:8000 -t fase4/crud-produk/public
```
1. Uji tambah produk dengan harga `-500` atau nama kosong -> pastikan error validasi muncul dan input sebelumnya tetap terisi (*sticky*).
2. Uji tambah produk valid -> pastikan redirect ke `index.php` dan pesan sukses tampil (PRG: tekan F5/refresh tidak menduplikasi data!).
3. Uji pencarian `'usb'`, filter kategori `'Aksesoris'`, sort harga termurah, lalu klik halaman 2.
4. Uji coba ketik `' OR '1'='1` di kotak pencarian dan ubah URL menjadi `?sort=harga;DROP TABLE produk;--` -> aplikasi **harus tetap aman** dan tidak error!

---

## 7. Kunci Jawaban Lengkap (Buka Hanya Setelah Mencoba!)

<details>
<summary>🔑 Kunci Jawaban Lengkap Seluruh File</summary>

### 1. `src/Database.php`
```php
<?php

declare(strict_types=1);

namespace App;

use PDO;

class Database
{
    private static ?PDO $koneksi = null;

    public static function koneksi(array $config): PDO
    {
        if (self::$koneksi === null) {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $config['host'],
                $config['port'],
                $config['dbname']
            );

            self::$koneksi = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$koneksi;
    }
}
```

### 2. `src/PostgresProdukRepository.php`
```php
<?php

declare(strict_types=1);

namespace App;

use PDO;

class PostgresProdukRepository implements ProdukRepositoryInterface
{
    public function __construct(private PDO $pdo) {}

    public function semuaKategori(): array
    {
        return $this->pdo->query('SELECT id, nama FROM kategori ORDER BY nama ASC')->fetchAll();
    }

    private function bangunFilter(string $q, ?int $kategoriId): array
    {
        $kondisi = [];
        $params = [];

        if (trim($q) !== '') {
            $kondisi[] = 'p.nama ILIKE :q';
            $params[':q'] = '%' . trim($q) . '%';
        }

        if ($kategoriId !== null && $kategoriId > 0) {
            $kondisi[] = 'p.kategori_id = :kategori_id';
            $params[':kategori_id'] = $kategoriId;
        }

        $whereSql = $kondisi === [] ? '' : 'WHERE ' . implode(' AND ', $kondisi);
        return [$whereSql, $params];
    }

    public function cariPaginasi(string $q, ?int $kategoriId, string $sort, string $dir, int $limit, int $offset): array
    {
        $kolomMap = [
            'id'    => 'p.id',
            'nama'  => 'p.nama',
            'harga' => 'p.harga',
            'stok'  => 'p.stok',
        ];
        $kolomOrder = $kolomMap[$sort] ?? 'p.id';
        $arahOrder = strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC';

        [$whereSql, $params] = $this->bangunFilter($q, $kategoriId);

        $sql = "SELECT p.id, p.kategori_id, p.nama, p.harga, p.stok, k.nama AS nama_kategori
                FROM produk p
                JOIN kategori k ON k.id = p.kategori_id
                {$whereSql}
                ORDER BY {$kolomOrder} {$arahOrder}, p.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $tipe = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $val, $tipe);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function hitungTotal(string $q, ?int $kategoriId): int
    {
        [$whereSql, $params] = $this->bangunFilter($q, $kategoriId);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM produk p {$whereSql}");
        foreach ($params as $key => $val) {
            $tipe = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $val, $tipe);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function cariById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, kategori_id, nama, harga, stok FROM produk WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function tambah(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO produk (kategori_id, nama, harga, stok)
             VALUES (:kategori_id, :nama, :harga, :stok)
             RETURNING id'
        );
        $stmt->execute([
            'kategori_id' => $data['kategori_id'],
            'nama'        => $data['nama'],
            'harga'       => $data['harga'],
            'stok'        => $data['stok'],
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function perbarui(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE produk
             SET kategori_id = :kategori_id, nama = :nama, harga = :harga, stok = :stok
             WHERE id = :id'
        );

        return $stmt->execute([
            'id'          => $id,
            'kategori_id' => $data['kategori_id'],
            'nama'        => $data['nama'],
            'harga'       => $data['harga'],
            'stok'        => $data['stok'],
        ]);
    }

    public function hapus(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM produk WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
```

### 3. `src/ValidatorProduk.php`
```php
<?php

declare(strict_types=1);

namespace App;

class ValidatorProduk
{
    public static function validasi(array $input, array $daftarKategoriId): array
    {
        $errors = [];

        $nama = trim((string) ($input['nama'] ?? ''));
        if ($nama === '' || mb_strlen($nama) > 150) {
            $errors['nama'] = 'Nama produk wajib diisi (maksimal 150 karakter).';
        }

        $kategoriId = filter_var($input['kategori_id'] ?? null, FILTER_VALIDATE_INT);
        if ($kategoriId === false || !in_array($kategoriId, $daftarKategoriId, true)) {
            $errors['kategori_id'] = 'Pilih kategori yang valid.';
        }

        $harga = filter_var($input['harga'] ?? null, FILTER_VALIDATE_INT);
        if ($harga === false || $harga < 0) {
            $errors['harga'] = 'Harga harus berupa angka bulat minimal 0.';
        }

        $stok = filter_var($input['stok'] ?? null, FILTER_VALIDATE_INT);
        if ($stok === false || $stok < 0) {
            $errors['stok'] = 'Stok harus berupa angka bulat minimal 0.';
        }

        return [
            'errors' => $errors,
            'data'   => [
                'nama'        => $nama,
                'kategori_id' => (int) $kategoriId,
                'harga'       => (int) $harga,
                'stok'        => (int) $stok,
            ],
        ];
    }
}
```

### 4. `public/index.php`
```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ProdukRepositoryInterface.php';
require_once __DIR__ . '/../src/PostgresProdukRepository.php';

use App\Database;
use App\PostgresProdukRepository;

$config = require __DIR__ . '/../config/database.php';
$pdo = Database::koneksi($config);
$repo = new PostgresProdukRepository($pdo);

$q = trim((string) ($_GET['q'] ?? ''));
$kategoriInput = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT);
$kategoriId = ($kategoriInput !== false && $kategoriInput > 0) ? $kategoriInput : null;
$sort = (string) ($_GET['sort'] ?? 'id');
$dir = strtoupper((string) ($_GET['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 5;
$offset = ($page - 1) * $perPage;

$semuaKategori = $repo->semuaKategori();
$totalData = $repo->hitungTotal($q, $kategoriId);
$totalHalaman = max(1, (int) ceil($totalData / $perPage));
$daftarProduk = $repo->cariPaginasi($q, $kategoriId, $sort, $dir, $perPage, $offset);

$judulHalaman = 'Daftar Produk';
require __DIR__ . '/../includes/header.php';
?>
<h1>Daftar Produk</h1>

<?php if (isset($_GET['pesan'])): ?>
    <div class="alert-ok"><?= e((string) $_GET['pesan']) ?></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert-err"><?= e((string) $_GET['error']) ?></div>
<?php endif; ?>

<form method="GET" action="index.php" style="display:flex; gap:8px; flex-wrap:wrap;">
    <input type="text" name="q" placeholder="Cari nama produk..." value="<?= e($q) ?>">
    <select name="kategori">
        <option value="">-- Semua Kategori --</option>
        <?php foreach ($semuaKategori as $kat): ?>
            <option value="<?= (int) $kat['id'] ?>" <?= $kategoriId === (int) $kat['id'] ? 'selected' : '' ?>>
                <?= e($kat['nama']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="sort">
        <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>Terbaru (ID)</option>
        <option value="nama" <?= $sort === 'nama' ? 'selected' : '' ?>>Nama</option>
        <option value="harga" <?= $sort === 'harga' ? 'selected' : '' ?>>Harga</option>
        <option value="stok" <?= $sort === 'stok' ? 'selected' : '' ?>>Stok</option>
    </select>
    <select name="dir">
        <option value="DESC" <?= $dir === 'DESC' ? 'selected' : '' ?>>Menurun (DESC)</option>
        <option value="ASC" <?= $dir === 'ASC' ? 'selected' : '' ?>>Menaik (ASC)</option>
    </select>
    <button type="submit">Terapkan</button>
    <a href="index.php" style="align-self:center;">Reset</a>
</form>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nama Produk</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($daftarProduk === []): ?>
            <tr><td colspan="6">Tidak ada produk yang cocok.</td></tr>
        <?php else: ?>
            <?php foreach ($daftarProduk as $p): ?>
                <tr>
                    <td><?= (int) $p['id'] ?></td>
                    <td><?= e($p['nama']) ?></td>
                    <td><?= e($p['nama_kategori']) ?></td>
                    <td>Rp <?= number_format((int) $p['harga'], 0, ',', '.') ?></td>
                    <td><?= (int) $p['stok'] ?></td>
                    <td>
                        <a href="form.php?id=<?= (int) $p['id'] ?>">Edit</a>
                        <form method="POST" action="hapus.php" style="display:inline;" onsubmit="return confirm('Yakin hapus produk ini?')">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="pagination" style="margin-top: 1rem;">
    <?php for ($i = 1; $i <= $totalHalaman; $i++): ?>
        <?php
        $queryUrl = http_build_query([
            'q'        => $q,
            'kategori' => $kategoriId ?? '',
            'sort'     => $sort,
            'dir'      => $dir,
            'page'     => $i,
        ]);
        ?>
        <?php if ($i === $page): ?>
            <strong><?= $i ?></strong>
        <?php else: ?>
            <a href="index.php?<?= e($queryUrl) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
```

### 5. `public/form.php` & `public/hapus.php`
```php
<?php
// File: public/form.php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ProdukRepositoryInterface.php';
require_once __DIR__ . '/../src/PostgresProdukRepository.php';
require_once __DIR__ . '/../src/ValidatorProduk.php';

use App\Database;
use App\PostgresProdukRepository;
use App\ValidatorProduk;

$config = require __DIR__ . '/../config/database.php';
$repo = new PostgresProdukRepository(Database::koneksi($config));

$semuaKategori = $repo->semuaKategori();
$daftarKategoriId = array_map(static fn(array $k): int => (int) $k['id'], $semuaKategori);

$idEdit = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$produkLama = ($idEdit !== false && $idEdit > 0) ? $repo->cariById($idEdit) : null;

if ($idEdit !== null && $idEdit !== false && $produkLama === null) {
    header('Location: index.php?error=' . urlencode('Produk tidak ditemukan.'));
    exit;
}

$errors = [];
$nilai = [
    'nama'        => $produkLama['nama'] ?? '',
    'kategori_id' => $produkLama['kategori_id'] ?? '',
    'harga'       => $produkLama['harga'] ?? '0',
    'stok'        => $produkLama['stok'] ?? '0',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hasil = ValidatorProduk::validasi($_POST, $daftarKategoriId);
    $errors = $hasil['errors'];
    $nilai = [
        'nama'        => (string) ($_POST['nama'] ?? ''),
        'kategori_id' => (string) ($_POST['kategori_id'] ?? ''),
        'harga'       => (string) ($_POST['harga'] ?? ''),
        'stok'        => (string) ($_POST['stok'] ?? ''),
    ];

    if ($errors === []) {
        if ($produkLama !== null) {
            $repo->perbarui((int) $produkLama['id'], $hasil['data']);
            $pesan = 'Produk berhasil diperbarui.';
        } else {
            $repo->tambah($hasil['data']);
            $pesan = 'Produk baru berhasil ditambahkan.';
        }
        header('Location: index.php?pesan=' . urlencode($pesan));
        exit;
    }
}

$judulHalaman = $produkLama !== null ? 'Edit Produk' : 'Tambah Produk';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($judulHalaman) ?></h1>

<form method="POST">
    <p>
        <label>Nama Produk:<br>
            <input type="text" name="nama" value="<?= e((string) $nilai['nama']) ?>" style="width:300px;">
        </label><br>
        <?php if (isset($errors['nama'])): ?><small style="color:red;"><?= e($errors['nama']) ?></small><?php endif; ?>
    </p>
    <p>
        <label>Kategori:<br>
            <select name="kategori_id">
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($semuaKategori as $kat): ?>
                    <option value="<?= (int) $kat['id'] ?>" <?= (string) $nilai['kategori_id'] === (string) $kat['id'] ? 'selected' : '' ?>>
                        <?= e($kat['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label><br>
        <?php if (isset($errors['kategori_id'])): ?><small style="color:red;"><?= e($errors['kategori_id']) ?></small><?php endif; ?>
    </p>
    <p>
        <label>Harga (Rp):<br>
            <input type="number" name="harga" value="<?= e((string) $nilai['harga']) ?>">
        </label><br>
        <?php if (isset($errors['harga'])): ?><small style="color:red;"><?= e($errors['harga']) ?></small><?php endif; ?>
    </p>
    <p>
        <label>Stok:<br>
            <input type="number" name="stok" value="<?= e((string) $nilai['stok']) ?>">
        </label><br>
        <?php if (isset($errors['stok'])): ?><small style="color:red;"><?= e($errors['stok']) ?></small><?php endif; ?>
    </p>
    <button type="submit">Simpan</button>
    <a href="index.php">Batal</a>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
```

```php
<?php
// File: public/hapus.php
declare(strict_types=1);

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/ProdukRepositoryInterface.php';
require_once __DIR__ . '/../src/PostgresProdukRepository.php';

use App\Database;
use App\PostgresProdukRepository;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?error=' . urlencode('Metode tidak diizinkan.'));
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    header('Location: index.php?error=' . urlencode('ID produk tidak valid.'));
    exit;
}

$config = require __DIR__ . '/../config/database.php';
$repo = new PostgresProdukRepository(Database::koneksi($config));
$repo->hapus($id);

header('Location: index.php?pesan=' . urlencode('Produk berhasil dihapus.'));
exit;
```

</details>

---

**Materi berikutnya:** [48. Ujian Fase 4](48-ujian-fase-4.md)  
Kenapa urutannya begitu? Setelah menyelesaikan proyek praktik CRUD dengan bantuan kerangka, sekarang saatnya menguji penguasaanmu secara mandiri lewat **Ujian Fase 4** sebelum melangkah ke Fase 5 (PHP Web Development)!

Ketik **"lanjut"** jika kamu siap masuk ke Materi 48!
