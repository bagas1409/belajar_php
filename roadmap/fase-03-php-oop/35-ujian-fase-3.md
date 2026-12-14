# 35. Ujian Fase 3: PHP OOP

> **Fase 3: PHP OOP**  
> **Standar Lulus:** Mampu merancang aplikasi dengan Class, Encapsulation, Polymorphism, Interface (Dependency Injection), Trait, dan Namespace/Composer PSR-4 secara mandiri.

---

## Bagian A: 8 Soal Campuran (Konsep, Output, & Cari Bug)

### Soal 1 (Object Handle vs Array)
Apa output dari kode berikut? Jelaskan perbedaannya jika `$a` dan `$b` berupa array!
```php
class Box { public int $isi = 1; }
$a = new Box();
$b = $a;
$b->isi = 99;
echo $a->isi;
```

### Soal 2 (Static & `$this`)
Temukan bug pada class berikut dan perbaiki:
```php
class Kasir {
    private int $pajak = 10;
    public static function info(): string {
        return "Pajak: {$this->pajak}%";
    }
}
```

### Soal 3 (Constructor Property Promotion & Validation)
Mengapa menaruh validasi di dalam `__construct()` dan membuat properti `private` + getter jauh lebih aman daripada membiarkan properti `public`?

### Soal 4 (`abstract class` vs `interface`)
Kapan kamu memilih membuat `abstract class` daripada `interface`? Berikan 1 contoh nyata masing-masing!

### Soal 5 (Polymorphism)
Kamu melihat kode berikut di proyek temanmu:
```php
function kirimPesan(object $pengirim, string $teks): void {
    if ($pengirim instanceof EmailSender) {
        $pengirim->kirimEmail($teks);
    } elseif ($pengirim instanceof WaSender) {
        $pengirim->kirimWa($teks);
    }
}
```
Mengapa kode ini buruk dan bagaimana memperbaikinya menggunakan **Interface + Polymorphism**?

### Soal 6 (Namespace & Global Class)
Mengapa kode ini error ketika dijalankan?
```php
<?php
namespace App\Services;

class WaktuService {
    public function sekarang(): DateTimeImmutable {
        return new DateTimeImmutable();
    }
}
```

### Soal 7 (Traits)
Apa perbedaan antara `use App\Models\User;` di atas class dengan `use Timestamps;` di dalam kurung kurawal `{ ... }` class?

### Soal 8 (PSR-4 Autoload)
Jika `composer.json` memetakan `"App\\": "src/"`, di path file manakah class `App\Services\Auth\LoginService` **wajib** disimpan?

---

## Bagian B: 2 Tantangan Kode (Tanpa Kerangka Kode!)

Buatlah program OOP berikut dari nol dengan `declare(strict_types=1);`.

### Tantangan 1: Sistem Pemesanan Tiket Event
Buat file `ujian_event.php` dengan kebutuhan:
1. Buat `abstract class Tiket` dengan properti `readonly string $kode`, `string $pemilik`, `protected int $hargaDasar`, validasi harga `>= 0` di constructor, dan `abstract public function hitungTotal(): int`.
2. Buat 2 class turunan:
   - `TiketReguler` (total = harga dasar).
   - `TiketVip` (total = harga dasar + biaya lounge `100.000`).
3. Buat class `KuotaEvent` dengan properti `private int $sisaKuota` (invarian: tidak boleh `< 0`), method `pesan(Tiket $tiket): string` yang mengurangi kuota 1 (lempar `RuntimeException` jika kuota habis) dan menampilkan total harga tiket secara polimorfik.

### Tantangan 2: Mini Pencatat Keuangan dengan Namespace & Interface
Buat proyek mini dengan Composer PSR-4 (`"Keuangan\\": "src/"`):
1. `Keuangan\Contracts\PenyimpananInterface` dengan method `simpan(array $data): void` dan `semua(): array`.
2. `Keuangan\Traits\LogAktivitas` dengan method `catat(string $pesan): void`.
3. `Keuangan\Repositories\JsonPenyimpanan` yang meng-`implements PenyimpananInterface` dan memakai `trait LogAktivitas`.
4. `Keuangan\Services\DompetService` yang menerima `PenyimpananInterface` lewat constructor (*Dependency Injection*) untuk mencatat transaksi (`'masuk'` / `'keluar'`) dan menghitung saldo akhir.

