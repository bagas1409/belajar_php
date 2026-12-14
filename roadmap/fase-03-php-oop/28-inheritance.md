# 28. Inheritance (Pewarisan)

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.oop5.inheritance.php](https://www.php.net/manual/en/language.oop5.inheritance.php)

---

## 1. Gambaran Besar

Di perusahaan, ada banyak jenis pegawai: Staf Biasa, Manajer, dan Anak Magang. Semuanya punya nama dan gaji pokok, tetapi cara menghitung bonus atau tunjangannya berbeda-beda. Daripada menulis ulang properti `$nama` dan `$gajiPokok` di tiga class terpisah, **Inheritance** memungkinkan kita membuat satu class induk (`Pegawai`) lalu mewariskannya (`extends`) ke class anak (`Manajer`, `Magang`). Namun ingat: inheritance harus dipakai karena hubungan **"adalah jenis dari"** (*is-a*), bukan asal mewarisi cuma demi menghemat beberapa baris kode!

---

## 2. Analogi Dunia Nyata

Bayangkan **struktur jabatan pegawai**:
Setiap **Manajer** dan **Anak Magang** pada dasarnya **adalah seorang Pegawai**. Mereka mewarisi identitas dasar pegawai (nama, NIP, gaji dasar), tetapi Manajer punya tambahan tunjangan jabatan, sedangkan Magang mungkin tidak mendapat tunjangan tetap dan punya batas durasi kontrak.

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript (ES6) | Di PHP 8+ | Status |
| :--- | :--- | :--- |
| `class Manajer extends Pegawai` | `class Manajer extends Pegawai` | **SAMA** |
| `super(nama, gaji)` | `parent::__construct($nama, $gaji)` | **MIRIP (pakai `parent::`)** |
| Tidak ada kata kunci `final` di JS | `final class` atau `final public function` (mencegah pewarisan/override) | **BARU di PHP** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. `extends`, `protected`, dan `parent::__construct()`

- `class Anak extends Induk`: mewarisi semua properti/method `public` dan `protected` dari `Induk` (properti `private` **tidak** bisa diakses langsung oleh anak!).
- Jika class anak punya `__construct()`, wajib memanggil `parent::__construct(...)` agar inisialisasi class induk tetap berjalan.
- PHP hanya mendukung **single inheritance**: satu class hanya boleh mewarisi **1** class induk secara langsung.

### B. Override Method & `parent::method()`

Class anak bisa menimpa (*override*) method milik induk untuk mengubah perilakunya, dan tetap bisa memanggil versi induk dengan `parent::namaMethod()`.

### C. `final` (Mengunci Class atau Method)

Tambahkan `final` jika kamu ingin melarang class diturunkan lagi (`final class Magang extends Pegawai`) atau melarang method tertentu diubah oleh class anak (`final public function id(): string`).

### D. Peringatan Penting: Jangan Pakai Inheritance Hanya Demi Menghemat Kode!

Gunakan inheritance **hanya jika masuk akal secara konsep ("is-a")**: `Manajer` *adalah* `Pegawai` (Valid). Tapi jangan membuat `KeranjangBelanja extends Produk` hanya karena sama-sama butuh `formatRupiah()`—untuk kasus "memiliki/memakai" (*has-a*), lebih baik gunakan **Komposisi** (memasukkan object lain sebagai properti) atau **Helper/Trait**.

---

## 5. Studi Kasus Utama: Jenis Pegawai (Staf, Manajer, Magang)

Kamu membuat hierarki `Pegawai` -> `Staf`, `Manajer`, `Magang` (`fase3/28-pegawai/cli.php`).

```php
<?php
declare(strict_types=1);

class Pegawai
{
    public function __construct(
        public readonly string $nama,
        protected int $gajiPokok,
    ) {}

    public function hitungGaji(): int
    {
        return $this->gajiPokok;
    }

    public function ringkasan(): string
    {
        return "{$this->nama} — Total Gaji: Rp " . number_format($this->hitungGaji(), 0, ',', '.');
    }
}

class Staf extends Pegawai
{
    public function __construct(string $nama, int $gajiPokok, private int $uangMakan = 500_000)
    {
        parent::__construct($nama, $gajiPokok);
    }

    public function hitungGaji(): int
    {
        return parent::hitungGaji() + $this->uangMakan;
    }
}

final class Manajer extends Pegawai
{
    public function __construct(string $nama, int $gajiPokok, private int $tunjanganJabatan)
    {
        parent::__construct($nama, $gajiPokok);
    }

    public function hitungGaji(): int
    {
        return $this->gajiPokok + $this->tunjanganJabatan;
    }
}

class Magang extends Pegawai
{
    public function hitungGaji(): int
    {
        // Uang saku magang 60% dari gaji pokok standar
        return (int) ($this->gajiPokok * 0.6);
    }
}

$tim = [
    new Staf('Andi', 5_000_000),
    new Manajer('Bu Sari', 10_000_000, 3_500_000),
    new Magang('Raka', 3_000_000),
];

foreach ($tim as $p) {
    echo $p->ringkasan() . "\n";
}
```

**Tebak dulu:** Berapa total gaji `Magang` (`Raka`) dan kenapa `Manajer` bisa mengakses `$this->gajiPokok` secara langsung?

**Jawaban:** Gaji `Raka` = `60% × 3.000.000` = **Rp 1.800.000**. `Manajer` bisa membaca `$this->gajiPokok` karena visibility-nya **`protected`**, bukan `private`.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/28-pegawai/cli.php`.
- Coba buat `class Direktur extends Manajer {}`—PHP langsung memberi error karena `Manajer` ditandai `final`.

---

## 7. Kesalahan Umum

1. **Lupa memanggil `parent::__construct()`** saat membuat constructor di class anak -> properti induk belum terisi (`Uninitialized property`).
2. **Mengubah visibility jadi lebih sempit saat override:** Jika induk `public function hitungGaji()`, anak tidak boleh mengubahnya jadi `protected`/`private`.
3. **Mencoba akses properti `private` induk dari class anak** -> gunakan `protected` atau getter induk.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** `protected` menjaga properti tetap tertutup dari luar class, tetapi tetap bisa dipakai class turunan.
- **Keterkaitan:** Nanti di Laravel, semua Model mewarisi `Illuminate\Database\Eloquent\Model` dan Controller mewarisi base `Controller`. Dan di Materi 29 (**Polymorphism**), kita akan melihat kekuatan `$p->ringkasan()` di dalam loop `foreach` seperti di atas!

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Kendaraan Rental** (`Kendaraan` -> `Mobil` dan `Motor`).

### Level 1 (Mudah)
Buat class `Kendaraan` dengan `public string $merk` dan `protected int $tarifPerHari`, serta method `hitungSewa(int $hari): int`.

### Level 2 (Sedang)
Buat `class Mobil extends Kendaraan` yang menambah biaya supir opsional (`bool $pakaiSupir`, +`150000`/hari) dengan meng-override `hitungSewa()`.

### Level 3 (Menantang)
Buat `final class Motor extends Kendaraan` yang memberi diskon `10%` jika sewa `>= 3` hari menggunakan `parent::hitungSewa($hari)`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2–3: Panggil `parent::__construct(...)` di constructor `Mobil` jika ada properti tambahan, dan `parent::hitungSewa($hari)` untuk dasar hitungannya.

</details>

---

## 10. Cek Pemahaman

1. Apa fungsi kata kunci `extends` dan `parent::`?
2. Mengapa properti `private` di class induk tidak bisa diakses langsung di class anak?
3. Apa efek kata kunci `final` pada sebuah class atau method?
4. Mengapa kita tidak boleh memakai inheritance hanya demi meminjam fungsi umum antar dua class yang tidak berhubungan (*non is-a*)?
5. **Jelaskan dengan kata-katamu sendiri:** Apa yang dimaksud dengan *override method*?

---

## 11. Ringkasan Cepat

1. `class Anak extends Induk` mewarisi properti & method `public`/`protected`.
2. Selalu panggil `parent::__construct(...)` jika anak mendefinisikan constructor sendiri.
3. *Override* menimpa method induk; panggil versi induk dengan `parent::method()`.
4. `final` mencegah class diwarisi atau method di-override.
5. Gunakan inheritance hanya untuk hubungan **"adalah jenis dari"** (*is-a*).

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

class Kendaraan
{
    public function __construct(
        public readonly string $merk,
        protected int $tarifPerHari,
    ) {}

    public function hitungSewa(int $hari): int
    {
        return $this->tarifPerHari * $hari;
    }
}

class Mobil extends Kendaraan
{
    public function __construct(string $merk, int $tarifPerHari, private bool $pakaiSupir = false)
    {
        parent::__construct($merk, $tarifPerHari);
    }

    public function hitungSewa(int $hari): int
    {
        $dasar = parent::hitungSewa($hari);
        return $this->pakaiSupir ? $dasar + (150_000 * $hari) : $dasar;
    }
}

final class Motor extends Kendaraan
{
    public function hitungSewa(int $hari): int
    {
        $dasar = parent::hitungSewa($hari);
        return $hari >= 3 ? (int) ($dasar * 0.9) : $dasar;
    }
}

echo "Mobil 2 hari + supir: Rp " . (new Mobil('Avanza', 350_000, true))->hitungSewa(2) . "\n";
echo "Motor 3 hari        : Rp " . (new Motor('Vario', 80_000))->hitungSewa(3) . "\n";
```

</details>

---

**Materi berikutnya:** [29. Polymorphism](29-polymorphism.md)  
Kenapa urutannya begitu? Setelah tahu cara membuat class anak yang meng-override method induk, sekarang kita lihat bagaimana satu fungsi bisa memproses berbagai jenis object berbeda tanpa `if`/`switch` yang panjang!
