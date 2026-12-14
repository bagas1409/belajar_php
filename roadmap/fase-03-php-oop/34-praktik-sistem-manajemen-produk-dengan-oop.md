# 34. PRAKTIK: Sistem Manajemen Produk dengan OOP

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6 & Composer 2.x.  
> **Tipe Materi:** PRAKTIK (Lengkapi milestone & bagian `TODO` terlebih dahulu sebelum membuka kunci jawaban di paling bawah!)

---

## 1. Gambaran Besar

Di praktik penutup Fase 3 ini, kamu akan merakit seluruh konsep OOP menjadi satu arsitektur aplikasi yang bersih dan profesional:
- **Abstract Class & Inheritance + Polymorphism**: `Product` -> `PhysicalProduct` (punya berat & stok) dan `DigitalProduct` (punya link download, stok tak terbatas).
- **Encapsulation & Validasi di Object**: harga dan stok tidak boleh minus.
- **Trait**: `Timestamps` untuk mencatat waktu pembuatan produk.
- **Interface (Repository Pattern)**: `ProductRepositoryInterface` yang hari ini diimplementasikan ke file JSON (`JsonProductRepository`), sehingga besok di Fase 4 kita tinggal menukarnya dengan `PostgresProductRepository` tanpa mengubah logika bisnis!
- **Namespace & Composer PSR-4 Autoload**.

---

## 2. Spesifikasi Proyek

### Rancangan Struktur Folder
```text
fase3/34-manajemen-produk/
├── composer.json
├── data/
│   └── products.json
├── src/
│   ├── Contracts/
│   │   └── ProductRepositoryInterface.php
│   ├── Models/
│   │   ├── Kategori.php
│   │   ├── Product.php (abstract)
│   │   ├── PhysicalProduct.php
│   │   └── DigitalProduct.php
│   ├── Repositories/
│   │   └── JsonProductRepository.php
│   ├── Services/
│   │   └── LaporanStokService.php
│   └── Traits/
│       └── Timestamps.php
└── index.php
```

---

## 3. Milestone & Kerangka Kode (`TODO`)

### Milestone 1: `composer.json` & `src/Traits/Timestamps.php`
Siapkan `composer.json` dengan mapping `"App\\": "src/"`, lalu buat `trait Timestamps` di namespace `App\Traits` yang menyimpan `private string $createdAt` (diisi saat dipanggil `initTimestamps()`).

### Milestone 2: `Kategori` & `Product` (Abstract + Turunan)
```php
<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Timestamps;

abstract class Product
{
    use Timestamps;

    public function __construct(
        public readonly string $sku,
        public string $nama,
        protected int $harga,
        public Kategori $kategori,
    ) {
        // TODO 1: Validasi $nama tidak kosong dan $harga >= 0 (lempar InvalidArgumentException)
        // TODO 2: Panggil $this->initTimestamps();
    }

    public function getHarga(): int
    {
        return $this->harga;
    }

    abstract public function infoPengiriman(): string;
    abstract public function toArray(): array;
}
```
- **TODO 3:** Buat `PhysicalProduct extends Product` (tambah `private int $stok` dan `public float $beratKg`, validasi stok `>= 0`, serta method `kurangiStok(int $qty): void`).
- **TODO 4:** Buat `DigitalProduct extends Product` (tambah `public string $downloadUrl`).

### Milestone 3: `ProductRepositoryInterface` & `JsonProductRepository`
```php
<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\Product;

interface ProductRepositoryInterface
{
    public function simpan(Product $product): void;
    public function semua(): array;
}
```
- **TODO 5:** Buat `JsonProductRepository implements ProductRepositoryInterface` yang menyimpan hasil `$product->toArray()` ke `data/products.json` menggunakan `LOCK_EX`.

### Milestone 4: `LaporanStokService` & `index.php`
- **TODO 6:** Buat `LaporanStokService` yang menerima `ProductRepositoryInterface` lewat constructor (*Dependency Injection*), lalu mencetak daftar produk beserta info pengiriman dan stoknya.
- **TODO 7:** Jalankan `composer dump-autoload` lalu uji di `index.php`.

---

## 4. Jawaban Lengkap (Buka Setelah Mencoba!)

<details>
<summary>🔑 Kunci Jawaban Lengkap (Milestone 1–4)</summary>

### `composer.json`
```json
{
    "name": "belajar/manajemen-produk",
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

### `src/Traits/Timestamps.php`
```php
<?php
declare(strict_types=1);

namespace App\Traits;

trait Timestamps
{
    private string $createdAt = '';

    protected function initTimestamps(): void
    {
        $this->createdAt = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }
}
```

### `src/Models/Kategori.php`
```php
<?php
declare(strict_types=1);

namespace App\Models;

class Kategori
{
    public function __construct(public readonly string $nama)
    {
        if (trim($this->nama) === '') {
            throw new \InvalidArgumentException('Nama kategori wajib diisi.');
        }
    }
}
```

### `src/Models/Product.php`
```php
<?php
declare(strict_types=1);

namespace App\Models;

use App\Traits\Timestamps;

abstract class Product
{
    use Timestamps;

    public function __construct(
        public readonly string $sku,
        public string $nama,
        protected int $harga,
        public Kategori $kategori,
    ) {
        if (trim($this->nama) === '') {
            throw new \InvalidArgumentException('Nama produk wajib diisi.');
        }
        if ($this->harga < 0) {
            throw new \InvalidArgumentException('Harga tidak boleh minus.');
        }
        $this->initTimestamps();
    }

