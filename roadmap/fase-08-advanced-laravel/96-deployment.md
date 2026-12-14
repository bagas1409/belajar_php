# 96. Deployment

> **Versi acuan Fase 8:** PHP 8.6, PostgreSQL 19, Laravel 13.

---

## 1. Gambaran Besar

Di laptop, kita terbiasa menjalankan `php artisan serve` dan `npm run dev` untuk melihat hasil kerja kita. Namun, kedua perintah itu hanya alat bantu development untuk satu orang—kalau dipakai di internet, server akan lambat, mudah crash, dan jika `APP_DEBUG=true` menyala, setiap error akan memamerkan isi `.env` (password database dan `APP_KEY`) ke seluruh dunia!

**Deployment** adalah proses memindahkan aplikasi Laravel + PostgreSQL ke server produksi yang aman, cepat, dan berjalan 24/7 menggunakan web server sungguhan (**Nginx + PHP-FPM**), HTTPS, worker antrean, dan jadwal backup. Tanpa memahami checklist deployment, aplikasi skripsi atau portofolio kamu bisa jebol atau mati mendadak saat didemokan.

---

## 2. Analogi Dunia Nyata

Bayangkan **membuka restoran sungguhan setelah selesai uji coba resep di dapur rumah**.

Memasak di dapur rumah (`php artisan serve`) cukup untuk mencicipi 1–2 piring sendiri. Tapi saat melayani ratusan pelanggan di jalan utama (internet), kamu butuh gedung restoran dengan pintu resepsionis yang kuat (**Nginx**), tim koki paralel di dapur (**PHP-FPM**), kunci brankas yang aman (`APP_DEBUG=false`), petugas kebersihan rutin (**Cron/Scheduler**), dan kamera/alarm jika kompor bermasalah (**Log & Monitoring**).

