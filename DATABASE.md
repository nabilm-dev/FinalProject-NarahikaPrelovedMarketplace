# Database Narahika

## File

- `database.sql` (root project) — schema lengkap + data demo. Satu-satunya file SQL.

## Cara import lewat phpMyAdmin

1. Jalankan **Laragon → Start All**.
2. Buka `http://localhost/phpmyadmin`.
3. Klik tab **Import**.
4. Pilih file `database.sql`.
5. Klik **Go / Kirim**.

File ini sudah membuat database `narahika_db` sendiri, jadi tidak perlu membuat database manual dulu.

## Cara import lewat terminal

Dari folder project:

```powershell
& "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe" -u root < database.sql
```

Kalau MySQL memakai password:

```powershell
& "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe" -u root -p < database.sql
```

## Peringatan

File SQL ini menjalankan `DROP TABLE` untuk nama tabel yang sama.
Jangan import ulang kalau sudah ada data penting.

## Akun demo

Semua password: `password123`

| Role | Email |
|---|---|
| Pembeli | `nabil@example.com` |
| Penjual | `toko@example.com` |
| Admin | `admin@example.com` |

## Cek berhasil

```sql
USE narahika_db;
SHOW TABLES;
SELECT id, nama, email, role FROM users;
```

Harus muncul 19 tabel, 3 user, 8 kategori, 1 toko, dan 1 produk.

## Daftar tabel dan padanan class diagram

| Tabel | Class diagram |
|---|---|
| `users` | Buyer, AdminWeb (dibedakan `role`) |
| `toko` | Seller (turunan Buyer) + `status_verifikasi` |
| `kategori` | Kategori |
| `produk` | Produk + `status` sebagai `statusValidasi` |
| `produk_foto` | FotoProduk |
| `keranjang` | (fitur tambahan, di luar class diagram) |
| `wishlist` | (fitur tambahan, di luar class diagram) |
| `pesanan` | Pesanan |
| `pesanan_item` | detail item pesanan |
| `pembayaran` | Pembayaran + `status_escrow` |
| `escrow_ledger` | riwayat tahan/cair dana |
| `pengiriman` | Pengiriman (`kurir`, `no_resi`, `status`) |
| `pesanan_timeline` | riwayat status pesanan |
| `retur` | Retur |
| `ulasan` | Ulasan |
| `chat` | PesanChat + `harga_tawaran`, `status_tawaran` |
| `laporan` | kelola sengketa |
| `penarikan_saldo` | Penarikan Saldo |
| `notifikasi` | notifikasi ke user |

## Status produk

| Status | Arti |
|---|---|
| `menunggu` | baru diposting seller, belum tampil di beranda |
| `aktif` | sudah divalidasi admin, tampil di katalog |
| `ditolak` | ditolak admin, `alasan_tolak` wajib diisi |
| `terjual` | sudah ada pembeli |
| `dihapus` | dihapus seller |

Default produk baru = `menunggu`. Jadi katalog hanya menampilkan `status = 'aktif'`.

## Setelah import

Koneksi database dibaca dari `.env` lewat `app/Core/Database.php`:

```
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=narahika_db
DB_USERNAME=root
DB_PASSWORD=
```

Salin `.env.example` menjadi `.env` lalu sesuaikan kalau perlu.

Tes koneksi:

```powershell
& "C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe" -r "define('BASE_PATH', __DIR__); require 'app/Helpers/helpers.php'; require 'app/Core/Database.php'; require 'app/Helpers/data.php'; load_env('.env'); \App\Core\Database::getInstance(); echo 'Koneksi OK';"
```

Kalau muncul `Koneksi OK`, database siap dipakai.

## Catatan

Schema sudah disesuaikan dengan class diagram, use case, dan sequence diagram
(validasi produk admin, verifikasi seller, escrow, pengiriman, retur, tarik saldo).
Kode PHP belum otomatis memakai tabel-tabel ini — migrasi dari `$_SESSION` ke PDO dikerjakan bertahap.
