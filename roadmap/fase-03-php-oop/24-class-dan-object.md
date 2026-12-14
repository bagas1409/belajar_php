# 24. Class dan Object

> **Fase 3: PHP OOP (Object-Oriented Programming)**  
> **Versi acuan:** PHP 8.6.  
> **Prasyarat dari Fase 1 & 2:** Pastikan kamu sudah lancar membuat fungsi dengan `declare(strict_types=1);` dan type hint, menggunakan associative array, serta memahami perbedaan *pass by value* (array PHP disalin saat dioper).

---

## 1. Gambaran Besar

Selama Fase 1 dan 2, kita menyimpan data memakai *associative array* (misal `['nama' => 'Budi', 'poin' => 10]`) dan mengolahnya lewat fungsi-fungsi terpisah. Masalahnya, kalau aplikasinya makin besar, array tidak punya aturan baku—siapa saja bisa salah ketik nama key (`'nmaa'`), dan fungsi-fungsi jadi tersebar tanpa ikatan jelas dengan datanya. **Object-Oriented Programming (OOP)**—dimulai dari **Class** dan **Object**—menyatukan data dan fungsi yang mengolahnya ke dalam satu cetakan yang rapi, yang nanti menjadi fondasi utama saat kita memakai **Laravel**.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **mesin pencetak kartu anggota perpustakaan**:
- **`Class`** adalah **cetakan / desain kartu**-nya: di situ tertulis kolom apa saja yang wajib ada (Nomor Anggota, Nama, Status Aktif) dan tombol aksi apa yang bisa dilakukan kartu itu (misal mencetak info kartu). Cetakan ini bukan kartu fisik—kamu tidak bisa meminjam buku hanya dengan cetakannya.
- **`Object`** adalah **kartu fisik hasil cetakannya** yang dibuat memakai kata kunci `new`. Dari satu cetakan `KartuAnggota`, kamu bisa mencetak ribuan kartu berbeda untuk Ani, Budi, dan Citra!

| Bagian Analogi (Percetakan Kartu) | Bagian Teknis Aslinya |
| :--- | :--- |
| Desain / cetakan kartu | **`class KartuAnggota`** |
| Mencetak kartu baru dari desain | Kata kunci **`new KartuAnggota()`** |
| Kartu fisik milik Ani dan kartu fisik milik Budi | **Object** (`$kartuAni`, `$kartuBudi`) |
| Kata ganti "kartu yang sedang dipegang ini" | **`$this`** di dalam class |
| Membuat fotokopi kartu yang terpisah | Kata kunci **`clone`** |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di JavaScript | Di PHP | Status |
| :--- | :--- | :--- |
| Bisa langsung bikin object literal: `const kartu = { nama: 'Ani' }` | Di PHP tidak ada object literal seperti `{}`! Kamu harus buat `class` dulu lalu `new` (kecuali casting `(object) [...]` yang jarang dipakai) | **BERBEDA (Sangat khas PHP)** |
| `class Kartu { ... }` + `new Kartu()` | `class Kartu { ... }` + `new Kartu()` | **SAMA** |
| Mengakses properti/method: `kartu.nama` | Mengakses properti/method: **`$kartu->nama`** (pakai panah `->`, bukan titik!) | **BERBEDA sintaks** |
| Kata kunci `this.nama` di dalam class | **`$this->nama`** (wajib tanda `$` pada `this`, tanpa `$` pada `nama`!) | **BERBEDA sintaks (Sering typo!)** |
| Object dioper sebagai referensi (handle) | Di PHP: **Array disalin (nilai)**, sedangkan **Object dioper sebagai handle**! | **BERBEDA dari Array PHP, SAMA seperti Object JS** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Membuat `class` dan `object` dengan `new`

```php
<?php
declare(strict_types=1);

class KartuAnggota
{
    public string $nomor;
    public string $nama;
    public bool $aktif = true;

    public function info(): string
    {
        $status = $this->aktif ? 'Aktif' : 'Nonaktif';
        return "[{$this->nomor}] {$this->nama} - Status: $status";
    }
}

// Membuat 2 object berbeda dari 1 cetakan yang sama
$kartuAni = new KartuAnggota();
$kartuAni->nomor = 'LIB-001';
$kartuAni->nama = 'Ani Lestari';

$kartuBudi = new KartuAnggota();
$kartuBudi->nomor = 'LIB-002';
$kartuBudi->nama = 'Budi Santoso';
$kartuBudi->aktif = false;

echo $kartuAni->info() . "\n";
echo $kartuBudi->info() . "\n";
```

Output:
```text
[LIB-001] Ani Lestari - Status: Aktif
[LIB-002] Budi Santoso - Status: Nonaktif
```

