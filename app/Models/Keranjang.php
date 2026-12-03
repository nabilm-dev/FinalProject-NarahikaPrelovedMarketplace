<?php

namespace App\Models;

/**
 * Keranjang belanja berbasis session.
 * Struktur: $_SESSION['keranjang'] = [ id_produk => jumlah ].
 */
class Keranjang
{
    private function sesi(): array
    {
        if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }
        return $_SESSION['keranjang'];
    }

    public function tambah(int $id, int $qty = 1): void
    {
        $qty = max(1, $qty);
        $keranjang = $this->sesi();
        $sekarang  = (int) ($keranjang[$id] ?? 0);
        $_SESSION['keranjang'][$id] = min(99, $sekarang + $qty);
    }

    public function setQty(int $id, int $qty): void
    {
        $keranjang = $this->sesi();
        if (!isset($keranjang[$id])) {
            return;
        }
        if ($qty < 1) {
            unset($_SESSION['keranjang'][$id]);
            return;
        }
        $_SESSION['keranjang'][$id] = min(99, $qty);
    }

    public function hapus(int $id): void
    {
        $this->sesi();
        unset($_SESSION['keranjang'][$id]);
    }

    public function kosongkan(): void
    {
        $this->sesi();
        $_SESSION['keranjang'] = [];
    }

    public function isi(array $semuaProduk): array
    {
        $hasil = [];
        foreach ($this->sesi() as $id => $qty) {
            $produk = null;
            foreach ($semuaProduk as $item) {
                if ((int) $item['id'] === (int) $id) {
                    $produk = $item;
                    break;
                }
            }
            if ($produk === null) {
                continue;
            }

            $jumlah = max(1, (int) $qty);
            $hasil[] = [
                'produk'   => $produk,
                'qty'      => $jumlah,
                'subtotal' => (int) $produk['harga'] * $jumlah,
                'berat'    => (int) $produk['berat'] * $jumlah,
            ];
        }
        return $hasil;
    }

    public function jumlahQty(?array $activeIds = null): int
    {
        $total = 0;
        foreach ($this->sesi() as $id => $qty) {
            if ($activeIds !== null && !in_array((int) $id, $activeIds, true)) {
                continue;
            }
            $total += (int) $qty;
        }
        return $total;
    }

    public function subtotal(array $isi): int
    {
        $total = 0;
        foreach ($isi as $baris) {
            $total += (int) $baris['subtotal'];
        }
        return $total;
    }

    public function berat(array $isi): int
    {
        $total = 0;
        foreach ($isi as $baris) {
            $total += (int) $baris['berat'];
        }
        return $total;
    }
}