---

## Rubrik Penilaian Mandiri

| Kriteria | Bobot | Indikator Lulus |
| :--- | :---: | :--- |
| **Encapsulation & Invarian** | 25% | State penting bersifat `private`/`protected` atau `readonly`, validasi di constructor/method. |
| **Polymorphism & Interface (DI)** | 30% | Memakai `interface` atau `abstract class` tanpa `if instanceof`, ketergantungan disuntik lewat constructor. |
| **Namespace & PSR-4** | 25% | Struktur folder sesuai namespace, tidak lupa `\` pada global class, autoload berjalan. |
| **Kerapian & PHP 8 Modern** | 20% | `declare(strict_types=1);`, constructor promotion, typed properties, PSR-12. |

**Skor minimal lulus:** 75% (dan Bagian A minimal benar 6 dari 8).

---

## Kunci Jawaban & Solusi Pembanding

<details>
<summary>🔑 Kunci Jawaban Bagian A (Soal 1–8)</summary>

1. Output: `99`. Object di PHP dioper sebagai **handle** (menunjuk objek yang sama), sedangkan array dioper **by value** (disalin, jadi mengubah `$b` tidak mengubah `$a`).
2. Method `static` tidak punya `$this`. Perbaikan: hapus `static` (jadikan method biasa) atau ubah `$pajak` menjadi `private const PAJAK = 10;` dan akses dengan `self::PAJAK`.
3. Mencegah object cacat tercipta sejak `new`, dan menjaga aturan invarian agar tidak bisa dirusak langsung dari luar class (`$obj->saldo = -100`).
4. Pilih `abstract class` jika ada state/kode dasar yang ingin dibagi ke class anak sekeluarga (misal `MetodePembayaran` -> `Transfer`, `Tunai`). Pilih `interface` untuk kontrak perilaku lintas class yang tidak sekeluarga (misal `PengirimNotifikasi` -> `Email`, `WhatsApp`).
5. Melanggar polymorphism dan memaksa kita mengedit fungsi setiap ada pengirim baru. Perbaikan: buat `interface Pengirim { public function kirim(string $teks): void; }`, buat `EmailSender` & `WaSender` meng-implementasikan `Pengirim`, lalu `function kirimPesan(Pengirim $pengirim, string $teks)`.
6. Di dalam `namespace App\Services;`, PHP mencari `App\Services\DateTimeImmutable`. Perbaikan: `\DateTimeImmutable` atau tambahkan `use DateTimeImmutable;`.
7. Di atas file = impor namespace class; di dalam kurung kurawal class = menempelkan `trait`.
8. `src/Services/Auth/LoginService.php`.

</details>

<details>
<summary>🔑 Contoh Solusi Pembanding Bagian B (Tantangan 1)</summary>

```php
<?php
declare(strict_types=1);

abstract class Tiket
{
    public function __construct(
        public readonly string $kode,
        public readonly string $pemilik,
        protected int $hargaDasar,
    ) {
        if ($this->hargaDasar < 0) {
            throw new InvalidArgumentException('Harga dasar tidak boleh minus.');
        }
    }

    abstract public function hitungTotal(): int;
}

class TiketReguler extends Tiket
{
    public function hitungTotal(): int { return $this->hargaDasar; }
}

class TiketVip extends Tiket
{
    public function hitungTotal(): int { return $this->hargaDasar + 100_000; }
}

class KuotaEvent
{
    public function __construct(private int $sisaKuota)
    {
        if ($this->sisaKuota < 0) {
            throw new InvalidArgumentException('Kuota awal tidak boleh minus.');
        }
    }