| Bagian Analogi | Bagian Teknis Aslinya |
| :--- | :--- |
| Resepsionis depan yang menerima tamu & aset statis | **Nginx** (Web Server & Reverse Proxy) |
| Tim koki yang mengeksekusi kode PHP | **PHP-FPM** (FastCGI Process Manager) |
| Papan nama & kunci gembok pintu utama | Domain + **HTTPS / SSL** (Let's Encrypt) |
| Petugas yang menjaga antrean dapur tetap jalan | **Supervisor** (`queue:work`) |
| Jam dinding pengingat jadwal rutin (backup, kirim laporan) | **Cron** (`schedule:run`) |
| Kotak P3K & CCTV pencatat insiden | Error Log & Backup `pg_dump` PostgreSQL |

---

## 3. Peta dari yang Sudah Kamu Tahu

| Di Laptop (Development) | Di Server Produksi (Internet) | Catatan Perbedaan / Jebakan |
| :--- | :--- | :--- |
| `php artisan serve` | **Nginx + PHP-FPM** | **BERBEDA:** `artisan serve` hanya untuk 1 proses development; **JANGAN PERNAH** dipakai di produksi! |
| `npm run dev` (Vite dev server) | `npm run build` (menghasilkan folder `public/build`) | **MENJEBAK!** Di produksi tidak menjalankan Node/Vite terus-menerus; cukup hasil build statisnya! |
| `APP_ENV=local`, `APP_DEBUG=true` | `APP_ENV=production`, `APP_DEBUG=false` | **FATAL!** Membiarkan `APP_DEBUG=true` di produksi membocorkan kredensial database saat terjadi error! |
| `php artisan migrate` | `php artisan migrate --force` | **BERBEDA:** Saat `APP_ENV=production`, Laravel meminta konfirmasi interaktif kecuali ditambah `--force`. |

---

## 4. Konsep Inti, Langkah demi Langkah

### Pilihan Hosting dan Perbandingannya
1. **VPS (Virtual Private Server — misal DigitalOcean, Biznet Gio, IDCloudHost, Vultr):**
   - *Kelebihan:* Kontrol penuh (bebas pasang PHP 8.6, PostgreSQL 19, Nginx, Redis, Supervisor), murah, ideal untuk belajar DevOps & proyek serius.
   - *Kekurangan:* Harus setting keamanan OS, firewall, dan update sendiri.
2. **PaaS / Managed Platform (misal Laravel Cloud, Laravel Forge + VPS, Railway, Render):**
   - *Kelebihan:* Push ke Git langsung otomatis deploy, HTTPS & database dikelola otomatis.
   - *Kekurangan:* Biaya bulanan lebih mahal dibanding VPS mentah.
3. **Shared Hosting (cPanel):**
   - *Kelebihan:* Murah dan tinggal upload ZIP.
   - *Kekurangan:* **Banyak keterbatasan untuk Laravel modern**—sering tidak ada akses SSH memadai, tidak bisa menjalankan **Supervisor** untuk `queue:work`, sulit mengatur DocumentRoot ke folder `public/`, dan versi PostgreSQL/PHP sering tertinggal.

### Arsitektur Nginx + PHP-FPM & Document Root (`public/`)
Aturan emas keamanan Laravel: **Document Root (folder yang boleh diakses publik dari internet) HANYA folder `public/`**, bukan folder root proyek! Jika root proyek terbuka ke publik, file `.env` bisa diunduh orang lewat `https://domainkamu.com/.env`!

Contoh blok server Nginx (`/etc/nginx/sites-available/aplikasi.conf`):
```nginx
server {
    listen 80;
    server_name domainkamu.com;
    root /var/www/aplikasi/public;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.6-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
Setelah itu, pasang **HTTPS (SSL)** gratis dengan **Certbot (Let's Encrypt)**:
```bash
sudo certbot --nginx -d domainkamu.com
```

### Urutan Perintah Rilis Produksi
Setiap kali melakukan deploy ke VPS:
```bash
# 1. Tarik kode terbaru dari Git
git pull origin main

# 2. Pasang dependency PHP tanpa library dev (Faker, Pest, dll.)
composer install --no-dev --optimize-autoloader

# 3. Build aset Tailwind/JS produksi
npm ci && npm run build

# 4. Jalankan migrasi database tanpa prompt interaktif
php artisan migrate --force

# 5. Buat symlink storage agar file upload di storage/app/public bisa diakses
php artisan storage:link

# 6. Cache konfigurasi, route, dan view agar super cepat
php artisan optimize

# 7. Restart worker queue agar memuat kode terbaru
php artisan queue:restart
```

### Izin Folder, Queue Worker (Supervisor), & Scheduler (Cron)
- **Izin folder:** Web server (`www-data`) butuh izin tulis pada `storage/` dan `bootstrap/cache/`:
  ```bash
  sudo chown -R www-data:www-data storage bootstrap/cache
  sudo chmod -R 775 storage bootstrap/cache
  ```
- **Supervisor (untuk Queue):** Menjaga `php artisan queue:work --sleep=3 --tries=3` tetap hidup di background 24 jam.
- **Cron (untuk Task Scheduler):** Cukup tambahkan 1 baris di `crontab -e` agar semua jadwal di `routes/console.php` berjalan:
  ```cron
  * * * * * cd /var/www/aplikasi && php artisan schedule:run >> /dev/null 2>&1
  ```

### Log, Pemantauan Error, dan Backup Database PostgreSQL
- Pantau error di `storage/logs/laravel.log` (atau gunakan layanan error tracker seperti Sentry/Flare).
- Jadwalkan backup rutin PostgreSQL menggunakan `pg_dump`:
  ```bash
  pg_dump -U postgres -d nama_db_produksi -F c -f /backup/db_$(date +%F).dump
  ```

### Docker Secara Konsep
**Docker** membungkus aplikasi beserta versi PHP 8.6, ekstensi `pdo_pgsql`, Nginx, dan konfigurasi yang persis sama ke dalam satu **Container**. Keuntungannya: menghilangkan masalah klasik *"di laptopku jalan, di server error"* karena lingkungan di laptop dan di server identik 100%.

---

## 5. Studi Kasus Utama: Menyiapkan Aplikasi Toko Online Menuju Produksi

**Situasi:**
Aplikasi toko online + REST API kita sudah selesai diuji (`php artisan test` lulus semua). Sekarang kita mau menayangkannya ke VPS Ubuntu dengan domain `tokokampus.my.id`.

### Tebak dulu
1. Apa yang terjadi jika kita menjalankan `composer install --no-dev` di server, lalu di salah satu controller produksi kita masih memakai fungsi `fake()->name()` dari Faker?
2. Mengapa user tidak bisa melihat foto produk yang baru diupload di `/storage/products/foto.jpg` padahal file-nya sudah tersimpan di `storage/app/public/products/`?

> **Jawaban Tebak Dulu:**
> 1. Aplikasi akan **error 500** (`Call to undefined function fake()`), karena Faker berada di `require-dev` di `composer.json` dan tidak terpasang saat `--no-dev`!
> 2. Karena folder `public/storage` belum dihubungkan (symlink) ke `storage/app/public`. Solusinya: jalankan `php artisan storage:link`.

### Contoh File `.env` Produksi yang Aman
```ini
APP_NAME="Toko Kampus"
APP_ENV=production
APP_KEY=base64:KUNCI_ACAK_YANG_DIGENERATE_DENGAN_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://tokokampus.my.id

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=toko_prod
DB_USERNAME=toko_user
DB_PASSWORD=password_panjang_dan_unik

QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
```
*(Perhatikan `SESSION_SECURE_COOKIE=true` karena situs sudah memakai HTTPS!)*

---

## 6. Cek di Browser / Terminal / Database

1. **Verifikasi status aplikasi di server:**
   ```bash
   php artisan about
   ```
   Pastikan tampil `Environment: production`, `Debug Mode: OFF`, `Config Cached: YES`, `Routes Cached: YES`.
2. **Uji akses `.env` dari browser (harus diblokir!):**
   Buka `https://domainkamu.com/.env` — hasilnya wajib **404 Not Found** atau **403 Forbidden**. Jika isi `.env` muncul di browser, segera perbaiki Document Root Nginx ke folder `public/`!
3. **Uji halaman yang error sengaja (hanya untuk tes):**
   Saat `APP_DEBUG=false`, halaman error hanya menampilkan **"500 | Server Error"** yang bersih tanpa trace kode atau nama tabel.

---

## 7. Kesalahan Umum

1. **Membiarkan `APP_DEBUG=true` di server produksi**
   - **Salah:** Lupa mengganti `APP_DEBUG=false` di `.env` server.
   - **Gejala:** Ketika ada error database, Laravel menampilkan layar Ignition/error penuh berisi password PostgreSQL, `APP_KEY`, dan struktur folder server!
   - **Benar:** Wajib `APP_DEBUG=false` dan `APP_ENV=production`.

2. **Meng-commit file `.env` ke GitHub**
   - **Salah:** Menghapus `.env` dari `.gitignore` agar praktis saat `git pull`.
   - **Gejala:** Semua rahasia (password DB, API key payment) bocor ke publik di GitHub!
   - **Benar:** `.env` wajib ada di `.gitignore`. Hanya commit `.env.example` dengan nilai kosong/dummy.

3. **Menjalankan `php artisan db:seed` di produksi tanpa hati-hati**
   - **Salah:** Menjalankan `php artisan migrate:fresh --seed` di server yang sudah ada data pelanggan nyata.
   - **Gejala:** **SELURUH DATA PELANGGAN TERHAPUS PERMANEN!**
   - **Benar:** Di produksi, hanya jalankan `php artisan migrate --force`. Jangan pernah jalankan `migrate:fresh` di produksi!

---

## 8. Keamanan dan Keterkaitan

**Daftar Periksa Keamanan Sebelum Rilis:**
- [ ] `APP_ENV=production` dan `APP_DEBUG=false`
- [ ] `.env` tidak di-commit ke Git dan tidak bisa diakses via URL (`/.env` → 404/403)
- [ ] Document Root web server mengarah ke `public/`, bukan root proyek
- [ ] HTTPS aktif + `SESSION_SECURE_COOKIE=true`
- [ ] CORS `allowed_origins` hanya berisi domain frontend resmi (bukan `*` sembarangan)
- [ ] Rate limiting aktif di endpoint `/login` dan `/api/*`
- [ ] Backup PostgreSQL (`pg_dump`) terjadwal otomatis

**Keterkaitan:** Sekarang kamu sudah menguasai seluruh teori dan praktik Fase 8 dari relasi Eloquent hingga deployment! Di materi berikutnya (**97. PRAKTIK: Aplikasi fullstack siap deployment**), kita akan menyatukan semuanya menjadi satu proyek utuh yang siap didemokan untuk tugas kuliah, skripsi, atau portofolio.

---

## 9. Latihan Bertingkat

**Kasus Baru:** Kamu diminta menulis panduan rilis (*deployment runbook*) untuk aplikasi **Sistem Klinik Kampus** yang baru akan naik ke VPS Ubuntu.

- **Level 1 (Mudah):** Tuliskan 4 pengaturan `.env` yang wajib diubah ketika pindah dari laptop lokal ke server produksi HTTPS.
- **Level 2 (Sedang):** Susun urutan perintah terminal yang benar saat melakukan update kode dari Git ke server produksi (mulai dari `git pull` hingga `queue:restart`).
- **Level 3 (Menantang):** Tanpa melihat contoh di atas, jelaskan langkah-langkah apa saja yang harus kamu periksa jika setelah deploy di server muncul 3 gejala berikut secara bersamaan: (a) gambar profil yang diupload tidak tampil (404), (b) halaman error menampilkan isi `.env`, dan (c) email notifikasi antrean tidak pernah terkirim.

<details>
<summary>Petunjuk (Hint)</summary>

- Level 1: `APP_ENV`, `APP_DEBUG`, `APP_URL`, `SESSION_SECURE_COOKIE`.
- Level 2: `git pull` → `composer install --no-dev` → `npm run build` → `migrate --force` → `optimize` → `queue:restart`.
- Level 3: Cek `storage:link`, cek `APP_DEBUG` & Nginx `root`, dan cek `Supervisor` / `QUEUE_CONNECTION`.

</details>

---

## 10. Cek Pemahaman

1. Mengapa `php artisan serve` tidak boleh digunakan untuk melayani pengguna di internet?
2. Apa bahayanya jika Document Root Nginx diarahkan ke folder proyek utama alih-alih ke folder `public/`?
3. Jelaskan dengan kata-katamu sendiri: mengapa di produksi kita memakai `npm run build` alih-alih menjalankan `npm run dev` terus-menerus?
4. Apa fungsi flag `--force` pada `php artisan migrate --force` di server produksi?
5. Apa peran **Supervisor** dan **Cron** pada server Laravel yang sudah tayang?

---

## 11. Ringkasan Cepat

- Gunakan **Nginx + PHP-FPM** dengan Document Root wajib mengarah ke folder **`public/`**.
- Aktifkan **HTTPS** (Certbot/Let's Encrypt) dan set `SESSION_SECURE_COOKIE=true`.
- Wajib set `APP_ENV=production` dan **`APP_DEBUG=false`**; jangan pernah commit `.env`.
- Urutan deploy standar: `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force`, `php artisan storage:link`, `php artisan optimize`, `php artisan queue:restart`.
- Gunakan **Supervisor** untuk menjaga `queue:work` dan **Cron** untuk `schedule:run`.
- Selalu jadwalkan backup PostgreSQL (`pg_dump`) dan jangan pernah jalankan `migrate:fresh` di produksi.
- **Materi berikutnya:** **97. PRAKTIK: Aplikasi fullstack siap deployment** — proyek puncak menyatukan Blade Admin + REST API Sanctum + seluruh teknik Fase 8!

---

<details>
<summary>Kunci Jawaban Latihan</summary>

**Level 1:**
`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://klinik.kampus.ac.id`, `SESSION_SECURE_COOKIE=true`.

**Level 2:**
1. `git pull origin main`
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build`
4. `php artisan migrate --force`
5. `php artisan storage:link` (jika belum)
6. `php artisan optimize`
7. `php artisan queue:restart`

**Level 3:**
- (a) Gambar 404: Lupa menjalankan `php artisan storage:link` atau izin folder `storage/` belum dimiliki `www-data`.
- (b) Error menampilkan isi `.env`: `APP_DEBUG=true` masih menyala (wajib ubah ke `false`) dan pastikan Nginx `root` mengarah ke `public/`.
- (c) Email antrean tidak terkirim: Worker `php artisan queue:work` belum dijalankan/dikelola oleh **Supervisor** di server.

</details>
