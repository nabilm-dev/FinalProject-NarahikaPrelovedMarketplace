<?php

namespace App\Controllers;

use App\Core\Database;

class AdminController
{
    public function index(): void
    {
        require_role('admin');

        $pdo = Database::getInstance()->getConnection();

        $pendingToko = $pdo->query(
            "SELECT t.*, u.nama AS nama_user, u.email
             FROM toko t
             INNER JOIN users u ON u.id_user = t.user_id
             WHERE t.status_verifikasi = 'menunggu'
             ORDER BY t.created_at ASC"
        )->fetchAll();

        $pendingProduk = $pdo->query(
            "SELECT p.*, k.nama AS kategori, t.nama_toko, u.nama AS penjual
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             INNER JOIN users u    ON u.id_user = p.user_id
             WHERE p.status = 'menunggu'
             ORDER BY p.created_at ASC"
        )->fetchAll();

        $fotoProdukMap = [];
        if ($pendingProduk) {
            $pIds = array_map(fn($r) => (int) $r['id_produk'], $pendingProduk);
            $ph   = implode(',', array_fill(0, count($pIds), '?'));
            $qFt  = $pdo->prepare("SELECT produk_id, path FROM produk_foto WHERE produk_id IN ({$ph}) ORDER BY urutan ASC, id_produk_foto ASC");
            $qFt->execute($pIds);
            foreach ($qFt->fetchAll() as $ft) {
                $fotoProdukMap[(int) $ft['produk_id']][] = $ft['path'];
            }
        }

        $pendingRetur = $pdo->query(
            "SELECT r.*, p.nomor, p.total, p.metode_bayar, u.nama AS pembeli,
                    COALESCE((SELECT pi.judul FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1), '-') AS barang,
                    (SELECT pi.foto_path FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1) AS foto_barang
             FROM retur r
             INNER JOIN pesanan p ON p.id_pesanan = r.pesanan_id
             INNER JOIN users u   ON u.id_user = r.pembeli_id
             WHERE r.status = 'diajukan'
             ORDER BY r.created_at ASC"
        )->fetchAll();

        view('admin.index', [
            'title'         => 'Panel Admin',
            'pendingToko'   => $pendingToko,
            'pendingProduk' => $pendingProduk,
            'fotoProdukMap' => $fotoProdukMap,
            'pendingRetur'  => $pendingRetur,
        ]);
    }

