<?php

namespace App\Controllers;

use App\Core\Database;

class ChatController
{
    public function index(): void
    {
        require_login();

        $pdo      = Database::getInstance()->getConnection();
        $userId   = (int) ($_SESSION['user_id'] ?? 0);
        $lawan    = (int) ($_GET['user'] ?? 0);
        $produkId = (int) ($_GET['produk'] ?? 0);

        $stmt = $pdo->prepare(
            "SELECT u.id_user,
                    COALESCE(t.nama_toko, u.nama) AS nama_tampil,
                    (SELECT c2.id_chat FROM chat c2
                     WHERE (c2.pengirim_id = u.id_user AND c2.penerima_id = ?)
                        OR (c2.pengirim_id = ? AND c2.penerima_id = u.id_user)
                     ORDER BY c2.id_chat DESC LIMIT 1) AS last_id,
                    (SELECT c2.pesan FROM chat c2
                     WHERE (c2.pengirim_id = u.id_user AND c2.penerima_id = ?)
                        OR (c2.pengirim_id = ? AND c2.penerima_id = u.id_user)
                     ORDER BY c2.id_chat DESC LIMIT 1) AS pesan_terakhir,
                    (SELECT c2.created_at FROM chat c2
                     WHERE (c2.pengirim_id = u.id_user AND c2.penerima_id = ?)
                        OR (c2.pengirim_id = ? AND c2.penerima_id = u.id_user)
                     ORDER BY c2.id_chat DESC LIMIT 1) AS waktu_terakhir,
                    (SELECT COUNT(*) FROM chat c3
                     WHERE c3.pengirim_id = u.id_user AND c3.penerima_id = ? AND c3.dibaca = 0) AS unread
             FROM users u
             LEFT JOIN toko t ON t.user_id = u.id_user
             WHERE u.id_user <> ?
               AND EXISTS (
                 SELECT 1 FROM chat c
                 WHERE (c.pengirim_id = u.id_user AND c.penerima_id = ?)
                    OR (c.penerima_id = u.id_user AND c.pengirim_id = ?)
               )
             ORDER BY last_id DESC"
        );
        $stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId, $userId]);
        $kontak = $stmt->fetchAll();

        $penerima    = null;
        $pesanChat   = [];
        $produkTanya = null;

        if ($lawan > 0 && $lawan !== $userId) {
            $stmt = $pdo->prepare(
                "SELECT u.id_user, COALESCE(t.nama_toko, u.nama) AS nama_tampil
                 FROM users u
                 LEFT JOIN toko t ON t.user_id = u.id_user
                 WHERE u.id_user = ? AND u.status = 'aktif' LIMIT 1"
            );
            $stmt->execute([$lawan]);
            $penerima = $stmt->fetch() ?: null;

            if ($penerima !== null) {
                $pdo->prepare('UPDATE chat SET dibaca = 1 WHERE pengirim_id = ? AND penerima_id = ? AND dibaca = 0')
                    ->execute([$lawan, $userId]);

                $stmt = $pdo->prepare(
                    "SELECT c.*, p.judul AS produk_judul, p.harga AS produk_harga, p.status AS produk_status
                     FROM chat c
                     LEFT JOIN produk p ON p.id_produk = c.produk_id
                     WHERE (c.pengirim_id = ? AND c.penerima_id = ?)
                        OR (c.pengirim_id = ? AND c.penerima_id = ?)
                     ORDER BY c.id_chat ASC"
                );
                $stmt->execute([$userId, $lawan, $lawan, $userId]);
                $pesanChat = $stmt->fetchAll();

                if ($produkId <= 0 && $pesanChat) {
                    for ($i = count($pesanChat) - 1; $i >= 0; $i--) {
                        if (!empty($pesanChat[$i]['produk_id'])) {
                            $produkId = (int) $pesanChat[$i]['produk_id'];
                            break;
                        }
                    }
                }

                if ($produkId > 0) {
                    $qProd = $pdo->prepare(
                        "SELECT p.id_produk, p.user_id, p.judul, p.harga, p.bisa_nego, p.status,
                                (SELECT pf.path FROM produk_foto pf WHERE pf.produk_id = p.id_produk ORDER BY pf.urutan ASC, pf.id_produk_foto ASC LIMIT 1) AS foto
                         FROM produk p
                         WHERE p.id_produk = ? LIMIT 1"
                    );
                    $qProd->execute([$produkId]);
                    $produkTanya = $qProd->fetch() ?: null;
                }
            }
        }

        view('chat.index', [
            'title'       => 'Pesan',
            'userId'      => $userId,
            'lawan'       => $lawan,
            'produkId'    => $produkId,
            'kontak'      => $kontak,
            'penerima'    => $penerima,
            'pesanChat'   => $pesanChat,
            'produkTanya' => $produkTanya,
        ]);
    }

    public function kirim(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/chat');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/chat');
        }

        $userId       = (int) $_SESSION['user_id'];
        $penerimaId   = (int) ($_POST['penerima_id'] ?? 0);
        $produkId     = (int) ($_POST['produk_id'] ?? 0);
        $hargaTawaran = (int) ($_POST['harga_tawaran'] ?? 0);
        $pesan        = trim((string) ($_POST['pesan'] ?? ''));

        $redirectUrl = '/chat?user=' . $penerimaId . ($produkId > 0 ? '&produk=' . $produkId : '');

        if ($penerimaId <= 0 || $penerimaId === $userId || mb_strlen($pesan) > 1000) {
            redirect('/chat');
        }

        $pdo = Database::getInstance()->getConnection();

        $cek = $pdo->prepare("SELECT id_user FROM users WHERE id_user = ? AND status = 'aktif' LIMIT 1");
        $cek->execute([$penerimaId]);
        if (!$cek->fetch()) {
            redirect('/chat');
        }

        $produkValid   = null;
        $statusTawaran = 'tidak_ada';
        $tawaranFinal  = null;

        if ($produkId > 0) {
            $qProd = $pdo->prepare("SELECT id_produk, user_id, judul, harga, bisa_nego, status FROM produk WHERE id_produk = ? LIMIT 1");
            $qProd->execute([$produkId]);
            $produkValid = $qProd->fetch() ?: null;
            if (!$produkValid) {
                $produkId = 0;
            }
        }

        if ($hargaTawaran > 0) {
            if (!$produkValid || $produkValid['status'] !== 'aktif' || !(bool) $produkValid['bisa_nego']) {
                $_SESSION['flash_error'] = 'Produk tidak tersedia atau tidak bisa dinegosiasi.';
                redirect($redirectUrl);
            }
            if ((int) $produkValid['user_id'] !== $penerimaId) {
                $_SESSION['flash_error'] = 'Hanya pembeli yang dapat mengajukan penawaran harga ke penjual.';
                redirect($redirectUrl);
            }
            if ($hargaTawaran < 1000 || $hargaTawaran >= (int) $produkValid['harga']) {
                $_SESSION['flash_error'] = 'Harga tawaran harus antara Rp1.000 dan di bawah harga asli (' . rupiah((int) $produkValid['harga']) . ').';
                redirect($redirectUrl);
            }

            $statusTawaran = 'diajukan';
            $tawaranFinal  = $hargaTawaran;
            if ($pesan === '') {
                $pesan = 'Mengajukan tawaran harga ' . rupiah($hargaTawaran) . ' untuk "' . $produkValid['judul'] . '".';
            }
        } elseif ($pesan === '') {
            redirect($redirectUrl);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO chat (pengirim_id, penerima_id, produk_id, pesan, harga_tawaran, status_tawaran)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $penerimaId,
            $produkId > 0 ? $produkId : null,
            $pesan,
            $tawaranFinal,
            $statusTawaran,
        ]);

        if ($statusTawaran === 'diajukan') {
            simpan_notifikasi(
                $penerimaId,
                'Tawaran Harga Baru',
                "Ada tawaran " . rupiah($tawaranFinal) . " untuk \"{$produkValid['judul']}\".",
                '/chat?user=' . $userId . '&produk=' . $produkId
            );
        }

        redirect($redirectUrl);
    }

    public function responTawaran(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/chat');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/chat');
        }

        $userId = (int) $_SESSION['user_id'];
        $chatId = (int) ($_POST['id_chat'] ?? 0);
        $aksi   = (string) ($_POST['aksi'] ?? '');

        if ($chatId <= 0 || !in_array($aksi, ['terima', 'tolak'], true)) {
            redirect('/chat');
        }

        $pdo  = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare(
            "SELECT c.*, p.judul
             FROM chat c
             LEFT JOIN produk p ON p.id_produk = c.produk_id
             WHERE c.id_chat = ? AND c.penerima_id = ? AND c.status_tawaran = 'diajukan'
             LIMIT 1"
        );
        $stmt->execute([$chatId, $userId]);
        $chat = $stmt->fetch();

        if (!$chat) {
            $_SESSION['flash_error'] = 'Tawaran tidak ditemukan atau sudah direspon.';
            redirect('/chat');
        }

        $statusBaru = $aksi === 'terima' ? 'diterima' : 'ditolak';
        $pdo->prepare('UPDATE chat SET status_tawaran = ? WHERE id_chat = ?')
            ->execute([$statusBaru, $chatId]);

        $judulProduk = $chat['judul'] ?? 'produk';
        $nominal     = rupiah((int) $chat['harga_tawaran']);
        $pesanBalas  = $aksi === 'terima'
            ? "Penjual menerima tawaran harga {$nominal} untuk \"{$judulProduk}\". Kamu bisa langsung checkout dengan harga nego!"
            : "Penjual menolak tawaran harga {$nominal} untuk \"{$judulProduk}\".";

        $pdo->prepare('INSERT INTO chat (pengirim_id, penerima_id, produk_id, pesan) VALUES (?, ?, ?, ?)')
            ->execute([$userId, (int) $chat['pengirim_id'], $chat['produk_id'], $pesanBalas]);

        simpan_notifikasi(
            (int) $chat['pengirim_id'],
            $aksi === 'terima' ? 'Tawaran Nego Diterima' : 'Tawaran Nego Ditolak',
            $pesanBalas,
            '/chat?user=' . $userId . ($chat['produk_id'] ? '&produk=' . (int) $chat['produk_id'] : '')
        );

        $redirectUrl = '/chat?user=' . (int) $chat['pengirim_id'] . ($chat['produk_id'] ? '&produk=' . (int) $chat['produk_id'] : '');
        redirect($redirectUrl);
    }
}
