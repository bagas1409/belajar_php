# 32. Namespace dan Autoload Composer

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6 & Composer 2.x.  
> Dokumentasi resmi: [php.net/manual/en/language.namespaces.php](https://www.php.net/manual/en/language.namespaces.php) | [getcomposer.org](https://getcomposer.org/)

---

## 1. Gambaran Besar

Di proyek nyata (seperti toko online atau aplikasi Laravel), kamu punya puluhan bahkan ratusan file class yang tersebar di berbagai folder. Dua masalah langsung muncul: pertama, nama class bisa bentrok (misalnya `App\Models\Order` vs `App\Services\Order`); kedua, menulis puluhan `require_once` di setiap file sangat melelahkan. **Namespace** memberi "alamat folder virtual" agar nama class tidak pernah bentrok, sedangkan **Composer PSR-4 Autoload** otomatis memuat file class yang dibutuhkan saat `new` dipanggil—cukup satu baris `require 'vendor/autoload.php'`!

---

## 2. Analogi Dunia Nyata

Bayangkan **kode pos dan nama jalan**:
Di Indonesia ada ratusan jalan bernama "Jalan Merdeka". Supaya paket tidak salah kirim, kita menulis alamat lengkapnya: `Jakarta\Jalan Merdeka` vs `Bandung\Jalan Merdeka` (**Namespace**). Dan kalau di satu kota kita sering mengirim ke alamat tertentu, kita cukup menulis nama singkatnya di buku alamat atas (`use App\Models\Produk;`). Sementara **Composer Autoload** adalah kurir super pintar yang otomatis tahu di folder mana file berada berdasarkan alamat namespace-nya!

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript (ES Module / npm) | Di PHP (Namespace & Composer) | Status |
| :--- | :--- | :--- |
| `package.json` + `npm install` | `composer.json` + `composer install` / `composer dump-autoload` | **SAMA peran (package manager)** |
| `import Produk from './Models/Produk'` | `use App\Models\Produk;` (memakai backslash `\`) | **MIRIP (PHP pakai `namespace` + `use`)** |
| `import { Produk as P }` | `use App\Models\Produk as P;` | **SAMA konsep alias** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `namespace`, `use`, Alias, dan Jebakan Class Bawaan PHP

```php
<?php
declare(strict_types=1);

namespace App\Models;

class Produk
{
    public function __construct(public string $nama) {}
}
```

Aturan penting saat berada di dalam `namespace`:
1. `namespace ...;` **wajib** menjadi baris kode pertama setelah `<?php` (dan `declare(strict_types=1);` jika ada).
2. Jika di dalam namespace kamu memanggil class bawaan PHP seperti `DateTime` atau `InvalidArgumentException`, PHP akan mencarinya di `App\Models\DateTime` dan error! **Solusi:** awali dengan backslash `\` (`new \DateTime()`) atau impor di atas (`use DateTime;`).
3. Untuk mengimpor class dari namespace lain: `use App\Models\Produk;` atau beri alias jika namanya sama: `use App\Services\Produk as ProdukService;`.

### B. PSR-4 Autoload lewat Composer

**Composer** adalah *dependency manager* standar PHP. Standar **PSR-4** memetakan nama namespace langsung ke struktur folder:
- Namespace `App\` -> folder `src/` (atau `app/` di Laravel).
- Maka class `App\Models\Produk` **wajib** berada di `src/Models/Produk.php` (nama file = nama class!).

Langkah menyiapkan di terminal:
1. Buat `composer.json` (bisa manual atau lewat `composer init`):
   ```json
   {
       "name": "belajar/toko-online",
       "autoload": {
           "psr-4": {
               "App\\": "src/"
           }
       }
   }
   ```
2. Jalankan di terminal:
   ```powershell
   composer dump-autoload
   ```
3. Di file utama (`index.php`), cukup tulis **satu** `require`:
   ```php
   require __DIR__ . '/vendor/autoload.php';
   ```
   Setelah itu, semua class di bawah `src/` otomatis dimuat saat dipanggil!

*(Kenapa Laravel pakai pola ini? Di Laravel, `App\` dipetakan ke `app/`, sehingga Controller ada di `App\Http\Controllers` dan Model ada di `App\Models`.)*

---

## 5. Studi Kasus Utama: Memecah Proyek Toko Online

Struktur folder (`fase3/32-toko-namespace/`):
```text
fase3/32-toko-namespace/
├── composer.json
├── src/
│   ├── Models/
│   │   └── Produk.php
│   └── Services/
│       └── DiskonService.php
└── index.php
```

1. **`composer.json`**:
```json
{
    "name": "belajar/toko-namespace",
    "autoload": {
        "psr-4": {
            "App\\": "src/"
        }
    }
}
```

2. **`src/Models/Produk.php`**:
```php
<?php
declare(strict_types=1);

namespace App\Models;

class Produk
{
    public function __construct(
        public readonly string $nama,
        public readonly int $harga,
    ) {}
}
```

3. **`src/Services/DiskonService.php`**:
```php
<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Produk;

class DiskonService
{
    public function hitungHargaDiskon(Produk $produk, int $persen): int
    {
        return (int) ($produk->harga * (1 - $persen / 100));
    }
}
```

4. **`index.php`**:
```php
<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Models\Produk;
use App\Services\DiskonService;

$sepatu = new Produk('Sneakers Kampus', 400_000);
$service = new DiskonService();

$hargaAkhir = $service->hitungHargaDiskon($sepatu, 20);
echo "{$sepatu->nama} setelah diskon: Rp " . number_format($hargaAkhir, 0, ',', '.') . "\n";
```

Jalankan di terminal (di dalam folder `fase3/32-toko-namespace`):
```powershell
composer dump-autoload
php index.php
```

**Tebak dulu:** Berapa harga akhir `Sneakers Kampus`, dan berapa banyak `require_once` yang kita tulis di `index.php`?

**Jawaban:** Harga akhir **Rp 320.000**, dan hanya **1** `require` (`vendor/autoload.php`) meskipun kita memakai banyak class!

---

## 6. Cek di Browser / Terminal

- Jika Composer belum terpasang di laptopmu, unduh dari [getcomposer.org](https://getcomposer.org/download/) dan cek dengan `composer --version`.
- Jika `Class "App\Models\Produk" not found` muncul, cek ulang: apakah nama file sama persis dengan nama class (termasuk huruf kapital), dan apakah sudah menjalankan `composer dump-autoload`?

---

## 7. Kesalahan Umum

1. **Lupa `\` saat memanggil `DateTime` atau `Exception` di dalam namespace** -> PHP mencari `App\Services\DateTime` dan error! Solusi: `new \DateTime()` atau `use DateTime;`.
2. **Nama file/folder tidak sama persis huruf besar-kecilnya dengan namespace** -> di Windows mungkin jalan, tapi saat deploy ke server Linux langsung *Class not found*!
3. **Lupa menjalankan `composer dump-autoload`** setelah menambah mapping `psr-4` baru di `composer.json`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Folder `vendor/` dan `src/` sebaiknya berada di luar `public/` agar file kode sumber tidak bisa diakses langsung oleh browser.
- **Keterkaitan:** Mulai Praktik 34 dan seluruh Fase 6–8 (Laravel), setiap file class akan selalu memakai `namespace` dan `use` dengan PSR-4 autoload.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Sistem **Perpustakaan** dengan `App\Models\Buku` dan `App\Services\PeminjamanService`.

### Level 1 (Mudah)
Buat struktur folder `src/Models/Buku.php` dengan `namespace App\Models;` dan `composer.json` PSR-4 `"App\\": "src/"`.

### Level 2 (Sedang)
Buat `src/Services/PeminjamanService.php` (`namespace App\Services;`) yang meng-`use App\Models\Buku;` dan mencetak status pinjam buku beserta tanggal hari ini memakai `new \DateTime()`.

### Level 3 (Menantang)
Jalankan `composer dump-autoload` dan uji di `index.php` dengan `require __DIR__ . '/vendor/autoload.php';`. Tambahkan satu class lain bernama sama di `App\Admin\Buku` dan impor dengan alias `use App\Admin\Buku as AdminBuku;`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: Jangan lupa backslash `\` di `new \DateTime()` karena berada di dalam `namespace App\Services;`.

</details>

---

## 10. Cek Pemahaman

1. Masalah apa yang diselesaikan oleh `namespace`?
2. Apa fungsi `use` dan kapan kita butuh alias `as`?
3. Mengapa `new DateTime()` di dalam `namespace App\Models;` bisa error jika tidak memakai `\`?
4. Bagaimana cara kerja **PSR-4 autoload** memetakan `App\Models\Produk` ke lokasi file?
5. **Jelaskan dengan kata-katamu sendiri:** Kenapa Composer autoload membuat proyek besar jauh lebih rapi dibanding menulis `require_once` di mana-mana?

---

## 11. Ringkasan Cepat

1. `namespace` memberi alamat unik agar nama class tidak bentrok.
2. `use NamaNamespace\NamaClass;` mengimpor class; `as` memberi alias.
3. Di dalam namespace, class bawaan PHP butuh `\` di depan (`\DateTime`, `\Exception`).
4. PSR-4: nama namespace & nama class **harus sama persis** dengan nama folder & nama file.
5. `composer dump-autoload` membuat file pemetaan di `vendor/autoload.php`.
6. Cukup `require __DIR__ . '/vendor/autoload.php';` satu kali di entry point.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

`src/Models/Buku.php`:
```php
<?php
declare(strict_types=1);
namespace App\Models;

class Buku
{
    public function __construct(public readonly string $judul) {}
}
```
`src/Services/PeminjamanService.php`:
```php
<?php
declare(strict_types=1);
namespace App\Services;

use App\Models\Buku;

class PeminjamanService
{
    public function pinjam(Buku $buku): string
    {
        $tgl = (new \DateTime())->format('d-m-Y');
        return "Buku '{$buku->judul}' dipinjam pada $tgl";
    }
}
```
`index.php`:
```php
<?php
declare(strict_types=1);
require __DIR__ . '/vendor/autoload.php';

use App\Models\Buku;
use App\Services\PeminjamanService;

echo (new PeminjamanService())->pinjam(new Buku('PHP Modern')) . "\n";
```

</details>

---

**Materi berikutnya:** [33. Traits](33-traits.md)  
Kenapa urutannya begitu? Setelah tahu cara mengatur banyak class di folder berbeda, kadang ada fitur kecil (seperti mencatat waktu `Timestamps` atau `Loggable`) yang dibutuhkan oleh banyak class yang tidak sekeluarga. Itulah gunanya **Traits**!
