# 29. Polymorphism (Polimorfisme)

> **Fase 3: PHP OOP**  
> **Versi acuan:** PHP 8.6.

---

## 1. Gambaran Besar

Pernahkah kamu menulis `if ($kurir === 'JNE') ... elseif ($kurir === 'JNT') ... elseif ($kurir === 'SiCepat') ...`? Setiap kali toko onlinemu menambah kurir baru, kamu harus membongkar fungsi checkout dan menambah `elseif` baru—kode jadi gemuk dan rawan error! **Polymorphism** (artinya "banyak bentuk") menyelesaikan masalah ini: kita cukup memanggil **satu nama method yang sama** (misalnya `$kurir->hitungBiaya($berat)`), dan hasilnya otomatis menyesuaikan objek kurir mana yang sedang dipakai, tanpa satu pun `if`/`switch`!

---

## 2. Analogi Dunia Nyata

Bayangkan **tombol "Putar" (`play()`) pada remote universal**:
Kamu menekan tombol yang sama persis (`play()`). Jika yang di depanmu adalah **TV**, tombol itu memutar siaran TV; jika **Speaker Bluetooth**, ia memutar musik; jika **Proyektor**, ia menampilkan slide. Remote tidak perlu tahu detail mesin di dalamnya—cukup tahu bahwa alat-alat itu punya tombol `play()`.

---

## 3. Peta dari yang Sudah Kamu Tahu

| Pendekatan Prosedural (Fase 1–2) | Pendekatan Polymorphism (OOP) |
| :--- | :--- |
| `if ($kurir === 'JNE') ... elseif ($kurir === 'GoSend') ...` | Fungsi cukup menerima type hint induk `Kurir $kurir` dan memanggil `$kurir->hitungBiaya($berat)` |
| Menambah kurir baru = mengedit fungsi checkout lama | Menambah kurir baru = cukup buat class anak baru, kode checkout **tidak disentuh sama sekali!** |

---

## 4. Konsep Inti, Langkah demi Langkah

Agar polymorphism bekerja di PHP:
1. Ada satu tipe induk (bisa `class` induk, `abstract class`, atau `interface`) yang mendefinisikan method bersama (misal `hitungBiaya(float $beratKg): int`).
2. Setiap class anak meng-override method tersebut dengan rumus masing-masing.
3. Fungsi pemanggil memasang **type hint ke tipe induk**: `function cetakOngkir(Kurir $kurir, float $berat)`. Karena `Jne`, `Jnt`, dan `GoSend` semuanya turunan `Kurir`, semuanya lolos type hint tersebut!

---

## 5. Studi Kasus Utama: Perhitungan Biaya Pengiriman Banyak Kurir

Kamu membuat sistem pengiriman toko online (`fase3/29-kurir-polymorphism/cli.php`) yang mendukung `KurirReguler`, `KurirKilat`, dan `KurirKargo`.

```php
<?php
declare(strict_types=1);

class Kurir
{
    public function nama(): string
    {
        return 'Kurir Umum';
    }

    public function hitungBiaya(float $beratKg): int
    {
        return (int) ceil($beratKg) * 10_000;
    }
}

class KurirReguler extends Kurir
{
    public function nama(): string { return 'JNE Reguler'; }

    public function hitungBiaya(float $beratKg): int
    {
        return (int) ceil($beratKg) * 12_000;
    }
}

class KurirKilat extends Kurir
{
    public function nama(): string { return 'SiCepat Best'; }

    public function hitungBiaya(float $beratKg): int
    {
        return 15_000 + ((int) ceil($beratKg) * 18_000);
    }
}

class KurirKargo extends Kurir
{
    public function nama(): string { return 'JTR Kargo'; }

    public function hitungBiaya(float $beratKg): int
    {
        // Minimal hitung 5 kg
        $beratHitung = max(5.0, ceil($beratKg));
        return (int) ($beratHitung * 6_000);
    }
}

// Fungsi ini TIDAK butuh if/switch sama sekali!
function prosesPengiriman(Kurir $kurir, float $beratKg): void
{
    $biaya = number_format($kurir->hitungBiaya($beratKg), 0, ',', '.');
    echo "{$kurir->nama()} ({$beratKg} kg) => Rp {$biaya}\n";
}

$daftarKurir = [new KurirReguler(), new KurirKilat(), new KurirKargo()];
foreach ($daftarKurir as $kurir) {
    prosesPengiriman($kurir, 2.5);
}
```