    public function getHarga(): int
    {
        return $this->harga;
    }

    abstract public function infoPengiriman(): string;
    abstract public function toArray(): array;
}
```

### `src/Models/PhysicalProduct.php`
```php
<?php
declare(strict_types=1);

namespace App\Models;

class PhysicalProduct extends Product
{
    public function __construct(
        string $sku,
        string $nama,
        int $harga,
        Kategori $kategori,
        private int $stok,
        public readonly float $beratKg,
    ) {
        parent::__construct($sku, $nama, $harga, $kategori);
        if ($this->stok < 0) {
            throw new \InvalidArgumentException('Stok tidak boleh minus.');
        }
    }

    public function getStok(): int
    {
        return $this->stok;
    }

    public function kurangiStok(int $qty): void
    {
        if ($qty <= 0 || $qty > $this->stok) {
            throw new \RuntimeException('Stok tidak mencukupi.');
        }
        $this->stok -= $qty;
    }

    public function infoPengiriman(): string
    {
        return "Kurir fisik ({$this->beratKg} kg) | Sisa stok: {$this->stok}";
    }

    public function toArray(): array
    {
        return [
            'tipe'       => 'fisik',
            'sku'        => $this->sku,
            'nama'       => $this->nama,
            'kategori'   => $this->kategori->nama,
            'harga'      => $this->harga,
            'stok'       => $this->stok,
            'berat_kg'   => $this->beratKg,
            'created_at' => $this->getCreatedAt(),
        ];
    }
}
```

### `src/Models/DigitalProduct.php`
```php
<?php
declare(strict_types=1);

namespace App\Models;

class DigitalProduct extends Product
{
    public function __construct(
        string $sku,
        string $nama,
        int $harga,
        Kategori $kategori,
        public readonly string $downloadUrl,
    ) {
        parent::__construct($sku, $nama, $harga, $kategori);
    }

    public function infoPengiriman(): string
    {
        return "Unduh langsung: {$this->downloadUrl}";
    }

    public function toArray(): array
    {
        return [
            'tipe'         => 'digital',
            'sku'          => $this->sku,
            'nama'         => $this->nama,
            'kategori'     => $this->kategori->nama,
            'harga'        => $this->harga,
            'download_url' => $this->downloadUrl,
            'created_at'   => $this->getCreatedAt(),
        ];
    }
}
```

### `src/Contracts/ProductRepositoryInterface.php` & `src/Repositories/JsonProductRepository.php`
```php
<?php
declare(strict_types=1);

namespace App\Contracts;

use App\Models\Product;

interface ProductRepositoryInterface
{
    public function simpan(Product $product): void;
    public function semua(): array;
}
```
```php
<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\ProductRepositoryInterface;
use App\Models\Product;

class JsonProductRepository implements ProductRepositoryInterface
{
    public function __construct(private string $filePath)
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    public function semua(): array
    {
        if (!file_exists($this->filePath)) {
            return [];
        }
        $data = json_decode(file_get_contents($this->filePath) ?: '[]', true);
        return is_array($data) ? $data : [];
    }

    public function simpan(Product $product): void
    {
        $daftar = $this->semua();
        $daftar[] = $product->toArray();
        file_put_contents(
            $this->filePath,
            json_encode($daftar, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
}
```

### `src/Services/LaporanStokService.php` & `index.php`
```php
<?php
declare(strict_types=1);

namespace App\Services;

use App\Contracts\ProductRepositoryInterface;

class LaporanStokService
{
    public function __construct(private ProductRepositoryInterface $repo) {}

    public function cetakLaporan(): void
    {
        $items = $this->repo->semua();
        echo "=== LAPORAN PRODUK (" . count($items) . " item) ===\n";
        foreach ($items as $p) {
            $stokInfo = $p['tipe'] === 'fisik' ? "Stok: {$p['stok']}" : 'Digital (Unlimited)';
            echo "- [{$p['sku']}] {$p['nama']} ({$p['kategori']}) | Rp " . number_format($p['harga'], 0, ',', '.') . " | $stokInfo\n";
        }
    }
}
```
```php
<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Models\DigitalProduct;
use App\Models\Kategori;
use App\Models\PhysicalProduct;
use App\Repositories\JsonProductRepository;
use App\Services\LaporanStokService;

$repo = new JsonProductRepository(__DIR__ . '/data/products.json');

$katElektronik = new Kategori('Elektronik');
$katEbook = new Kategori('E-Book');

$keyboard = new PhysicalProduct('SKU-01', 'Keyboard Mekanik', 450_000, $katElektronik, 10, 0.9);
$keyboard->kurangiStok(2);

$ebook = new DigitalProduct('SKU-02', 'Panduan Laravel', 95_000, $katEbook, 'https://contoh.id/dl/laravel');

$repo->simpan($keyboard);
$repo->simpan($ebook);

$laporan = new LaporanStokService($repo);
$laporan->cetakLaporan();
```

</details>

---

**Materi berikutnya:** [35. Ujian Fase 3](35-ujian-fase-3.md)  
Kenapa urutannya begitu? Semua konsep OOP sudah kamu praktikkan dalam satu proyek utuh. Sekarang saatnya menguji pemahamanmu di Ujian Fase 3!
