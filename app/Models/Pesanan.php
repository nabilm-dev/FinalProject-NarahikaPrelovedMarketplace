<?php

namespace App\Models;

use App\Core\Database;

class Pesanan
{
    private function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Buat pesanan di database dari data $_SESSION['checkout'].
     * Mengembalikan nomor pesanan pertama yang dibuat.
     */
    public function buatDariCheckout(int $pembeliId, array $checkout): string
    {
        $items = $checkout['items'] ?? [];
        if (empty($items)) {
            throw new \RuntimeException('Keranjang kosong.');
        }

        // Kelompokkan item per penjual agar penjual_id & toko_id pada tabel pesanan akurat
        $grupPenjual = [];
        foreach ($items as $baris) {
            $penjualId = (int) ($baris['produk']['user_id'] ?? 0);
            $grupPenjual[$penjualId][] = $baris;
        }

        $pdo       = $this->db()->getConnection();
        $metode    = $checkout['metode_bayar'] ?? 'qris';
        $detail    = $checkout['metode_detail'] ?? '';
        $alamat    = $checkout['alamat'] ?? [];
        $kurir     = $checkout['kurir'] ?? 'JNE';
        $jumlahGrup = count($grupPenjual);

        $pdo->beginTransaction();
        try {
            $nomorPertama = '';
            $cekProd = $pdo->prepare('SELECT id_produk, judul, harga, berat_gram, status FROM produk WHERE id_produk = ? FOR UPDATE');
            $cekNego = $pdo->prepare(
                "SELECT harga_tawaran FROM chat
                 WHERE pengirim_id = ? AND produk_id = ? AND status_tawaran = 'diterima' AND harga_tawaran > 0
                 ORDER BY id_chat DESC LIMIT 1"
            );
            $updProd = $pdo->prepare("UPDATE produk SET status = 'terjual' WHERE id_produk = ? AND status = 'aktif'");

            foreach ($grupPenjual as $penjualId => $grupItems) {
                $tokoId   = (int) ($grupItems[0]['produk']['toko_id'] ?? 0);
                $asalProv = (string) ($grupItems[0]['produk']['provinsi'] ?? ($checkout['asal'] ?? ''));

                // Kunci & validasi setiap produk dari DB sebelum membuat baris pesanan
                $subtotal     = 0;
                $berat        = 0;
                $itemTervalid = [];
                foreach ($grupItems as $b) {
                    $p   = $b['produk'];
                    $pid = (int) $p['id'];

                    $cekProd->execute([$pid]);
                    $rowProd = $cekProd->fetch();
                    if (!$rowProd || $rowProd['status'] !== 'aktif') {
                        throw new \RuntimeException('Produk "' . $p['judul'] . '" sudah terjual atau tidak tersedia.');
                    }

                    $hargaSatuan = (int) $rowProd['harga'];
                    $cekNego->execute([$pembeliId, $pid]);
                    $nego = $cekNego->fetchColumn();
                    if ($nego !== false && (int) $nego > 0 && (int) $nego < $hargaSatuan) {
                        $hargaSatuan = (int) $nego;
                    }

                    $beratSatuan = (int) ($rowProd['berat_gram'] ?? $p['berat']);
                    $subtotal   += $hargaSatuan;
                    $berat      += $beratSatuan;
                    $itemTervalid[] = [
                        'id'        => $pid,
                        'judul'     => (string) $rowProd['judul'],
                        'toko'      => (string) $p['toko'],
                        'harga'     => $hargaSatuan,
                        'berat'     => $beratSatuan,
                        'foto_path' => $p['foto_utama'] ?? null,
                    ];
                }

                $ongkir = $jumlahGrup === 1
                    ? (int) ($checkout['ongkir'] ?? 0)
                    : hitungOngkir($asalProv, (string) ($alamat['provinsi'] ?? ''), $berat, $kurir);
                $biayaLayanan = (int) ($checkout['biaya_layanan'] ?? 2000);
                $total        = $subtotal + $ongkir + $biayaLayanan;
                $komisi       = komisiPlatform($subtotal);

                $nomor = $jumlahGrup === 1 && !empty($checkout['nomor'])
                    ? (string) $checkout['nomor']
                    : ('NRH-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))));

                if ($nomorPertama === '') {
                    $nomorPertama = $nomor;
                }

                // Setelah bayar atau konfirmasi COD, status pesanan menjadi 'diproses'
                $stmt = $pdo->prepare(
                    "INSERT INTO pesanan
                        (nomor, pembeli_id, penjual_id, toko_id, status, metode_bayar, metode_detail,
                         asal_provinsi, subtotal, ongkir, biaya_layanan, total, komisi,
                         nama_penerima, no_hp_penerima, alamat, provinsi, kota, kecamatan, kode_pos, catatan)
                     VALUES (?, ?, ?, ?, 'diproses', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $nomor,
                    $pembeliId,
                    $penjualId,
                    $tokoId ?: null,
                    $metode,
                    $detail !== '' ? $detail : null,
                    $asalProv !== '' ? $asalProv : null,
                    $subtotal,
                    $ongkir,
                    $biayaLayanan,
                    $total,
                    $komisi,
                    (string) ($alamat['nama'] ?? ''),
                    (string) ($alamat['no_hp'] ?? ''),
                    (string) ($alamat['alamat'] ?? ''),
                    (string) ($alamat['provinsi'] ?? ''),
                    (string) ($alamat['kota'] ?? ''),
                    (string) ($alamat['kecamatan'] ?? ''),
                    ($alamat['kode_pos'] ?? '') !== '' ? (string) $alamat['kode_pos'] : null,
                    ($alamat['catatan'] ?? '') !== '' ? (string) $alamat['catatan'] : null,
                ]);
                $pesananId = (int) $pdo->lastInsertId();

                $insItem = $pdo->prepare(
                    'INSERT INTO pesanan_item (pesanan_id, produk_id, judul, toko, harga, qty, subtotal, berat_gram, foto_path)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($itemTervalid as $item) {
                    $updProd->execute([$item['id']]);
                    $insItem->execute([
                        $pesananId,
                        $item['id'],
                        $item['judul'],
                        $item['toko'],
                        $item['harga'],
                        1,
                        $item['harga'],
                        $item['berat'],
                        $item['foto_path'],
                    ]);
                }

                $statusBayar  = $metode === 'cod' ? 'menunggu' : 'terverifikasi';
                $statusEscrow = $metode === 'cod' ? 'belum' : 'tertahan';

                if ($metode === 'saldo') {
                    $qSaldo = $pdo->prepare('SELECT saldo FROM users WHERE id_user = ? FOR UPDATE');
                    $qSaldo->execute([$pembeliId]);
                    $saldoUser = (int) ($qSaldo->fetchColumn() ?: 0);
                    if ($saldoUser < $total) {
                        throw new \RuntimeException('Saldo Narahika tidak mencukupi untuk membayar pesanan ini.');
                    }
                    $pdo->prepare('UPDATE users SET saldo = saldo - ? WHERE id_user = ?')
                        ->execute([$total, $pembeliId]);
                }

                $pdo->prepare(
                    'INSERT INTO pembayaran (pesanan_id, metode, nominal, status, status_escrow, bank_pengirim, ewallet, no_hp, dibayar_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                    $pesananId,
                    $metode,
                    $total,
                    $statusBayar,
                    $statusEscrow,
                    $checkout['bank_pengirim'] ?? null,
                    $checkout['ewallet'] ?? null,
                    $checkout['no_hp_ewallet'] ?? null,
                    $metode === 'cod' ? null : date('Y-m-d H:i:s'),
                ]);

                $pdo->prepare(
                    "INSERT INTO pengiriman (pesanan_id, kurir, status) VALUES (?, ?, 'menunggu')"
                )->execute([$pesananId, $kurir]);

                $lewat = labelMetodeBayar($metode) . ($detail !== '' ? ' - ' . $detail : '');
                $catatan = $metode === 'cod'
                    ? 'Pesanan COD dikonfirmasi. Bayar langsung saat barang diterima.'
                    : "Pembayaran diterima via {$lewat}. Dana ditahan Narahika sampai barang dikonfirmasi diterima.";

                $pdo->prepare(
                    'INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, ?, ?)'
                )->execute([$pesananId, 'diproses', $catatan]);

                if ($metode !== 'cod') {
                    $pdo->prepare(
                        "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan)
                         VALUES (?, 'dana_masuk', ?, 'tertahan', ?)"
                    )->execute([$pesananId, $total, "Dana masuk via {$lewat}"]);
                }

                if ($penjualId > 0) {
                    simpan_notifikasi(
                        $penjualId,
                        'Pesanan Baru Masuk',
                        "Pesanan {$nomor} menunggu pengirimanmu.",
                        '/pembayaran/status?nomor=' . urlencode($nomor)
                    );
                }
            }

            $pdo->commit();
            return $nomorPertama;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function findByNomor(string $nomor): ?array
    {
        $row = $this->db()->fetch(
            "SELECT p.*,
                    pg.kurir, pg.no_resi, pg.status AS status_kirim, pg.tanggal_kirim, pg.tanggal_terima,
                    pb.status AS status_bayar, pb.status_escrow,
                    r.id_retur AS retur_id, r.status AS retur_status, r.alasan AS retur_alasan,
                    r.deskripsi AS retur_deskripsi, r.bukti_path AS retur_bukti_path, r.catatan_admin AS retur_catatan_admin
             FROM pesanan p
             LEFT JOIN pengiriman pg ON pg.pesanan_id = p.id_pesanan
             LEFT JOIN pembayaran pb ON pb.pesanan_id = p.id_pesanan
             LEFT JOIN retur r       ON r.pesanan_id = p.id_pesanan
             WHERE p.nomor = ?
             LIMIT 1",
            [$nomor]
        );

        if (!$row) {
            return null;
        }

        $items = $this->db()->fetchAll(
            'SELECT * FROM pesanan_item WHERE pesanan_id = ? ORDER BY id_pesanan_item ASC',
            [(int) $row['id_pesanan']]
        );
        $timeline = $this->db()->fetchAll(
            'SELECT status, catatan, created_at FROM pesanan_timeline WHERE pesanan_id = ? ORDER BY id_pesanan_timeline ASC',
            [(int) $row['id_pesanan']]
        );

        $row['items']    = $items;
        $row['timeline'] = $timeline;
        return $row;
    }

    public function kirim(array $pesanan, string $noResi = ''): void
    {
        $pdo = $this->db()->getConnection();
        $id  = (int) $pesanan['id_pesanan'];
        $kurirNama = daftarKurir()[$pesanan['kurir'] ?? 'JNE']['nama'] ?? ($pesanan['kurir'] ?? 'Kurir');
        $catatan = "Penjual mengirim barang via {$kurirNama}" . ($noResi !== '' ? " (Resi: {$noResi})." : '.');

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE pesanan SET status = 'dikirim' WHERE id_pesanan = ?")->execute([$id]);
            $pdo->prepare("UPDATE pengiriman SET status = 'dikirim', no_resi = ?, tanggal_kirim = NOW() WHERE pesanan_id = ?")
                ->execute([$noResi !== '' ? $noResi : null, $id]);
            $pdo->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'dikirim', ?)")
                ->execute([$id, $catatan]);

            simpan_notifikasi(
                (int) $pesanan['pembeli_id'],
                'Pesanan Dikirim',
                "Pesanan {$pesanan['nomor']} sudah dikirim oleh penjual.",
                '/pembayaran/status?nomor=' . urlencode($pesanan['nomor'])
            );

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function selesai(array $pesanan): void
    {
        $pdo = $this->db()->getConnection();
        $id  = (int) $pesanan['id_pesanan'];
        $danaPenjual = max(0, (int) $pesanan['subtotal'] - (int) $pesanan['komisi']);

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE pesanan SET status = 'selesai' WHERE id_pesanan = ?")->execute([$id]);
            $pdo->prepare("UPDATE pengiriman SET status = 'diterima', tanggal_terima = NOW() WHERE pesanan_id = ?")->execute([$id]);
            $pdo->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'selesai', ?)")
                ->execute([$id, 'Barang diterima pembeli. Dana diteruskan ke penjual.']);

            if ($pesanan['metode_bayar'] !== 'cod') {
                $pdo->prepare("UPDATE pembayaran SET status_escrow = 'dicairkan' WHERE pesanan_id = ?")->execute([$id]);
                $pdo->prepare("UPDATE escrow_ledger SET status = 'diteruskan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")->execute([$id]);
                $pdo->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'komisi', ?, 'diteruskan', 'Komisi platform 5%')"
                )->execute([$id, (int) $pesanan['komisi']]);
                $pdo->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'pencairan', ?, 'diteruskan', 'Dana dicairkan ke saldo toko')"
                )->execute([$id, $danaPenjual]);

                if (!empty($pesanan['toko_id'])) {
                    $pdo->prepare('UPDATE toko SET saldo = saldo + ? WHERE id_toko = ?')
                        ->execute([$danaPenjual, (int) $pesanan['toko_id']]);
                }
            } else {
                $pdo->prepare("UPDATE pembayaran SET status = 'terverifikasi', dibayar_at = NOW() WHERE pesanan_id = ?")->execute([$id]);
            }

            simpan_notifikasi(
                (int) $pesanan['penjual_id'],
                'Pesanan Selesai',
                "Pesanan {$pesanan['nomor']} selesai. Dana sudah diteruskan ke saldo tokomu.",
                '/seller/saldo'
            );

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function batal(array $pesanan): void
    {
        $pdo = $this->db()->getConnection();
        $id  = (int) $pesanan['id_pesanan'];

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE pesanan SET status = 'dibatalkan' WHERE id_pesanan = ?")->execute([$id]);
            $pdo->prepare(
                "UPDATE produk p
                 INNER JOIN pesanan_item pi ON pi.produk_id = p.id_produk
                 SET p.status = 'aktif'
                 WHERE pi.pesanan_id = ? AND p.status = 'terjual'"
            )->execute([$id]);
            $pdo->prepare("INSERT INTO pesanan_timeline (pesanan_id, status, catatan) VALUES (?, 'dibatalkan', ?)")
                ->execute([$id, 'Pesanan dibatalkan. Dana dikembalikan ke pembeli.']);

            if ($pesanan['metode_bayar'] !== 'cod') {
                $pdo->prepare('UPDATE users SET saldo = saldo + ? WHERE id_user = ?')
                    ->execute([(int) $pesanan['total'], (int) $pesanan['pembeli_id']]);
                $pdo->prepare("UPDATE pembayaran SET status = 'dikembalikan', status_escrow = 'direfund' WHERE pesanan_id = ?")->execute([$id]);
                $pdo->prepare("UPDATE escrow_ledger SET status = 'dikembalikan' WHERE pesanan_id = ? AND tipe = 'dana_masuk'")->execute([$id]);
                $pdo->prepare(
                    "INSERT INTO escrow_ledger (pesanan_id, tipe, nominal, status, catatan) VALUES (?, 'refund', ?, 'dikembalikan', 'Refund pembatalan ke Saldo Narahika pembeli')"
                )->execute([$id, (int) $pesanan['total']]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
