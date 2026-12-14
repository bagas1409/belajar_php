# 33. Traits

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.oop5.traits.php](https://www.php.net/manual/en/language.oop5.traits.php)

---

## 1. Gambaran Besar

Di PHP, satu class hanya bisa mewarisi 1 class induk (`extends`). Lalu bagaimana kalau kamu punya dua class yang sama sekali tidak berhubungan—misalnya `Artikel` dan `Transaksi`—tapi keduanya butuh fitur pencatatan log (`tulisLog()`) dan stempel waktu (`setCreatedAt()`)? Memaksakan mereka mewarisi class induk yang sama tidak masuk akal. **Trait** adalah blok kode berisi method/properti yang bisa **"ditempelkan"** (`use`) ke banyak class berbeda secara horizontal untuk menghindari copy-paste kode.

---

## 2. Analogi Dunia Nyata

Bayangkan **stiker fitur atau modul tambahan**:
`Artikel` dan `Transaksi` bukan saudara—satu adalah tulisan, satu adalah pembayaran. Tapi keduanya bisa ditempeli stiker **"Ada Stempel Waktu"** (`trait Timestamps`) dan stiker **"Bisa Dicatat ke Log"** (`trait Loggable`). Stiker itu bukan orang tua mereka (*inheritance*), juga bukan janji kosong (*interface*), melainkan kemampuan siap pakai yang langsung menempel.

---

## 3. Peta dari yang Sudah Kamu Tahu

| Fitur OOP | Fungsi Utamanya |
| :--- | :--- |
| **Inheritance (`extends`)** | Hubungan vertikal *"adalah jenis dari"* (`Manajer extends Pegawai`). Maksimal 1 induk. |
| **Interface (`implements`)** | Kontrak perilaku tanpa isi kode (`can-do`). |
| **Trait (`use` di dalam class)** | Berbagi isi method/properti secara horizontal ke class yang tidak sekeluarga. |

*(Hati-hati: Ada dua `use` di PHP! `use App\Models\Produk;` di **atas** file = impor namespace. `use Timestamps;` di **dalam** kurung kurawal `{ ... }` class = memakai trait!)*

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat `trait` dan Memakainya dengan `use`

```php
<?php
declare(strict_types=1);

trait Loggable
{
    public function log(string $pesan): void
    {
        $waktu = date('H:i:s');
        echo "[$waktu] LOG: $pesan\n";
    }
}

class Pesanan
{
    use Loggable; // Menempelkan semua method dari Loggable ke Pesanan!

    public function buat(): void
    {
        $this->log('Pesanan baru dibuat.');
    }
}
```

### B. Mengatasi Konflik Nama Method (`insteadof` dan `as`)

Jika sebuah class memakai 2 trait yang kebetulan punya nama method sama (misal sama-sama punya `format()`), PHP akan error kecuali kamu memilih salah satu dengan `insteadof` (atau mengganti namanya dengan `as`):

```php
class Laporan
{
    use TraitA, TraitB {
        TraitA::format insteadof TraitB;       // Pilih TraitA::format
        TraitB::format as formatVersiB;        // Simpan versi B dengan nama lain
    }
}
```

### C. Kapan Trait Tepat (dan Kapan Salah)?

- **Tepat:** Untuk kemampuan lintas-domain yang kecil dan fokus, seperti `Timestamps`, `Loggable`, atau di Laravel nanti: `HasFactory`, `SoftDeletes`, `Notifiable`.
- **Salah:** Jangan menjadikan Trait sebagai "tempat sampah" untuk menumpuk puluhan method acak atau memaksa hubungan yang sebenarnya lebih cocok memakai Komposisi (Dependency Injection).

---

## 5. Studi Kasus Utama: `Timestamps` dan `Loggable`

Kamu membuat `trait Timestamps` dan `trait Loggable`, lalu menempelkannya pada `Produk` dan `Artikel` (`fase3/33-traits/cli.php`).

```php
<?php
declare(strict_types=1);

trait Timestamps
{
    private ?string $createdAt = null;

    public function catatWaktuBuat(): void
    {
        $this->createdAt = date('Y-m-d H:i:s');
    }

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }
}

trait Loggable
{
    public function catatLog(string $aktivitas): void
    {
        echo "[" . date('H:i:s') . "] " . static::class . ": $aktivitas\n";
    }
}

class Artikel
{
    use Timestamps;
    use Loggable;

    public function __construct(public string $judul)
    {
        $this->catatWaktuBuat();
        $this->catatLog("Artikel '{$this->judul}' diterbitkan.");
    }
}

class Transaksi
{
    use Timestamps;
    use Loggable;

    public function __construct(public string $kode)
    {
        $this->catatWaktuBuat();
        $this->catatLog("Transaksi '{$this->kode}' diproses.");
    }
}

$artikel = new Artikel('Mengenal Trait PHP');
echo "Dibuat pada: {$artikel->getCreatedAt()}\n";

$trx = new Transaksi('TRX-99');
echo "Dibuat pada: {$trx->getCreatedAt()}\n";
```

**Tebak dulu:** Apa yang dicetak oleh `static::class` di dalam `Loggable` saat `$trx = new Transaksi('TRX-99')` dijalankan?

**Jawaban:** `Transaksi`! Meskipun kode `catatLog()` ditulis di dalam `trait Loggable`, `static::class` otomatis merujuk pada nama class tempat trait itu menempel.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/33-traits/cli.php`.

---

## 7. Kesalahan Umum

1. **Mencoba `new Loggable()` pada trait** -> `Fatal error: Cannot instantiate trait`. Trait bukan class, hanya bisa ditempel dengan `use`.
2. **Tertukar antara `use` namespace (di luar class) dan `use` trait (di dalam class)**.
3. **Menempel 2 trait dengan method bernama sama tanpa `insteadof`** -> `Fatal error: Trait method ... has not been applied because of collision`.

---

## 8. Keamanan dan Keterkaitan

- **Keterkaitan:** Di Fase 6–8 (Laravel), kamu akan sangat sering melihat `use HasFactory, Notifiable;` atau `use SoftDeletes;` di dalam file Model!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Trait `PunyaSlug` untuk `Kategori` dan `Halaman`.

### Level 1 (Mudah)
Buat `trait PunyaSlug` dengan method `buatSlug(string $teks): string` yang mengubah spasi menjadi `-` dan huruf kecil semua.

### Level 2 (Sedang)
Tempelkan `PunyaSlug` ke dua class berbeda: `Kategori` dan `Halaman`, lalu cetak slug dari masing-masing object.

### Level 3 (Menantang)
Buat dua trait `FormatId` dan `FormatUs` yang sama-sama punya method `tanggal(): string`, tempelkan keduanya ke satu class `Dokumen`, dan selesaikan konfliknya dengan `insteadof` serta alias `as`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 3: `FormatId::tanggal insteadof FormatUs; FormatUs::tanggal as tanggalUs;`.

</details>

---

## 10. Cek Pemahaman

1. Masalah apa yang diselesaikan oleh `trait` dibanding *inheritance* biasa?
2. Bisakah sebuah `trait` dibuat object-nya dengan `new`?
3. Apa perbedaan `use` di atas file PHP dan `use` di dalam tubuh `class`?
4. Bagaimana cara menyelesaikan konflik jika dua trait punya method bernama sama?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan sebaiknya memakai `trait`, dan kapan lebih baik memakai `interface`?

---

## 11. Ringkasan Cepat

1. `trait` dipakai untuk berbagi method/properti secara horizontal ke banyak class berbeda.
2. Gunakan `use NamaTrait;` di **dalam** kurung kurawal class.
3. Trait tidak bisa di-`new` secara langsung.
4. Konflik nama method antar-trait diselesaikan dengan `insteadof` dan `as`.
5. Jangan jadikan trait sebagai "tempat sampah" method yang tidak relevan.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

trait PunyaSlug
{
    public function buatSlug(string $teks): string
    {
        return str_replace(' ', '-', strtolower(trim($teks)));
    }
}

class Kategori { use PunyaSlug; }
class Halaman  { use PunyaSlug; }

echo (new Kategori())->buatSlug('Elektronik Rumah') . "\n";
echo (new Halaman())->buatSlug('Tentang Kami') . "\n";
```

</details>

---

**Materi berikutnya:** [34. PRAKTIK: Sistem Manajemen Produk dengan OOP](34-praktik-sistem-manajemen-produk-dengan-oop.md)  
Kenapa urutannya begitu? Semua pilar OOP (Class, Constructor, Encapsulation, Inheritance, Interface, Namespace/Autoload, Trait) sudah lengkap! Saatnya merakit semuanya menjadi satu proyek OOP nyata yang rapi.
