# 25. Property dan Method

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6 (`readonly` property tersedia sejak PHP 8.1).  
> Dokumentasi resmi: [php.net/manual/en/language.oop5.properties.php](https://www.php.net/manual/en/language.oop5.properties.php)

---

## 1. Gambaran Besar

Setelah tahu cara membuat `class` dan `object`, sekarang kita perlu mengenal fitur-fitur modern di dalam class PHP: bagaimana mewajibkan tipe data pada properti, mengunci nilai agar tidak bisa diubah lagi setelah diisi (`readonly`), menyimpan aturan tetap milik class (`const`), membuat method berantai yang elegan (**method chaining**), serta membedakan kapan sebuah fungsi perlu menempel pada object biasa dan kapan cukup menjadi `static`. Pola-pola ini akan kamu temui setiap hari di Laravel (misalnya saat memanggil `User::find(1)` atau `$query->where(...)->orderBy(...)->get()`).

---

## 2. Analogi Dunia Nyata

Bayangkan **troli belanja di supermarket**:
- **Property**: barang-barang dan total belanja di dalam troli itu (tiap troli punya isinya sendiri).
- **Method**: aksi yang dilakukan pada troli (`tambahBarang()`, `hitungTotal()`).
- **Method Chaining**: seperti kasir yang langsung menyambung aksi tanpa melepas troli: `troli->tambah(roti)->tambah(susu)->bayar()`.
- **Class Constant & Static**: papan pengumuman tarif PPN `11%` yang menempel di dinding toko—berlaku untuk semua troli, bukan milik satu troli saja!

| Bagian Analogi (Supermarket) | Bagian Teknis Aslinya |
| :--- | :--- |
| Isi barang di tiap troli | **Typed Property** (`public array $items = []`) |
| Nomor seri troli yang permanen | **`readonly` property** (`public readonly string $kode`) |
| Tarif PPN 11% di dinding toko | **Class constant** (`public const PPN = 0.11`) |
| Jumlah total troli yang dipakai hari ini | **`static` property / method** (`self::$totalTroli`) |
| Aksi berantai pada satu troli | **Method chaining** (`return $this;`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript (ES6 Class) | Di PHP 8+ | Status |
| :--- | :--- | :--- |
| Tidak ada tipe properti bawaan di JS | Typed property: `public int $qty = 0;` | **LEBIH KETAT di PHP** |
| `static hitung() {}` dipanggil `Kelas.hitung()` | `public static function hitung()` dipanggil **`Kelas::hitung()`** (pakai `::`, bukan `.`) | **MIRIP, beda operator (`::`)** |
| Tidak ada `readonly` bawaan di JS | `public readonly string $id;` (hanya bisa diisi 1x!) | **BARU di PHP 8.1+** |
| Method chaining: `return this;` | `return $this;` dengan return type `: self` (atau `: static`) | **SAMA** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Typed Property & Class Constant (`const`)

Di PHP 8+, selalu beri tipe data pada setiap property agar tidak pernah diisi nilai acak. Untuk nilai tetap milik class, gunakan `const` (diakses dengan `self::NAMA_CONST` di dalam class, atau `NamaClass::NAMA_CONST` di luar class).

```php
<?php
declare(strict_types=1);

class Produk
{
    public const PPN = 0.11;
    public string $nama = '';
    public int $harga = 0;
}

echo Produk::PPN . "\n"; // 0.11
```

### B. `readonly` Property (PHP 8.1+)

Properti `readonly` hanya boleh diisi **satu kali** (biasanya saat pembuatan object). Setelah terisi, upaya mengubahnya lagi akan langsung memicu `Error: Cannot modify readonly property`.

```php
<?php
declare(strict_types=1);

class Transaksi
{
    public readonly string $kode;
}

$trx = new Transaksi();
$trx->kode = 'TRX-001'; // Boleh (pengisian pertama)
// $trx->kode = 'TRX-999'; // ERROR! Tidak bisa diubah lagi
```

### C. `static` Property dan `static` Method

- **Method biasa** membutuhkan object (`$obj->method()`) dan bisa memakai `$this`.
- **`static` method** menempel pada **class**-nya, dipanggil tanpa `new` (`Keranjang::formatRupiah(50000)`), dan **TIDAK boleh** memakai `$this`.

**Kapan pakai `static` vs object biasa?**
Gunakan `static` hanya untuk fungsi utilitas murni yang tidak butuh data spesifik per-object (seperti helper format angka/tanggal) atau penghitung global milik class. Untuk logika bisnis utama, selalu utamakan **object biasa** agar mudah diuji dan dikembangkan.

### D. Method Chaining (`return $this;`)

Jika sebuah method mengembalikan `$this` (dengan return type `: self`), kita bisa menyambung pemanggilan method secara berantai:

```php
$keranjang->tambah('Kopi', 25000)->tambah('Roti', 15000);
```

---

## 5. Studi Kasus Utama: Keranjang Belanja

Kamu membuat class `Keranjang` untuk toko online dengan fitur:
- `readonly` kode keranjang.
- Class constant `PPN = 0.11`.
- Method `tambah()` yang mendukung **method chaining** (`return $this;`).
- Method `static` untuk menghitung jumlah seluruh keranjang yang dibuat & memformat rupiah.

### Kode Lengkap (`fase3/25-keranjang-belanja/cli.php`)

```php
<?php
declare(strict_types=1);

class Keranjang
{
    public const PPN = 0.11;
    public static int $jumlahKeranjang = 0;

    public readonly string $id;
    public array $items = [];

    public function tambah(string $nama, int $harga, int $qty = 1): self
    {
        $this->items[] = [
            'nama'  => $nama,
            'harga' => $harga,
            'qty'   => $qty,
        ];
        return $this; // Memungkinkan method chaining!
    }

    public function subtotal(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item['harga'] * $item['qty'];
        }
        return $total;
    }

    public function totalDenganPajak(): int
    {
        $sub = $this->subtotal();
        return (int) round($sub * (1 + self::PPN));
    }

    public static function formatRupiah(int $nominal): string
    {
        return 'Rp ' . number_format($nominal, 0, ',', '.');
    }
}

Keranjang::$jumlahKeranjang++;
$cart = new Keranjang();
$cart->id = 'CART-101';

// Method chaining!
$cart->tambah('Mouse Wireless', 150_000, 1)
     ->tambah('Mousepad', 45_000, 2);

echo "ID Keranjang : {$cart->id}\n";
echo "Subtotal     : " . Keranjang::formatRupiah($cart->subtotal()) . "\n";
echo "Total (+PPN) : " . Keranjang::formatRupiah($cart->totalDenganPajak()) . "\n";
echo "Total Sesi   : " . Keranjang::$jumlahKeranjang . " keranjang\n";
```

**Tebak dulu:** Berapa nilai `subtotal()` dan `totalDenganPajak()` dari kode di atas?

**Jawaban:** `subtotal()` = `150.000 + (45.000 × 2)` = **Rp 240.000**. Ditambah PPN 11% = **Rp 266.400**.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/25-keranjang-belanja/cli.php`.
- Coba tambahkan `$cart->id = 'BARU';` di bawah baris `$cart->id = 'CART-101';` untuk melihat error proteksi `readonly` secara langsung.

---

## 7. Kesalahan Umum

### 1. Memakai `$this` di Dalam Method `static`
- **Kode salah:**
  ```php
  public static function info(): string {
      return $this->id; // Fatal error: Uncaught Error: Using $this when not in object context
  }
  ```
- **Versi benar:** Method `static` tidak punya `$this`; gunakan `self::` untuk akses static property/const, atau jadikan method biasa.

### 2. Memanggil Method Static dengan Panah `->` atau Properti Static Tanpa `$`
- **Kode salah:** `Keranjang::jumlahKeranjang` (lupa `$`) atau `Keranjang->formatRupiah(1000)`.
- **Versi benar:** `Keranjang::$jumlahKeranjang` (pakai `$`) dan `Keranjang::formatRupiah(1000)`.

### 3. Lupa `return $this;` Saat Ingin Method Chaining
- **Gejala:** `Call to a member function tambah() on null`.
- **Versi benar:** Akhiri method dengan `return $this;` dan return type `: self`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** `readonly` mencegah ID atau kode transaksi penting diubah secara tidak sengaja di tengah eksekusi program.
- **Keterkaitan:** Di Materi 26 (**Constructor**), kita akan belajar mengisi properti `readonly` otomatis saat `new` dipanggil—tanpa perlu menulis `$cart->id = ...` di luar class!

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Pembuat Query SQL Sederhana** (*Query Builder* mini).

### Level 1 (Mudah)
Buat class `Pesan` dengan `public const VERSI = '1.0';` dan `public static function garis(): string` yang mengembalikan `"---\n"`.

### Level 2 (Sedang)
Buat class `QueryMini` dengan properti `public string $tabel = '';` dan `public array $kolom = [];`, serta method `select(string ...$kolom): self` yang mendukung *method chaining*.

### Level 3 (Menantang)
Tambahkan method `dari(string $tabel): self` dan `toSql(): string` pada `QueryMini` sehingga `(new QueryMini())->select('nama', 'email')->dari('users')->toSql()` menghasilkan `"SELECT nama, email FROM users"`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 3: Di `select()`, simpan `$this->kolom = $kolom; return $this;`. Di `toSql()`, gabungkan dengan `implode(', ', $this->kolom)`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `const` dan `readonly` di dalam sebuah class?
2. Mengapa method `static` tidak boleh menggunakan `$this`?
3. Bagaimana cara kerja *method chaining* dengan `return $this;`?
4. Apa perbedaan sintaks mengakses `static` property vs `const` di dalam class (`self::...`)?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan kamu sebaiknya memakai method `static`, dan kapan harus memakai method object biasa?

---

## 11. Ringkasan Cepat

1. Selalu beri tipe pada property (`public int $qty = 0;`).
2. `const` untuk nilai tetap milik class (`NamaClass::CONST` / `self::CONST`).
3. `readonly` untuk property yang hanya boleh diisi 1x per object.
4. `static` dipanggil langsung dari class (`Class::method()`), tanpa `$this`.
5. Method chaining dicapai dengan `return $this;` dan return type `: self`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

class QueryMini
{
    public const VERSI = '1.0';
    public string $tabel = '';
    public array $kolom = ['*'];

    public function select(string ...$kolom): self
    {
        $this->kolom = $kolom;
        return $this;
    }

    public function dari(string $tabel): self
    {
        $this->tabel = $tabel;
        return $this;
    }

    public function toSql(): string
    {
        return 'SELECT ' . implode(', ', $this->kolom) . ' FROM ' . $this->tabel;
    }
}

echo (new QueryMini())->select('nama', 'email')->dari('users')->toSql() . "\n";
```

</details>

---

**Materi berikutnya:** [26. Constructor](26-constructor.md)  
Kenapa urutannya begitu? Mengisi properti satu per satu setelah `new` merepotkan dan rawan lupa. Dengan **Constructor**, object langsung terisi rapi dan tervalidasi sejak detik pertama ia dibuat!