Penjelasan bagian penting:
- `public string $nomor;` (hak akses `public` dibahas tuntas di Materi 27; untuk sekarang artinya bisa diakses dari luar class).
- `new KartuAnggota()` membuat satu object baru yang berdiri sendiri di memori.
- `$kartuAni->nomor` memakai tanda panah `->` (tanpa `$` di depan `nomor`!).
- `$this->nama` di dalam method `info()` merujuk pada properti milik **object yang sedang memanggil** method tersebut (`$kartuAni` saat `$kartuAni->info()`, `$kartuBudi` saat `$kartuBudi->info()`).

### B. Jebakan Penting: Object Dioper sebagai Handle (`clone` untuk Menyalin)

> [!IMPORTANT]
> **Catatan Jujur (Bagian ini memang sering bikin bingung!):**  
> Di Fase 1 & 2 kita belajar bahwa **array di PHP disalin** saat dioper (`$b = $a;` membuat dua array terpisah).  
> **Kebalikannya berlaku untuk Object!** Di PHP, variabel object sebenarnya hanya memegang **handle (penunjuk)** ke object aslinya di memori.  
> Jadi jika kamu menulis `$b = $a;`, kedua variabel menunjuk ke **object yang sama persis**. Mengubah `$b->nama` akan ikut mengubah `$a->nama`!

```php
<?php
declare(strict_types=1);

class Buku
{
    public string $judul = '';
}

$buku1 = new Buku();
$buku1->judul = 'Belajar PHP';

$buku2 = $buku1; // BUKAN menyalin! Keduanya menunjuk object yang sama
$buku2->judul = 'Belajar Laravel';

echo $buku1->judul . "\n"; // Belajar Laravel! ($buku1 ikut berubah!)

// Cara yang benar jika ingin menyalin object terpisah:
$buku3 = clone $buku1;
$buku3->judul = 'Belajar PostgreSQL';

echo $buku1->judul . "\n"; // Tetap "Belajar Laravel"
echo $buku3->judul . "\n"; // "Belajar PostgreSQL"
```

---

## 5. Studi Kasus Utama: Kartu Anggota Perpustakaan

Kamu membuat sistem kecil pencetak **Kartu Anggota Perpustakaan Kampus** yang memiliki class `KartuAnggota` dengan fitur perpanjangan status dan tampilan kartu HTML.

### Kode Lengkap (`fase3/24-kartu-perpustakaan/index.php`)

```php
<?php
declare(strict_types=1);

class KartuAnggota
{
    public string $nomor = '';
    public string $nama = '';
    public string $fakultas = '';
    public int $jumlahPinjam = 0;

    public function pinjamBuku(): void
    {
        $this->jumlahPinjam++;
    }

    public function ringkasan(): string
    {
        return "{$this->nama} ({$this->fakultas}) — Pinjam: {$this->jumlahPinjam} buku";
    }
}

$anggota1 = new KartuAnggota();
$anggota1->nomor = 'PERPUS-2026-01';
$anggota1->nama = 'Raka Pratama';
$anggota1->fakultas = 'Teknik Informatika';
$anggota1->pinjamBuku();
$anggota1->pinjamBuku();

$anggota2 = new KartuAnggota();
$anggota2->nomor = 'PERPUS-2026-02';
$anggota2->nama = 'Nadia Putri';
$anggota2->fakultas = 'Ekonomi';
$anggota2->pinjamBuku();

$daftarKartu = [$anggota1, $anggota2];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Anggota Perpustakaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen p-8">
    <div class="max-w-xl mx-auto space-y-4">
        <h1 class="text-xl font-bold text-slate-900">Kartu Anggota Perpustakaan</h1>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php foreach ($daftarKartu as $kartu): ?>
                <div class="bg-white rounded-2xl shadow p-5 border-l-4 border-indigo-600 space-y-2">
                    <span class="text-xs font-mono text-indigo-600 font-bold"><?= htmlspecialchars($kartu->nomor) ?></span>
                    <h2 class="text-lg font-bold text-slate-900"><?= htmlspecialchars($kartu->nama) ?></h2>
                    <p class="text-xs text-slate-500"><?= htmlspecialchars($kartu->fakultas) ?></p>
                    <p class="text-xs font-semibold pt-2 border-t text-slate-700">
                        <?= htmlspecialchars($kartu->ringkasan()) ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
```

Cara menjalankan: `php -S localhost:8000 -t fase3/24-kartu-perpustakaan`.

**Tebak dulu:** Berapa nilai `$anggota1->jumlahPinjam` dan `$anggota2->jumlahPinjam` saat ditampilkan di browser?

**Jawaban:** `$anggota1` memanggil `pinjamBuku()` 2 kali (`2`), sedangkan `$anggota2` memanggilnya 1 kali (`1`). Meskipun berasal dari class yang sama, data masing-masing object terpisah!

---

## 6. Cek di Browser / Terminal

- Gunakan `var_dump($anggota1)` untuk melihat struktur object di PHP—outputnya akan menampilkan nama class-nya: `object(KartuAnggota)#1 (4) { ... }`. Angka `#1` adalah ID handle object tersebut di memori!

