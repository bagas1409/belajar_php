# 19. Validasi Input

> **Fase 2: PHP Intermediate**  
> **Versi acuan:** PHP 8.6.  
> Dokumentasi resmi: [php.net/manual/en/filter.filters.validate.php](https://www.php.net/manual/en/filter.filters.validate.php)

---

## 1. Gambaran Besar

Banyak pemula mengira menambahkan atribut `required` atau `type="email"` di HTML sudah cukup untuk menjaga data tetap bersih. Padahal siapa saja bisa membuka DevTools di browser, menghapus atribut `required`, atau mengirim request langsung lewat Postman/cURL dengan data ngawur! Karena itu, **validasi di sisi server wajib hukumnya**. Di materi ini kita juga membedakan tiga konsep yang paling sering tertukar—**validasi, sanitasi, dan escaping**—lalu membuat fungsi validasi per kolom yang rapi.

---

## 2. Analogi Dunia Nyata

Bayangkan **satpam pendaftaran seminar di pintu masuk gedung**:
- **Validasi**: satpam mengecek apakah formulir pendaftarannya sah—nama tidak kosong, format email benar, dan paket yang dipilih memang ada di daftar resmi (**whitelist**). Kalau tidak sah, ditolak dengan alasan jelas.
- **Sanitasi**: satpam membersihkan debu atau spasi berlebih di pinggir kertas (`trim`).
- **Escaping**: saat daftar peserta dipajang di papan pengumuman (HTML), tulisan mereka dibingkai kaca pelindung (`htmlspecialchars`) agar tidak ada coretan yang merusak papan.

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Cek kelayakan & tolak jika salah | **Validasi** (`filter_var`, `mb_strlen`, `in_array`) |
| Bersihkan data sebelum diproses | **Sanitasi** (`trim`, casting `(int)`) |
| Amankan data saat dicetak ke HTML | **Escaping** (`htmlspecialchars`) |
| Daftar pilihan resmi yang diperbolehkan | **Whitelist** (`in_array($pilihan, $daftarSah, true)`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di HTML / JavaScript (Client) | Di PHP (Server) | Status |
| :--- | :--- | :--- |
| `<input required type="email">` | `if ($email === '')` + `filter_var($email, FILTER_VALIDATE_EMAIL)` | **Client hanya kenyamanan; Server WAJIB** |
| `<select>` membatasi pilihan di UI | Penyerang bisa kirim nilai palsu lewat DevTools -> wajib cek **`in_array(..., true)`** | **BERBEDA (Jebakan keamanan!)** |
| Regex JS `/^[a-z0-9]+$/i` | `preg_match('/^[a-z0-9]+$/i', $kode)` | **SAMA konsepnya** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Tiga Hal Berbeda yang Sering Tertukar

1. **Validasi:** Memeriksa apakah data memenuhi syarat (*ya/tidak*). Contoh: apakah email valid? Apakah usia minimal 17? Jika gagal -> tolak dan beri pesan error!
2. **Sanitasi:** Membersihkan/mengubah data agar rapi sebelum diproses, misal `trim()` membuang spasi di awal/akhir. *(Jangan membuang karakter diam-diam pada password atau teks bebas sampai merusak maksud user—validasi lebih utama daripada sanitasi berlebihan.)*
3. **Escaping:** Mengamankan data **tepat saat ditampilkan** ke konteks tertentu, misalnya `htmlspecialchars()` saat mencetak ke HTML agar tidak jadi XSS.

### B. Alat Validasi Bawaan PHP

```php
<?php
declare(strict_types=1);

$email = trim('  budi@kampus.ac.id  ');
$usia  = '21';
$url   = 'https://contoh.com';

// 1. Validasi Email, Int, URL dengan filter_var()
$emailValid = filter_var($email, FILTER_VALIDATE_EMAIL); // string jika valid, false jika gagal
$usiaValid  = filter_var($usia, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 17, 'max_range' => 99],
]);
$urlValid   = filter_var($url, FILTER_VALIDATE_URL);

// 2. Panjang teks dengan mb_strlen()
$nama = 'Raka';
if (mb_strlen($nama) < 3 || mb_strlen($nama) > 50) {
    // Error panjang nama
}

// 3. Regex sederhana dengan preg_match() (misal nomor HP hanya angka 10-14 digit)
$hp = '081234567890';
$hpValid = preg_match('/^[0-9]{10,14}$/', $hp) === 1;

// 4. Whitelist untuk Select / Radio
$tiketValid = ['Reguler', 'VIP'];
$pilihan = 'VIP';
$isPilihanSah = in_array($pilihan, $tiketValid, true);
```

### C. Menyimpan Error per Kolom (`$errors['kolom']`)

Daripada hanya satu pesan error umum, simpan error di associative array `$errors` agar pesan muncul tepat di bawah input yang salah:

```php
$errors = [];
if ($nama === '') {
    $errors['nama'] = 'Nama wajib diisi.';
}
if ($emailValid === false) {
    $errors['email'] = 'Format email tidak valid.';
}
// Jika count($errors) === 0, berarti semua input sah!
```

---

## 5. Studi Kasus Utama: Pendaftaran Seminar

Kamu membuat formulir **Pendaftaran Seminar Nasional** dengan fungsi validasi yang terpisah agar bersih dan bisa dipakai ulang:
- `nama`: wajib, panjang 3–60 karakter.
- `email`: wajib, format email valid.
- `hp`: wajib, 10–14 digit angka.
- `sesi`: wajib ada di whitelist `['Pagi', 'Siang', 'Full Day']`.

### Kode Lengkap (`fase2/19-validasi-seminar/index.php`)

```php
<?php
declare(strict_types=1);

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function validasiPendaftaran(array $input): array
{
    $errors = [];
    $data = [
        'nama'  => trim((string) ($input['nama'] ?? '')),
        'email' => trim((string) ($input['email'] ?? '')),
        'hp'    => trim((string) ($input['hp'] ?? '')),
        'sesi'  => (string) ($input['sesi'] ?? ''),
    ];

    if (mb_strlen($data['nama']) < 3 || mb_strlen($data['nama']) > 60) {
        $errors['nama'] = 'Nama harus antara 3 sampai 60 karakter.';
    }

    if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }

    if (preg_match('/^[0-9]{10,14}$/', $data['hp']) !== 1) {
        $errors['hp'] = 'Nomor HP harus berupa 10–14 digit angka.';
    }

    $sesiSah = ['Pagi', 'Siang', 'Full Day'];
    if (!in_array($data['sesi'], $sesiSah, true)) {
        $errors['sesi'] = 'Pilihan sesi tidak valid.';
    }

    return ['data' => $data, 'errors' => $errors];
}

$data = ['nama' => '', 'email' => '', 'hp' => '', 'sesi' => 'Pagi'];
$errors = [];
$sukses = ($_GET['sukses'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hasil = validasiPendaftaran($_POST);
    $data = $hasil['data'];
    $errors = $hasil['errors'];

    if (count($errors) === 0) {
        header('Location: index.php?sukses=1&nama=' . urlencode($data['nama']));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pendaftaran Seminar</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6">
    <div class="bg-white max-w-md w-full rounded-2xl shadow p-6 space-y-5">
        <h1 class="text-xl font-bold text-slate-900">Pendaftaran Seminar IT</h1>

        <?php if ($sukses): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl text-sm">
                Pendaftaran atas nama <strong><?= e($_GET['nama'] ?? '') ?></strong> berhasil!
            </div>
        <?php endif; ?>

        <form method="POST" novalidate class="space-y-4 text-sm">
            <div>
                <label class="block font-medium mb-1">Nama Lengkap</label>
                <input type="text" name="nama" value="<?= e($data['nama']) ?>" class="w-full border rounded-lg px-3 py-2 <?= isset($errors['nama']) ? 'border-red-500' : '' ?>">
                <?php if (isset($errors['nama'])): ?>
                    <p class="text-red-600 text-xs mt-1"><?= e($errors['nama']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block font-medium mb-1">Email</label>
                <input type="email" name="email" value="<?= e($data['email']) ?>" class="w-full border rounded-lg px-3 py-2 <?= isset($errors['email']) ? 'border-red-500' : '' ?>">
                <?php if (isset($errors['email'])): ?>
                    <p class="text-red-600 text-xs mt-1"><?= e($errors['email']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block font-medium mb-1">No. HP (Angka saja)</label>
                <input type="text" name="hp" value="<?= e($data['hp']) ?>" class="w-full border rounded-lg px-3 py-2 <?= isset($errors['hp']) ? 'border-red-500' : '' ?>">
                <?php if (isset($errors['hp'])): ?>
                    <p class="text-red-600 text-xs mt-1"><?= e($errors['hp']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block font-medium mb-1">Pilihan Sesi</label>
                <select name="sesi" class="w-full border rounded-lg px-3 py-2">
                    <?php foreach (['Pagi', 'Siang', 'Full Day'] as $opsi): ?>
                        <option value="<?= $opsi ?>" <?= $data['sesi'] === $opsi ? 'selected' : '' ?>><?= $opsi ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['sesi'])): ?>
                    <p class="text-red-600 text-xs mt-1"><?= e($errors['sesi']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="w-full bg-indigo-600 text-white py-2.5 rounded-lg font-semibold">
                Daftar Seminar
            </button>
        </form>
    </div>
</body>
</html>
```

*(Perhatikan atribut `novalidate` pada `<form>`: kita memasangnya sementara agar bisa menguji validasi server PHP secara langsung tanpa dicegat popup HTML5 browser.)*

**Tebak dulu:** Jika seseorang membuka DevTools browser lalu mengubah `<option value="Pagi">` menjadi `<option value="Gratis">` dan mengirim form, apa yang dilakukan fungsi `validasiPendaftaran()`?

**Jawaban:** Karena ada pengecekan **whitelist** `in_array($data['sesi'], ['Pagi', 'Siang', 'Full Day'], true)`, nilai `'Gratis'` langsung ditolak dengan error `'Pilihan sesi tidak valid.'`!

---

## 6. Cek di Browser / Terminal

- Jalankan `php -S localhost:8000 -t fase2/19-validasi-seminar`.
- Uji skenario salah: kosongkan semua field, masukkan email tanpa `@`, masukkan huruf di No. HP, lalu pastikan pesan error muncul tepat di bawah kolomnya masing-masing dan isian sebelumnya tetap ada (*sticky*).

---

## 7. Kesalahan Umum

### 1. Hanya Mengandalkan `required` di HTML
- **Penyebab:** Atribut HTML bisa dihapus siapa saja lewat *Inspect Element* atau dilewati lewat Postman.
- **Versi benar:** Validasi HTML hanya bonus UX; validasi PHP di server wajib ada.

### 2. Memakai `filter_var($angka, FILTER_VALIDATE_INT)` dengan Pengecekan `!$angka`
- **Kode salah:**
  ```php
  if (!filter_var($jumlah, FILTER_VALIDATE_INT)) { ... }
  ```
- **Gejala:** Jika user mengisi angka `0`, `filter_var('0', FILTER_VALIDATE_INT)` mengembalikan `int(0)` yang dianggap falsy oleh `!`, sehingga `0` malah ditolak!
- **Versi benar:** Cek eksplisit `=== false` (`filter_var(...) === false`).

### 3. Tidak Mengecek Whitelist pada `<select>` / `<input type="radio">`
- **Gejala:** User jahil bisa mengirim opsi palsu lewat DevTools.
- **Versi benar:** Selalu validasi dengan `in_array($nilai, $daftarSah, true)`.

---

## 8. Keamanan dan Keterkaitan

- **Keamanan:** Membedakan validasi, sanitasi, dan escaping adalah kunci aplikasi web aman. Validasi menjaga integritas data masuk; escaping menjaga keamanan tampilan keluar.
- **Keterkaitan:** Di Materi 20 (**File Handling**), kita akan menyimpan data form yang sudah tervalidasi ini ke dalam file JSON agar tidak hilang saat halaman ditutup!

---

## 9. Latihan Bertingkat

**Kasus Baru:** Validasi **form pengajuan pinjaman buku** (judul buku, jumlah hari pinjam `1–14`, dan link referensi opsional).

### Level 1 (Mudah)
Validasi `$judul` (wajib, minimal 3 karakter) dan `$hari` (integer antara `1` dan `14` menggunakan `filter_var` dengan `min_range` dan `max_range`).

### Level 2 (Sedang)
Tambahkan kolom `$link` (opsional): jika tidak kosong (`$link !== ''`), wajib lolos `FILTER_VALIDATE_URL`.

### Level 3 (Menantang)
Bungkus validasi Level 1–2 ke dalam fungsi `validasiPinjaman(array $input): array` dan buat form HTML lengkap dengan pesan error per kolom dan *sticky form*.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Level 1: `filter_var($hari, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]) === false`.
- Level 2: `if ($link !== '' && filter_var($link, FILTER_VALIDATE_URL) === false) { ... }`.

</details>

---

## 10. Cek Pemahaman

1. Jelaskan perbedaan antara **validasi**, **sanitasi**, dan **escaping**!
2. Mengapa `if (!filter_var($x, FILTER_VALIDATE_INT))` bermasalah jika `$x` adalah `'0'`?
3. Bagaimana cara memvalidasi input `<select>` agar tidak bisa dipalsukan lewat DevTools?
4. Mengapa validasi di sisi HTML/JavaScript saja tidak pernah cukup?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana alur penyimpanan error per kolom `$errors['email']` membantu membuat UI form yang lebih baik?

---

## 11. Ringkasan Cepat

1. Validasi server **wajib**, validasi client hanya pelengkap.
2. Bedakan: Validasi (cek layak), Sanitasi (`trim`), Escaping (`htmlspecialchars`).
3. Gunakan `filter_var(..., FILTER_VALIDATE_EMAIL / INT / URL) === false`.
4. Cek panjang teks dengan `mb_strlen()`.
5. Cek pola teks (seperti nomor HP/kode) dengan `preg_match(...) === 1`.
6. Selalu cek whitelist `in_array($val, $opsiSah, true)` untuk select/radio.
7. Simpan pesan error dalam array `$errors['nama_kolom']`.

---

## Kunci Jawaban Latihan

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1, 2, & 3
```php
<?php
declare(strict_types=1);

function validasiPinjaman(array $input): array
{
    $errors = [];
    $judul = trim((string) ($input['judul'] ?? ''));
    $hari  = trim((string) ($input['hari'] ?? ''));
    $link  = trim((string) ($input['link'] ?? ''));

    if (mb_strlen($judul) < 3) {
        $errors['judul'] = 'Judul minimal 3 karakter.';
    }
    if (filter_var($hari, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]) === false) {
        $errors['hari'] = 'Lama pinjam harus angka 1 sampai 14 hari.';
    }
    if ($link !== '' && filter_var($link, FILTER_VALIDATE_URL) === false) {
        $errors['link'] = 'Format URL tidak valid.';
    }

    return ['data' => compact('judul', 'hari', 'link'), 'errors' => $errors];
}
```

</details>

---

**Materi berikutnya:** [20. File Handling](20-file-handling.md)  
Kenapa urutannya begitu? Data dari form sekarang sudah bersih dan tervalidasi, tetapi masih langsung hilang begitu request selesai. Sebelum belajar PostgreSQL di Fase 4, kita akan belajar menyimpan data secara permanen ke file JSON dan mengekspornya ke CSV!
