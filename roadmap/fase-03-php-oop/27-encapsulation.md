# 27. Encapsulation (Enkapsulasi)

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.oop5.visibility.php](https://www.php.net/manual/en/language.oop5.visibility.php)

---

## 1. Gambaran Besar

Bayangkan kamu membuat class `RekeningTabungan` dengan validasi di constructor agar saldo awal tidak boleh minus. Tapi karena properti `$saldo` masih bertipe `public`, bagian kode lain bisa saja menulis `$rekening->saldo = -500000;` secara langsung tanpa melewati aturan bank! **Encapsulation** adalah prinsip menyembunyikan data internal class (`private` / `protected`) dan hanya menyediakan "pintu resmi" berupa method (`setor()`, `tarik()`, `getSaldo()`) agar **aturan main (invarian)** class tidak pernah bisa dilanggar dari luar.

---

## 2. Analogi Dunia Nyata

Bayangkan **mesin ATM bank**:
Kamu tidak boleh membuka mesin ATM dengan obeng lalu mengambil atau mengubah angka tumpukan uangnya langsung (`public`). Kamu hanya boleh berinteraksi lewat **tombol dan layar resmi** (`setor()`, `tarik()`, `cekSaldo()`). Di dalam mesin, satpam logika memeriksa: apakah jumlah tarikan melebihi saldo? Jika ya, transaksi ditolak sehingga saldo rekening tidak akan pernah minus!

| Bagian Analogi (ATM) | Bagian Teknis Aslinya |
| :--- | :--- |
| Brankas uang di dalam mesin (tertutup dari luar) | **`private`** property (`private int $saldo`) |
| Brankas yang boleh diakses cabang/turunan | **`protected`** property |
| Tombol resmi di layar ATM | **`public`** method (`setor()`, `tarik()`, `getSaldo()`) |
| Aturan mutlak: "Saldo tidak boleh `< 0`" | **Invarian** yang dijaga di dalam class |
| Layar kaca yang cuma bisa dibaca, tidak bisa diubah | **`readonly`** property (atau getter `getSaldo()`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript (Modern Class) | Di PHP 8+ | Status |
| :--- | :--- | :--- |
| `#saldo` (private field dengan pagar `#`) | `private int $saldo;` (pakai kata kunci `private`) | **SAMA konsep, beda sintaks** |
| Tidak ada `protected` di JS standar | `protected` (bisa diakses class ini & turunannya) | **LEBIH LENGKAP di PHP** |
| Getter `get saldo()` | Method `public function getSaldo(): int` | **MIRIP (di PHP pakai method biasa)** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Tiga Tingkat Hak Akses (*Visibility*)

1. **`public`**: bisa diakses dari mana saja (luar class, dalam class, class turunan).
2. **`protected`**: hanya bisa diakses dari **dalam class itu sendiri** dan **class turunannya** (dibahas di Materi 28).
3. **`private`**: hanya bisa diakses dari **dalam class itu sendiri**. Orang luar bahkan class anak pun tidak bisa menyentuhnya!

### B. Menjaga Invarian dengan Getter & Method Perilaku

Jangan membiasakan membuat `setter` buta untuk semua properti (`setSaldo($angka)`), karena itu sama saja membuka pintu belakang! Lebih baik buat method bermakna bisnis seperti `setor(int $jumlah)` dan `tarik(int $jumlah)` yang memvalidasi aturan (*invarian*).

Untuk membaca nilai `private`, sediakan **getter** (`getSaldo()`), atau jadikan properti itu `public readonly` jika nilainya memang tidak pernah berubah setelah konstruksi.

---

## 5. Studi Kasus Utama: Rekening Tabungan

Kamu membuat class `RekeningTabungan` di mana saldo awal minimal `0`, dan saldo **tidak pernah boleh minus** saat penarikan dilakukan.

### Kode Lengkap (`fase3/27-rekening-tabungan/cli.php`)

```php
<?php
declare(strict_types=1);

class RekeningTabungan
{
    public function __construct(
        public readonly string $nomorRekening,
        public readonly string $pemilik,
        private int $saldo = 0,
    ) {
        if ($this->saldo < 0) {
            throw new InvalidArgumentException('Saldo awal tidak boleh minus.');
        }
    }

    public function getSaldo(): int
    {
        return $this->saldo;
    }

    public function setor(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Nominal setor harus lebih dari 0.');
        }
        $this->saldo += $jumlah;
    }

    public function tarik(int $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Nominal tarik harus lebih dari 0.');
        }
        if ($jumlah > $this->saldo) {
            throw new RuntimeException('Saldo tidak mencukupi!');
        }
        $this->saldo -= $jumlah;
    }
}

$rek = new RekeningTabungan('REK-001', 'Budi', 500_000);
$rek->setor(250_000);
echo "Saldo {$rek->pemilik}: Rp " . number_format($rek->getSaldo(), 0, ',', '.') . "\n";

try {
    $rek->tarik(1_000_000);
} catch (RuntimeException $e) {
    echo "Transaksi gagal: " . $e->getMessage() . "\n";
}

echo "Saldo akhir tetap aman: Rp " . number_format($rek->getSaldo(), 0, ',', '.') . "\n";
```

**Tebak dulu:** Jika seseorang menulis `$rek->saldo = -50000;` di luar class, apa yang terjadi?

**Jawaban:** PHP langsung menghentikannya dengan `Fatal error: Cannot access private property RekeningTabungan::$saldo`. Aturan invarian terjaga 100%!

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/27-rekening-tabungan/cli.php` dan pastikan saldo akhir tetap `750.000` meskipun penarikan `1.000.000` gagal.

---

## 7. Kesalahan Umum

### 1. Membuat Semua Properti `public` Karena Malas Menulis Method
- **Gejala:** Bagian kode lain bebas mengubah saldo, stok, atau status tanpa validasi, menyebabkan bug data korup.
- **Versi benar:** Jadikan state yang punya aturan bisnis sebagai `private`, dan ubah hanya lewat method resmi.

### 2. Membuat Setter Tanpa Validasi (`setSaldo($x) { $this->saldo = $x; }`)
- **Gejala:** Sama berbahayanya dengan `public`, karena saldo bisa diset ke `-999`.
- **Versi benar:** Gunakan method aksi yang jelas (`setor()`, `tarik()`) atau validasi ketat di setter.

### 3. Lupa Menulis Visibility pada Property/Method
- **Catatan:** Jika lupa menulis `public`/`private`/`protected` pada method, PHP menganggapnya `public`, sedangkan pada property wajib ditulis di PHP modern. Biasakan selalu menulis visibility secara eksplisit (aturan PSR-12).

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Enkapsulasi mencegah mutasi state ilegal di dalam aplikasi (misalnya stok barang atau saldo dompet menjadi negatif akibat bug di tempat lain).
- **Keterkaitan:** Di Materi 28 (**Inheritance**), kita akan melihat bagaimana `protected` memungkinkan class anak mengakses properti milik class induk sambil tetap menyembunyikannya dari dunia luar.

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Stok Produk Gudang** (`StokBarang`) yang stoknya tidak boleh minus.

### Level 1 (Mudah)
Buat class `StokBarang` dengan `public readonly string $nama` dan `private int $jumlah = 0`, serta getter `getJumlah(): int`.

### Level 2 (Sedang)
Tambahkan method `tambahStok(int $qty): void` (tolak jika `<= 0`) dan `kurangiStok(int $qty): void` (tolak jika `<= 0` atau `$qty > $this->jumlah`).

### Level 3 (Menantang)
Uji class `StokBarang` dengan skenario normal dan skenario stok kurang di dalam `try/catch`, pastikan stok tidak pernah berubah menjadi negatif.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: Sama seperti pola `setor()` dan `tarik()` pada studi kasus rekening tabungan.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan `public`, `protected`, dan `private`?
2. Apa yang dimaksud dengan **invarian** dalam OOP?
3. Mengapa membuka semua properti sebagai `public` berbahaya pada aplikasi nyata?
4. Apa perbedaan `private int $saldo` + `getSaldo()` dibandingkan `public readonly int $saldo`?
5. **Jelaskan dengan kata-katamu sendiri:** Kenapa `tarik($jumlah)` lebih baik daripada `setSaldo($saldoBaru)` untuk sebuah rekening bank?

---

## 11. Ringkasan Cepat

1. `private`: hanya bisa diakses di dalam class ini.
2. `protected`: bisa diakses di class ini dan class turunannya.
3. `public`: terbuka untuk siapa saja.
4. Gunakan enkapsulasi untuk menjaga **invarian** (aturan yang tidak boleh dilanggar).
5. Gunakan `public readonly` untuk data yang boleh dibaca dari luar tapi tidak boleh diubah.
6. Selalu tulis visibility secara eksplisit (PSR-12).

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

class StokBarang
{
    public function __construct(
        public readonly string $nama,
        private int $jumlah = 0,
    ) {
        if ($this->jumlah < 0) {
            throw new InvalidArgumentException('Stok awal tidak boleh minus.');
        }
    }

    public function getJumlah(): int
    {
        return $this->jumlah;
    }

    public function tambahStok(int $qty): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah tambah harus > 0.');
        }
        $this->jumlah += $qty;
    }

    public function kurangiStok(int $qty): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException('Jumlah kurangi harus > 0.');
        }
        if ($qty > $this->jumlah) {
            throw new RuntimeException('Stok gudang tidak mencukupi.');
        }
        $this->jumlah -= $qty;
    }
}

$stok = new StokBarang('Kertas A4', 10);
$stok->tambahStok(5);
try {
    $stok->kurangiStok(20);
} catch (RuntimeException $e) {
    echo $e->getMessage() . "\n";
}
echo "Sisa stok {$stok->nama}: {$stok->getJumlah()}\n"; // 15
```

</details>

---

**Materi berikutnya:** [28. Inheritance](28-inheritance.md)  
Kenapa urutannya begitu? Setelah bisa mengunci data di dalam satu class, sekarang kita belajar mewariskan sifat dan perilaku dari satu class induk ke class anak!
