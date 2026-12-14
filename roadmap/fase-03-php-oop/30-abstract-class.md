# 30. Abstract Class

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.oop5.abstract.php](https://www.php.net/manual/en/language.oop5.abstract.php)

---

## 1. Gambaran Besar

Di materi sebelumnya, class induk `Kurir` punya method `hitungBiaya()` bawaan yang sebenarnya tidak pernah dipakai karena kita hanya butuh `KurirReguler`, `KurirKilat`, atau `KurirKargo`. Lagi pula, tidak ada kurir bernama "Kurir Umum" di dunia nyata—class induk itu hanya kerangka dasar! **Abstract Class** adalah class setengah jadi yang **tidak bisa dibuat object-nya langsung dengan `new`**, dan bisa memiliki **`abstract method`** (method tanpa isi) untuk **memaksa** setiap class anak menuliskan logikanya sendiri.

---

## 2. Analogi Dunia Nyata

Bayangkan **formulir standar "Metode Pembayaran"** di aplikasi kasir:
Semua metode pembayaran (Transfer Bank, E-Wallet, Tunai) pasti punya nominal tagihan (`$nominal`) dan fungsi mencetak struk yang sama, **tetapi** cara memproses bayarnya berbeda-beda. Kamu tidak bisa membayar dengan "Metode Pembayaran Abstrak"—kamu harus memilih salah satu bentuk nyatanya (Transfer, E-Wallet, atau Tunai).

---

## 3. Peta dari yang Sudah Kamu Tahu

| Class Biasa | Abstract Class |
| :--- | :--- |
| Bisa di-`new` langsung (`new Pegawai()`) | **TIDAK bisa** di-`new` langsung (`Fatal error: Cannot instantiate abstract class`) |
| Semua method harus punya isi `{ ... }` | Boleh punya method biasa **DAN** `abstract function` (tanpa `{ ... }`) |
| Anak boleh tidak meng-override method induk | Anak **WAJIB** mengimplementasikan semua `abstract method` induk |

*(Catatan: JavaScript standar tidak punya kata kunci `abstract` bawaan—ini fitur khas OOP kuat seperti PHP/TypeScript/Java.)*

---

## 4. Konsep Inti, Langkah demi Langkah

```php
<?php
declare(strict_types=1);

abstract class MetodePembayaran
{
    public function __construct(protected int $nominal) {}

    // Method biasa (bisa langsung diwariskan ke semua anak)
    public function formatNominal(): string
    {
        return 'Rp ' . number_format($this->nominal, 0, ',', '.');
    }

    // Abstract method: hanya tanda tangan, TANPA isi!
    // Semua class anak WAJIB membuat method ini.
    abstract public function bayar(): string;
}
```

Jika sebuah class anak lupa membuat `bayar()`, PHP langsung menghentikan program dengan `Fatal error: Class ... contains 1 abstract method and must therefore be declared abstract or implement the remaining methods`.

**Kapan memilih Abstract Class?**
Ketika beberapa class anak punya **kode atau properti yang sama persis** untuk dibagi (seperti `$nominal` dan `formatNominal()`), sekaligus ingin memaksa setiap anak mengimplementasikan method tertentu.

---

## 5. Studi Kasus Utama: Metode Pembayaran (Transfer, E-Wallet, Tunai)

Kamu membuat modul pembayaran kasir (`fase3/30-pembayaran-abstract/cli.php`):

```php
<?php
declare(strict_types=1);

abstract class MetodePembayaran
{
    public function __construct(protected int $nominal)
    {
        if ($this->nominal <= 0) {
            throw new InvalidArgumentException('Nominal harus lebih dari 0.');
        }
    }

    public function formatNominal(): string
    {
        return 'Rp ' . number_format($this->nominal, 0, ',', '.');
    }

    abstract public function bayar(): string;
}

class TransferBank extends MetodePembayaran
{
    public function __construct(int $nominal, private string $namaBank)
    {
        parent::__construct($nominal);
    }

    public function bayar(): string
    {
        return "Transfer {$this->formatNominal()} ke Virtual Account {$this->namaBank} berhasil.";
    }
}

class EWallet extends MetodePembayaran
{
    public function __construct(int $nominal, private string $provider)
    {
        parent::__construct($nominal);
    }

    public function bayar(): string
    {
        return "Pembayaran {$this->formatNominal()} via QRIS {$this->provider} berhasil.";
    }
}

class Tunai extends MetodePembayaran
{
    public function bayar(): string
    {
        return "Pembayaran tunai {$this->formatNominal()} diterima di kasir.";
    }
}

function selesaikanTransaksi(MetodePembayaran $metode): void
{
    echo $metode->bayar() . "\n";
}

selesaikanTransaksi(new TransferBank(250_000, 'BCA'));
selesaikanTransaksi(new EWallet(75_000, 'GoPay'));
selesaikanTransaksi(new Tunai(50_000));
```

**Tebak dulu:** Apa yang terjadi jika kamu menulis `$m = new MetodePembayaran(10000);`?

**Jawaban:** Muncul `Fatal error: Uncaught Error: Cannot instantiate abstract class MetodePembayaran`.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/30-pembayaran-abstract/cli.php`.

---

## 7. Kesalahan Umum

1. **Mencoba `new` pada abstract class** -> langsung *Fatal error*.
2. **Memberi isi `{}` pada `abstract function`** -> `Fatal error: Abstract function ... cannot contain body`.
3. **Lupa mengimplementasikan `abstract method` di class anak** -> *Fatal error*.

---

## 8. Keamanan dan Keterkaitan

- **Keterkaitan:** Abstract class memaksa kontrak sekaligus berbagi kode induk. Tapi bagaimana jika dua class yang **tidak sekeluarga** (misal `Email` dan `WhatsApp`) butuh kontrak yang sama tanpa mewarisi state apa pun? Itulah tugas **Interface** di Materi 31!

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Generator Laporan** (`Laporan` -> `LaporanPdf`, `LaporanCsv`).

### Level 1 (Mudah)
Buat `abstract class Laporan` dengan properti `protected string $judul` dan `abstract public function ekspor(): string;`.

### Level 2 (Sedang)
Buat `LaporanPdf` dan `LaporanCsv` yang mewarisi `Laporan` dan mengimplementasikan `ekspor()`.

### Level 3 (Menantang)
Tambahkan method biasa `headerLaporan(): string` di `Laporan` yang mengembalikan `"=== {$this->judul} ==="`, lalu panggil dari kedua class anak.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1–3: `abstract public function ekspor(): string;` diakhiri titik koma `;`, tanpa `{}`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa sebuah `abstract class` tidak bisa dibuat object-nya dengan `new`?
2. Apa perbedaan method biasa dan `abstract method` di dalam `abstract class`?
3. Apa yang terjadi jika class anak tidak mengimplementasikan salah satu `abstract method` induknya?
4. Kapan kamu memilih `abstract class` daripada `class` biasa?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana `abstract class` bekerja sama dengan polymorphism?

---

## 11. Ringkasan Cepat

1. `abstract class` tidak bisa di-`new` secara langsung.
2. Bisa memiliki properti, constructor, method biasa, dan `abstract method`.
3. `abstract method` hanya deklarasi tanpa badan `{ ... }`, diakhiri `;`.
4. Setiap class anak wajib mengimplementasikan semua `abstract method` induknya.
5. Cocok ketika class-class anak berbagi state/kode dasar yang sama.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

abstract class Laporan
{
    public function __construct(protected string $judul) {}

    public function headerLaporan(): string
    {
        return "=== {$this->judul} ===";
    }

    abstract public function ekspor(): string;
}

class LaporanPdf extends Laporan
{
    public function ekspor(): string
    {
        return $this->headerLaporan() . "\nMenghasilkan file PDF...\n";
    }
}

class LaporanCsv extends Laporan
{
    public function ekspor(): string
    {
        return $this->headerLaporan() . "\nMenghasilkan file CSV...\n";
    }
}

echo (new LaporanPdf('Penjualan Mei'))->ekspor();
echo (new LaporanCsv('Penjualan Mei'))->ekspor();
```

</details>

---

**Materi berikutnya:** [31. Interface](31-interface.md)  
Kenapa urutannya begitu? Di PHP satu class hanya bisa `extends` 1 class induk. Dengan **Interface**, sebuah class bisa mematuhi banyak kontrak sekaligus dan memungkinkan teknik **Dependency Injection**!
