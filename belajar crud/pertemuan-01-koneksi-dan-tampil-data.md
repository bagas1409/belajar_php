# Pertemuan 1: Koneksi PostgreSQL & Tampil Data (Read)

> **Bobot Pertemuan:** 15% — Membangun fondasi agar PHP bisa "bicara" ke PostgreSQL lalu menampilkan isinya ke tabel HTML.  
> **File proyekmu:** [koneksi.php](../php/login/koneksi.php) & [dashboard.php](../php/login/dashboard.php)

---

## 1. Gambaran Besar

Selama ini di HTML biasa, data di dalam tabel harus kamu ketik manual satu per satu (`<tr><td>Bagas</td></tr>`). Kalau datanya ada 500 mahasiswa, tidak mungkin diketik manual! Database PostgreSQL menyimpan 500 data itu dengan rapi, tetapi PostgreSQL dan PHP adalah **dua program yang berbeda**. Tanpa paham cara menghubungkan keduanya dan cara membuka hasil kiriman PostgreSQL di PHP, kamu akan bingung saat melihat `var_dump($result)` cuma mencetak tulisan aneh `object(PgSql\Result)` atau error *Undefined variable `$conn`*.

---

## 2. Analogi Dunia Nyata

Bayangkan **restoran**:
- **PostgreSQL** adalah **gudang bahan makanan** di belakang.
- **PHP (`dashboard.php`)** adalah **koki** yang mau memasak tampilan tabel HTML.
- **`koneksi.php`** adalah **lorong penghubung + kurir** (`function query()`).

Koki tidak bisa langsung teriak dari dapur tanpa kurir. Koki harus membuka pintu penghubung dulu (`pg_connect`), menyuruh kurir membawa surat pesanan (`pg_query`), lalu kurir menerima **kotak kardus tertutup** (`$result`). Koki belum bisa langsung memakan kardusnya—ia harus **membuka kardus satu per satu** (`pg_fetch_assoc`) dan menaruh isinya ke piring (`$tabels[]`) sebelum disajikan ke meja pelanggan (`<table>` HTML).

| Bagian Analogi (Restoran) | Kode Aslinya di PHP |
| :--- | :--- |
| Membuka pintu lorong ke gudang PostgreSQL | `$conn = pg_connect("...");` |
| Memanggil kurir dari file lain | `require __DIR__ . '/koneksi.php';` |
| Mengirim surat pesanan SQL | `$result = pg_query($conn, $query);` |
| Kotak kardus tertutup dari gudang | `$result` (`object(PgSql\Result)`) |
| Membuka kardus per 1 baris mahasiswa | `pg_fetch_assoc($result)` |
| Piring saji berisi semua mahasiswa | `$tabels[] = $tabel;` → `return $tabels;` |

---

## 3. Perjalanan Request (Saat Buka `dashboard.php`)

```text
[Browser: buka http://localhost:8000/login/dashboard.php]
   │
   ▼
[dashboard.php] ──(1. require 'koneksi.php')──▶ [pg_connect() buka koneksi ke DB students]
   │
   ├──(2. Panggil query("SELECT * FROM mahasiswa"))
   │       └──▶ [PostgreSQL jalankan SELECT] ──▶ [Balikkan $result (kotak tertutup)]
   │       └──▶ [while pg_fetch_assoc() bongkar semua baris jadi array $tabels]
   │
   └──(3. foreach ($mahasiswa as $tabel) merakit <tr><td>...</td></tr>)
           │
           ▼
[Browser menerima HTML tabel lengkap dan menampilkannya]
```

---

## 4. Bedah Kode Baris per Baris ("Ini Kode Apaan?")

### A. Isi `koneksi.php` (Bagian Read)

```php
<?php

$conn = pg_connect("host=localhost port=5432 dbname=students user=postgres password=bagas");

function query($query)
{
    global $conn;
    $result = pg_query($conn, $query);
    $tabels = [];

    while ($tabel = pg_fetch_assoc($result)) {
        $tabels[] = $tabel;
    }

    return $tabels;
}
```

Mari bedah **setiap barisnya**:
- **`$conn = pg_connect("...");`**  
  Artinya: "Hai PHP, sambungkan aku ke PostgreSQL di komputer ini (`localhost`), pintu port `5432`, masuk ke database `students`, pakai akun `postgres` dengan sandi `bagas`." Hasil sambungan ini disimpan di variabel `$conn`.
- **`function query($query)`**  
  Kita membuat mesin pembantu bernama `query` agar nanti di file mana pun (`dashboard.php`, `ubah.php`, dll.) tinggal memanggil `query("SELECT ...")` tanpa menulis ulang `while` berkali-kali.
- **`global $conn;`**  
  **Kenapa ini wajib?** Di PHP, variabel di dalam `function` terisolasi dari variabel di luar `function`! Karena `$conn` dibuat di **luar** fungsi (baris 3), `function query()` tidak bisa melihat `$conn` kecuali kita tulis `global $conn;`. *(Tanpa baris ini, muncul error: Undefined variable `$conn`!)*
- **`$result = pg_query($conn, $query);`**  
  Mengirim perintah SQL (`$query`) melewati sambungan `$conn` ke PostgreSQL. Isinya bukan array mahasiswa, melainkan **objek hasil mentah** (`PgSql\Result`)—ibarat kotak paket yang belum dibuka.