**Tebak dulu:** Berapa biaya `KurirKargo` untuk berat `2.5` kg?

**Jawaban:** `max(5.0, ceil(2.5))` = `5` kg. `5 × 6.000` = **Rp 30.000**.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase3/29-kurir-polymorphism/cli.php`. Perhatikan bahwa `prosesPengiriman()` tetap bekerja mulus meski nanti kamu menambahkan `KurirDrone` di masa depan.

---

## 7. Kesalahan Umum

1. **Mengubah tanda tangan (parameter) method saat override** (misal induk `hitungBiaya(float $kg)` diubah jadi `hitungBiaya()` tanpa parameter) -> `Fatal error: Declaration of ... must be compatible with ...`.
2. **Memakai `instanceof` atau `if ($kurir->nama() === ...)` di dalam `prosesPengiriman()`** -> ini menghancurkan tujuan polymorphism!
3. **Memberi type hint class anak** (`function proses(KurirKilat $k)`), sehingga `KurirReguler` ditolak.

---

## 8. Keamanan dan Keterkaitan

- **Keterkaitan:** Polymorphism adalah fondasi dari **Abstract Class** (Materi 30) dan **Interface** (Materi 31), serta dipakai di Laravel (misal driver storage: `local`, `s3`, dll. dipanggil dengan method `Storage::put()` yang sama).

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Penghitung Luas Bangun Datar** (`BangunDatar` -> `Persegi`, `Lingkaran`).

### Level 1 (Mudah)
Buat class induk `BangunDatar` dengan method `luas(): float` (return `0.0`).

### Level 2 (Sedang)
Buat `Persegi` (properti `$sisi`) dan `Lingkaran` (properti `$jariJari`, `M_PI * $r * $r`) yang mewarisi `BangunDatar` dan meng-override `luas()`.

### Level 3 (Menantang)
Buat fungsi `totalLuas(BangunDatar ...$daftar): float` (memakai variadic + type hint kelas induk) yang menjumlahkan luas semua bangun tanpa `if`/`switch`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 3: Loop `$daftar` dengan `foreach ($daftar as $b) { $total += $b->luas(); }`.

</details>

---

## 10. Cek Pemahaman

1. Apa arti **Polymorphism** dalam pemrograman berorientasi objek?
2. Bagaimana polymorphism menghilangkan `if/elseif` atau `switch` yang panjang?
3. Mengapa parameter fungsi `prosesPengiriman()` harus diberi type hint ke kelas induk `Kurir`, bukan `KurirKilat`?
4. Apa yang terjadi jika class anak mengubah jumlah parameter wajib saat meng-override method induk?
5. **Jelaskan dengan kata-katamu sendiri:** Keuntungan jangka panjang apa yang didapat saat menambah jenis kurir baru dengan pendekatan polymorphism?

---

## 11. Ringkasan Cepat

1. Polymorphism = satu pemanggilan method yang sama menghasilkan perilaku berbeda tergantung objeknya.
2. Pasang **type hint ke kelas induk** (atau interface) di parameter fungsi.
3. Menghapus `if`/`switch` bercabang-cabang saat menangani banyak variasi tipe.
4. Signature method anak harus kompatibel dengan method induk.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

class BangunDatar
{
    public function luas(): float { return 0.0; }
}

class Persegi extends BangunDatar
{
    public function __construct(private float $sisi) {}
    public function luas(): float { return $this->sisi * $this->sisi; }
}

class Lingkaran extends BangunDatar
{
    public function __construct(private float $r) {}
    public function luas(): float { return round(M_PI * $this->r * $this->r, 2); }
}

function totalLuas(BangunDatar ...$daftar): float
{
    $total = 0.0;
    foreach ($daftar as $b) {
        $total += $b->luas();
    }
    return $total;
}

echo "Total Luas: " . totalLuas(new Persegi(4), new Lingkaran(7)) . "\n";
```

</details>

---

**Materi berikutnya:** [30. Abstract Class](30-abstract-class.md)  
Kenapa urutannya begitu? Di Materi 29 tadi, class induk `Kurir` sebenarnya tidak masuk akal untuk dibuat objeknya langsung (`new Kurir()`). Dengan **Abstract Class**, kita bisa melarang induk di-`new` sekaligus **memaksa** semua anak mengimplementasikan method wajib!
