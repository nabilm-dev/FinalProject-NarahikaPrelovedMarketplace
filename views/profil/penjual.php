<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$userId        = (int) ($_SESSION['user_id'] ?? 0);

$tokoIdParam = (int) ($_GET['id'] ?? 0);
$toko        = null;
$produkToko  = [];
$ulasanPembeli = [];
$transaksiSelesai = 0;

if ($pdo instanceof \PDO) {
    if ($tokoIdParam > 0) {
        $stmt = $pdo->prepare('SELECT * FROM toko WHERE id_toko = ? LIMIT 1');
        $stmt->execute([$tokoIdParam]);
        $toko = $stmt->fetch() ?: null;
    } elseif ($sudahLogin) {
        $stmt = $pdo->prepare('SELECT * FROM toko WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $toko = $stmt->fetch() ?: null;
    }

    if ($toko !== null) {
        $qProd = $pdo->prepare(
            "SELECT p.id_produk, p.judul, p.ukuran, p.kondisi, p.harga, p.status, k.nama AS kategori
             FROM produk p
             INNER JOIN kategori k ON k.id_kategori = p.kategori_id
             WHERE p.toko_id = ? AND p.status IN ('aktif', 'terjual', 'menunggu')
             ORDER BY p.created_at DESC"
        );
        $qProd->execute([(int) $toko['id_toko']]);
        $produkToko = $qProd->fetchAll();

        $qTrx = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE toko_id = ? AND status = 'selesai'");
        $qTrx->execute([(int) $toko['id_toko']]);
        $transaksiSelesai = (int) $qTrx->fetchColumn();

        $qUlas = $pdo->prepare(
            "SELECT u.rating, u.komentar, u.created_at, usr.nama AS pembeli, pr.judul AS produk
             FROM ulasan u
             INNER JOIN users usr ON usr.id_user = u.pembeli_id
             LEFT JOIN produk pr ON pr.id_produk = u.produk_id
             WHERE u.penjual_id = ?
             ORDER BY u.created_at DESC"
        );
        $qUlas->execute([(int) $toko['user_id']]);
        $ulasanPembeli = $qUlas->fetchAll();
    }
}

$adalahPemilikToko = $toko !== null && $sudahLogin && (int) $toko['user_id'] === $userId;

$pageTitle = ($toko !== null ? $toko['nama_toko'] . ' - ' : '') . 'Profil Penjual - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <?php if ($toko === null): ?>
      <section class="kosong">
        <h2>Profil Toko Tidak Ditemukan</h2>
        <p>Toko belum terdaftar atau parameter toko tidak valid.</p>
        <a class="btn btn-primary" href="<?= e(url('/')) ?>">Kembali ke Katalog</a>
      </section>
    <?php else: ?>
      <section class="panel">
        <div class="page-head" style="margin-bottom:0;">
          <div class="row-actions" style="gap:16px;">
            <?php if (!empty($toko['logo'])): ?>
              <img src="<?= e(url($toko['logo'])) ?>" alt="Logo Toko" style="width:76px;height:76px;border-radius:50%;object-fit:cover;border:2px solid var(--line);" />
            <?php endif; ?>
            <div>
              <h1 style="font-size:1.65rem;margin-bottom:4px;"><?= e($toko['nama_toko']) ?></h1>
              <p style="margin-bottom:4px;">
                <?php if ($toko['status_verifikasi'] === 'terverifikasi'): ?>
                  <span class="badge badge-ok">&#10003; Terverifikasi</span>
                <?php endif; ?>
                <?= e(trim(($toko['kota'] ?? '') . ', ' . ($toko['provinsi'] ?? ''), ', ')) ?>
              </p>
              <small>
                <span class="kartu-rating">&#9733; <?= e(number_format((float) $toko['rating'], 1)) ?></span>
                (<?= (int) $toko['jumlah_ulasan'] ?> ulasan) &middot; <?= $transaksiSelesai ?> transaksi selesai &middot; Bergabung <?= e(date('d M Y', strtotime($toko['created_at']))) ?>
              </small>
            </div>
          </div>

          <div class="row-actions">
            <?php if (!$adalahPemilikToko): ?>
              <a class="btn btn-primary btn-sm" href="<?= e(url('chat', ['user' => (int) $toko['user_id']])) ?>">Chat Penjual</a>
            <?php else: ?>
              <a class="btn btn-primary btn-sm" href="<?= e(url('produk/posting')) ?>">+ Posting Barang</a>
              <a class="btn btn-outline btn-sm" href="<?= e(url('profil/riwayat')) ?>">Pesanan</a>
              <a class="btn btn-outline btn-sm" href="<?= e(url('seller/saldo')) ?>">Saldo Toko</a>
              <a class="btn btn-outline btn-sm" href="<?= e(url('profil/edit')) ?>">Edit Profil</a>
              <a class="btn btn-outline btn-sm" href="<?= e(url('logout')) ?>" style="color:var(--danger);border-color:var(--danger);">Keluar</a>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <section class="panel">
        <h3>Tentang Toko</h3>
        <p class="mb-0"><?= !empty($toko['deskripsi']) ? e($toko['deskripsi']) : '<em class="text-muted">Belum ada deskripsi toko.</em>' ?></p>
      </section>

      <section class="panel">
        <h3>Produk Toko (<?= count($produkToko) ?>)</h3>
        <?php if (!$produkToko): ?>
          <p class="mb-0 text-muted"><em>Belum ada produk di toko ini.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Barang</th><th>Kategori</th><th>Ukuran</th><th>Harga</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($produkToko as $produk): ?>
                  <tr>
                    <td>
                      <?php if ($produk['status'] === 'aktif'): ?>
                        <a href="<?= e(url('produk/detail', ['id' => (int) $produk['id_produk']])) ?>" style="font-weight:600;"><?= e($produk['judul']) ?></a>
                      <?php else: ?>
                        <strong><?= e($produk['judul']) ?></strong>
                      <?php endif; ?>
                    </td>
                    <td><?= e($produk['kategori']) ?></td>
                    <td><?= e($produk['ukuran']) ?></td>
                    <td><strong><?= rupiah((int) $produk['harga']) ?></strong></td>
                    <td><span class="badge <?= $produk['status'] === 'aktif' ? 'badge-ok' : '' ?>"><?= e(ucfirst($produk['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel">
        <h3>Ulasan Pembeli</h3>
        <?php if (count($ulasanPembeli) === 0): ?>
          <p class="mb-0 text-muted"><em>Toko ini belum punya ulasan.</em></p>
        <?php else: ?>
          <div class="stack">
            <?php foreach ($ulasanPembeli as $ulasan): ?>
              <article class="panel-soft">
                <div class="row-actions" style="justify-content:space-between;">
                  <strong><?= e($ulasan['pembeli']) ?></strong>
                  <small><?= e(date('d M Y', strtotime($ulasan['created_at']))) ?></small>
                </div>
                <p style="margin:4px 0;">
                  <span class="kartu-rating"><?= str_repeat('&#9733;', (int) $ulasan['rating']) ?><?= str_repeat('&#9734;', 5 - (int) $ulasan['rating']) ?></span>
                  <small>(<?= (int) $ulasan['rating'] ?>/5)</small>
                </p>
                <?php if (!empty($ulasan['produk'])): ?>
                  <p style="margin:0 0 4px;"><small>Produk: <?= e($ulasan['produk']) ?></small></p>
                <?php endif; ?>
                <p class="mb-0"><?= e($ulasan['komentar'] ?? '') ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <?php if ($adalahPemilikToko): ?>
        <?php require dirname(__DIR__) . '/partials/notifikasi.php'; ?>
      <?php endif; ?>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
