<?php

namespace App\Controllers;

use App\Core\Database;

class ProfilController
{
    public function pembeli(): void
    {
        view('profil.pembeli', ['title' => 'Profil Pembeli']);
    }

    public function penjual(): void
    {
        view('profil.penjual', ['title' => 'Profil Penjual']);
    }

    public function edit(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanProfil();
            return;
        }
        view('profil.edit', ['title' => 'Edit Profil']);
    }

    private function simpanProfil(): void
    {
        require_login();

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/profil/edit');
        }

        $pdo    = Database::getInstance()->getConnection();
        $userId = (int) $_SESSION['user_id'];

        $nama      = trim((string) ($_POST['nama'] ?? ''));
        $email     = strtolower(trim((string) ($_POST['email'] ?? '')));
        $noHp      = trim((string) ($_POST['no_hp'] ?? ''));
        $alamat    = trim((string) ($_POST['alamat'] ?? ''));
        $provinsi  = trim((string) ($_POST['provinsi'] ?? ''));
        $kota      = trim((string) ($_POST['kota'] ?? ''));
        $kecamatan = trim((string) ($_POST['kecamatan'] ?? ''));
        $kodePos   = trim((string) ($_POST['kode_pos'] ?? ''));
        $bio       = trim((string) ($_POST['bio'] ?? ''));

        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $_SESSION['flash_error'] = 'Nama lengkap harus 2-100 karakter.';
            redirect('/profil/edit');
        }
        if (!validate_email($email) || strlen($email) > 150) {
            $_SESSION['flash_error'] = 'Format email tidak valid.';
            redirect('/profil/edit');
        }

        $cekEmail = $pdo->prepare('SELECT id_user FROM users WHERE email = ? AND id_user <> ? LIMIT 1');
        $cekEmail->execute([$email, $userId]);
        if ($cekEmail->fetch()) {
            $_SESSION['flash_error'] = 'Email sudah digunakan akun lain.';
            redirect('/profil/edit');
        }

        if ($noHp !== '' && !preg_match('/^[0-9+ ]{9,15}$/', $noHp)) {
            $_SESSION['flash_error'] = 'Nomor HP tidak valid (9-15 digit).';
            redirect('/profil/edit');
        }
        if ($provinsi !== '' && !in_array($provinsi, daftarProvinsi(), true)) {
            $_SESSION['flash_error'] = 'Provinsi tidak valid.';
            redirect('/profil/edit');
        }
        if ($kodePos !== '' && !preg_match('/^[0-9]{5}$/', $kodePos)) {
            $_SESSION['flash_error'] = 'Kode pos harus 5 angka.';
            redirect('/profil/edit');
        }

        $fotoPath = null;
        try {
            $fotoPath = upload_gambar($_FILES['foto_profil'] ?? [], 'profil');
        } catch (\RuntimeException $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            redirect('/profil/edit');
        }

        $stmt = $pdo->prepare(
            "UPDATE users SET
                nama = ?, email = ?, no_hp = ?, alamat = ?, provinsi = ?, kota = ?, kecamatan = ?,
                kode_pos = ?, bio = ?, foto = COALESCE(?, foto)
             WHERE id_user = ?"
        );
        $stmt->execute([
            $nama,
            $email,
            $noHp !== '' ? $noHp : null,
            $alamat !== '' ? $alamat : null,
            $provinsi !== '' ? $provinsi : null,
            $kota !== '' ? $kota : null,
            $kecamatan !== '' ? $kecamatan : null,
            $kodePos !== '' ? $kodePos : null,
            $bio !== '' ? mb_substr($bio, 0, 300) : null,
            $fotoPath,
            $userId,
        ]);

        $_SESSION['nama']  = $nama;
        $_SESSION['email'] = $email;
        $_SESSION['flash_success'] = 'Profil berhasil diperbarui.';
        redirect('/profil/edit');
    }

    public function riwayat(): void
    {
        view('profil.riwayat', ['title' => 'Riwayat']);
    }

    public function rating(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->simpanRating();
            return;
        }
        view('profil.rating', ['title' => 'Beri Rating']);
    }

    private function simpanRating(): void
    {
        require_login();

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/profil/rating');
        }

        $pdo     = Database::getInstance()->getConnection();
        $userId  = (int) $_SESSION['user_id'];
        $kode    = trim((string) ($_POST['kode_pesanan'] ?? ''));
        $bintang = (int) ($_POST['bintang'] ?? 0);
        $ulasan  = trim((string) ($_POST['ulasan'] ?? ''));

        if ($kode === '' || $bintang < 1 || $bintang > 5) {
            $_SESSION['flash_error'] = 'Pilih pesanan dan rating bintang (1-5).';
            redirect('/profil/rating');
        }
        if (mb_strlen($ulasan) < 10 || mb_strlen($ulasan) > 1000) {
            $_SESSION['flash_error'] = 'Ulasan minimal 10 karakter dan maksimal 1000 karakter.';
            redirect('/profil/rating');
        }

        $stmt = $pdo->prepare(
            "SELECT p.id_pesanan, p.penjual_id, p.toko_id,
                    (SELECT pi.produk_id FROM pesanan_item pi WHERE pi.pesanan_id = p.id_pesanan LIMIT 1) AS produk_id
             FROM pesanan p
             WHERE p.nomor = ? AND p.pembeli_id = ? AND p.status = 'selesai'
             LIMIT 1"
        );
        $stmt->execute([$kode, $userId]);
        $pesanan = $stmt->fetch();

        if (!$pesanan) {
            $_SESSION['flash_error'] = 'Pesanan tidak ditemukan atau belum selesai.';
            redirect('/profil/rating');
        }

        $cek = $pdo->prepare('SELECT id_ulasan FROM ulasan WHERE pesanan_id = ? AND pembeli_id = ? LIMIT 1');
        $cek->execute([(int) $pesanan['id_pesanan'], $userId]);
        if ($cek->fetch()) {
            $_SESSION['flash_error'] = 'Kamu sudah memberi ulasan untuk pesanan ini.';
            redirect('/profil/rating');
        }

        $fotoPath = null;
        if (!empty($_FILES['foto_ulasan']['name'][0])) {
            try {
                $fotoPath = upload_gambar([
                    'name'     => $_FILES['foto_ulasan']['name'][0],
                    'type'     => $_FILES['foto_ulasan']['type'][0],
                    'tmp_name' => $_FILES['foto_ulasan']['tmp_name'][0],
                    'error'    => $_FILES['foto_ulasan']['error'][0],
                    'size'     => $_FILES['foto_ulasan']['size'][0],
                ], 'ulasan', 5 * 1024 * 1024);
            } catch (\RuntimeException $e) {
                $_SESSION['flash_error'] = $e->getMessage();
                redirect('/profil/rating?kode=' . urlencode($kode));
            }
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO ulasan (pesanan_id, pembeli_id, penjual_id, produk_id, rating, komentar, foto_path)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                (int) $pesanan['id_pesanan'],
                $userId,
                (int) $pesanan['penjual_id'],
                $pesanan['produk_id'] ?: null,
                $bintang,
                $ulasan,
                $fotoPath,
            ]);

            if (!empty($pesanan['toko_id'])) {
                $stat = $pdo->prepare(
                    'SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS cnt
                     FROM ulasan WHERE penjual_id = ?'
                );
                $stat->execute([(int) $pesanan['penjual_id']]);
                $s = $stat->fetch();

                $pdo->prepare('UPDATE toko SET rating = ?, jumlah_ulasan = ? WHERE id_toko = ?')
                    ->execute([round((float) $s['avg_rating'], 1), (int) $s['cnt'], (int) $pesanan['toko_id']]);
            }

            $pdo->commit();
            $_SESSION['flash_success'] = 'Terima kasih! Rating dan ulasan kamu sudah tersimpan.';
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'Gagal menyimpan ulasan: ' . $e->getMessage();
        }

        redirect('/profil/rating');
    }
}
