<?php

namespace App\Controllers;

use App\Core\Database;

class ChatController
{
    public function index(): void
    {
        require_login();
        view('chat.index', ['title' => 'Pesan']);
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

        $userId     = (int) $_SESSION['user_id'];
        $penerimaId = (int) ($_POST['penerima_id'] ?? 0);
        $pesan      = trim((string) ($_POST['pesan'] ?? ''));

        if ($penerimaId <= 0 || $penerimaId === $userId || $pesan === '' || mb_strlen($pesan) > 1000) {
            redirect('/chat');
        }

        $pdo = Database::getInstance()->getConnection();

        $cek = $pdo->prepare("SELECT id_user FROM users WHERE id_user = ? AND status = 'aktif' LIMIT 1");
        $cek->execute([$penerimaId]);

        if (!$cek->fetch()) {
            redirect('/chat');
        }

        $stmt = $pdo->prepare('INSERT INTO chat (pengirim_id, penerima_id, pesan) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $penerimaId, $pesan]);

        redirect('/chat?user=' . $penerimaId);
    }
}
