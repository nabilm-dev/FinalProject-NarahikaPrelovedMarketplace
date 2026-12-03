<?php
$userId = (int) ($_SESSION['user_id'] ?? 0);
$lawan  = (int) ($_GET['user'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT DISTINCT u.id_user, u.nama
     FROM users u
     INNER JOIN chat c
       ON (c.pengirim_id = u.id_user AND c.penerima_id = ?)
       OR (c.penerima_id = u.id_user AND c.pengirim_id = ?)
     WHERE u.id_user <> ?
     ORDER BY u.nama"
);
$stmt->execute([$userId, $userId, $userId]);
$kontak = $stmt->fetchAll();

$penerima  = null;
$pesanChat = [];

if ($lawan > 0 && $lawan !== $userId) {
    $stmt = $pdo->prepare("SELECT id_user, nama FROM users WHERE id_user = ? AND status = 'aktif' LIMIT 1");
    $stmt->execute([$lawan]);
    $penerima = $stmt->fetch() ?: null;

    if ($penerima !== null) {
        $pdo->prepare('UPDATE chat SET dibaca = 1 WHERE pengirim_id = ? AND penerima_id = ? AND dibaca = 0')
            ->execute([$lawan, $userId]);

        $stmt = $pdo->prepare(
            "SELECT pengirim_id, pesan, created_at
             FROM chat
             WHERE (pengirim_id = ? AND penerima_id = ?)
                OR (pengirim_id = ? AND penerima_id = ?)
             ORDER BY created_at ASC"
        );
        $stmt->execute([$userId, $lawan, $lawan, $userId]);
        $pesanChat = $stmt->fetchAll();
    }
}

$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$pageTitle = 'Chat - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Pesan &amp; Negosiasi</h1>
        <p>Tanya kondisi barang atau ajukan penawaran harga langsung ke penjual.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('dashboard')) ?>">Kembali ke Dashboard</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>

    <div class="chat-shell">
      <aside class="panel">
        <h3 style="margin-bottom:12px;">Kontak</h3>
        <?php if (!$kontak): ?>
          <p class="mb-0 text-muted"><small>Belum ada percakapan. Mulai chat dari halaman produk atau profil penjual.</small></p>
        <?php else: ?>
          <div class="chat-list">
            <?php foreach ($kontak as $k): ?>
              <a class="chat-thread <?= $lawan === (int) $k['id_user'] ? 'aktif' : '' ?>" href="<?= e(url('chat', ['user' => (int) $k['id_user']])) ?>">
                <strong><?= e($k['nama']) ?></strong>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </aside>

      <section class="panel">
        <?php if ($penerima === null): ?>
          <div class="kosong" style="padding:36px;">
            <h3>Pilih Percakapan</h3>
            <p class="mb-0">Pilih kontak di sebelah kiri untuk membaca atau mengirim pesan.</p>
          </div>
        <?php else: ?>
          <h3 style="margin-bottom:14px;">Chat dengan <?= e($penerima['nama']) ?></h3>

          <div class="chat-messages">
            <?php if (!$pesanChat): ?>
              <p class="mb-0 text-muted"><small>Belum ada pesan. Mulailah menyapa!</small></p>
            <?php else: ?>
              <?php foreach ($pesanChat as $p): ?>
                <?php $dariSaya = (int) $p['pengirim_id'] === $userId; ?>
                <div class="bubble <?= $dariSaya ? 'me' : 'other' ?>">
                  <div><?= e($p['pesan']) ?></div>
                  <small><?= $dariSaya ? 'Kamu' : e($penerima['nama']) ?> &middot; <?= e(date('H:i', strtotime($p['created_at']))) ?></small>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <form action="<?= e(url('aksi/chat')) ?>" method="POST" class="row-actions" style="flex-wrap:nowrap;">
            <?= csrf_field() ?>
            <input type="hidden" name="penerima_id" value="<?= (int) $penerima['id_user'] ?>" />
            <input type="text" name="pesan" placeholder="Tulis pesan..." maxlength="1000" required autocomplete="off" style="flex:1;" />
            <button type="submit">Kirim</button>
          </form>
        <?php endif; ?>
      </section>
    </div>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
