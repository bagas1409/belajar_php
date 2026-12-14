# 15. Scope (Jangkauan Variabel)

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/language.variables.scope.php](https://www.php.net/manual/en/language.variables.scope.php)

---

## 1. Gambaran Besar

Jika kamu datang dari JavaScript, kamu pasti kaget saat menulis variabel di luar fungsi lalu mencoba membacanya di dalam fungsi PHP—ternyata PHP bilang variabel itu *Undefined*! Ini bukan bug, melainkan aturan **scope** (jangkauan variabel) di PHP yang sengaja mengisolasi fungsi agar variabel luar tidak berubah diam-diam. Kalau kamu tidak paham cara kerja scope lokal, `static`, closure `use`, dan arrow function, kamu akan sering tergoda memakai kata kunci `global` yang justru membuat kode berantakan dan sulit dilacak bug-nya.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **gedung perkantoran**:
- **Variabel Global**: papan pengumuman di lobi utama.
- **Fungsi (Scope Lokal)**: ruang rapat tertutup dengan kaca satu arah—orang di dalam ruang rapat **tidak otomatis bisa melihat** papan pengumuman di lobi, kecuali ada kurir yang membawakan salinan dokumennya masuk (**parameter** atau `use`).
- **`static` variable**: catatan kecil yang ditempel di meja dalam ruang rapat itu; meskipun rapat bubar dan dimulai lagi, catatan itu masih ada di meja yang sama.

| Bagian Analogi (Kantor) | Bagian Teknis Aslinya |
| :--- | :--- |
| Papan pengumuman di lobi | **Global scope** (variabel di luar fungsi) |
| Ruang rapat tertutup | **Local scope** (variabel di dalam fungsi) |
| Kurir pembawa dokumen ke ruang rapat | **Parameter fungsi** atau `use ($var)` pada closure |
| Catatan yang tetap tersimpan antar-rapat | **`static` variable** di dalam fungsi |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| Fungsi biasa bisa langsung membaca variabel luar (*lexical scope*) | Fungsi biasa **TIDAK bisa** melihat variabel luar secara otomatis | **BERBEDA (Jebakan besar!)** |
| Blok `if (...) { let x = 1; }` punya block scope sendiri | `if` dan `for` di PHP **tidak membuat scope baru** (variabel tetap hidup setelah blok selesai) | **BERBEDA** |
| Closure otomatis menangkap variabel luar | Fungsi anonim `function ()` butuh **`use ($var)`**; hanya arrow function `fn() =>` yang otomatis | **BERBEDA** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Scope Lokal vs Global

```php
<?php
declare(strict_types=1);

$pajak = 0.11; // Global scope

function hitungTotal(int $harga): float
{
    // return $harga * (1 + $pajak); // ERROR: Undefined variable $pajak!
    return (float) $harga;
}
```

Cara yang benar dan bersih adalah **mengirimkannya lewat parameter**: `hitungTotal(int $harga, float $pajak)`.

### B. Kata Kunci `global` dan `$GLOBALS` (Kenapa Dihindari)

PHP sebenarnya punya cara memaksa fungsi membaca variabel global dengan `global $pajak;` atau `$GLOBALS['pajak']`. **Hindari keduanya!** Kenapa? Karena siapa pun yang memanggil fungsi itu tidak tahu kalau fungsi diam-diam bergantung pada (atau bahkan mengubah) variabel luar. Kode jadi sulit diuji dan penuh efek samping tersembunyi.

### C. `static` Variable di Dalam Fungsi

Variabel lokal biasa langsung hancur begitu fungsi selesai dijalankan. Jika diberi kata kunci `static`, nilainya **diingat** untuk pemanggilan berikutnya di dalam request yang sama.

```php
<?php
declare(strict_types=1);

function hitungPengunjung(): int
{
    static $jumlah = 0; // Hanya diinisialisasi 1x saat pertama dipanggil
    $jumlah++;
    return $jumlah;
}

echo hitungPengunjung() . "\n"; // 1
echo hitungPengunjung() . "\n"; // 2
echo hitungPengunjung() . "\n"; // 3
```

### D. Closure dengan `use ($var)` vs Arrow Function `fn() =>`

Saat memakai fungsi anonim (misal di `array_map`):
- **Closure (`function () use ($var)`):** harus menyebut variabel luar di dalam `use (...)`. Secara default disalin *by value*; tambahkan `&` (`use (&$var)`) jika ingin mengubah variabel aslinya.
- **Arrow function (`fn() =>`):** otomatis menangkap variabel luar *by value* (hanya baca, tidak bisa mengubah variabel asli di luar).

```php
<?php
declare(strict_types=1);

$diskon = 0.2;
$harga = [100_000, 200_000];

// Pakai closure + use
$hasil1 = array_map(function (int $h) use ($diskon): float {
    return $h * (1 - $diskon);
}, $harga);

// Pakai arrow function (otomatis tangkap $diskon)
$hasil2 = array_map(fn(int $h): float => $h * (1 - $diskon), $harga);
```

---

## 5. Studi Kasus Utama: Penghitung Pengunjung & Keranjang Belanja

Kamu membuat simulasi sistem **penghitung antrean pengunjung** dan **keranjang belanja** di CLI:
- `catatPengunjung()` memakai `static` untuk menghitung urutan pengunjung dalam satu eksekusi.
- Fungsi `tambahKeKeranjang()` mengembalikan array keranjang baru (tanpa `global`), dan fungsi hitung diskon memakai closure `use ($persenDiskon)`.

### Kode Lengkap (`fase2/15-scope-keranjang/cli.php`)

```php
<?php
declare(strict_types=1);

function catatPengunjung(string $nama): string
{
    static $urutan = 0;
    $urutan++;
    return "Pengunjung #$urutan: $nama";
}

function tambahKeKeranjang(array $keranjang, string $produk, int $harga): array
{
    $keranjang[] = ['produk' => $produk, 'harga' => $harga];
    return $keranjang;
}

echo catatPengunjung("Andi") . "\n";
echo catatPengunjung("Budi") . "\n\n";

$keranjang = [];
$keranjang = tambahKeKeranjang($keranjang, "Kopi Arabika", 45_000);
$keranjang = tambahKeKeranjang($keranjang, "Mug Keramik", 60_000);

$persenDiskon = 10;
$hargaSetelahDiskon = array_map(
    function (array $item) use ($persenDiskon): array {
        $potongan = (int) ($item['harga'] * ($persenDiskon / 100));
        return [
            'produk' => $item['produk'],
            'akhir'  => $item['harga'] - $potongan,
        ];
    },
    $keranjang
);

foreach ($hargaSetelahDiskon as $baris) {
    echo "- {$baris['produk']}: Rp " . number_format($baris['akhir'], 0, ',', '.') . "\n";
}
```

**Tebak dulu:** Apa nomor urut `Budi` dan berapa harga akhir `Mug Keramik`?

**Jawaban:** `Pengunjung #2: Budi` (karena `$urutan` bertipe `static`), dan `Mug Keramik` menjadi `60.000 - 6.000` = **Rp 54.000**.

---

## 6. Cek di Browser / Terminal

- Jalankan `php fase2/15-scope-keranjang/cli.php`.
- Catatan penting: pada mode web, `static` hanya bertahan selama **1 request HTTP** berlangsung. Jika halaman di-refresh, semua variabel (termasuk `static`) direset dari nol lagi—untuk menyimpan antar-request nanti kita pakai `$_SESSION` atau database.

---

## 7. Kesalahan Umum

### 1. Lupa `use ($var)` pada Closure Biasa
- **Kode salah:**
  ```php
  $pajak = 0.1;
  $fn = function ($x) { return $x * $pajak; }; // Warning: Undefined variable $pajak
  ```
- **Versi benar:** `function ($x) use ($pajak) { ... }` atau pakai `fn($x) => $x * $pajak`.

### 2. Mengira `use ($var)` Mengubah Variabel Luar
- **Kode salah:**
  ```php
  $total = 0;
  $tambah = function ($n) use ($total) { $total += $n; };
  $tambah(10);
  echo $total; // Tetap 0!
  ```
- **Versi benar:** Tambahkan `&` (`use (&$total)`), atau lebih baik gunakan `return` / `array_reduce`.

### 3. Mengira Variabel di Dalam `if` Tidak Terbaca di Luar `if`
- **Catatan:** Berbeda dengan `let`/`const` di JS, variabel yang dibuat di dalam `if` atau `foreach` PHP **tetap ada** setelah blok `if`/`foreach` selesai.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Menghindari `global` mencegah bug tak terduga di mana satu bagian kode diam-diam merusak data autentikasi atau hak akses di bagian lain.
- **Keterkaitan:** Pemahaman scope ini penting untuk Materi 16 (`include`/`require`), karena file yang di-`include` di dalam fungsi akan mewarisi scope fungsi tersebut!

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Penghitung kupon undian** dan **kalkulator pajak restoran**.

### Level 1 (Mudah)
Buat fungsi `ambilNomorUndian(): int` menggunakan `static` sehingga setiap dipanggil mengembalikan `101`, `102`, `103`, dst.

### Level 2 (Sedang)
Diberikan `$tarifPajak = 0.10;` dan `$menu = [25000, 40000]`. Gunakan closure `function ($harga) use ($tarifPajak)` di dalam `array_map` untuk menghitung harga setelah pajak.

### Level 3 (Menantang)
Ubah Level 2 dengan menambahkan fungsi `hitungTotalDenganLog(array $daftarHarga, float $pajak): int` yang di dalamnya memakai `array_reduce` atau closure `use` untuk menjumlahkan harga + pajak tanpa menyentuh variabel global sama sekali.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `static $nomor = 100; $nomor++; return $nomor;`.
- Level 3: Kirim `$pajak` sebagai parameter fungsi, lalu teruskan ke closure dengan `use ($pajak)`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa fungsi biasa di PHP tidak bisa langsung membaca variabel yang dideklarasikan di luar fungsi?
2. Mengapa penggunaan kata kunci `global` dan `$GLOBALS` sebaiknya dihindari?
3. Apa perbedaan `use ($x)` dan `use (&$x)` pada closure?
4. Mengapa `static $count = 0;` di dalam fungsi tidak mereset `$count` kembali ke `0` pada pemanggilan kedua?
5. **Jelaskan dengan kata-katamu sendiri:** Apa perbedaan utama antara scope variabel di JavaScript dan di PHP?

---

## 11. Ringkasan Cepat

1. Variabel di dalam fungsi bersifat **lokal** dan terisolasi dari luar.
2. Kirim data luar lewat **parameter**, hindari `global` dan `$GLOBALS`.
3. `static $x` di dalam fungsi menyimpan nilainya antar-pemanggilan dalam satu eksekusi.
4. Closure `function ()` butuh `use ($var)` untuk membaca variabel luar.
5. Arrow function `fn() =>` menangkap variabel luar secara otomatis (*by value*).
6. Blok `if` dan `foreach` tidak menciptakan scope baru di PHP.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1
```php
<?php
declare(strict_types=1);

function ambilNomorUndian(): int
{
    static $nomor = 100;
    $nomor++;
    return $nomor;
}

echo ambilNomorUndian() . "\n"; // 101
echo ambilNomorUndian() . "\n"; // 102
```

### Level 2
```php
<?php
declare(strict_types=1);

$tarifPajak = 0.10;
$menu = [25_000, 40_000];

$hasil = array_map(function (int $harga) use ($tarifPajak): int {
    return (int) ($harga * (1 + $tarifPajak));
}, $menu);

print_r($hasil);
```

### Level 3
```php
<?php
declare(strict_types=1);

function hitungTotalDenganLog(array $daftarHarga, float $pajak): int
{
    $total = array_reduce(
        $daftarHarga,
        function (int $acc, int $harga) use ($pajak): int {
            return $acc + (int) ($harga * (1 + $pajak));
        },
        0
    );
    return $total;
}

echo "Total: Rp " . hitungTotalDenganLog([25_000, 40_000], 0.10) . "\n"; // 71500
```

</details>

---

**Materi berikutnya:** [16. Include dan Require](16-include-dan-require.md)  
Kenapa urutannya begitu? Setelah paham scope variabel, sekarang kita belajar memecah satu file raksasa menjadi banyak file rapi (`header.php`, `footer.php`, `functions.php`) dan menggabungkannya dengan aman.