- **`$tabels = [];`**  
  Menyiapkan **keranjang array kosong** untuk menampung semua baris mahasiswa. *(Wajib dibuat di atas `while` supaya kalau tabel masih kosong, fungsi tetap mengembalikan array kosong `[]`, bukan error!)*
- **`while ($tabel = pg_fetch_assoc($result))`**  
  Ini bagian yang sering bikin bingung! Artinya: *"Ambil **1 baris** dari `$result` dalam bentuk array asosiatif (pakai nama kolom seperti `'nama'`, `'npm'`), simpan ke `$tabel`. Selama masih ada barisnya, ulangi terus! Kalau barisnya sudah habis, `pg_fetch_assoc` menghasilkan `false` dan `while` otomatis berhenti."*
- **`$tabels[] = $tabel;`**  
  Tanda `[]` kosong di belakang `$tabels` artinya **"masukkan ke urutan paling belakang"**. Jadi baris 1 masuk ke `$tabels[0]`, baris 2 ke `$tabels[1]`, dst.
- **`return $tabels;`**  
  Mengirimkan keranjang `$tabels` yang sudah penuh keluar dari fungsi ke pemanggilnya.

### B. Isi `dashboard.php`

```php
<?php
require __DIR__ . '/koneksi.php';
$mahasiswa = query("SELECT * FROM mahasiswa ORDER BY id ASC");
?>
```
- **`require __DIR__ . '/koneksi.php';`**: Memuat file `koneksi.php` yang berada di folder yang **sama persis** dengan `dashboard.php` (`__DIR__` = alamat folder file ini). Kalau salah nama file, `require` langsung menghentikan halaman.
- **`$mahasiswa = query("...");`**: Memanggil fungsi `query()` tadi; hasil `return $tabels` masuk ke `$mahasiswa`.

Lalu di dalam `<tbody>` HTML:
```php
<?php $i = 1; ?>
<?php foreach ($mahasiswa as $tabel) : ?>
    <tr class="hover:bg-slate-50">
        <td class="px-4 py-3"><?= $i; ?></td>
        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($tabel["nama"]) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($tabel["npm"]) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($tabel["prodi"]) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($tabel["fakultas"]) ?></td>
        <td class="px-4 py-3 flex gap-2">
            <a href="ubah.php?id=<?= (int) $tabel['id'] ?>" class="text-indigo-600 hover:underline font-medium">Edit</a>
            <a href="hapus.php?id=<?= (int) $tabel['id'] ?>" class="text-red-600 hover:underline font-medium">Hapus</a>
        </td>
    </tr>
    <?php $i++; ?>
<?php endforeach; ?>
```
- **`$i = 1;` & `$i++;`**: Supaya kolom `No` selalu urut `1, 2, 3...` rapi di layar (meskipun `id` di database sudah loncat-loncat karena pernah ada yang dihapus!).
- **`<?= ... ?>`**: Singkatan dari `<?php echo ...; ?>` untuk mencetak nilai ke HTML.
- **`htmlspecialchars(...)`**: Pengaman supaya kalau ada data nama berisi `<script>`, browser menampilkannya sebagai teks biasa, bukan kode jalan (**anti-XSS**).

---

## 5. Tebak Dulu!

1. Apa yang tampil di browser kalau kamu langsung menulis `echo $mahasiswa;`?
2. Kalau di database ada data dengan `id` 1, 2, lalu `id` 2 dihapus, angka berapa yang tampil di kolom **`No`** untuk mahasiswa `id` 3?

**Jawaban:**
1. Error/Warning `Array to string conversion` dan hanya mencetak tulisan `Array`, karena `$mahasiswa` adalah array bersarang—harus dibuka dengan `foreach`.
2. Tetap angka **`2`**, karena kolom `No` memakai `$i` yang dihitung mulai dari `1`, bukan memakai `$tabel['id']`.

---

## 6. Kesalahan Umum Pertemuan 1

1. **Lupa `global $conn;` di dalam `function query()`** → Error `Undefined variable $conn`.
2. **Typo nama variabel penampung** (`$tables = []` di atas, tapi `$tabels[] = $tabel` di bawah) → Jika tabel kosong, muncul error `Undefined variable $tabels` saat `return`.
3. **Lupa titik koma `;` setelah `global $conn;` atau `return $tabels;`** → `Parse error: syntax error, unexpected identifier ...`.
4. **Salah nama file di `require`** (misal `require 'pg.php';` padahal filenya `koneksi.php`) → `Fatal error: Failed opening required ...`.

---

## 7. Latihan & Cek Pemahaman

**Cek Pemahaman:**
1. Apa bedanya `$result` (hasil `pg_query`) dengan `$tabels` (hasil `while pg_fetch_assoc`)?
2. Mengapa `return $tabels;` wajib ada di akhir `function query()`?
3. Mengapa kolom `No` sebaiknya pakai `$i` daripada `$tabel['id']`?

**Latihan Praktik:**
1. Buka `dashboard.php`, tambahkan `ORDER BY id ASC` di query `SELECT * FROM mahasiswa ORDER BY id ASC` supaya setelah edit data urutannya tidak lompat ke paling bawah.
2. Coba pasang `var_dump($mahasiswa); die;` tepat di bawah baris `$mahasiswa = query(...)`, refresh browser, amati bentuk array-nya, lalu hapus lagi.
