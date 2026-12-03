<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$semuaProduk = daftarProduk();
$activeIds   = array_column($semuaProduk, 'id');

$id     = (int) ($_GET['id'] ?? 0);
$produk = produkById($semuaProduk, $id);

$jumlahWishlist  = (new \App\Models\Wishlist())->count($activeIds);
$jumlahKeranjang = (new \App\Models\Keranjang())->jumlahQty($activeIds);

$fotoList   = $produk['foto_list'] ?? [];
$jumlahFoto = count($fotoList);
$fotoAktif  = (int) ($_GET['foto'] ?? 1);
if ($fotoAktif < 1 || $fotoAktif > max(1, $jumlahFoto)) {
    $fotoAktif = 1;
}

$produkTokoLain = [];
if ($produk !== null) {
    foreach ($semuaProduk as $item) {
        if ($item['toko_id'] === $produk['toko_id'] && $item['id'] !== $produk['id']) {
            $produkTokoLain[] = $item;
        }
    }
    $produkTokoLain = array_slice($produkTokoLain, 0, 3);
}

$pageTitle = ($produk !== null ? $produk['judul'] . ' - ' : '') . 'Detail Produk - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if (!empty($_SESSION['flash_error'])): ?>
      <p class="pesan pesan-error"><?= e($_SESSION['flash_error']) ?></p>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>
    <?php if (!empty($_SESSION['flash_success'])): ?>
      <p class="pesan pesan-sukses"><?= e($_SESSION['flash_success']) ?></p>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if ($produk === null): ?>
      <section class="kosong">
        <h2>Produk Tidak Ditemukan</h2>
        <p>Barang yang kamu cari mungkin sudah terjual atau tautannya sudah tidak berlaku.</p>
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Kembali ke Katalog</a>
      </section>
    <?php else: ?>
      <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="<?= e(url('/')) ?>">Beranda</a>
        <span>/</span>
        <a href="<?= e(url('/', ['kategori' => $produk['kategori']])) ?>"><?= e($produk['kategori']) ?></a>
        <span>/</span>
        <span><?= e($produk['judul']) ?></span>
      </nav>

      <div class="detail-grid">
        <div>
          <div class="galeri-utama">
            <?php if ($jumlahFoto > 0): ?>
              <img src="<?= e(url($fotoList[$fotoAktif - 1])) ?>" alt="<?= e($produk['judul']) ?>" />
            <?php else: ?>
              <span class="text-muted">Belum ada foto produk</span>
            <?php endif; ?>
          </div>

          <?php if ($jumlahFoto > 1): ?>
            <div class="galeri-thumbs">
              <?php for ($i = 1; $i <= $jumlahFoto; $i++): ?>
                <?php if ($i === $fotoAktif): ?>
                  <button type="button" class="btn btn-primary btn-sm" disabled>Foto <?= $i ?></button>
                <?php else: ?>
                  <a class="btn btn-outline btn-sm" href="<?= e(url('produk/detail', ['id' => (int) $produk['id'], 'foto' => $i])) ?>">
                    Foto <?= $i ?>
                  </a>
                <?php endif; ?>
              <?php endfor; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="stack">
          <div class="panel">
            <div class="row-actions" style="margin-bottom:8px;">
              <span class="badge badge-brand"><?= e($produk['kategori']) ?></span>
              <span class="badge"><?= e($produk['kondisi']) ?></span>
              <?php if ($produk['bisa_nego']): ?>
                <span class="badge badge-warn">Bisa Nego</span>
              <?php endif; ?>
            </div>

            <h1 style="font-size:1.75rem;margin-bottom:6px;"><?= e($produk['judul']) ?></h1>
            <div class="detail-harga"><?= rupiah((int) $produk['harga']) ?></div>

            <div class="spec-list">
              <div class="spec-item"><small>Ukuran</small><strong><?= e($produk['ukuran']) ?></strong></div>
              <div class="spec-item"><small>Berat</small><strong><?= (int) $produk['berat'] ?> gram</strong></div>
              <div class="spec-item"><small>Lokasi</small><strong><?= e($produk['lokasi']) ?></strong></div>
              <div class="spec-item"><small>Penyerahan</small><strong><?= e($produk['metode']) ?></strong></div>
              <div class="spec-item"><small>Diposting</small><strong><?= e(date('d M Y', strtotime($produk['tanggal']))) ?></strong></div>
              <div class="spec-item"><small>Harga</small><strong><?= $produk['bisa_nego'] ? 'Bisa dinegosiasi' : 'Harga pas' ?></strong></div>
            </div>

            <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" class="stack" style="gap:10px;">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="cart" />
              <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />

              <div class="row-actions">
                <div style="width:92px;">
                  <label for="qty" style="margin-bottom:4px;">Jumlah</label>
                  <input type="number" id="qty" name="qty" value="1" min="1" max="99" />
                </div>
                <div style="flex:1;align-self:flex-end;">
                  <button type="submit" class="btn-lg btn-block">+ Tambah ke Keranjang</button>
                </div>
              </div>
            </form>

            <div class="row-actions mt-12">
              <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" style="flex:1;">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="wishlist" />
                <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>" />
                <?php if (adaDiWishlist((int) $produk['id'])): ?>
                  <button type="submit" class="btn btn-outline btn-block">&#9829; Tersimpan di Wishlist</button>
                <?php else: ?>
                  <button type="submit" class="btn btn-outline btn-block">&#9825; Simpan ke Wishlist</button>
                <?php endif; ?>
              </form>
              <a class="btn btn-soft" href="<?= e(url('keranjang')) ?>">Lihat Keranjang</a>
            </div>
          </div>

          <div class="panel">
            <div class="page-head" style="margin-bottom:10px;">
              <div>
                <h3 style="margin-bottom:2px;"><?= e($produk['toko']) ?></h3>
                <p style="font-size:13.5px;">
                  <span class="kartu-rating">&#9733; <?= e(number_format((float) $produk['rating_toko'], 1)) ?></span>
                  (<?= (int) $produk['ulasan_toko'] ?> ulasan) &middot; <?= e($produk['lokasi']) ?>
                </p>
              </div>
            </div>
            <div class="row-actions">
              <a class="btn btn-outline btn-sm" href="<?= e(url('profil/penjual', ['id' => (int) $produk['toko_id']])) ?>">Lihat Profil Toko</a>
              <?php if (!$sudahLogin || (int) $_SESSION['user_id'] !== (int) $produk['user_id']): ?>
                <a class="btn btn-primary btn-sm" href="<?= e(url('chat', ['user' => (int) $produk['user_id']])) ?>">Chat Penjual</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="grid-2 mt-20">
        <section class="panel">
          <h3>Deskripsi Barang</h3>
          <p class="mb-0"><?= nl2br(e($produk['deskripsi'])) ?></p>
        </section>

        <section class="panel-soft">
          <h3>Jaminan Transaksi Aman</h3>
          <ul class="mb-0" style="color:var(--text-soft);font-size:14px;">
            <li>Bayar lewat Narahika supaya dana ditahan sampai barang kamu terima.</li>
            <li>Jangan transfer langsung ke rekening pribadi penjual.</li>
            <li>Cek foto dan deskripsi sebelum membeli; tanya lewat chat kalau kurang jelas.</li>
            <li>Kalau barang tidak sesuai, ajukan retur/sengketa maksimal 2 hari setelah diterima.</li>
          </ul>
        </section>
      </div>

      <?php if (count($produkTokoLain) > 0): ?>
        <section class="mt-20">
          <h3>Produk Lain dari <?= e($produk['toko']) ?></h3>
          <div class="grid-3">
            <?php foreach ($produkTokoLain as $lain): ?>
              <article class="kartu">
                <div class="kartu-isi">
                  <h3><a href="<?= e(url('produk/detail', ['id' => (int) $lain['id']])) ?>"><?= e($lain['judul']) ?></a></h3>
                  <p class="kartu-harga"><?= rupiah((int) $lain['harga']) ?></p>
                  <p class="kartu-meta"><?= e($lain['kategori']) ?> &middot; Uk. <?= e($lain['ukuran']) ?> &middot; <?= e($lain['kondisi']) ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