    public function pesan(Tiket $tiket): string
    {
        if ($this->sisaKuota === 0) {
            throw new RuntimeException('Maaf, kuota tiket sudah habis!');
        }
        $this->sisaKuota--;
        $total = number_format($tiket->hitungTotal(), 0, ',', '.');
        return "Tiket {$tiket->kode} ({$tiket->pemilik}) berhasil dipesan: Rp $total. Sisa kuota: {$this->sisaKuota}";
    }
}

$event = new KuotaEvent(2);
echo $event->pesan(new TiketReguler('T-01', 'Andi', 150_000)) . "\n";
echo $event->pesan(new TiketVip('T-02', 'Sari', 150_000)) . "\n";
```

</details>

---

# Penutup Fase 3: PHP OOP

Selamat! Kamu telah menguasai seluruh pilar **Object-Oriented Programming (OOP)** di PHP modern—persis gaya penulisan kode yang dipakai oleh **Laravel**.

## Rangkuman Fase 3
- **Class & Object**: cetakan vs hasil cetakan (`new`), `$this`, `->`, serta perbedaan handle object vs copy-on-write array (`clone`).
- **Property & Method**: typed properties, `const`, `readonly`, `static`, *method chaining* (`return $this`), serta **Constructor Property Promotion** PHP 8+.
- **Encapsulation**: menjaga invarian dengan `private`/`protected` dan method perilaku.
- **Inheritance, Polymorphism, Abstract Class, Interface**: pewarisan yang sehat (*is-a*), menghapus `if`/`switch` panjang dengan polymorphism, kontrak `interface`, dan **Dependency Injection**.
- **Namespace, Composer PSR-4, dan Traits**: mengatur struktur folder profesional tanpa `require_once` berulang.

## Daftar Periksa "Standar Lulus" Fase 3
- [ ] Paham perbedaan akses `->` (object) dan `::` (static/const).
- [ ] Ingat bahwa object dioper sebagai **handle** (pakai `clone` jika butuh salinan).
- [ ] Nyaman menulis **Constructor Property Promotion** + validasi di constructor.
- [ ] Selalu melindungi data sensitif class dengan `private`/`protected`/`readonly`.
- [ ] Bisa membedakan kapan memakai `abstract class`, `interface`, dan `trait`.
- [ ] Bisa menyusun proyek dengan `namespace`, `use`, backslash global `\`, dan `composer dump-autoload`.

## Kesalahan yang Paling Sering Terjadi di Fase 3
1. Memakai `$this->$nama` (tanda `$` ganda) atau titik `.` alih-alih `->`.
2. Memakai `$this` di dalam method `static`.
3. Lupa `\` saat memanggil `DateTime` atau `Exception` di dalam `namespace`.
4. Membuat semua properti `public` sehingga aturan bisnis bisa dilanggar dari luar.

## Apa yang Akan Dipelajari di Fase 4 (Database PostgreSQL)?
File JSON sudah kita tinggalkan! Di **Fase 4**, kita masuk ke dunia database relasional sungguhan menggunakan **PostgreSQL**:
- Membuat database & tabel (`CREATE TABLE`, constraint `NOT NULL`, `UNIQUE`, `CHECK`, `identity`/`serial`).
- Query SQL (`SELECT`, `WHERE`, `ILIKE`, `ORDER BY`, `INSERT ... RETURNING`, `UPDATE`, `DELETE`, transaksi).
- **Primary Key, Foreign Key, Relasi Tabel, JOIN, dan Index (`EXPLAIN ANALYZE`)**.
- Menghubungkan PHP ke PostgreSQL menggunakan **PDO (`pdo_pgsql`)** dan **Prepared Statements** untuk menangkal **SQL Injection**, lalu membangun aplikasi CRUD lengkap dengan arsitektur OOP + PostgreSQL!

---

Ketik **"lanjut"** atau **"lanjut fase 4"** jika kamu siap memasuki **Fase 4: Database PostgreSQL**!
