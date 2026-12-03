<?php

namespace App\Controllers;

use App\Core\Database;

class SellerController
{
    public function daftar(): void
    {
        view('seller.daftar', ['title' => 'Jadi Penjual']);
    }

    public function daftarAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/seller/daftar');
        }

        require_login();

        if (!verify_csrf()) {
            $this->kembali('Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.');
        }

        $pdo    = Database::getInstance()->getConnection();
        $userId = (int) $_SESSION['user_id'];

        $stmt = $pdo->prepare('SELECT role FROM users WHERE id_user = ? LIMIT 1');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            session_destroy();
            redirect('/login');
        }

        if ($user['role'] === 'admin') {
            $this->kembali('Akun admin tidak bisa mendaftar sebagai penjual.');
        }

        $stmt = $pdo->prepare('SELECT id_toko, status_verifikasi FROM toko WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $toko = $stmt->fetch();

        if ($toko && in_array($toko['status_verifikasi'], ['menunggu', 'terverifikasi'], true)) {
            redirect('/seller/daftar');
        }

        $namaToko     = trim((string) ($_POST['nama_toko'] ?? ''));
        $deskripsi    = trim((string) ($_POST['deskripsi_toko'] ?? ''));
        $lokasi       = trim((string) ($_POST['lokasi_toko'] ?? ''));
        $noHp         = trim((string) ($_POST['no_hp'] ?? ''));
        $bank         = trim((string) ($_POST['bank'] ?? ''));
        $noRekening   = trim((string) ($_POST['no_rekening'] ?? ''));
        $namaRekening = trim((string) ($_POST['nama_rekening'] ?? ''));
        $setuju       = isset($_POST['setuju_penjual']);

        $old = [
            'nama_toko'      => $namaToko,
            'deskripsi_toko' => $deskripsi,
            'lokasi_toko'    => $lokasi,
            'no_hp'          => $noHp,
            'bank'           => $bank,
            'no_rekening'    => $noRekening,
            'nama_rekening'  => $namaRekening,
        ];

        $daftarBank = ['BCA', 'BRI', 'BNI', 'Mandiri', 'CIMB Niaga', 'Permata', 'Lainnya'];

        if (strlen($namaToko) < 2 || strlen($namaToko) > 100) {
            $this->kembali('Nama toko harus 2-100 karakter.', $old);
        }
        if (strlen($lokasi) < 3 || strlen($lokasi) > 150) {
            $this->kembali('Lokasi toko wajib diisi (minimal 3 karakter).', $old);
        }
        if (!preg_match('/^[0-9+ ]{9,15}$/', $noHp)) {
            $this->kembali('Nomor HP tidak valid (9-15 digit).', $old);
        }
        if (!in_array($bank, $daftarBank, true)) {
            $this->kembali('Pilih bank pencairan yang benar.', $old);
        }
        if (!preg_match('/^[0-9]{6,20}$/', $noRekening)) {
            $this->kembali('Nomor rekening harus 6-20 angka.', $old);
        }
        if (strlen($namaRekening) < 2 || strlen($namaRekening) > 100) {
            $this->kembali('Nama pemilik rekening wajib diisi.', $old);
        }
        if (!$setuju) {
            $this->kembali('Kamu harus menyetujui syarat penjual.', $old);
        }

        $adaKtp = ($_FILES['foto_ktp']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($adaKtp && !isset($_POST['izin_ktp'])) {
            $this->kembali('Centang izin penggunaan data KTP.', $old);
        }

        $logo = null;
        try {
            $logo = upload_gambar($_FILES['foto_toko'] ?? [], 'profil');
            $ktp  = upload_gambar($_FILES['foto_ktp'] ?? [], 'ktp');
        } catch (\RuntimeException $e) {
            if ($logo !== null && is_file(BASE_PATH . '/public/' . $logo)) {
                @unlink(BASE_PATH . '/public/' . $logo);
            }
            $this->kembali($e->getMessage(), $old);
        }

        $bagian   = array_map('trim', explode(',', $lokasi));
        $provinsi = count($bagian) > 1 ? array_pop($bagian) : '';
        $kota     = $bagian ? implode(', ', $bagian) : $lokasi;

        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($namaToko)), '-');
        $slug = ($slug !== '' ? $slug : 'toko') . '-' . $userId;

        if ($toko) {
            $sql = "UPDATE toko SET
                        nama_toko = ?, slug = ?, deskripsi = ?,
                        logo = COALESCE(?, logo), foto_ktp = COALESCE(?, foto_ktp),
                        provinsi = ?, kota = ?, alamat_pickup = ?, no_hp = ?,
                        bank = ?, no_rekening = ?, nama_rekening = ?,
                        status_verifikasi = 'menunggu', alasan_tolak = NULL,
                        diverifikasi_oleh = NULL, diverifikasi_at = NULL
                    WHERE user_id = ?";
            $pdo->prepare($sql)->execute([
                $namaToko, $slug, $deskripsi, $logo, $ktp,
                $provinsi, $kota, $lokasi, $noHp,
                $bank, $noRekening, $namaRekening, $userId,
            ]);
        } else {
            $sql = "INSERT INTO toko
                        (user_id, nama_toko, slug, deskripsi, logo, foto_ktp,
                         provinsi, kota, alamat_pickup, no_hp, bank, no_rekening, nama_rekening, status_verifikasi)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')";
            $pdo->prepare($sql)->execute([
                $userId, $namaToko, $slug, $deskripsi, $logo, $ktp,
                $provinsi, $kota, $lokasi, $noHp,
                $bank, $noRekening, $namaRekening,
            ]);
        }

        $admins = $pdo->query("SELECT id_user FROM users WHERE role = 'admin' AND status = 'aktif'")->fetchAll();
        foreach ($admins as $adm) {
            simpan_notifikasi(
                (int) $adm['id_user'],
                'Pengajuan Penjual Baru',
                "Toko \"{$namaToko}\" mengajukan verifikasi penjual.",
                '/admin'
            );
        }

        $_SESSION['flash_success'] = 'Pengajuan toko terkirim. Tunggu verifikasi admin.';
        redirect('/seller/daftar');
    }

    public function saldo(): void
    {
        require_role('seller');
        view('seller.saldo', ['title' => 'Saldo & Penarikan']);
    }

    public function tarikSaldoAction(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/seller/saldo');
        }

        require_role('seller');
        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/seller/saldo');
        }

        $pdo    = Database::getInstance()->getConnection();
        $userId = (int) $_SESSION['user_id'];
        $jumlah = (int) ($_POST['jumlah'] ?? 0);

        $stmt = $pdo->prepare('SELECT id_toko, saldo, bank, no_rekening, nama_rekening FROM toko WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $toko = $stmt->fetch();

        if (!$toko) {
            $_SESSION['flash_error'] = 'Data toko tidak ditemukan.';
            redirect('/seller/saldo');
        }

        if ($jumlah < 10000) {
            $_SESSION['flash_error'] = 'Minimal penarikan saldo adalah Rp10.000.';
            redirect('/seller/saldo');
        }

        if ($jumlah > (int) $toko['saldo']) {
            $_SESSION['flash_error'] = 'Saldo tidak mencukupi.';
            redirect('/seller/saldo');
        }

        $pdo->beginTransaction();
        try {
            $upd = $pdo->prepare('UPDATE toko SET saldo = saldo - ? WHERE id_toko = ? AND saldo >= ?');
            $upd->execute([$jumlah, (int) $toko['id_toko'], $jumlah]);
            if ($upd->rowCount() === 0) {
                throw new \RuntimeException('Saldo tidak mencukupi.');
            }

            $ins = $pdo->prepare(
                "INSERT INTO penarikan_saldo (toko_id, jumlah, bank, no_rekening, nama_rekening, status)
                 VALUES (?, ?, ?, ?, ?, 'diajukan')"
            );
            $ins->execute([
                (int) $toko['id_toko'],
                $jumlah,
                $toko['bank'] ?: 'BCA',
                $toko['no_rekening'] ?: '-',
                $toko['nama_rekening'] ?: '-',
            ]);

            $pdo->commit();
            $_SESSION['flash_success'] = 'Pengajuan penarikan saldo berhasil dikirim.';
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = $e->getMessage();
        }

        redirect('/seller/saldo');
    }

    private function kembali(string $pesan, array $old = []): void
    {
        $_SESSION['flash_error'] = $pesan;
        $_SESSION['flash_old']   = $old;
        redirect('/seller/daftar');
    }
}
