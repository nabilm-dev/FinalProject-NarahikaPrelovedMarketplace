<?php

namespace App\Models;

use App\Core\Database;

/**
 * [PBO/OOP] Model Produk: membungkus query tabel `produk`, `kategori`, `toko`, dan `produk_foto`.
 * Menggunakan class constant (private const) dan encapsulation helper (private method).
 */
class Produk
{
    private const LABEL_KONDISI = [
        'like_new'   => 'Like New',
        'bekas_baik' => 'Bekas Baik',
        'ada_minus'  => 'Ada Minus',
    ];

    private const LABEL_METODE = [
        'kirim'    => 'Kirim',
        'cod'      => 'COD',
        'keduanya' => 'Kirim & COD',
    ];

    private function db(): Database
    {
        return Database::getInstance();
    }

    /**
     * Produk yang sudah lolos validasi admin (status = aktif).
     */
    public function all(): array
    {
        $rows = $this->db()->fetchAll(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.status = 'aktif'
             ORDER BY p.created_at DESC"
        );

        return $this->attachPhotos($rows);
    }

    /**
     * Semua produk milik satu user (untuk profil penjual).
     */
    public function milikUser(int $userId): array
    {
        $rows = $this->db()->fetchAll(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.user_id = ? AND p.status <> 'dihapus'
             ORDER BY p.created_at DESC",
            [$userId]
        );

        return $this->attachPhotos($rows);
    }

    public function find(int $id): ?array
    {
        $row = $this->db()->fetch(
            "SELECT p.*,
                    k.nama          AS kategori,
                    t.nama_toko     AS toko,
                    t.rating        AS rating_toko,
                    t.jumlah_ulasan AS ulasan_toko
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             INNER JOIN toko t     ON t.id_toko = p.toko_id
             WHERE p.id_produk = ? AND p.status = 'aktif'
             LIMIT 1",
            [$id]
        );

        if (!$row) {
            return null;
        }

        return $this->attachPhotos([$row])[0] ?? null;
    }

    public function kategoriMap(): array
    {
        $rows = $this->db()->fetchAll(
            'SELECT id_kategori AS id, nama FROM kategori WHERE aktif = 1 ORDER BY urutan, nama'
        );

        $map = [];
        foreach ($rows as $row) {
            $map[$row['nama']] = (int) $row['id'];
        }
        return $map;
    }

    public function kategori(): array
    {
        $rows = $this->db()->fetchAll(
            'SELECT nama FROM kategori WHERE aktif = 1 ORDER BY urutan, nama'
        );

        return array_column($rows, 'nama');
    }

    public function kondisi(): array
    {
        return array_values(self::LABEL_KONDISI);
    }

    public function ukuran(): array
    {
        return ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'All Size'];
    }

    /**
     * [DAA] Linear Search / Filtering O(n): menelusuri setiap item produk untuk mencocokkan kata kunci (string matching) dan filter.
     */
    public function filter(array $produk, array $filter): array
    {
        $q        = strtolower(trim((string) ($filter['q'] ?? '')));
        $kategori = $filter['kategori'] ?? '';
        $kondisi  = $filter['kondisi'] ?? '';
        $ukuran   = $filter['ukuran'] ?? '';
        $hargaMin = (int) ($filter['harga_min'] ?? 0);
        $hargaMax = (int) ($filter['harga_max'] ?? 0);

        $hasil = [];
        foreach ($produk as $item) {
            if ($q !== '') {
                $teks = strtolower(
                    $item['judul'] . ' ' . $item['deskripsi'] . ' ' . $item['toko'] . ' ' . $item['lokasi']
                );
                if (strpos($teks, $q) === false) {
                    continue;
                }
            }
            if ($kategori !== '' && $item['kategori'] !== $kategori) {
                continue;
            }
            if ($kondisi !== '' && $item['kondisi'] !== $kondisi) {
                continue;
            }
            if ($ukuran !== '' && $item['ukuran'] !== $ukuran) {
                continue;
            }
            if ($hargaMin > 0 && $item['harga'] < $hargaMin) {
                continue;
            }
            if ($hargaMax > 0 && $item['harga'] > $hargaMax) {
                continue;
            }
            $hasil[] = $item;
        }

        return $hasil;
    }

    /**
     * [DAA] Comparison-based Sorting O(n log n): mengurutkan produk menggunakan usort() dan comparator (<=> / strcmp).
     */
    public function sort(array $produk, string $urutan): array
    {
        usort($produk, function ($a, $b) use ($urutan) {
            switch ($urutan) {
                case 'termurah':
                    return $a['harga'] <=> $b['harga'];
                case 'termahal':
                    return $b['harga'] <=> $a['harga'];
                case 'rating':
                    return $b['rating_toko'] <=> $a['rating_toko'];
                case 'nama':
                    return strcmp($a['judul'], $b['judul']);
                case 'terbaru':
                default:
                    return strcmp($b['tanggal'], $a['tanggal']);
            }
        });

        return $produk;
    }

    /**
     * [DAA] Hashing / Lookup Map O(n + m): mengelompokkan foto ke associative array ($fotoMap) agar pemetaan foto O(1) per produk dan bebas N+1 query.
     */
    private function attachPhotos(array $rows): array
    {
        if (empty($rows)) {
            return [];
        }

        $ids = array_map(fn($r) => (int) $r['id_produk'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $fotos = $this->db()->fetchAll(
            "SELECT produk_id, path FROM produk_foto WHERE produk_id IN ({$placeholders}) ORDER BY urutan ASC, id_produk_foto ASC",
            $ids
        );

        $fotoMap = [];
        foreach ($fotos as $f) {
            $fotoMap[(int) $f['produk_id']][] = $f['path'];
        }

        return array_map(function ($row) use ($fotoMap) {
            $row['foto_list'] = $fotoMap[(int) $row['id_produk']] ?? [];
            return $this->bentuk($row);
        }, $rows);
    }

    /**
     * Ubah baris DB jadi bentuk yang dipakai view.
     */
    private function bentuk(array $row): array
    {
        $fotoList = $row['foto_list'] ?? [];
        return [
            'id'          => (int) $row['id_produk'],
            'toko_id'     => (int) $row['toko_id'],
            'user_id'     => (int) $row['user_id'],
            'judul'       => $row['judul'],
            'kategori'    => $row['kategori'],
            'ukuran'      => $row['ukuran'],
            'kondisi'     => self::LABEL_KONDISI[$row['kondisi']] ?? $row['kondisi'],
            'harga'       => (int) $row['harga'],
            'lokasi'      => $row['lokasi'],
            'provinsi'    => $row['provinsi'] ?? '',
            'kota'        => $row['kota'] ?? '',
            'toko'        => $row['toko'],
            'rating_toko' => (float) $row['rating_toko'],
            'ulasan_toko' => (int) $row['ulasan_toko'],
            'berat'       => (int) $row['berat_gram'],
            'bisa_nego'   => (bool) $row['bisa_nego'],
            'metode'      => self::LABEL_METODE[$row['metode']] ?? $row['metode'],
            'status'      => $row['status'] ?? 'aktif',
            'tanggal'     => substr((string) $row['created_at'], 0, 10),
            'foto'        => count($fotoList),
            'foto_list'   => $fotoList,
            'foto_utama'  => $fotoList[0] ?? null,
            'deskripsi'   => $row['deskripsi'],
        ];
    }
}
