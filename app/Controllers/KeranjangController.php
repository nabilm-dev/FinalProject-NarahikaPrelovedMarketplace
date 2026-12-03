<?php

namespace App\Controllers;

use App\Core\Database;
use App\Models\Keranjang;
use App\Models\Produk;

class KeranjangController
{
    public function index(): void
    {
        view('keranjang.keranjang', ['title' => 'Keranjang']);
    }

    public function ongkir(): void
    {
        view('keranjang.ongkir', ['title' => 'Cek Ongkir']);
    }

    public function ringkasan(): void
    {
        require_login();
        view('keranjang.ringkasan', ['title' => 'Ringkasan']);
    }

    public function action(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/keranjang');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/keranjang');
        }

        $aksi = (string) ($_POST['aksi'] ?? '');
        $id   = (int) ($_POST['id'] ?? 0);

        $keranjang = new Keranjang();

        if ($aksi === 'ubah') {
            $keranjang->setQty($id, (int) ($_POST['qty'] ?? 1));
        } elseif ($aksi === 'hapus') {
            $keranjang->hapus($id);
        } elseif ($aksi === 'tambah') {
            $produk = $id > 0 ? (new Produk())->find($id) : null;
            if ($produk !== null) {
                if (is_logged_in() && (int) $produk['user_id'] === (int) $_SESSION['user_id']) {
                    $_SESSION['flash_error'] = 'Kamu tidak bisa membeli produk milikmu sendiri.';
                } else {
                    $keranjang->tambah($id, (int) ($_POST['qty'] ?? 1));
                }
            }
        } elseif ($aksi === 'kosongkan') {
            $keranjang->kosongkan();
        }

        redirect('/keranjang');
    }

    /**
     * Logika halaman checkout: validasi alamat, hitung ongkir, buat tagihan.
     */
    public function checkout(): void
    {
        require_login();

        $semuaProduk = daftarProduk();
        $activeIds   = array_column($semuaProduk, 'id');
        $isi         = keranjangIsi($semuaProduk);
        $jumlahItem  = keranjangJumlahItem($isi);
        $subtotal    = keranjangSubtotal($isi);
        $berat       = keranjangBerat($isi);
        $jumlahNav   = (new Keranjang())->jumlahQty($activeIds);

        $asalProvinsi = '';
        if (count($isi) > 0) {
            $asalProvinsi = trim((string) ($isi[0]['produk']['provinsi'] ?? ''));
            if ($asalProvinsi === '') {
                $bagian       = explode(',', $isi[0]['produk']['lokasi']);
                $asalProvinsi = trim((string) end($bagian));
            }
        }

        $pdo  = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare('SELECT nama, no_hp, alamat, provinsi, kota, kecamatan, kode_pos FROM users WHERE id_user = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $profilUser = $stmt->fetch() ?: [];

        $daftarProvinsi    = daftarProvinsi();
        $daftarMetodeBayar = [
            'transfer' => 'Transfer Bank',
            'qris'     => 'QRIS',
            'ewallet'  => 'E-Wallet (GoPay / OVO / Dana)',
            'cod'      => 'COD (bayar di tempat)',
        ];

        $data = [
            'nama'         => $profilUser['nama'] ?? ($_SESSION['nama'] ?? ''),
            'no_hp'        => (string) ($profilUser['no_hp'] ?? ''),
            'alamat'       => (string) ($profilUser['alamat'] ?? ''),
            'provinsi'     => (string) ($profilUser['provinsi'] ?? ''),
            'kota'         => (string) ($profilUser['kota'] ?? ''),
            'kecamatan'    => (string) ($profilUser['kecamatan'] ?? ''),
            'kode_pos'     => (string) ($profilUser['kode_pos'] ?? ''),
            'catatan'      => '',
            'kurir'        => 'JNE',
            'metode_bayar' => 'transfer',
        ];

        $errors    = [];
        $tahap     = 'alamat';
        $opsiKurir = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verify_csrf()) {
                $errors[] = 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.';
            }

            if ($jumlahItem === 0) {
                $_SESSION['flash_error'] = 'Keranjang kosong. Pilih barang dulu sebelum checkout.';
                redirect('/keranjang');
            }

            $aksi = (string) ($_POST['aksi'] ?? '');

            foreach ($data as $kunci => $nilai) {
                $data[$kunci] = trim((string) ($_POST[$kunci] ?? $nilai));
            }

            if ($data['nama'] === '') {
                $errors[] = 'Nama penerima wajib diisi.';
            }
            if (!preg_match('/^[0-9+ ]{9,15}$/', $data['no_hp'])) {
                $errors[] = 'Nomor HP tidak valid (9-15 digit).';
            }
            if (mb_strlen($data['alamat']) < 10) {
                $errors[] = 'Alamat terlalu pendek, tulis nama jalan dan nomor rumah.';
            }
            if (!in_array($data['provinsi'], $daftarProvinsi, true)) {
                $errors[] = 'Pilih provinsi tujuan yang benar.';
            }
            if ($data['kota'] === '') {
                $errors[] = 'Kota / kabupaten wajib diisi.';
            }
            if ($data['kecamatan'] === '') {
                $errors[] = 'Kecamatan wajib diisi.';
            }
            if ($data['kode_pos'] !== '' && !preg_match('/^[0-9]{5}$/', $data['kode_pos'])) {
                $errors[] = 'Kode pos harus 5 angka.';
            }
            if (!array_key_exists($data['kurir'], daftarKurir())) {
                $data['kurir'] = 'JNE';
            }
            if (!array_key_exists($data['metode_bayar'], $daftarMetodeBayar)) {
                $data['metode_bayar'] = 'transfer';
            }

            if ($aksi === 'hitung' && count($errors) === 0) {
                $tahap = 'kirim';
            }

            if ($aksi === 'buat') {
                if (count($errors) > 0) {
                    $tahap = 'alamat';
                } else {
                    $ongkir = hitungOngkir($asalProvinsi, $data['provinsi'], $berat, $data['kurir']);

                    $_SESSION['checkout'] = [
                        'nomor'         => 'NRH-' . date('Ymd') . '-' . random_int(1000, 9999),
                        'waktu'         => date('Y-m-d H:i'),
                        'items'         => $isi,
                        'jumlah_item'   => $jumlahItem,
                        'berat'         => $berat,
                        'subtotal'      => $subtotal,
                        'ongkir'        => $ongkir,
                        'biaya_layanan' => 2000,
                        'total'         => $subtotal + $ongkir + 2000,
                        'asal'          => $asalProvinsi,
                        'alamat'        => $data,
                        'kurir'         => $data['kurir'],
                        'metode_bayar'  => $data['metode_bayar'],
                    ];

                    keranjangKosongkan();
                    redirect('/keranjang/ringkasan');
                }
            }
        }

        if ($tahap === 'kirim') {
            $opsiKurir = ongkirSemuaKurir($asalProvinsi, $data['provinsi'], $berat);
        }

        $ongkirTerpilih = isset($opsiKurir[$data['kurir']])
            ? (int) $opsiKurir[$data['kurir']]['biaya']
            : 0;

        view('keranjang.checkout', compact(
            'semuaProduk',
            'isi',
            'jumlahItem',
            'subtotal',
            'berat',
            'jumlahNav',
            'asalProvinsi',
            'daftarProvinsi',
            'daftarMetodeBayar',
            'data',
            'errors',
            'tahap',
            'opsiKurir',
            'ongkirTerpilih'
        ));
    }
}
