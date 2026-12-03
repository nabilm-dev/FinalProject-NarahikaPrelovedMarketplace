# Narahika Preloved Store

Marketplace barang preloved: pembeli, penjual (toko), dan admin.

## Struktur

```
app/
  Controllers/     logika per halaman (Home, Auth, Produk, Keranjang, Pembayaran, Profil, Seller, Chat)
  Core/            Database (PDO singleton)
  Helpers/         helpers.php (e, csrf, flash, view, url), data.php (data contoh + ongkir + pesanan)
  Models/          User, Produk, Keranjang, Wishlist
  Services/        AuthService
public/            docroot: index.php (front controller) + assets/ + uploads/
views/             tampilan per halaman, dipanggil lewat view()
database.sql       schema + data demo
.env.example       contoh konfigurasi
```

Request masuk ke `public/index.php`, dicocokkan ke tabel `$routes`, lalu memanggil controller.

## Menjalankan

Laragon: docroot diarahkan ke folder `public/`, atau buka
`http://localhost/FP-NARAHIKA/public/`.

Tanpa Apache:

```powershell
& "C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe" -S 127.0.0.1:8100 -t public
```

## Setup

1. Salin `.env.example` menjadi `.env`, sesuaikan kredensial database.
2. Import `database.sql` (lihat `DATABASE.md`).
3. Buka halaman utama. Akun demo ada di `DATABASE.md`.

## Rute utama

| URL | Halaman |
|---|---|
| `/` | katalog + filter |
| `/login`, `/register`, `/forgot-password` | autentikasi |
| `/produk/detail?id=1` | detail produk |
| `/wishlist`, `/keranjang` | wishlist & keranjang |
| `/keranjang/checkout` → `/keranjang/ringkasan` | checkout |
| `/pembayaran` → `/pembayaran/status` | bayar & lacak pesanan |
| `/profil/pembeli`, `/profil/penjual`, `/profil/riwayat` | profil |
| `/seller/daftar` | pengajuan toko |
| `/chat` | pesan |

Aksi POST memakai awalan `/aksi/...` (wishlist, keranjang, checkout, bayar, chat, jadi-penjual).
