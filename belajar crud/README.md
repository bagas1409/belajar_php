# Belajar CRUD PHP + PostgreSQL (6 Pertemuan)

Kurikulum ini disusun dari proyek latihanmu di [php/login](../php/login) agar setiap aksi (`Read`, `Create`, `Delete`, `Update`, `Login`, dan `Keamanan`) dipelajari **satu per satu** dengan bobot yang jelas.

## Peta 6 Pertemuan

| Pertemuan | Topik Utama | Bobot Pembelajaran | File Rujukan |
| :---: | :--- | :--- | :--- |
| **1** | **Koneksi & Tampil Data (Read)** | `pg_connect`, `pg_query`, `pg_fetch_assoc`, `require __DIR__`, `foreach` ke tabel HTML | [pertemuan-01-koneksi-dan-tampil-data.md](pertemuan-01-koneksi-dan-tampil-data.md) |
| **2** | **Tambah Data (Create / `INSERT`)** | Form `POST`, `isset($_POST["submit"])`, `INSERT INTO ... (kolom) VALUES (...)`, `pg_affected_rows($result)` | [pertemuan-02-tambah-data-insert.md](pertemuan-02-tambah-data-insert.md) |
| **3** | **Hapus Data (Delete / `DELETE`)** | Link `?id=...`, `$_GET["id"]`, casting `(int)`, `DELETE ... WHERE id = $id`, konfirmasi hapus | [pertemuan-03-hapus-data-delete.md](pertemuan-03-hapus-data-delete.md) |
| **4** | **Ubah Data (Update / `UPDATE`)** | Ambil 1 baris data lama ke `value="..."`, `<input type="hidden" name="id" value="...">`, `UPDATE ... SET ... WHERE id = $id` | [pertemuan-04-ubah-data-update.md](pertemuan-04-ubah-data-update.md) |
| **5** | **Login Sederhana & Redirect** | `action=""`, aturan `header("Location: ...")` + `exit;` **sebelum** HTML, pesan error | [pertemuan-05-login-sederhana-dan-redirect.md](pertemuan-05-login-sederhana-dan-redirect.md) |
| **6** | **Upgrade Keamanan CRUD** | Anti SQL Injection (`pg_query_params`), anti-XSS (`htmlspecialchars`), PRG, & `session_start()` | [pertemuan-06-upgrade-keamanan-crud.md](pertemuan-06-upgrade-keamanan-crud.md) |

## Cara Menjalankan Proyek Latihan
```powershell
cd d:\backup\php\belajar\php
php -S localhost:8000
```
Lalu buka `http://localhost:8000/login/dashboard.php` di browser.