    public function verifikasiSeller(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $pdo     = Database::getInstance()->getConnection();
        $adminId = (int) $_SESSION['user_id'];
        $tokoId  = (int) ($_POST['toko_id'] ?? 0);
        $aksi    = (string) ($_POST['aksi'] ?? '');
        $alasan  = trim((string) ($_POST['alasan_tolak'] ?? ''));

        $stmt = $pdo->prepare('SELECT id_toko, user_id, nama_toko FROM toko WHERE id_toko = ? LIMIT 1');
        $stmt->execute([$tokoId]);
        $toko = $stmt->fetch();

        if (!$toko) {
            $_SESSION['flash_error'] = 'Data toko tidak ditemukan.';
            redirect('/admin');
        }

        $pdo->beginTransaction();
        try {
            if ($aksi === 'setujui') {
                $pdo->prepare(
                    "UPDATE toko SET status_verifikasi = 'terverifikasi', alasan_tolak = NULL, diverifikasi_oleh = ?, diverifikasi_at = NOW() WHERE id_toko = ?"
                )->execute([$adminId, $tokoId]);
                $pdo->prepare("UPDATE users SET role = 'seller' WHERE id_user = ? AND role = 'buyer'")
                    ->execute([(int) $toko['user_id']]);

                simpan_notifikasi(
                    (int) $toko['user_id'],
                    'Toko Disetujui',
                    "Toko \"{$toko['nama_toko']}\" sudah diverifikasi. Kamu sekarang bisa memposting barang.",
                    '/produk/posting'
                );
                $_SESSION['flash_success'] = "Toko \"{$toko['nama_toko']}\" berhasil disetujui.";
            } elseif ($aksi === 'tolak') {
                $alasanFinal = $alasan !== '' ? $alasan : 'Data belum lengkap.';
                $pdo->prepare(
                    "UPDATE toko SET status_verifikasi = 'ditolak', alasan_tolak = ?, diverifikasi_oleh = ?, diverifikasi_at = NOW() WHERE id_toko = ?"
                )->execute([$alasanFinal, $adminId, $tokoId]);

                simpan_notifikasi(
                    (int) $toko['user_id'],
                    'Pengajuan Toko Ditolak',
                    "Pengajuan toko \"{$toko['nama_toko']}\" ditolak: {$alasanFinal}",
                    '/seller/daftar'
                );
                $_SESSION['flash_success'] = "Toko \"{$toko['nama_toko']}\" ditolak.";
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('AdminController::verifikasiSeller error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses verifikasi toko. Silakan coba lagi.';
        }

        redirect('/admin');
    }

    public function validasiProduk(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $pdo      = Database::getInstance()->getConnection();
        $adminId  = (int) $_SESSION['user_id'];
        $produkId = (int) ($_POST['produk_id'] ?? 0);
        $aksi     = (string) ($_POST['aksi'] ?? '');
        $alasan   = trim((string) ($_POST['alasan_tolak'] ?? ''));

        $stmt = $pdo->prepare('SELECT id_produk, user_id, judul FROM produk WHERE id_produk = ? LIMIT 1');
        $stmt->execute([$produkId]);
        $produk = $stmt->fetch();

        if (!$produk) {
            $_SESSION['flash_error'] = 'Produk tidak ditemukan.';
            redirect('/admin');
        }

        $pdo->beginTransaction();
        try {
            if ($aksi === 'setujui') {
                $pdo->prepare(
                    "UPDATE produk SET status = 'aktif', alasan_tolak = NULL, divalidasi_oleh = ?, divalidasi_at = NOW() WHERE id_produk = ?"
                )->execute([$adminId, $produkId]);

                simpan_notifikasi(
                    (int) $produk['user_id'],
                    'Produk Lolos Validasi',
                    "Produk \"{$produk['judul']}\" sudah tampil di katalog.",
                    '/produk/detail?id=' . $produkId
                );
                $_SESSION['flash_success'] = "Produk \"{$produk['judul']}\" disetujui dan tampil di katalog.";
            } elseif ($aksi === 'tolak') {
                $alasanFinal = $alasan !== '' ? $alasan : 'Data atau foto produk belum sesuai ketentuan.';
                $pdo->prepare(
                    "UPDATE produk SET status = 'ditolak', alasan_tolak = ?, divalidasi_oleh = ?, divalidasi_at = NOW() WHERE id_produk = ?"
                )->execute([$alasanFinal, $adminId, $produkId]);

                simpan_notifikasi(
                    (int) $produk['user_id'],
                    'Produk Ditolak',
                    "Produk \"{$produk['judul']}\" ditolak: {$alasanFinal}",
                    '/produk/posting'
                );
                $_SESSION['flash_success'] = "Produk \"{$produk['judul']}\" ditolak.";
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('AdminController::validasiProduk error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses validasi produk. Silakan coba lagi.';
        }

        redirect('/admin');
    }

    public function prosesRetur(): void
    {
        require_role('admin');
        require_post_csrf('/admin');

        $pdo     = Database::getInstance()->getConnection();
        $adminId = (int) $_SESSION['user_id'];
        $returId = (int) ($_POST['retur_id'] ?? 0);
        $aksi    = (string) ($_POST['aksi'] ?? '');
        $catatan = trim((string) ($_POST['catatan_admin'] ?? ''));

        $stmt = $pdo->prepare(
            "SELECT r.*, p.nomor, p.total, p.subtotal, p.komisi, p.metode_bayar, p.status AS status_pesanan,
                    p.penjual_id, p.toko_id
             FROM retur r
             INNER JOIN pesanan p ON p.id_pesanan = r.pesanan_id
             WHERE r.id_retur = ? LIMIT 1"
        );
        $stmt->execute([$returId]);
        $retur = $stmt->fetch();

        if (!$retur) {
            $_SESSION['flash_error'] = 'Data retur tidak ditemukan.';
            redirect('/admin');
        }

        $pdo->beginTransaction();
        try {
            if ($aksi === 'setujui') {
                $pdo->prepare(
                    "UPDATE retur SET status = 'diterima', catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW() WHERE id_retur = ?"
                )->execute([$catatan !== '' ? $catatan : 'Retur disetujui admin.', $adminId, $returId]);

                $pdo->prepare("UPDATE pesanan SET status = 'retur' WHERE id_pesanan = ?")
                    ->execute([(int) $retur['pesanan_id']]);

                $pdo->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'retur', ?)")
                    ->execute([(int) $retur['pesanan_id'], 'Retur disetujui admin. Dana dikembalikan ke pembeli.']);

                if ($retur['metode_bayar'] !== 'cod') {
                    if ($retur['status_pesanan'] === 'selesai' && !empty($retur['toko_id'])) {
                        $danaPenjual = max(0, (int) $retur['subtotal'] - (int) $retur['komisi']);
                        $pdo->prepare('UPDATE toko SET saldo = GREATEST(0, CAST(saldo AS SIGNED) - ?) WHERE id_toko = ?')
                            ->execute([$danaPenjual, (int) $retur['toko_id']]);
                    }
                    $pdo->prepare('UPDATE users SET saldo = saldo + ? WHERE id_user = ?')
                        ->execute([(int) $retur['total'], (int) $retur['pembeli_id']]);
                    $pdo->prepare("UPDATE pembayaran SET status = 'dikembalikan', status_escrow = 'direfund' WHERE pesanan_id = ?")
                        ->execute([(int) $retur['pesanan_id']]);
                    $pdo->prepare("UPDATE escrow_ledger SET status = 'dikembalikan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")
                        ->execute([(int) $retur['pesanan_id']]);
                    $pdo->prepare("INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'refund', ?, 'dikembalikan', 'Refund retur ke Saldo Narahika pembeli')")
                        ->execute([(int) $retur['pesanan_id'], (int) $retur['total']]);

                    $pesanBuyer  = "Pengajuan retur pesanan {$retur['nomor']} disetujui. Dana sebesar " . rupiah((int) $retur['total']) . ' sudah masuk ke Saldo Narahika kamu.';
                    $pesanSeller = "Retur pesanan {$retur['nomor']} disetujui admin. Dana dikembalikan ke Saldo Narahika (Dompet Narahika) pembeli (tidak masuk ke saldo toko / dipotong dari saldo toko), dan barang akan dikembalikan ke penjual.";
                } else {
                    $pesanBuyer  = "Pengajuan retur pesanan COD {$retur['nomor']} disetujui. Pengembalian dana diselesaikan langsung dengan penjual.";
                    $pesanSeller = "Retur pesanan COD {$retur['nomor']} disetujui admin. Karena tanpa escrow, pengembalian dana tunai/transfer diselesaikan langsung antara penjual dan pembeli saat barang retur diterima kembali.";
                }

                simpan_notifikasi(
                    (int) $retur['pembeli_id'],
                    'Retur Disetujui',
                    $pesanBuyer,
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                simpan_notifikasi(
                    (int) $retur['penjual_id'],
                    'Retur Pesanan Disetujui',
                    $pesanSeller,
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                $_SESSION['flash_success'] = "Retur pesanan {$retur['nomor']} disetujui.";
            } elseif ($aksi === 'tolak') {
                $catatanFinal = $catatan !== '' ? $catatan : 'Bukti retur belum memenuhi syarat.';
                $pdo->prepare(
                    "UPDATE retur SET status = 'ditolak', catatan_admin = ?, diproses_oleh = ?, diproses_at = NOW() WHERE id_retur = ?"
                )->execute([$catatanFinal, $adminId, $returId]);

                simpan_notifikasi(
                    (int) $retur['pembeli_id'],
                    'Retur Ditolak',
                    "Pengajuan retur untuk pesanan {$retur['nomor']} ditolak: {$catatanFinal}",
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                simpan_notifikasi(
                    (int) $retur['penjual_id'],
                    'Pengajuan Retur Ditolak',
                    "Pengajuan retur pesanan {$retur['nomor']} ditolak admin.",
                    '/pembayaran/status?nomor=' . urlencode($retur['nomor'])
                );
                $_SESSION['flash_success'] = "Retur pesanan {$retur['nomor']} ditolak.";
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            error_log('AdminController::prosesRetur error: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal memproses retur. Silakan coba lagi.';
        }

        redirect('/admin');
    }
}
