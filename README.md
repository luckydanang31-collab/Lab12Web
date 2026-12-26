# Praktikum 12: Integrasi API dan Web Dinamis

## Pemasangan
1. Backup project, lalu salin folder `api/`, `assets/`, `module/` ke dalam `Lab10Web/` (jangan menimpa folder lama).
2. Daftarkan route `artikel/api-demo` pada whitelist `index.php`, mengikuti pola route yang sudah ada.
3. Sesuaikan dengan project:
   - tabel `artikel` dengan kolom `id`, `judul`, `isi`;
   - koneksi `$db->conn`. Jika private, tambahkan di `Database.php`:
     `public function getConnection() { return $this->conn; }`
     lalu di `api/artikel.php` pakai `$conn = $db->getConnection();`
   - kunci session login `$_SESSION['user']` (samakan dengan Praktikum 11).
4. Jika session Praktikum 11 memakai pengaturan khusus (mis. `session_name`), terapkan juga di endpoint.
5. Jalankan Apache dan MySQL, lalu buka halaman demo lewat `index.php`.

## Endpoint: `/Lab10Web/api/artikel.php`
| Method | URL | Body JSON | Sukses | Login + CSRF |
|---|---|---|---|---|
| GET | artikel.php | - | 200 | Tidak |
| POST | artikel.php | judul, isi | 201 | Ya |
| PUT | artikel.php?id=1 | judul, isi | 200 | Ya |
| PATCH | artikel.php?id=1 | judul dan/atau isi | 200 | Ya |
| DELETE | artikel.php?id=1 | - | 200 | Ya |

Request yang mengubah data mengirim header `Content-Type: application/json` (jika ada body) dan `X-CSRF-Token`.
Token dibuat oleh halaman demo dan disimpan di session.

Respons: `{"success":true,"data":[...]}` atau `{"success":false,"message":"..."}`

Status error: 400 input/ID tidak valid, 401 belum login, 403 token CSRF salah, 404 artikel tidak ada,
405 method tidak didukung, 500 kesalahan server.
