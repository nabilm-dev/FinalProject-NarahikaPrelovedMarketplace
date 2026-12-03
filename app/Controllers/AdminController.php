<?php

namespace App\Controllers;

use App\Core\Database;

class AdminController
{
    public function index(): void
    {
        require_role('admin');
        view('admin.index', ['title' => 'Panel Admin']);
    }

    public function verifikasiSeller(): void
    {
        require_role('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            $_SESSION['flash_error'] = 'Permintaan tidak valid.';
            redirect('/admin');
        }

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
            $_SESSION['flash_error'] = 'Gagal memproses verifikasi: ' . $e->getMessage();
        }

        redirect('/admin');
    }

    public function validasiProduk(): void
    {
        require_role('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            $_SESSION['flash_error'] = 'Permintaan tidak valid.';
            redirect('/admin');
        }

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

        redirect('/admin');
    }

    public function prosesRetur(): void
    {
        require_role('admin');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
            $_SESSION['flash_error'] = 'Permintaan tidak valid.';
            redirect('/admin');
        }

        $pdo     = Database::getInstance()->getConnection();
        $adminId = (int) $_SESSION['user_id'];
        $returId = (int) ($_POST['retur_id'] ?? 0);
        $aksi    = (string) ($_POST['aksi'] ?? '');
        $catatan = trim((string) ($_POST['catatan_admin'] ?? ''));

        $stmt = $pdo->prepare(
            "SELECT r.*, p.nomor, p.total, p.metode_bayar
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
                    $pdo->prepare("UPDATE pembayaran SET status = 'dikembalikan', status_escrow = 'direfund' WHERE pesanan_id = ?")
                        ->execute([(int) $retur['pesanan_id']]);
                    $pdo->prepare("UPDATE escrow_ledger SET status = 'dikembalikan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")
                        ->execute([(int) $retur['pesanan_id']]);
                    $pdo->prepare("INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'refund', ?, 'dikembalikan', 'Refund retur disetujui admin')")
                        ->execute([(int) $retur['pesanan_id'], (int) $retur['total']]);
                }

                simpan_notifikasi(
                    (int) $retur['pembeli_id'],
                    'Retur Disetujui',
                    "Pengajuan retur untuk pesanan {$retur['nomor']} disetujui. Dana dikembalikan.",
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
                $_SESSION['flash_success'] = "Retur pesanan {$retur['nomor']} ditolak.";
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Gagal memproses retur: ' . $e->getMessage();
        }

        redirect('/admin');
    }
}
