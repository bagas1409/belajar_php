# Pertemuan 6: Upgrade Keamanan CRUD (Prepared Statements & Session)

> **Bobot Pertemuan:** 20% — Menutup 4 celah fatal pada CRUD dasar agar siap dipakai di aplikasi nyata (dan menjadi jembatan langsung ke Fase 5 & Laravel).  
> **File proyekmu:** Seluruh file di [php/login/](../php/login)

---

## 1. Gambaran Besar

Di Pertemuan 1–5, CRUD-mu sudah **berjalan**, tapi masih punya 4 lubang keamanan dan bug UX yang sangat berbahaya kalau dipakai di dunia nyata:
1. **SQL Injection & error tanda petik (`'`):** Coba tambah mahasiswa bernama `Ma'ruf Amin` pakai `'$nama'` biasa—query-mu langsung **error** karena tanda petik di `Ma'ruf` merusak kutip SQL! Lebih parah lagi, hacker bisa menyisipkan `' OR '1'='1`!
2. **Dashboard bisa ditembak langsung tanpa login:** Orang tinggal ketik `http://localhost:8000/login/dashboard.php` tanpa melewati `login.php`, dan semua data langsung terbuka!
3. **Kirim ulang saat tekan `F5` (Refresh):** Di `tambah.php`, kalau setelah sukses tambah data kamu tekan `F5`, data yang sama masuk lagi ke database!
4. **Password masih polos (`"1234"`):** Di aplikasi nyata, password wajib di-hash dengan `password_hash()` dan dicek dengan `password_verify()` (dibahas tuntas di Materi 52).

---

## 2. Analogi Dunia Nyata

Bayangkan **toko yang tadinya hanya pakai gembok mainan**:
- **Prepared Statements (`pg_query_params`)**: seperti mengirim surat perintah dan data isian di **dua amplop terpisah** ke PostgreSQL—jadi nama `Ma'ruf` atau kode hacker `' OR '1'='1` tidak akan pernah dianggap sebagai perintah SQL!
- **Session (`session_start()`)**: seperti **gelang tiket masuk** di taman hiburan. Setelah lolos di gerbang `login.php`, petugas memasangkan gelang `$_SESSION["login"] = true`. Di setiap wahana (`dashboard.php`, `tambah.php`, `ubah.php`, `hapus.php`), satpam mengecek gelang itu; kalau tidak punya, langsung diusir balik ke `login.php`!

---

## 3. Bedah Upgrade Baris per Baris

### Upgrade 1: Anti SQL Injection dengan `pg_query_params()` (`koneksi.php`)

Bandingkan cara lama vs cara aman:
```php
// CARA LAMA (Error jika nama = Ma'ruf & rentan SQL Injection!)
$query = "INSERT INTO mahasiswa (nama, npm, prodi, fakultas)
          VALUES ('$nama', '$npm', '$prodi', '$fakultas')";
$result = pg_query($conn, $query);

// CARA AMAN (Prepared Statement PostgreSQL)
$query = "INSERT INTO mahasiswa (nama, npm, prodi, fakultas)
          VALUES ($1, $2, $3, $4)";
$result = pg_query_params($conn, $query, [$nama, $npm, $prodi, $fakultas]);
```
**Penjelasan:**
- `$1, $2, $3, $4` adalah **placeholder** (kursi kosong).
- Data aslinya dikirim terpisah sebagai **array** di argumen ke-3 `pg_query_params($conn, $query, [...])`.
- Kita juga **tidak perlu** menaruh `htmlspecialchars()` saat menyimpan ke database—`htmlspecialchars()` cukup dipakai saat **mencetak** ke HTML di `dashboard.php` / `ubah.php`! (Jadi data di database tetap bersih asli apa adanya.)

Begitu juga untuk `ubah()` dan `hapus()`:
```php
function ubah($data)
{
    global $conn;
    $query = "UPDATE mahasiswa
              SET nama = $1, npm = $2, prodi = $3, fakultas = $4
              WHERE id = $5";

    $result = pg_query_params($conn, $query, [
        trim($data["nama"] ?? ''),
        trim($data["npm"] ?? ''),
        trim($data["prodi"] ?? ''),
        trim($data["fakultas"] ?? ''),
        (int) ($data["id"] ?? 0),
    ]);

    return $result ? pg_affected_rows($result) : 0;
}

function hapus($id)
{
    global $conn;
    $result = pg_query_params($conn, "DELETE FROM mahasiswa WHERE id = $1", [(int) $id]);
    return $result ? pg_affected_rows($result) : 0;
}
```

### Upgrade 2: Kunci Halaman dengan `session_start()`

1. Di **`login.php`** (di paling atas, saat username & password cocok):
   ```php
   session_start();
   if ($username === "admin" && $password === "1234") {
       $_SESSION["login"] = true;
       header("Location: dashboard.php");
       exit;
   }
   ```
2. Di paling atas **`dashboard.php`**, **`tambah.php`**, **`ubah.php`**, **`hapus.php`**:
   ```php
   session_start();
   if (!isset($_SESSION["login"])) {
       header("Location: login.php");
       exit;
   }
   ```
   *(Artinya: "Kalau belum punya gelang `$_SESSION['login']`, tendang balik ke `login.php` dan berhenti!")*

3. Buat file **`logout.php`** sederhana:
   ```php
   <?php
   session_start();
   session_destroy();
   header("Location: login.php");
   exit;
   ```

### Upgrade 3: Pola Post/Redirect/Get (PRG) di `tambah.php`

Setelah `tambah($_POST) > 0`, jangan diam di halaman `POST`:
```php
if (tambah($_POST) > 0) {
    header("Location: dashboard.php");
    exit;
}
```
Sekarang kalau user menekan `F5` di `dashboard.php`, data tidak akan terkirim dua kali!

---

## 4. Tebak Dulu!

1. Dengan `pg_query_params($conn, "... VALUES ($1, ...)", ["Ma'ruf"])`, apakah tanda petik di nama `Ma'ruf` masih bikin error SQL?
2. Jika seseorang belum login lalu langsung mengetik `http://localhost:8000/login/hapus.php?id=1` di browser, apa yang terjadi setelah kita pasang `session_start()`?

**Jawaban:**
1. **Tidak error sama sekali!** PostgreSQL memperlakukan `"Ma'ruf"` murni sebagai teks data, bukan perintah SQL.
2. Ia langsung ditendang ke `login.php` sebelum `hapus($id)` sempat dijalankan!

---

## 5. Daftar Periksa Lulus CRUD PHP + PostgreSQL

- [ ] Bisa menampilkan data (`SELECT`) ke tabel HTML dengan `htmlspecialchars()`.
- [ ] Bisa menambah data (`INSERT`) tanpa menyertakan kolom `id`.
- [ ] Bisa menghapus data (`DELETE`) dengan `WHERE id = $1`.
- [ ] Bisa mengubah data (`UPDATE`) dengan `SET ... WHERE id = $5` + `<input type="hidden" name="id" value="...">`.
- [ ] Sudah mengganti `pg_query` yang disambung string dengan `pg_query_params()`.
- [ ] Sudah mengunci `dashboard.php`, `tambah.php`, `ubah.php`, dan `hapus.php` dengan `session_start()`.
