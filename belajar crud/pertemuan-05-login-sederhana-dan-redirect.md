# Pertemuan 5: Login Sederhana & Redirect (`header`)

> **Bobot Pertemuan:** 15% — Mengerti cara kerja validasi login di halaman yang sama dan memindahkan user ke halaman lain dengan `header("Location: ...")`.  
> **File proyekmu:** [login.php](../php/login/login.php)

---

## 1. Gambaran Besar

Di halaman login, kita ingin dua hal: kalau username & password **benar**, user otomatis berpindah ke `dashboard.php`; tapi kalau **salah**, user tetap berada di `login.php` dan melihat pesan error merah *"username salah"*. Banyak pemula kebingungan di sini karena dua jebakan klasik: salah menulis `action="dashboard.php"` (sehingga pengecekan di `login.php` terlewati) dan menaruh `header("Location: ...")` **setelah** HTML `<!DOCTYPE html>` (sehingga PHP error *"headers already sent"*).

---

## 2. Analogi Dunia Nyata

Bayangkan **satpam di gerbang masuk gedung (`login.php`)**:
- Kamu menyerahkan kartu nama ke satpam di gerbang yang sama (`action=""`).
- **Sebelum** kamu masuk ke ruang tunggu HTML, satpam memeriksa kartumu di pos paling depan (baris 1 PHP):
  - Kalau cocok (`admin` / `1234`), satpam langsung mengarahkanmu ke gedung utama (`header("Location: dashboard.php"); exit;`).
  - Kalau salah, satpam baru menyuruhmu duduk di halaman login sambil memegang kertas merah (`$error = true;`).

---

## 3. Perjalanan Request (Login Sukses vs Gagal)

```text
[Skenario A: Password Salah]
  User klik Masuk (POST ke login.php)
     └─▶ Cek if ($username === "admin" && $password === "1234") -> FALSE
     └─▶ $error = true;
     └─▶ PHP lanjut merender HTML login.php -> tampil <p>username salah</p>

[Skenario B: Password Benar]
  User klik Masuk (POST ke login.php)
     └─▶ Cek TRUE -> header("Location: dashboard.php"); exit;
     └─▶ Browser otomatis pindah (GET /login/dashboard.php) dan tampilkan tabel!
```

---

## 4. Bedah Kode Baris per Baris ("Ini Kode Apaan?")

```php
<?php
if (isset($_POST["submit"])) {
    $username = $_POST["username"] ?? '';
    $password = $_POST["password"] ?? '';

    if ($username === "admin" && $password === "1234") {
        header("Location: dashboard.php");
        exit;
    } else {
        $error = true;
    }
}
?>
<!DOCTYPE html>
...
```

Mari bedah bagian pentingnya:
- **Kenapa blok `<?php ... ?>` wajib di BARIS 1 sebelum `<!DOCTYPE html>`?**  
  Perintah `header("Location: dashboard.php")` mengirim **instruksi pindah halaman** di bagian amplop (*HTTP Header*) sebelum isi surat (*HTML Body*) dikirim. Begitu PHP melihat 1 huruf saja HTML (atau bahkan spasi sebelum `<?php`), amplop dianggap sudah ditutup dan dikirim—sehingga memanggil `header()` di bawah `<head>` pasti memicu error *"Cannot modify header information - headers already sent"*.
- **Kenapa harus ada `exit;` setelah `header("Location: ...")`?**  
  `header("Location: ...")` hanya memberi tahu browser untuk pindah; skrip PHP di bawahnya **tidak otomatis berhenti** kalau tidak diberi `exit;`.
- **Kenapa `action=""` (kosong), bukan `action="dashboard.php"`?**  
  Kalau `action="dashboard.php"`, begitu tombol diklik, browser langsung pergi ke `dashboard.php`—kode pengecekan `admin`/`1234` di `login.php` tidak akan pernah dijalankan!
- **Sintaks `<?php if (isset($error)): ?> ... <?php endif; ?>`:**  
  Perhatikan tanda **titik dua (`:`)** setelah `)`! Kalau kamu tidak sengaja mengetik titik koma (`;`), PHP mengira `if`-nya sudah selesai kosong dan langsung error saat bertemu `<?php endif ?>`.

---

## 5. Tebak Dulu!

1. Kenapa jika `login.php` dibuka langsung lewat klik dua kali (`file:///D:/.../login.php`), teks `<p>username salah</p>` selalu muncul terus di layar?
2. Apa yang terjadi jika tombol `<button type="submit">` di `login.php` tidak memiliki `name="submit"`?

**Jawaban:**
1. Karena tanpa web server (`http://localhost:8000/...`), browser tidak memproses tag `<?php ... ?>` dan menganggap HTML di tengahnya tampil apa adanya!
2. `isset($_POST["submit"])` di baris 2 selalu bernilai `false`, jadi proses login tidak pernah jalan saat tombol diklik.

---

## 6. Kesalahan Umum Pertemuan 5

1. **Menulis `;` bukan `:` pada `<?php if (isset($error)); ?>`** → `Parse error` di `endif`.
2. **Menaruh `header("Location: ...")` di bawah `<!DOCTYPE html>`** → `Warning: Cannot modify header information - headers already sent`.
3. **Menulis `action="dashboard.php"`** padahal logika pengecekannya ada di `login.php`.
4. **Lupa `name="submit"`** pada tombol submit.

---

## 7. Latihan & Cek Pemahaman

**Cek Pemahaman:**
1. Mengapa `header("Location: ...")` harus ditulis sebelum tag HTML apa pun?
2. Apa fungsi `exit;` tepat di bawah `header("Location: ...")`?
3. Kapan kita memakai `action=""` vs `action="file_lain.php"` pada `<form>`?

**Latihan Praktik:**
1. Buka `login.php`, pastikan `action=""` dan `<button name="submit" type="submit">`, lalu uji login salah (harus muncul pesan error merah) dan login benar (`admin` / `1234`, harus langsung pindah ke `dashboard.php`).
