<?php
$pendingToko = $pdo->query(
    "SELECT t.*, u.nama AS nama_user, u.email
     FROM toko t
     INNER JOIN users u ON u.id_user = t.user_id
     WHERE t.status_verifikasi = 'menunggu'
     ORDER BY t.created_at ASC"
)->fetchAll();

$pendingProduk = $pdo->query(
    "SELECT p.*, k.nama AS kategori, t.nama_toko, u.nama AS penjual
     FROM produk p
     INNER JOIN kategori k ON k.id_kategori = p.kategori_id
     INNER JOIN toko t     ON t.id_toko = p.toko_id
     INNER JOIN users u    ON u.id_user = p.user_id
     WHERE p.status = 'menunggu'
     ORDER BY p.created_at ASC"
)->fetchAll();

$pendingRetur = $pdo->query(
    "SELECT r.*, p.nomor, p.total, u.nama AS pembeli
     FROM retur r
     INNER JOIN pesanan p ON p.id_pesanan = r.pesanan_id
     INNER JOIN users u   ON u.id_user = r.pembeli_id
     WHERE r.status = 'diajukan'
     ORDER BY r.created_at ASC"
)->fetchAll();

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$pageTitle = 'Panel Admin - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Panel Admin Web</h1>
        <p>Verifikasi pendaftaran penjual, validasi produk baru, dan kelola pengajuan retur.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('dashboard')) ?>">Dashboard</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <div class="stat-grid">
      <div class="stat-card"><small>Toko Menunggu Verifikasi</small><div class="stat-val"><?= count($pendingToko) ?></div></div>
      <div class="stat-card"><small>Produk Menunggu Validasi</small><div class="stat-val"><?= count($pendingProduk) ?></div></div>
      <div class="stat-card"><small>Pengajuan Retur</small><div class="stat-val"><?= count($pendingRetur) ?></div></div>
    </div>

    <div class="stack">
      <section class="panel">
        <h3>1. Verifikasi Pendaftaran Penjual (<?= count($pendingToko) ?>)</h3>
        <?php if (!$pendingToko): ?>
          <p class="mb-0 text-muted"><em>Tidak ada pengajuan toko yang menunggu.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Toko</th><th>Pemohon</th><th>Lokasi &amp; Rekening</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingToko as $t): ?>
                  <tr>
                    <td><strong><?= e($t['nama_toko']) ?></strong><br /><small><?= e($t['deskripsi'] ?? '') ?></small></td>
                    <td><?= e($t['nama_user']) ?><br /><small><?= e($t['email']) ?></small></td>
                    <td>
                      <?= e(trim(($t['kota'] ?? '') . ', ' . ($t['provinsi'] ?? ''), ', ')) ?><br />
                      <small><?= e($t['bank'] ?? '') ?> <?= e($t['no_rekening'] ?? '') ?> a.n. <?= e($t['nama_rekening'] ?? '') ?></small>
                    </td>
                    <td>
                      <div class="stack" style="gap:6px;">
                        <form action="<?= e(url('aksi/admin/seller')) ?>" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="toko_id" value="<?= (int) $t['id_toko'] ?>" />
                          <input type="hidden" name="aksi" value="setujui" />
                          <button type="submit" class="btn-sm">Setujui</button>
                        </form>
                        <form action="<?= e(url('aksi/admin/seller')) ?>" method="POST" class="row-actions" style="gap:6px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="toko_id" value="<?= (int) $t['id_toko'] ?>" />
                          <input type="hidden" name="aksi" value="tolak" />
                          <input type="text" name="alasan_tolak" placeholder="Alasan tolak" maxlength="200" style="width:140px;padding:5px 8px;font-size:12.5px;" />
                          <button type="submit" class="btn-danger btn-sm">Tolak</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel">
        <h3>2. Validasi Barang Penjualan (<?= count($pendingProduk) ?>)</h3>
        <?php if (!$pendingProduk): ?>
          <p class="mb-0 text-muted"><em>Tidak ada produk yang menunggu validasi.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Produk</th><th>Toko</th><th>Harga &amp; Detail</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingProduk as $p): ?>
                  <tr>
                    <td>
                      <strong><?= e($p['judul']) ?></strong><br />
                      <small><?= e($p['kategori']) ?> &middot; Uk. <?= e($p['ukuran']) ?> &middot; <?= e($p['kondisi']) ?></small>
                    </td>
                    <td><?= e($p['nama_toko']) ?><br /><small><?= e($p['penjual']) ?></small></td>
                    <td><strong><?= rupiah((int) $p['harga']) ?></strong><br /><small><?= e($p['lokasi']) ?></small></td>
                    <td>
                      <div class="stack" style="gap:6px;">
                        <form action="<?= e(url('aksi/admin/produk')) ?>" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="produk_id" value="<?= (int) $p['id_produk'] ?>" />
                          <input type="hidden" name="aksi" value="setujui" />
                          <button type="submit" class="btn-sm">Setujui</button>
                        </form>
                        <form action="<?= e(url('aksi/admin/produk')) ?>" method="POST" class="row-actions" style="gap:6px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="produk_id" value="<?= (int) $p['id_produk'] ?>" />
                          <input type="hidden" name="aksi" value="tolak" />
                          <input type="text" name="alasan_tolak" placeholder="Alasan tolak" maxlength="200" style="width:140px;padding:5px 8px;font-size:12.5px;" />
                          <button type="submit" class="btn-danger btn-sm">Tolak</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section class="panel">
        <h3>3. Persetujuan Pengajuan Retur (<?= count($pendingRetur) ?>)</h3>
        <?php if (!$pendingRetur): ?>
          <p class="mb-0 text-muted"><em>Tidak ada pengajuan retur yang menunggu.</em></p>
        <?php else: ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Pesanan</th><th>Pembeli</th><th>Alasan &amp; Bukti</th><th>Aksi</th></tr>
              </thead>
              <tbody>
                <?php foreach ($pendingRetur as $r): ?>
                  <tr>
                    <td>
                      <a href="<?= e(url('pembayaran/status', ['nomor' => $r['nomor']])) ?>" style="font-weight:600;"><?= e($r['nomor']) ?></a><br />
                      <small><?= rupiah((int) $r['total']) ?></small>
                    </td>
                    <td><?= e($r['pembeli']) ?></td>
                    <td>
                      <strong><?= e($r['alasan']) ?></strong><br />
                      <small><?= e($r['deskripsi'] ?? '') ?></small>
                      <?php if (!empty($r['bukti_path'])): ?>
                        <br /><a href="<?= e(url($r['bukti_path'])) ?>" target="_blank"><small>Lihat Bukti</small></a>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="stack" style="gap:6px;">
                        <form action="<?= e(url('aksi/admin/retur')) ?>" method="POST">
                          <?= csrf_field() ?>
                          <input type="hidden" name="retur_id" value="<?= (int) $r['id_retur'] ?>" />
                          <input type="hidden" name="aksi" value="setujui" />
                          <button type="submit" class="btn-sm">Setujui &amp; Refund</button>
                        </form>
                        <form action="<?= e(url('aksi/admin/retur')) ?>" method="POST" class="row-actions" style="gap:6px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="retur_id" value="<?= (int) $r['id_retur'] ?>" />
                          <input type="hidden" name="aksi" value="tolak" />
                          <input type="text" name="catatan_admin" placeholder="Catatan penolakan" maxlength="200" style="width:140px;padding:5px 8px;font-size:12.5px;" />
                          <button type="submit" class="btn-danger btn-sm">Tolak</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
