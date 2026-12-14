<?php
$userId      = $userId ?? (int) ($_SESSION['user_id'] ?? 0);
$lawan       = $lawan ?? (int) ($_GET['user'] ?? 0);
$produkId    = $produkId ?? (int) ($_GET['produk'] ?? 0);
$kontak      = $kontak ?? [];
$penerima    = $penerima ?? null;
$pesanChat   = $pesanChat ?? [];
$produkTanya = $produkTanya ?? null;

$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$pageTitle = 'Chat & Nego - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Pesan &amp; Negosiasi</h1>
        <p>Tanya kondisi barang atau ajukan penawaran harga langsung ke penjual.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <?php $tampilkanRiwayat = !empty($kontak) || $penerima === null; ?>
    <div class="chat-shell" style="<?= !$tampilkanRiwayat ? 'grid-template-columns: 1fr;' : '' ?>">
      <?php if ($tampilkanRiwayat): ?>
        <aside class="panel">
          <h3 style="margin-bottom:12px;">Riwayat Chat</h3>
          <?php if (!$kontak): ?>
            <p class="mb-0 text-muted"><small>Belum ada riwayat chat. Mulai chat dari halaman produk atau profil penjual.</small></p>
          <?php else: ?>
            <div class="chat-list">
              <?php foreach ($kontak as $k): ?>
                <?php $inisial = mb_strtoupper(mb_substr((string) $k['nama_tampil'], 0, 1)); ?>
                <a class="chat-thread <?= $lawan === (int) $k['id_user'] ? 'aktif' : '' ?>" href="<?= e(url('chat', ['user' => (int) $k['id_user']])) ?>" style="display:flex;align-items:center;gap:10px;">
                  <span style="width:38px;height:38px;border-radius:50%;background:var(--brand);color:#fff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
                    <?= e($inisial) ?>
                  </span>
                  <div style="min-width:0;flex:1;">
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                      <strong style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($k['nama_tampil']) ?></strong>
                      <small style="color:var(--muted);flex-shrink:0;">
                        <?= !empty($k['waktu_terakhir']) ? e(date('H:i', strtotime($k['waktu_terakhir']))) : '' ?>
                      </small>
                    </div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-top:2px;">
                      <small style="color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        <?= e($k['pesan_terakhir'] ?? '') ?>
                      </small>
                      <?php if ((int) $k['unread'] > 0): ?>
                        <span class="badge badge-brand" style="flex-shrink:0;"><?= (int) $k['unread'] ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </aside>
      <?php endif; ?>

      <section class="panel">
        <?php if ($penerima === null): ?>
          <div class="kosong" style="padding:36px;">
            <h3>Pilih Percakapan</h3>
            <p class="mb-0">Pilih riwayat chat di sebelah kiri untuk membaca atau mengirim pesan.</p>
          </div>
        <?php else: ?>
          <div class="page-head" style="margin-bottom:12px;">
            <h3 style="margin:0;">Chat dengan <?= e($penerima['nama_tampil']) ?></h3>
          </div>

          <?php if ($produkTanya !== null): ?>
            <?php $sedangNego = isset($_GET['nego']) || (bool) $produkTanya['bisa_nego']; ?>
            <a href="<?= e(url('produk/detail', ['id' => (int) $produkTanya['id_produk']])) ?>" class="panel-soft" style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;padding:12px 14px;text-decoration:none;color:inherit;<?= $sedangNego ? 'border:2px solid var(--brand);box-shadow:0 0 0 3px rgba(59,130,246,0.12);' : '' ?>">
              <div style="display:flex;align-items:center;gap:12px;">
                <?php if (!empty($produkTanya['foto'])): ?>
                  <img src="<?= e(url($produkTanya['foto'])) ?>" alt="<?= e($produkTanya['judul']) ?>" style="width:52px;height:52px;object-fit:cover;border-radius:8px;border:1px solid var(--line);" />
                <?php endif; ?>
                <div>
                  <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <strong><?= e($produkTanya['judul']) ?></strong>
                    <?php if (isset($_GET['nego']) && (bool) $produkTanya['bisa_nego']): ?>
                      <span class="badge badge-warn">Barang yang Dinego</span>
                    <?php endif; ?>
                  </div>
                  <div style="font-size:13px;color:var(--muted);margin-top:2px;">
                    <strong style="color:var(--brand);"><?= rupiah((int) $produkTanya['harga']) ?></strong> &middot;
                    <?= (bool) $produkTanya['bisa_nego'] ? 'Bisa Nego' : 'Harga Pas' ?>
                    <?= $produkTanya['status'] !== 'aktif' ? ' (' . e(ucfirst($produkTanya['status'])) . ')' : '' ?>
                  </div>
                </div>
              </div>
              <small style="color:var(--muted);flex-shrink:0;">Lihat &rsaquo;</small>
            </a>
          <?php endif; ?>

          <div class="chat-messages">
            <?php if (!$pesanChat): ?>
              <p class="mb-0 text-muted"><small>Belum ada pesan. Mulailah menyapa atau ajukan tawaran!</small></p>
            <?php else: ?>
              <?php foreach ($pesanChat as $p): ?>
                <?php
                $dariSaya = (int) $p['pengirim_id'] === $userId;
                $adaTawaran = !empty($p['harga_tawaran']) && $p['status_tawaran'] !== 'tidak_ada';
                ?>
                <div class="bubble <?= $dariSaya ? 'me' : 'other' ?>">
                  <?php if ($adaTawaran): ?>
                    <div style="padding:8px 10px;border-radius:8px;background:rgba(0,0,0,0.18);margin-bottom:6px;border:1px solid rgba(255,255,255,0.12);">
                      <div style="font-size:12px;opacity:0.85;">
                        Tawaran Harga<?= !empty($p['produk_judul']) ? ' &middot; ' . e($p['produk_judul']) : '' ?>
                      </div>
                      <div style="font-size:17px;font-weight:800;margin:2px 0;">
                        <?= rupiah((int) $p['harga_tawaran']) ?>
                      </div>
                      <div>
                        <?php if ($p['status_tawaran'] === 'diajukan'): ?>
                          <span class="badge badge-warn">Menunggu Respon</span>
                        <?php elseif ($p['status_tawaran'] === 'diterima'): ?>
                          <span class="badge" style="background:var(--ok);color:#fff;">Tawaran Diterima</span>
                        <?php else: ?>
                          <span class="badge" style="background:var(--danger);color:#fff;">Tawaran Ditolak</span>
                        <?php endif; ?>
                      </div>

                      <?php if (!$dariSaya && $p['status_tawaran'] === 'diajukan'): ?>
                        <div class="row-actions" style="gap:6px;margin-top:8px;">
                          <form action="<?= e(url('aksi/chat/tawaran')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_chat" value="<?= (int) $p['id_chat'] ?>" />
                            <input type="hidden" name="aksi" value="terima" />
                            <button type="submit" class="btn-sm" style="background:var(--ok);border-color:var(--ok);">Terima</button>
                          </form>
                          <form action="<?= e(url('aksi/chat/tawaran')) ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_chat" value="<?= (int) $p['id_chat'] ?>" />
                            <input type="hidden" name="aksi" value="tolak" />
                            <button type="submit" class="btn-danger btn-sm">Tolak</button>
                          </form>
                        </div>
                      <?php elseif ($dariSaya && $p['status_tawaran'] === 'diterima' && !empty($p['produk_id']) && ($p['produk_status'] ?? '') === 'aktif'): ?>
                        <form action="<?= e(url('aksi/wishlist')) ?>" method="POST" style="margin-top:8px;">
                          <?= csrf_field() ?>
                          <input type="hidden" name="aksi" value="buy_now" />
                          <input type="hidden" name="id" value="<?= (int) $p['produk_id'] ?>" />
                          <input type="hidden" name="qty" value="1" />
                          <button type="submit" class="btn-primary btn-sm">Beli Harga Nego (<?= rupiah((int) $p['harga_tawaran']) ?>)</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>

                  <div><?= e($p['pesan']) ?></div>
                  <small><?= $dariSaya ? 'Kamu' : e($penerima['nama_tampil']) ?> &middot; <?= e(date('H:i', strtotime($p['created_at']))) ?></small>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <form action="<?= e(url('aksi/chat')) ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="penerima_id" value="<?= (int) $penerima['id_user'] ?>" />
            <?php if ($produkTanya !== null): ?>
              <input type="hidden" name="produk_id" value="<?= (int) $produkTanya['id_produk'] ?>" />
            <?php endif; ?>

            <div class="row-actions" style="flex-wrap:wrap;gap:8px;">
              <input type="text" name="pesan" placeholder="Tulis pesan..." maxlength="1000" autocomplete="off" style="flex:1;min-width:180px;" />
              <?php if ($produkTanya !== null && $produkTanya['status'] === 'aktif' && (int) $produkTanya['user_id'] !== $userId && (bool) $produkTanya['bisa_nego']): ?>
                <input type="number" name="harga_tawaran" min="1000" max="<?= max(1000, (int) $produkTanya['harga'] - 1) ?>" step="1000" placeholder="Tawar Rp (opsional)" <?= isset($_GET['nego']) ? 'autofocus' : '' ?> style="width:175px;" />
              <?php endif; ?>
              <button type="submit">Kirim</button>
            </div>
          </form>
        <?php endif; ?>
      </section>
    </div>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
