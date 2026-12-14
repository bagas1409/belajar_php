# 31. Interface (Kontrak Perilaku)

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.oop5.interfaces.php](https://www.php.net/manual/en/language.oop5.interfaces.php)

---

## 1. Gambaran Besar

Di PHP, satu class hanya boleh mewarisi **1** class induk (`extends`). Lalu bagaimana kalau kamu punya beberapa class yang sama sekali tidak sekeluarga—misalnya `EmailSender`, `SmsSender`, dan `WhatsAppSender`—tetapi semuanya harus menjamin punya method `kirim(string $tujuan, string $pesan): bool`? Di sinilah **Interface** berperan sebagai **kontrak resmi**. Dengan Interface, kita juga bisa menerapkan **Dependency Injection**: komponen utama aplikasi cukup meminta kontraknya dari luar tanpa terikat pada satu vendor/layanan tertentu.

---

## 2. Analogi Dunia Nyata

Bayangkan **stopkontak listrik standar di dinding**:
Stopkontak itu adalah **Interface**—ia tidak peduli apakah yang dicolokkan adalah kulkas, charger HP, atau kipas angin. Yang penting setiap alat itu **mematuhi kontrak bentuk colokan dua kaki** (`implements`). Selama kontraknya sama, kamu bisa mencabut charger merek A dan menggantinya dengan merek B tanpa membongkar tembok rumah!

---

## 3. Peta dari yang Sudah Kamu Tahu

| Aspek | `abstract class` | `interface` |
| :--- | :--- | :--- |
| Kata kunci di class anak | `extends` (maksimal **1** class) | `implements` (bisa **banyak** interface sekaligus, dipisah koma!) |
| Boleh punya properti & method berisi kode? | **Ya** | **Tidak** (hanya tanda tangan method `public` & konstanta) |
| Hubungan konseptual | *"Adalah jenis dari"* (`is-a`) | *"Mampu melakukan"* (`can-do`) |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat `interface` dan `implements`

```php
<?php
declare(strict_types=1);

interface PengirimNotifikasi
{
    public function kirim(string $tujuan, string $pesan): bool;
}

interface DapatDilacak
{
    public function statusTerakhir(): string;
}

// Satu class bisa mematuhi banyak interface sekaligus!
class EmailNotifikasi implements PengirimNotifikasi, DapatDilacak
{
    private string $status = 'Belum dikirim';

    public function kirim(string $tujuan, string $pesan): bool
    {
        $this->status = "Email terkirim ke $tujuan";
        return true;
    }

    public function statusTerakhir(): string
    {
        return $this->status;
    }
}
```

### B. Pengantar Dependency Injection (DI)

**Dependency Injection** artinya: daripada sebuah class membuat objek ketergantungannya sendiri dengan `new` di dalam (yang bikin kaku!), **objek itu diberikan ("disuntikkan") dari luar lewat constructor**, dan diberi type hint **Interface**-nya.

- **Kaku (Tanpa DI):** `class LayananOrder { public function __construct() { $this->notif = new EmailNotifikasi(); } }` -> Susah diganti ke WhatsApp atau dites!
- **Fleksibel (Dengan DI):** `class LayananOrder { public function __construct(private PengirimNotifikasi $notif) {} }` -> Bisa disuntik `EmailNotifikasi`, `SmsNotifikasi`, atau `WhatsAppNotifikasi` kapan saja!

---

## 5. Studi Kasus Utama: Sistem Notifikasi (Email, SMS, WhatsApp)

Kamu membuat `LayananPendaftaran` yang mengirim pesan sambutan lewat `PengirimNotifikasi` menggunakan Dependency Injection (`fase3/31-notifikasi-interface/cli.php`).

```php
<?php
declare(strict_types=1);

interface PengirimNotifikasi
{
    public function kirim(string $tujuan, string $pesan): bool;
}

class EmailNotifikasi implements PengirimNotifikasi
{
    public function kirim(string $tujuan, string $pesan): bool
    {
        echo "[EMAIL] Ke $tujuan: $pesan\n";
        return true;
    }
}

class SmsNotifikasi implements PengirimNotifikasi
{
    public function kirim(string $tujuan, string $pesan): bool
    {
        echo "[SMS] Ke $tujuan: $pesan\n";
        return true;
    }
}

class WhatsAppNotifikasi implements PengirimNotifikasi
{
    public function kirim(string $tujuan, string $pesan): bool
    {
        echo "[WHATSAPP] Ke $tujuan: $pesan\n";
        return true;
    }
}

class LayananPendaftaran
{
    // Dependency Injection lewat constructor dengan type hint Interface!
    public function __construct(private PengirimNotifikasi $pengirim) {}

    public function daftarkan(string $nama, string $kontak): void
    {
        echo "Menyimpan data $nama...\n";
        $this->pengirim->kirim($kontak, "Selamat datang $nama, pendaftaran berhasil!");
    }
}

// Hari ini pakai Email:
$daftarViaEmail = new LayananPendaftaran(new EmailNotifikasi());
$daftarViaEmail->daftarkan('Raka', 'raka@kampus.ac.id');

echo "---\n";

// Besok mau ganti WhatsApp? Tinggal ganti object yang disuntikkan!
$daftarViaWa = new LayananPendaftaran(new WhatsAppNotifikasi());
$daftarViaWa->daftarkan('Sari', '08123456789');
```

**Tebak dulu:** Apakah kita perlu mengubah satu baris pun di dalam `class LayananPendaftaran` saat mengganti pengiriman dari Email ke WhatsApp?

**Jawaban:** **Tidak perlu sama sekali!** Karena `LayananPendaftaran` hanya bergantung pada kontrak `PengirimNotifikasi`, bukan class konkretnya.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/31-notifikasi-interface/cli.php`.

---

## 7. Kesalahan Umum

1. **Menulis badan `{}` di dalam method interface** -> `Fatal error: Interface function ... cannot contain body`.
2. **Menulis `private` atau `protected` di interface** -> semua method di interface **wajib `public`**.
3. **Lupa mengimplementasikan salah satu method interface di class** -> `Fatal error`.

---

## 8. Keamanan dan Keterkaitan

- **Keterkaitan:** Pola **Interface + Dependency Injection** ini adalah jantung arsitektur Laravel (*Service Container*, *Repository Pattern* di Praktik 34, dan *Testing* di Fase 8).

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Sistem Ekspor Data** (`Pengekspor`).

### Level 1 (Mudah)
Buat `interface Pengekspor` dengan method `public function ekspor(array $data): string;`.

### Level 2 (Sedang)
Buat dua class: `EksporJson` dan `EksporTeks` yang sama-sama meng-`implements Pengekspor`.

### Level 3 (Menantang)
Buat class `LaporanPenjualan` yang menerima `Pengekspor` lewat constructor (Dependency Injection), lalu panggil method `unduh(array $data): void` untuk mencetak hasil ekspor.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 3: `public function __construct(private Pengekspor $pengekspor) {}`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan utama `interface` dan `abstract class`?
2. Bisakah satu class meng-`implements` lebih dari satu interface?
3. Apa yang dimaksud dengan **Dependency Injection**?
4. Mengapa semua method di dalam `interface` wajib bertipe `public`?
5. **Jelaskan dengan kata-katamu sendiri:** Mengapa menggantungkan kode pada `interface` (bukan langsung `new EmailNotifikasi()` di dalam class) membuat aplikasi lebih mudah dirawat?

---

## 11. Ringkasan Cepat

1. `interface` adalah kontrak perilaku tanpa isi kode dan tanpa properti biasa.
2. Class memakai `implements` dan bisa mematuhi banyak interface sekaligus.
3. Semua method di interface wajib `public`.
4. **Dependency Injection** = menyuntikkan ketergantungan dari luar lewat constructor.
5. Ketergantungan pada interface membuat komponen mudah ditukar dan dites.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

interface Pengekspor
{
    public function ekspor(array $data): string;
}

class EksporJson implements Pengekspor
{
    public function ekspor(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT) ?: '[]';
    }
}

class EksporTeks implements Pengekspor
{
    public function ekspor(array $data): string
    {
        return implode(' | ', $data);
    }
}

class LaporanPenjualan
{
    public function __construct(private Pengekspor $pengekspor) {}

    public function unduh(array $data): void
    {
        echo $this->pengekspor->ekspor($data) . "\n";
    }
}

(new LaporanPenjualan(new EksporJson()))->unduh(['Kopi', 'Roti']);
(new LaporanPenjualan(new EksporTeks()))->unduh(['Kopi', 'Roti']);
```

</details>

---

**Materi berikutnya:** [32. Namespace dan Autoload Composer](32-namespace-dan-autoload-composer.md)  
Kenapa urutannya begitu? Saat class kita makin banyak (Model, Controller, Service, Interface), kita tidak mungkin menumpuk semuanya dalam 1 file atau menulis 20 baris `require_once`. Saatnya merapikannya ke folder-folder dengan **Namespace** dan **Composer PSR-4 Autoload**!
