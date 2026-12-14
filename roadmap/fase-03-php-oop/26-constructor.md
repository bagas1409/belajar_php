# 26. Constructor

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6 (*Constructor Property Promotion* tersedia sejak PHP 8.0).  
> Dokumentasi resmi: [php.net/manual/en/language.oop5.decon.php](https://www.php.net/manual/en/language.oop5.decon.php)

---

## 1. Gambaran Besar

Di Materi 24 dan 25, setiap kali membuat object (`$k = new KartuAnggota()`), kita harus mengisi propertinya satu per satu di baris-baris terpisah. Kalau ada 1 programmer lupa mengisi `$k->nama`, object-nya jadi setengah matang dan bisa memicu error nanti. **Constructor** (`__construct`) adalah method khusus yang **otomatis berjalan tepat saat `new` dipanggil**, sehingga kita bisa mewajibkan data awal, memvalidasinya langsung, dan—berkat fitur modern **Constructor Property Promotion** di PHP 8—menulis class jauh lebih ringkas!

---

## 2. Analogi Dunia Nyata

Bayangkan **proses pendaftaran karyawan baru di HRD**:
Saat karyawan baru resmi masuk (`new Karyawan(...)`), HRD tidak membiarkannya masuk gedung dulu baru seminggu kemudian menanyakan nama dan divisinya. Semua data wajib (NIK, Nama, Divisi) langsung diperiksa dan dicetak ke ID card **saat itu juga di meja pendaftaran** (`__construct`). Kalau ada data tidak masuk akal (misalnya gaji minus), pendaftaran langsung ditolak di tempat!

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript (Class) | Di PHP 8+ | Status |
| :--- | :--- | :--- |
| `constructor(nama, gaji) { this.nama = nama; ... }` | `public function __construct(...)` (pakai dua garis bawah `__`) | **MIRIP** |
| Harus deklarasi dan assign `this.x = x` manual | **Constructor Property Promotion**: cukup tulis `public string $nama` di parameter `__construct()`! | **JAUH LEBIH RINGKAS di PHP 8** |
| Tidak ada named arguments di `new` | Bisa pakai *named arguments*: `new Karyawan(nama: 'Ani', divisi: 'IT')` | **BARU di PHP 8** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `__construct` Klasik vs Constructor Property Promotion (PHP 8+)

Cara lama (masih valid, tapi panjang):
```php
class KaryawanLama
{
    public string $nama;
    public string $divisi;

    public function __construct(string $nama, string $divisi)
    {
        $this->nama = $nama;
        $this->divisi = $divisi;
    }
}
```

**Cara Modern PHP 8+ (Constructor Property Promotion):**  
Cukup tambahkan `public` (atau `private`/`protected`/`readonly`) di dalam parameter `__construct()`, maka PHP otomatis membuatkan properti dan mengisinya!

```php
<?php
declare(strict_types=1);

class Karyawan
{
    public function __construct(
        public readonly string $nik,
        public string $nama,
        public string $divisi = 'Umum',
        public int $gaji = 5_000_000,
    ) {
        if (trim($this->nama) === '') {
            throw new InvalidArgumentException('Nama karyawan tidak boleh kosong!');
        }
        if ($this->gaji < 0) {
            throw new InvalidArgumentException('Gaji tidak boleh negatif!');
        }
    }
}
```

### B. Nilai Default & Named Arguments pada `new`

```php
// Urutan normal
$k1 = new Karyawan('K-001', 'Raka', 'Backend', 8_000_000);

// Pakai named arguments (bisa lompati parameter default!)
$k2 = new Karyawan(
    nik: 'K-002',
    nama: 'Sari',
    gaji: 7_500_000,
);
```

### C. Pengenalan Singkat `__destruct()`

Kebalikan dari `__construct()`, method `__destruct()` otomatis berjalan saat object tidak dipakai lagi atau skrip selesai. Di PHP modern jarang dipakai secara manual (biasanya untuk menutup koneksi/file jika diperlukan), karena PHP otomatis membersihkan memori di akhir setiap request.

---

## 5. Studi Kasus Utama: Pendaftaran Karyawan Baru

Kamu membuat skrip pendaftaran karyawan baru (`fase3/26-karyawan/cli.php`) dengan `readonly` NIK, validasi di constructor, dan penanganan error sederhana (`try/catch`).

### Kode Lengkap (`fase3/26-karyawan/cli.php`)

```php
<?php
declare(strict_types=1);

class Karyawan
{
    public function __construct(
        public readonly string $nik,
        public string $nama,
        public string $divisi = 'Operasional',
        public int $gajiPokok = 4_500_000,
    ) {
        if (mb_strlen(trim($this->nama)) < 3) {
            throw new InvalidArgumentException('Nama minimal 3 karakter.');
        }
        if ($this->gajiPokok < 0) {
            throw new InvalidArgumentException('Gaji pokok tidak boleh minus.');
        }
    }

    public function info(): string
    {
        $gajiRp = number_format($this->gajiPokok, 0, ',', '.');
        return "[{$this->nik}] {$this->nama} | Divisi: {$this->divisi} | Gaji: Rp {$gajiRp}";
    }
}

$k1 = new Karyawan(nik: 'EMP-01', nama: 'Bagas Pratama', divisi: 'Engineering', gajiPokok: 9_000_000);
$k2 = new Karyawan(nik: 'EMP-02', nama: 'Dina Kusuma');

echo $k1->info() . "\n";
echo $k2->info() . "\n";

// Uji validasi constructor
try {
    $k3 = new Karyawan(nik: 'EMP-03', nama: 'A', gajiPokok: -1000);
} catch (InvalidArgumentException $e) {
    echo "Pendaftaran ditolak: " . $e->getMessage() . "\n";
}
```

**Tebak dulu:** Apa divisi dan gaji pokok `$k2`, dan pesan error apa yang keluar dari `$k3`?

**Jawaban:** `$k2` mendapat nilai default (`Operasional`, `Rp 4.500.000`). `$k3` langsung ditolak oleh validasi pertama dengan pesan `"Nama minimal 3 karakter."`.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/26-karyawan/cli.php` dan lihat bahwa `try/catch` menangkap `InvalidArgumentException` dengan rapi tanpa membuat program crash.

---

## 7. Kesalahan Umum

### 1. Menulis `_construct` (Satu Garis Bawah)
- **Gejala:** Constructor tidak pernah jalan saat `new` dipanggil!
- **Versi benar:** Wajib dua garis bawah: `__construct`.

### 2. Menulis Return Type di `__construct()`
- **Kode salah:** `public function __construct(): void`
- **Gejala:** `Fatal error: Constructor Karyawan::__construct() cannot declare a return type`.
- **Versi benar:** `__construct` tidak pernah memakai `: void` atau return type apa pun.

### 3. Mendeklarasikan Properti Dua Kali Saat Pakai Property Promotion
- **Kode salah:** Menulis `public string $nama;` di atas class sekaligus `public string $nama` di dalam parameter `__construct()`.
- **Gejala:** `Fatal error: Cannot redeclare Karyawan::$nama`.
- **Versi benar:** Pilih salah satu—dengan property promotion, cukup tulis di parameter `__construct()`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Validasi di `__construct()` menjamin tidak ada object "cacat" yang pernah tercipta di memori aplikasimu.
- **Keterkaitan:** Pola **Constructor Property Promotion** ini sangat sering dipakai di Laravel saat melakukan *Dependency Injection* di Controller dan Service!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Pendaftaran **Peserta Kursus Online**.

### Level 1 (Mudah)
Buat class `PesertaKursus` dengan *constructor property promotion* (`public string $nama`, `public string $email`, `public string $paket = 'Reguler'`). Buat 2 object (satu pakai nilai default, satu pakai *named arguments*).

### Level 2 (Sedang)
Tambahkan validasi di dalam `__construct()`: jika `filter_var($this->email, FILTER_VALIDATE_EMAIL) === false`, lempar `InvalidArgumentException`.

### Level 3 (Menantang)
Tambahkan properti `public readonly string $kodeDaftar` dan `public int $harga`, lalu di dalam `__construct()` validasi bahwa `$harga >= 0`. Uji dengan blok `try/catch` saat mengirim email salah.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: `if (filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) { throw new InvalidArgumentException('Email tidak valid.'); }`.

</details>

---

## 10. Cek Pemahaman

1. Kapan method `__construct()` dijalankan oleh PHP?
2. Apa keuntungan memakai *Constructor Property Promotion* di PHP 8?
3. Mengapa `__construct()` tidak boleh memiliki return type seperti `: void`?
4. Apa manfaat memvalidasi data langsung di dalam `__construct()`?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana *named arguments* pada `new` membantu saat sebuah class punya banyak parameter opsional?

---

## 11. Ringkasan Cepat

1. `__construct()` (dua underscore!) otomatis jalan saat `new`.
2. Gunakan *Constructor Property Promotion* (`public string $nama`) agar kode ringkas.
3. Constructor **tidak boleh** punya return type.
4. Gunakan `throw new InvalidArgumentException(...)` untuk menolak data cacat sejak awal.
5. *Named arguments* bisa dipakai di `new Kelas(nama: '...')`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

class PesertaKursus
{
    public function __construct(
        public readonly string $kodeDaftar,
        public string $nama,
        public string $email,
        public int $harga = 0,
        public string $paket = 'Reguler',
    ) {
        if (filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Email tidak valid.');
        }
        if ($this->harga < 0) {
            throw new InvalidArgumentException('Harga tidak boleh negatif.');
        }
    }
}

$p1 = new PesertaKursus(kodeDaftar: 'KRS-01', nama: 'Ani', email: 'ani@mail.com');
echo "{$p1->nama} - {$p1->paket}\n";

try {
    $p2 = new PesertaKursus('KRS-02', 'Budi', 'email-salah');
} catch (InvalidArgumentException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

</details>

---

**Materi berikutnya:** [27. Encapsulation](27-encapsulation.md)  
Kenapa urutannya begitu? Di Materi 26 kita baru memvalidasi saat `new`, tapi karena propertinya masih `public`, orang luar masih bisa mengubah `$karyawan->gajiPokok = -999999` setelah `new`! Di **Encapsulation**, kita akan mengunci pintu akses itu.
