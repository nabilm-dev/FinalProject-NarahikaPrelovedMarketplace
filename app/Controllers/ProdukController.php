<?php

namespace App\Controllers;

use App\Core\Database;
use App\Models\Keranjang;
use App\Models\Produk;
use App\Models\Wishlist;

class ProdukController
{
    public function index(): void
    {
        redirect('/');
    }

    public function detail(): void
    {
        view('produk.detail', ['title' => 'Detail Produk']);
    }

    public function wishlist(): void
    {
        view('produk.wishlist', ['title' => 'Wishlist']);
    }

    public function posting(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanPosting();
            return;
        }

        view('produk.posting', ['title' => 'Posting Barang']);
    }

    private function simpanPosting(): void
    {
        require_role('seller');

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.';
            redirect('/produk/posting');
        }

        $pdo         = Database::getInstance()->getConnection();
        $userId      = (int) $_SESSION['user_id'];
        $produkModel = new Produk();
        $kategoriMap = $produkModel->kategoriMap();

        $stmt = $pdo->prepare("SELECT id_toko, status_verifikasi, provinsi, kota FROM toko WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $toko = $stmt->fetch();

        if (!$toko || $toko['status_verifikasi'] !== 'terverifikasi') {
            $_SESSION['flash_error'] = 'Toko kamu belum terverifikasi.';
            redirect('/produk/posting');
        }

        $judul     = trim((string) ($_POST['judul'] ?? ''));
        $kategori  = trim((string) ($_POST['kategori'] ?? ''));
        $ukuran    = trim((string) ($_POST['ukuran'] ?? ''));
        $berat     = (int) ($_POST['berat'] ?? 0);
        $kondisi   = trim((string) ($_POST['kondisi'] ?? ''));
        $deskripsi = trim((string) ($_POST['deskripsi'] ?? ''));
        $harga     = (int) ($_POST['harga'] ?? 0);
        $bisaNego  = isset($_POST['bisa_nego']) ? 1 : 0;
        $lokasi    = trim((string) ($_POST['lokasi'] ?? ''));
        $metode    = trim((string) ($_POST['metode'] ?? ''));

        $old = compact('judul', 'kategori', 'ukuran', 'berat', 'kondisi', 'deskripsi', 'harga', 'bisaNego', 'lokasi', 'metode');
        $kembali = function (string $pesan) use ($old): void {
            $_SESSION['flash_error'] = $pesan;
            $_SESSION['flash_old']   = $old;
            redirect('/produk/posting');
        };

        if (mb_strlen($judul) < 3 || mb_strlen($judul) > 150) {
            $kembali('Judul barang harus 3-150 karakter.');
        }
        if (!isset($kategoriMap[$kategori])) {
            $kembali('Pilih kategori yang valid.');
        }
        if (!in_array($ukuran, $produkModel->ukuran(), true)) {
            $kembali('Pilih ukuran yang valid.');
        }
        if ($berat < 1 || $berat > 50000) {
            $kembali('Berat barang harus antara 1 - 50.000 gram.');
        }
        if (!in_array($kondisi, ['like_new', 'bekas_baik', 'ada_minus'], true)) {
            $kembali('Pilih kondisi barang.');
        }
        if (mb_strlen($deskripsi) < 5 || mb_strlen($deskripsi) > 2000) {
            $kembali('Deskripsi barang harus 5-2000 karakter.');
        }
        if ($harga < 1000) {
            $kembali('Harga minimal Rp1.000.');
        }
        if (mb_strlen($lokasi) < 3 || mb_strlen($lokasi) > 150) {
            $kembali('Lokasi barang wajib diisi (minimal 3 karakter).');
        }
        if (!in_array($metode, ['kirim', 'cod', 'keduanya'], true)) {
            $kembali('Pilih metode penyerahan.');
        }

        // Validasi dan upload 1-8 foto
        $filesRaw = $_FILES['foto'] ?? null;
        $fotoList = [];
        if (is_array($filesRaw) && isset($filesRaw['name']) && is_array($filesRaw['name'])) {
            $jumlah = count($filesRaw['name']);
            for ($i = 0; $i < $jumlah; $i++) {
                if (($filesRaw['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $fotoList[] = [
                    'name'     => $filesRaw['name'][$i],
                    'type'     => $filesRaw['type'][$i],
                    'tmp_name' => $filesRaw['tmp_name'][$i],
                    'error'    => $filesRaw['error'][$i],
                    'size'     => $filesRaw['size'][$i],
                ];
            }
        }

        if (count($fotoList) < 1 || count($fotoList) > 8) {
            $kembali('Unggah 1 sampai 8 foto barang.');
        }

        $uploadedPaths = [];
        try {
            foreach ($fotoList as $f) {
                $path = upload_gambar($f, 'produk', 5 * 1024 * 1024);
                if ($path !== null) {
                    $uploadedPaths[] = $path;
                }
            }
        } catch (\RuntimeException $e) {
            foreach ($uploadedPaths as $p) {
                if (is_file(BASE_PATH . '/public/' . $p)) {
                    @unlink(BASE_PATH . '/public/' . $p);
                }
            }
            $kembali($e->getMessage());
        }

        $bagian   = array_map('trim', explode(',', $lokasi));
        $provinsi = count($bagian) > 1 ? array_pop($bagian) : ($toko['provinsi'] ?? '');
        $kota     = $bagian ? implode(', ', $bagian) : ($toko['kota'] ?? $lokasi);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO produk
                    (toko_id, user_id, kategori_id, judul, ukuran, kondisi, harga, berat_gram,
                     lokasi, provinsi, kota, bisa_nego, metode, deskripsi, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')"
            );
            $stmt->execute([
                (int) $toko['id_toko'],
                $userId,
                $kategoriMap[$kategori],
                $judul,
                $ukuran,
                $kondisi,
                $harga,
                $berat,
                $lokasi,
                $provinsi ?: 'Jawa Barat',
                $kota ?: $lokasi,
                $bisaNego,
                $metode,
                $deskripsi,
            ]);
            $produkId = (int) $pdo->lastInsertId();

            $insFoto = $pdo->prepare('INSERT INTO produk_foto (produk_id, path, urutan) VALUES (?, ?, ?)');
            foreach ($uploadedPaths as $idx => $path) {
                $insFoto->execute([$produkId, $path, $idx + 1]);
            }

            $admins = $pdo->query("SELECT id_user FROM users WHERE role = 'admin' AND status = 'aktif'")->fetchAll();
            foreach ($admins as $adm) {
                simpan_notifikasi(
                    (int) $adm['id_user'],
                    'Validasi Barang Baru',
                    "Produk \"{$judul}\" menunggu validasi admin.",
                    '/admin'
                );
            }

            $pdo->commit();
            $_SESSION['flash_success'] = 'Barang berhasil diunggah dan menunggu validasi admin.';
            redirect('/produk/posting');
        } catch (\Throwable $e) {
            $pdo->rollBack();
            foreach ($uploadedPaths as $p) {
                if (is_file(BASE_PATH . '/public/' . $p)) {
                    @unlink(BASE_PATH . '/public/' . $p);
                }
            }
            $kembali('Gagal menyimpan barang: ' . $e->getMessage());
        }
    }

    public function wishlistAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/');
        }

        $aksi   = (string) ($_POST['aksi'] ?? '');
        $id     = (int) ($_POST['id'] ?? 0);
        $produk = $id > 0 ? (new Produk())->find($id) : null;

        if ($produk !== null) {
            if ($aksi === 'wishlist') {
                (new Wishlist())->toggle($id);
            } elseif ($aksi === 'cart' || $aksi === 'buy_now') {
                if (is_logged_in() && (int) $produk['user_id'] === (int) $_SESSION['user_id']) {
                    $_SESSION['flash_error'] = 'Kamu tidak bisa membeli produk milikmu sendiri.';
                } else {
                    (new Keranjang())->tambah($id, (int) ($_POST['qty'] ?? 1));
                    if ($aksi === 'buy_now') {
                        redirect('/keranjang/checkout');
                    }
                }
            }
        }

        $kembali = $_SERVER['HTTP_REFERER'] ?? '';
        $host    = parse_url($kembali, PHP_URL_HOST);

        if ($kembali === '' || ($host !== null && $host !== ($_SERVER['HTTP_HOST'] ?? ''))) {
            redirect('/');
        }

        redirect($kembali);
    }
}
