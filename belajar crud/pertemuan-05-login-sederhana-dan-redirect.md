# Pertemuan 5: Login Sederhana & Redirect (`header`)

> **Bobot Pertemuan:** 15% — Memproses login di halaman yang sama dan memindahkan user ke dashboard dengan `header("Location: ...")`.  
> **File terkait:** `login.php`

---

## Target Paham Pertemuan Ini
1. Paham kenapa `action=""` (kosong) dipakai agar error login bisa ditampilkan di `login.php` sendiri.
2. Paham aturan emas **`header("Location: dashboard.php"); exit;`**: wajib ditaruh di **paling atas file sebelum HTML apa pun** (jika ada HTML/spasi di atasnya, muncul error *headers already sent*).
3. Paham sintaks alternatif `<?php if (isset($error)): ?> ... <?php endif; ?>` (pakai titik dua `:`, bukan titik koma `;`).

---

## 1. Kode Inti `login.php` (Bagian Atas File)

```php
<?php
if (isset($_POST["submit"])) {
    $username = $_POST["username"] ?? '';
    $password = $_POST["password"] ?? '';

    if ($username === "admin" && $password === "1234") {
        header("Location: dashboard.php");
        exit; // Wajib agar kode di bawahnya tidak ikut jalan!
    } else {
        $error = true;
    }
}
?>
<!DOCTYPE html>
...
```

## 2. Bagian Form & Pesan Error

```html
<form action="" method="post">
    <input type="text" name="username" required>
    <input type="password" name="password" required>
    <button type="submit" name="submit">Masuk</button>

    <?php if (isset($error)): ?>
        <p class="text-red-600 text-sm">Username atau password salah</p>
    <?php endif; ?>
</form>
```

---

## Latihan Mandiri Pertemuan 5
1. Pastikan di `login.php` milikmu `action=""` (bukan `action="dashboard.php"`), lalu coba login dengan password salah (`0000`) dan password benar (`1234`).