---

## 7. Kesalahan Umum

### 1. Memakai Titik `.` Alih-alih Panah `->`
- **Kode salah:** `echo $anggota1.nama;`
- **Gejala:** PHP mengira `.` adalah penggabungan string dan error `Undefined constant "nama"`.
- **Versi benar:** `echo $anggota1->nama;`

### 2. Menulis `$this->$nama` (Ada `$` di Properti)
- **Kode salah:** `return $this->$nama;`
- **Gejala:** `Warning: Undefined variable $nama` (PHP mengira kamu mau akses properti dinamis!).
- **Versi benar:** `return $this->nama;` (`$` hanya di depan `this`).

### 3. Mengira `$b = $a;` Membuat Object Baru Terpisah
- **Gejala:** Mengubah `$b->nama` ikut merusak `$a->nama`.
- **Versi benar:** Gunakan `$b = clone $a;`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Memakai `class` dengan tipe properti (`string`, `int`) membantu mencegah data bertipe salah masuk ke object, jauh lebih aman daripada array bebas.
- **Keterkaitan:** Di Materi 25 (**Property dan Method**), kita akan memperdalam properti bertipe, `static`, class constant, `readonly`, dan *method chaining*—yang nanti dipakai langsung di Eloquent Model Laravel!

---

## 9. Latihan Bertingkat

**Kasus Baru:** **Tiket Konser Musik**.

### Level 1 (Mudah)
Buat class `TiketKonser` dengan properti `public string $kode`, `public string $pemilik`, dan `public string $kategori` (`'VIP'`/`'Reguler'`). Buat 1 object `$tiket1` dan cetak propertinya di terminal.

### Level 2 (Sedang)
Tambahkan properti `public bool $sudahMasuk = false;` dan method `checkin(): void` yang mengubah `$this->sudahMasuk = true;`, serta method `status(): string` yang mengembalikan `"Sudah Check-in"` atau `"Belum Check-in"`.

### Level 3 (Menantang)
Buat `$tiket2 = clone $tiket1;`, ubah `$tiket2->pemilik` menjadi nama lain dan panggil `$tiket2->checkin()`. Buktikan dengan `echo` bahwa `$tiket1` tetap memiliki pemilik awal dan status `"Belum Check-in"`.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 2: Di dalam `checkin()`, tulis `$this->sudahMasuk = true;`.
- Level 3: Pastikan `clone` dilakukan sebelum memanggil `$tiket2->checkin()`.

</details>

---

## 10. Cek Pemahaman

1. Apa perbedaan antara `class` dan `object`?
2. Apa fungsi kata kunci `$this` di dalam method sebuah class?
3. Mengapa `$this->$nama` (pakai dua `$`) salah di PHP?
4. Apa perbedaan perilaku saat kamu menyalin **array** (`$b = $a`) dibanding menyalin **object** (`$b = $a`) di PHP?
5. **Jelaskan dengan kata-katamu sendiri:** Kapan kita butuh kata kunci `clone` pada object?

---

## 11. Ringkasan Cepat

1. `class` adalah cetakan; `object` adalah hasil cetakannya (`new NamaClass()`).
2. Akses properti & method object memakai panah `->` (`$obj->prop`, `$obj->method()`).
3. Di dalam class, `$this->prop` merujuk ke object yang sedang aktif.
4. Tidak ada object literal `{}` seperti di JS; di PHP selalu lewat `class` + `new`.
5. Object dioper sebagai **handle** (berbeda dari array yang disalin nilainya).
6. Gunakan `clone $obj` jika butuh salinan object yang terpisah.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

```php
<?php
declare(strict_types=1);

class TiketKonser
{
    public string $kode = '';
    public string $pemilik = '';
    public string $kategori = 'Reguler';
    public bool $sudahMasuk = false;

    public function checkin(): void
    {
        $this->sudahMasuk = true;
    }

    public function status(): string
    {
        return $this->sudahMasuk ? 'Sudah Check-in' : 'Belum Check-in';
    }
}

$tiket1 = new TiketKonser();
$tiket1->kode = 'KNS-01';
$tiket1->pemilik = 'Andi';
$tiket1->kategori = 'VIP';

$tiket2 = clone $tiket1;
$tiket2->pemilik = 'Budi';
$tiket2->checkin();

echo "{$tiket1->pemilik}: {$tiket1->status()}\n"; // Andi: Belum Check-in
echo "{$tiket2->pemilik}: {$tiket2->status()}\n"; // Budi: Sudah Check-in
```

</details>

---

**Materi berikutnya:** [25. Property dan Method](25-property-dan-method.md)  
Kenapa urutannya begitu? Setelah kenal konsep dasar `class` dan `object`, sekarang kita akan mempelajari fitur modern pada property dan method—seperti `static`, `const`, `readonly`, dan *method chaining*.

Ketik **"lanjut"** jika kamu siap masuk ke Materi 25!
