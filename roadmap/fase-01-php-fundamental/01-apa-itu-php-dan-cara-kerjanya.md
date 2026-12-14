# 1. Apa Itu PHP dan Cara Kerjanya

> **Fase 1: PHP Fundamental**  
> **Versi acuan:** PHP 8.6 (versi stabil terbaru seri PHP 8.x; seluruh kode di fase ini juga berjalan di PHP 8.2–8.5).  
> Jika ragu soal detail perintah atau fitur, cocokkan selalu dengan dokumentasi resmi di [php.net](https://www.php.net/docs.php).

---

## 1. Gambaran Besar

Selama ini kamu sudah terbiasa membuat tampilan web dengan HTML, CSS, dan JavaScript yang langsung berjalan di browser. Masalahnya, browser itu berjalan di perangkat pengguna, jadi siapa pun bisa melihat dan mengubah isinya—kamu tidak bisa menyimpan rahasia (seperti password database), tidak bisa membaca file di server secara aman, dan tidak bisa mengolah data dari banyak pengguna di satu tempat yang sama. Di sinilah **PHP** (*PHP: Hypertext Preprocessor*) masuk sebagai bahasa pemrograman **sisi server** (*server-side*): kode yang berjalan di komputer server, bukan di browser pengguna. Kalau kamu tidak paham cara kerja dasar ini, kamu akan sering bingung kenapa file `.php` tidak bisa dibuka dengan klik dua kali seperti file `.html`, atau kenapa kode PHP-mu tiba-tiba muncul mentah di layar.

---

## 2. Analogi Dunia Nyata

Bayangkan sebuah **Toko Roti**. Kamu adalah **pelanggan** yang duduk di meja makan (browser), sedangkan di belakang ada **dapur tertutup** (server) tempat tukang roti (PHP) bekerja.

Pelanggan tidak pernah masuk ke dapur untuk mengaduk adonan atau menyalakan oven sendiri. Pelanggan hanya memesan lewat **pelayan** (web server), lalu menunggu roti matang diantar ke meja dalam bentuk siap santap (HTML).

| Bagian Analogi (Toko Roti) | Bagian Teknis Aslinya |
| :--- | :--- |
| Pelanggan di meja makan | **Browser** (Chrome, Firefox, Edge) di laptop/HP pengguna |
| Pelayan yang mengantar pesanan | **Web Server** (misalnya `php -S` saat belajar, atau Nginx/Apache di produksi) |
| Tukang roti di dalam dapur | **PHP** (mesin yang memproses logika dan merakit halaman) |
| Resep rahasia & bahan baku di dapur | **Kode `.php`** (dan nanti **Database** PostgreSQL) yang tersimpan di server |
| Roti matang di atas piring | **HTML / CSS / JS** hasil akhir yang dikirim ke browser |
| Kartu menu yang dipesan | **HTTP Request** (permintaan halaman, misal membuka `http://localhost:8000`) |

---

## 3. Peta dari yang Sudah Kamu Tahu

Kamu sudah mengenal JavaScript di browser. Mari kita petakan posisi PHP dibandingkan dengan apa yang sudah akrab buatmu.

| Di JavaScript (Browser) | Di PHP (Server) | Status |
| :--- | :--- | :--- |
| Kode `.js` dikirim ke browser dan dijalankan oleh browser pengguna | Kode `.php` **tidak pernah** dikirim ke browser; ia dijalankan di server, lalu hasilnya (HTML) yang dikirim | **BERBEDA (Penting!)** |
| File `.html` + `.js` bisa dibuka dengan klik dua kali (`file:///...`) | File `.php` **tidak bisa** dibuka dengan klik dua kali; wajib lewat web server (`http://localhost:8000`) | **BERBEDA (Sering menjebak)** |
| `console.log("Halo")` mencetak ke Console DevTools browser | `echo "Halo";` mengirim teks/HTML ke output (terminal jika CLI, atau halaman web jika lewat server) | **MIRIP, beda tempat tampil** |
| Bisa pakai `node file.js` di terminal untuk menjalankan JS di luar browser | Bisa pakai `php file.php` di terminal (mode **CLI** / *Command Line Interface*) | **SAMA secara konsep** |
| `document.querySelector(...)` memanipulasi tampilan di browser secara langsung | PHP tidak punya `document` atau `window` karena PHP berjalan sebelum halaman sampai di browser | **BERBEDA** |

---

## 4. Konsep Inti, Langkah demi Langkah

### A. Apa itu Bahasa Sisi Server (*Server-Side*)?

**Server-side** artinya kode program dijalankan di komputer **server** (komputer penyedia layanan), bukan di komputer atau HP pengunjung website.

Saat kamu membuka sebuah halaman web biasa (`.html`), server hanya mengambil file HTML itu apa adanya dan mengirimkannya ke browser. Berbeda dengan file `.php`: sebelum dikirim ke browser, web server menyerahkan file `.php` ke mesin PHP terlebih dahulu untuk "dimasak" menjadi HTML murni.

> [!IMPORTANT]
> **Catatan Jujur:** Kamu **TIDAK bisa** membuka file `.php` dengan klik dua kali dari File Explorer seperti membuka file `.html`. Jika kamu melakukannya, browser tidak menjalankan PHP-nya, melainkan hanya menampilkan teks mentah kodenya (atau halaman kosong). File `.php` harus selalu diakses melalui alamat server seperti `http://localhost:8000`.

### B. Perjalanan Sebuah Request

Mari kita lihat apa yang sebenarnya terjadi di balik layar setiap kali kamu mengetik alamat di browser:

```text
[Browser] ──(1. Kirim HTTP Request: GET /)──▶ [Web Server (php -S / Nginx)]
                                                        │
                                              (2. Teruskan ke mesin PHP)
                                                        ▼
                                                [Mesin PHP (index.php)]
                                                        │
                                              (3. Jalankan kode & hasilkan HTML)
                                                        ▼
[Browser] ◀──(4. Kirim HTTP Response: HTML)─── [Web Server]
    │
(5. Browser merender HTML jadi tampilan cantik)
```

Bagaimana kalau ada yang **gagal**? Ada dua skenario gagal yang paling sering terjadi:

1. **File tidak ditemukan (404):** Browser meminta `/menu.php`, web server mencari di folder proyek, ternyata tidak ada. Web server langsung membalas dengan kode status `404 Not Found` tanpa menjalankan PHP.
2. **Server belum menyala:** Browser mengirim request ke `http://localhost:8000`, tapi tidak ada web server yang mendengarkan di port `8000`. Browser langsung menyerah dan menampilkan pesan error seperti *"This site can't be reached"* (`ERR_CONNECTION_REFUSED`).

### C. Instalasi dan Lingkungan Belajar (Windows)

Untuk belajar dengan nyaman tanpa ribet, kita punya **satu jalur utama** yang sederhana dan **satu jalur alternatif**.

#### Jalur Utama (Disarankan): PHP CLI + Built-in Server (atau Laragon)
1. **Cara paling ringan (PHP langsung + VS Code):**
   - Unduh PHP untuk Windows (*Thread Safe* atau *Non-Thread Safe* x64 zip) dari [windows.php.net/download](https://windows.php.net/download/), ekstrak ke misalnya `C:\php`, lalu tambahkan `C:\php` ke **Environment Variables -> Path** Windows agar perintah `php` bisa dipanggil dari mana saja.
   - Atau jika ingin paket lengkap sekali klik di Windows: instal **Laragon** ([laragon.org](https://laragon.org/)). Laragon sudah membungkus PHP, web server, dan terminal dalam satu aplikasi ringan, serta otomatis mendaftarkan `php` ke PATH.
2. **Editor kode:** Gunakan **VS Code** dengan ekstensi **PHP Intelephense** (untuk auto-complete) agar nyaman menulis kode.

#### Jalur Alternatif: XAMPP atau Docker
- **XAMPP:** Paket klasik yang berisi Apache + PHP. Cocok jika kamu sudah terlanjur menginstalnya, meski lebih berat dan versi PHP-nya kadang tertinggal.
- **Docker:** Cocok jika kamu sudah terbiasa dengan container dan ingin lingkungan yang terisolasi rapi tanpa mengotori sistem Windows.

#### Mengecek Instalasi dan Ekstensi PHP (`php -v` & `php -m`)

Buka terminal (PowerShell / Command Prompt / Terminal VS Code), lalu ketik:

```powershell
php -v
```

Jika berhasil, kamu akan melihat informasi versi PHP yang terpasang (misalnya `PHP 8.6.0 (cli) ...`).

Selanjutnya, PHP punya fitur tambahan bernama **ekstensi** (*extension*)—bayangkan seperti *plugin* agar PHP bisa melakukan tugas khusus, misalnya terhubung ke database PostgreSQL. Untuk melihat daftar ekstensi yang aktif saat ini, jalankan:

```powershell
php -m
```

Output-nya akan berupa daftar nama ekstensi, misalnya `Core`, `date`, `json`, `mbstring`, `PDO`, dan lain-lain.

**Cara mengaktifkan ekstensi (contoh: `pdo_pgsql` untuk PostgreSQL nanti):**
1. Cari tahu di mana file konfigurasi `php.ini` berada dengan perintah:
   ```powershell
   php --ini
   ```
   *(Jika belum ada `php.ini`, salin file `php.ini-development` di folder instalasi PHP dan ubah namanya menjadi `php.ini`.)*
2. Buka `php.ini` dengan VS Code, cari baris `;extension=pdo_pgsql` (dan `;extension=pgsql`).
3. Hapus tanda titik koma `;` di depannya (tanda `;` di `php.ini` berarti komentar/nonaktif), sehingga menjadi:
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
4. Simpan file, lalu cek ulang di terminal dengan `php -m` untuk memastikan `pdo_pgsql` sudah muncul di daftar.

### D. Di Mana File `.php` Disimpan?

Jawabannya tergantung cara kamu menjalankan servernya:
- **Jika memakai server bawaan PHP (`php -S`):** File `.php` bisa kamu simpan **di folder mana saja** di komputermu! Misalnya di `D:\backup\php\belajar\latihan\fase1\`. Cukup buka terminal di dalam folder itu, lalu jalankan servernya.
- **Jika memakai web server seperti Laragon atau XAMPP:**
  - Di **Laragon**, file proyek biasanya disimpan di dalam folder `C:\laragon\www\nama-proyek\`.
  - Di **XAMPP**, file proyek wajib disimpan di dalam folder `C:\xampp\htdocs\nama-proyek\`.

Untuk seluruh roadmap ini, kita cukup memakai **folder proyek sendiri + `php -S`** supaya ringan, rapi, dan bebas naruh folder di mana saja.

### E. Menjalankan PHP: Mode CLI vs Mode Web Browser

PHP bisa dijalankan dengan dua cara yang berbeda tujuan:

#### 1. Lewat CLI (Terminal)
Cocok untuk menguji logika cepat atau skrip otomatisasi yang tidak butuh tampilan browser.

Buat file `halo.php`:

```php
<?php
echo "Halo dari terminal!\n";
echo "Sekarang tahun " . date('Y') . "\n";
```

Penjelasan baris per baris:
- Baris 1: `<?php` adalah tanda pembuka yang memberi tahu mesin PHP: "Mulai dari sini, baca sebagai kode PHP."
- Baris 2: `echo` mencetak teks ke layar; `\n` adalah karakter baris baru di terminal.
- Baris 3: Titik (`.`) menggabungkan teks dengan hasil fungsi `date('Y')` yang mengambil tahun saat ini dari jam komputer server.

Jalankan di terminal:

```powershell
php halo.php
```

Output di terminal:

```text
Halo dari terminal!
Sekarang tahun 2026
```

#### 2. Lewat Browser (Built-in Server `php -S`)
Untuk melihat halaman web, kita jalankan server mini bawaan PHP di folder tempat file berada:

```powershell
php -S localhost:8000
```

Artinya: jalankan web server lokal di alamat `localhost` pada port `8000` yang melayani file dari folder tempat terminalmu berada sekarang. Lalu buka browser dan kunjungi `http://localhost:8000/halo.php`.

> [!WARNING]
> **Server Belajar vs Server Produksi:**  
> `php -S localhost:8000` (dan nanti `php artisan serve` di Laravel) **HANYA untuk belajar/development** di komputermu sendiri. Server bawaan ini hanya melayani satu permintaan dalam satu waktu (*single-threaded*) dan tidak punya fitur keamanan maupun ketahanan untuk pengunjung sungguhan. Saat website sudah ditayangkan ke internet (**produksi**), kita memakai web server tangguh seperti **Nginx** atau **Apache** yang dipasangkan dengan **PHP-FPM** (*FastCGI Process Manager*).

---

## 5. Studi Kasus Utama: Halaman "Selamat Datang" Toko Roti

Kamu diminta membuat halaman sambutan sederhana untuk **"Toko Roti Hangat"** milik temanmu. Di tahap pertama, kita hanya ingin menampilkan sapaan di terminal. Di tahap kedua, kita buat versi web lengkap dengan HTML dan tampilan rapi yang bisa dibuka di browser, lengkap dengan jam server saat halaman dibuka.

### Tahap 1: Versi Paling Dasar (CLI)

Buat folder `fase1/01-toko-roti` dan buat file `salam.php`:

```php
<?php
echo "Selamat datang di Toko Roti Hangat!\n";
echo "Roti kami baru keluar dari oven pada jam: " . date('H:i') . "\n";
```

Penjelasan baris per baris:
- Baris 1: `<?php` membuka blok kode PHP.
- Baris 2: `echo` mencetak kalimat sambutan diikuti baris baru `\n`.
- Baris 3: `date('H:i')` mengambil jam dan menit sekarang (format 24 jam) dari server, lalu digabung dengan teks menggunakan tanda titik (`.`).

Cara menjalankan:

```powershell
cd fase1/01-toko-roti
php salam.php
```

**Tebak dulu:**
1. Jika kamu menjalankan `php salam.php` pada pukul 17:35, apa yang akan tercetak di terminal?
2. Apakah tag `<?php` ikut tercetak di terminal?

**Jawaban:**
1. Yang tercetak adalah:
   ```text
   Selamat datang di Toko Roti Hangat!
   Roti kami baru keluar dari oven pada jam: 17:35
   ```
2. Tidak! `<?php` adalah instruksi untuk mesin PHP, bukan teks untuk dicetak.

---

### Tahap 2: Versi Web yang Lebih Rapi (`index.php`)

Sekarang kita buat halaman web sungguhan di folder yang sama (`fase1/01-toko-roti/index.php`). Saat nama file-nya `index.php`, web server otomatis menjadikannya halaman utama ketika kita membuka `http://localhost:8000`.

```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko Roti Hangat</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-amber-50 min-h-screen flex items-center justify-center p-6">
    <main class="bg-white max-w-md w-full rounded-2xl shadow-md p-8 text-center border border-amber-200">
        <span class="inline-block bg-amber-100 text-amber-800 text-xs font-semibold px-3 py-1 rounded-full mb-4">
            Buka Setiap Hari
        </span>

        <h1 class="text-2xl font-bold text-amber-950 mb-2">
            Selamat Datang di Toko Roti Hangat
        </h1>

        <p class="text-stone-600 mb-6">
            Roti manis dan croissant hangat siap menemani harimu.
        </p>

        <div class="bg-amber-50 rounded-xl p-4 text-sm text-amber-900">
            <p>
                Halaman ini diproses di server pada:
                <strong class="block text-base mt-1">
                    <?php echo date('d M Y, H:i:s'); ?>
                </strong>
            </p>
        </div>
    </main>
</body>
</html>
```

Penjelasan bagian penting:
- Baris 1–10 & 11–21: HTML dan class Tailwind biasa, persis seperti yang sudah kamu kuasai.
- Baris 24–26: Di tengah HTML, kita menyisipkan `<?php echo date('d M Y, H:i:s'); ?>`. Saat browser meminta halaman ini, PHP menjalankan perintah `date(...)` di server, lalu mengganti seluruh blok `<?php ... ?>` dengan teks tanggal dan jam (misal `13 Dec 2026, 17:35:10`).

Cara menjalankan:

```powershell
cd fase1/01-toko-roti
php -S localhost:8000
```

Lalu buka browser dan masuk ke `http://localhost:8000`.

**Tebak dulu:**
1. Jika kamu klik kanan di halaman web -> pilih **View Page Source** (`Ctrl+U`), apakah kode `<?php echo date('d M Y, H:i:s'); ?>` akan terlihat di sana?
2. Jika kamu me-refresh halaman 5 detik kemudian, apakah jam di kotak kuning berubah?

**Jawaban:**
1. **Tidak terlihat!** Di *View Page Source*, yang terlihat hanyalah HTML hasil jadinya, misalnya `<strong class="block text-base mt-1">13 Dec 2026, 17:35:10</strong>`. Kode PHP sudah dieksekusi di server sebelum dikirim ke browser.
2. **Ya, berubah!** Setiap kali kamu menekan *refresh*, browser mengirim request baru ke server, sehingga PHP menjalankan `date()` ulang dengan waktu server terbaru.

---

## 6. Cek di Browser / Terminal

Biasakan memverifikasi pekerjaanmu dengan tiga langkah ini:

1. **Cek di Terminal:**
   - Pastikan server berjalan tanpa error saat kamu mengetik `php -S localhost:8000`. Di terminal akan muncul log setiap ada request masuk, misalnya `[Sun Dec 13 17:35:10 2026] 127.0.0.1:54321 [200]: GET /`. Angka `[200]` artinya sukses!
2. **Cek di Browser (`View Page Source`):**
   - Tekan `Ctrl+U` di browser. Pastikan tidak ada tulisan `<?php` yang tertinggal. Jika ada, berarti file belum diproses lewat server PHP.
3. **Cek di DevTools (Tab Network):**
   - Tekan `F12` -> buka tab **Network** -> refresh halaman (`F5`).
   - Klik baris `localhost` paling atas -> lihat tab **Headers** (Status Code harus `200 OK`, `Content-Type` harus `text/html; charset=UTF-8`) dan tab **Response** (isinya HTML murni).

---

## 7. Kesalahan Umum

### 1. Membuka File `.php` dengan Klik Dua Kali
- **Tindakan salah:** Mengklik ganda `index.php` dari File Explorer sehingga address bar browser tertulis `file:///D:/backup/php/belajar/fase1/01-toko-roti/index.php`.
- **Gejala:** Tampilan berantakan, kode PHP muncul sebagai teks biasa, atau bagian dinamisnya kosong.
- **Penyebab:** Browser membuka file langsung dari hardisk tanpa melewati mesin PHP.
- **Cara benar:** Jalankan `php -S localhost:8000` di terminal folder proyek, lalu buka `http://localhost:8000` di browser.

### 2. Menjalankan `php -S` di Folder yang Salah
- **Tindakan salah:** Menjalankan `php -S localhost:8000` saat terminal masih berada di `D:\backup\php\belajar`, padahal file `index.php` ada di dalam `fase1\01-toko-roti`.
- **Gejala:** Browser menampilkan `404 Not Found - The requested resource / was not found on this server.`
- **Penyebab:** Server bawaan PHP menganggap folder tempat terminal berada saat itu sebagai folder utama (*document root*).
- **Cara benar:** Masuk dulu ke foldernya (`cd fase1/01-toko-roti`) sebelum menjalankan `php -S localhost:8000`, atau tentukan folder dengan flag `-t`: `php -S localhost:8000 -t fase1/01-toko-roti`.

### 3. Menutup Terminal Saat Server Sedang Dipakai
- **Tindakan salah:** Menjalankan `php -S localhost:8000`, lalu menutup jendela terminal atau menekan `Ctrl+C`, kemudian mencoba membuka halaman di browser.
- **Gejala:** Browser menampilkan *"This site can't be reached"* (`ERR_CONNECTION_REFUSED`).
- **Penyebab:** Proses web server ikut mati ketika terminal ditutup.
- **Cara benar:** Biarkan terminal tempat `php -S localhost:8000` berjalan tetap terbuka selama kamu masih mengetes di browser. Jika perlu mengetik perintah lain, buka tab terminal baru.

### 4. Nama File Berakhiran `.php.txt` atau `.html`
- **Tindakan salah:** Menyimpan file dengan nama `index.html` atau tanpa sadar tersimpan sebagai `index.php.txt` di Windows.
- **Gejala:** Halaman tampil, tetapi tulisan `<?php echo ... ?>` tidak jalan (kosong di layar, tapi muncul mentah di *View Page Source*).
- **Penyebab:** Mesin PHP hanya memproses file berekstensi `.php`.
- **Cara benar:** Pastikan ekstensi file benar-benar `.php` (aktifkan opsi *File name extensions* di View File Explorer Windows agar ekstensi asli selalu terlihat).

---

## 8. Keamanan, Keterkaitan, dan Perbandingan Lengkap dengan JavaScript

### Catatan Keamanan
- **Jangan pernah menaruh rahasia di dalam `echo`:** Kode PHP memang tersembunyi di server, **tetapi** apa pun yang kamu keluarkan dengan `echo` akan dikirim menjadi HTML ke browser dan bisa dibaca siapa saja lewat *View Page Source*.
- **`php -S` bukan untuk internet publik:** Jangan pernah membuka port `php -S` ke jaringan publik/produksi karena tidak dirancang untuk menangani serangan atau trafik tinggi.

### Keterkaitan dengan Materi Berikutnya
Di materi ini kita baru mengetuk pintu "dapur" PHP dan melihat bagaimana request mengalir dari browser ke server lalu kembali jadi HTML. Mulai materi berikutnya sampai akhir Fase 1, kita akan menguasai dasar-dasar bahasa PHP (syntax, variabel, kondisi, perulangan, fungsi, array) yang menjadi fondasi wajib sebelum nanti masuk ke form web (Fase 2), OOP (Fase 3), PostgreSQL (Fase 4), hingga Laravel (Fase 6–8).

### Tabel Besar: Yang Sama dan Beda dari JavaScript

| Aspek | JavaScript (di Browser) | PHP (di Server) |
| :--- | :--- | :--- |
| **Tempat eksekusi** | Di komputer/HP pengguna (browser) | Di komputer server |
| **Cara akses di browser** | Bisa dibuka langsung (`file:///`) atau lewat server | **Wajib** lewat web server (`http://localhost:...`) |
| **Visibilitas kode ke user** | Kode `.js` bisa dilihat dan diinspeksi di DevTools | Kode `.php` aman tersembunyi di server; user hanya lihat HTML hasilnya |
| **Akses ke database & file server** | Tidak bisa langsung mengakses database/file di server (harus lewat API) | Bisa mengakses database (PostgreSQL) & file server secara langsung |
| **Eksekusi di terminal (CLI)** | Pakai `node nama.js` | Pakai `php nama.php` |
| **Mencetak output** | `console.log(...)` / manipulasi DOM | `echo ...` (mengirim teks/HTML ke output) |
| **Penggabungan string** | Pakai `+` atau template literal `` `${a}` `` | Pakai titik `.` atau string kutip ganda `"$a"` |
| **Titik koma (`;`)** | Opsional (ASI sering menyelamatkan) | **Wajib** di akhir setiap perintah; lupa satu saja langsung *Parse error* |
| **Kapan dijalankan** | Terus hidup di halaman saat user klik-klik, ketik, scroll | Hidup sebentar per request: request masuk -> proses -> kirim HTML -> selesai |

---

## 9. Latihan Bertingkat

**Kasus Baru:** Kamu diminta membantu membuat halaman informasi untuk **Kedai Kopi Pagi**.

### Level 1 (Mudah)
Buat file `kedai_cli.php` di folder latihanmu, lalu tulis kode PHP yang mencetak dua baris di terminal:
- Baris 1: `Selamat datang di Kedai Kopi Pagi!`
- Baris 2: `Hari ini hari: <nama hari dalam bahasa Inggris dari date('l')>`

Jalankan lewat terminal dengan perintah `php kedai_cli.php`.

### Level 2 (Sedang)
Buat file `kedai.php` yang berisi halaman HTML sederhana bertuliskan judul **"Kedai Kopi Pagi"** dan paragraf **"Menyeduh kopi nusantara sejak 07.00 pagi."** serta menampilkan tanggal lengkap hari ini menggunakan `<?php echo date('d-m-Y'); ?>`. Jalankan server `php -S localhost:8000` dan buka `http://localhost:8000/kedai.php` di browser.

### Level 3 (Menantang)
Tanpa menyalin kerangka dari studi kasus utama, buatlah halaman `index.php` untuk **Kedai Kopi Pagi** di sebuah folder baru `latihan-kopi/` yang menampilkan:
1. Nama kedai dan deskripsi singkat.
2. Tanggal dan jam server saat ini.
3. Jalankan server dengan perintah `php -S localhost:8080 -t latihan-kopi` dari folder induknya, buka di browser, lalu buktikan lewat tab **Network** dan **View Page Source** bahwa kode `<?php` tidak bocor ke browser.

<details>
<summary>💡 Petunjuk (Hint)</summary>

- Untuk Level 1, ingat karakter `\n` untuk membuat baris baru di terminal, dan gunakan tanda titik `.` untuk menggabungkan teks dengan `date('l')`.
- Untuk Level 2, kamu bisa menulis struktur HTML5 standar (`<!DOCTYPE html> ...`), lalu selipkan `<?php echo date('d-m-Y'); ?>` di dalam tag `<p>`.
- Untuk Level 3, perhatikan nomor port (`8080`, bukan `8000`) dan flag `-t latihan-kopi` agar server membaca folder yang tepat.

</details>

---

## 10. Cek Pemahaman

Jawablah pertanyaan berikut di kepalamu atau catat singkat sebelum melihat kunci:

1. Mengapa file `.php` tidak bisa dibuka dengan klik dua kali seperti file `.html`?
2. Apa yang terjadi jika kamu menekan `Ctrl+U` (*View Page Source*) pada halaman PHP yang berjalan normal? Apakah kode `<?php ... ?>` terlihat? Kenapa?
3. Kamu menjalankan `php -S localhost:8000` di folder `D:\belajar`, padahal file `index.php`-mu ada di `D:\belajar\toko\index.php`. Apa yang tampil saat kamu membuka `http://localhost:8000/`?
4. Apa perbedaan fungsi `php -v` dan `php -m` di terminal?
5. **Jelaskan dengan kata-katamu sendiri:** Bagaimana perjalanan sebuah permintaan dari browser sampai akhirnya halaman PHP muncul di layar pengguna?

---

## 11. Ringkasan Cepat

1. **PHP adalah bahasa sisi server**: kodenya dieksekusi di server, bukan di browser.
2. **Output ke browser adalah HTML**: browser tidak pernah melihat kode `.php`, hanya hasil jadinya.
3. **Wajib lewat server**: jangan klik dua kali file `.php`; gunakan `php -S localhost:8000` untuk belajar.
4. **Dua mode jalan**: `php file.php` untuk terminal (CLI), `php -S` + browser untuk web.
5. **Cek kesehatan PHP**: `php -v` cek versi, `php -m` cek ekstensi aktif (misal `pdo_pgsql`), `php --ini` cari `php.ini`.
6. **`php -S` hanya untuk belajar**: di dunia nyata (produksi), gunakan Nginx atau Apache + PHP-FPM.
7. **Sama-sama kuat, beda tempat**: JavaScript mengurus interaksi di browser, PHP mengurus logika dan data di server.

---

## Kunci Jawaban Latihan (Buka Setelah Mencoba)

<details>
<summary>🔑 Kunci Jawaban & Penjelasan</summary>

### Level 1 (`kedai_cli.php`)
```php
<?php
echo "Selamat datang di Kedai Kopi Pagi!\n";
echo "Hari ini hari: " . date('l') . "\n";
```
Jalankan: `php kedai_cli.php`. Fungsi `date('l')` (huruf L kecil) menghasilkan nama hari lengkap dalam bahasa Inggris, misalnya `Sunday`.

### Level 2 (`kedai.php`)
```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kedai Kopi Pagi</title>
</head>
<body>
    <h1>Kedai Kopi Pagi</h1>
    <p>Menyeduh kopi nusantara sejak 07.00 pagi.</p>
    <p>Tanggal hari ini: <?php echo date('d-m-Y'); ?></p>
</body>
</html>
```
Jalankan `php -S localhost:8000` di folder yang sama, lalu buka `http://localhost:8000/kedai.php`.

### Level 3 (`latihan-kopi/index.php`)
```php
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kedai Kopi Pagi</title>
</head>
<body>
    <h1>Selamat Datang di Kedai Kopi Pagi</h1>
    <p>Kopi segar setiap pagi untuk menemani skripsimu.</p>
    <p>Waktu server saat ini: <?php echo date('d M Y, H:i:s'); ?></p>
</body>
</html>
```
Jalankan dari folder induk: `php -S localhost:8080 -t latihan-kopi`, lalu buka `http://localhost:8080`. Di *View Page Source*, baris waktu hanya akan menampilkan teks tanggal/jam tanpa `<?php`.

</details>

---

**Materi berikutnya:** [2. Syntax PHP](02-syntax-php.md)  
Kenapa urutannya begitu? Sekarang kamu sudah tahu cara menjalankan file `.php` di terminal maupun browser. Di materi berikutnya, kita akan mempelajari aturan dasar penulisan kode PHP (tag pembuka, `echo`, titik koma, komentar, dan cara mencampurnya dengan HTML secara rapi) sebelum mulai mengolah data dengan variabel.

Ketik **"lanjut"** jika kamu sudah siap masuk ke Materi 2!
