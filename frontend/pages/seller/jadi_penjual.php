<?php
session_start();
require_once __DIR__ . "/../../../backend/koneksi.php";

$sudahLogin   = isset($_SESSION["user_id"]);
$role         = $_SESSION["role"] ?? "buyer";
$sudahPenjual = $sudahLogin && $role === "seller";

$toko = null;
if ($sudahLogin) {
    $stmt = $pdo->prepare("SELECT * FROM toko WHERE user_id = ? LIMIT 1");
    $stmt->execute([$_SESSION["user_id"]]);
    $toko = $stmt->fetch() ?: null;
}

$error  = $_SESSION["flash_error"] ?? "";
$sukses = $_SESSION["flash_success"] ?? "";
$old    = $_SESSION["flash_old"] ?? [];
unset($_SESSION["flash_error"], $_SESSION["flash_success"], $_SESSION["flash_old"]);

$status     = $toko["status_verifikasi"] ?? "";
$daftarBank = ["BCA", "BRI", "BNI", "Mandiri", "CIMB Niaga", "Permata", "Lainnya"];

$namaToko      = htmlspecialchars((string) ($old["nama_toko"] ?? $toko["nama_toko"] ?? ""));
$deskripsiToko = htmlspecialchars((string) ($old["deskripsi_toko"] ?? $toko["deskripsi"] ?? ""));
$lokasiToko    = htmlspecialchars((string) ($old["lokasi_toko"] ?? trim(($toko["kota"] ?? "") . (($toko["provinsi"] ?? "") !== "" ? ", " . $toko["provinsi"] : ""))));
$noHp          = htmlspecialchars((string) ($old["no_hp"] ?? $toko["no_hp"] ?? ""));
$bankTerpilih  = $old["bank"] ?? $toko["bank"] ?? "";
$noRekening    = htmlspecialchars((string) ($old["no_rekening"] ?? $toko["no_rekening"] ?? ""));
$namaRekening  = htmlspecialchars((string) ($old["nama_rekening"] ?? $toko["nama_rekening"] ?? ""));
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Jadi Penjual - Narahika Preloved Store</title>
</head>
<body>
  <header>
    <nav>
      <a href="../../index.php"><strong>Narahika</strong></a> |
      <a href="../../dashboard.php">Akun</a> |
      <?php if ($sudahPenjual): ?>
        <a href="../produk/posting_barang.php">Jual Barang</a> |
        Halo, <?= htmlspecialchars($_SESSION["nama"]) ?>
        <a href="../../../backend/auth/logout.php"><button type="button">Keluar</button></a>
      <?php elseif ($sudahLogin): ?>
        Jadi Penjual |
        Halo, <?= htmlspecialchars($_SESSION["nama"]) ?>
        <a href="../../../backend/auth/logout.php"><button type="button">Keluar</button></a>
      <?php else: ?>
        <a href="../auth/form_masuk.php"><button type="button">Masuk</button></a>
        <a href="../auth/form_daftar.php"><button type="button">Daftar</button></a>
      <?php endif; ?>
    </nav>
  </header>

  <hr />

  <main>
    <h2>Jadi Penjual</h2>
    <p>Buka toko kamu di Narahika dan mulai jual barang preloved.</p>

    <?php if ($error !== ""): ?><p style="color: red"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ""): ?><p style="color: green"><?= htmlspecialchars($sukses) ?></p><?php endif; ?>

    <?php if (!$sudahLogin): ?>
      <section>
        <h3>Masuk Dulu, Yuk</h3>
        <p>Kamu harus masuk ke akun yang sudah terdaftar sebelum membuka toko.</p>
        <a href="../auth/form_masuk.php"><button type="button">Masuk</button></a>
        <a href="../auth/form_daftar.php"><button type="button">Daftar Akun Pembeli</button></a>
      </section>
    <?php elseif ($sudahPenjual || $status === "terverifikasi"): ?>
      <section>
        <h3>Toko Kamu Sudah Aktif</h3>
        <p>Akun ini sudah terdaftar sebagai penjual. Kamu bisa langsung posting barang.</p>
        <a href="../produk/posting_barang.php"><button type="button">Posting Barang</button></a>
      </section>
    <?php elseif ($status === "menunggu"): ?>
      <section>
        <h3>Pengajuan Sedang Ditinjau</h3>
        <p>
          Toko <strong><?= htmlspecialchars($toko["nama_toko"]) ?></strong> sudah diajukan
          dan menunggu verifikasi admin.
        </p>
        <p><small>Diajukan <?= htmlspecialchars(date("d M Y", strtotime($toko["created_at"]))) ?></small></p>
      </section>
    <?php else: ?>
      <?php if ($status === "ditolak"): ?>
        <section>
          <h3>Pengajuan Ditolak</h3>
          <p><?= htmlspecialchars($toko["alasan_tolak"] ?: "Alasan belum diisi admin.") ?></p>
          <p><small>Perbaiki data di bawah lalu kirim ulang.</small></p>
        </section>
      <?php endif; ?>

      <ol>
        <li>Akun pembeli kamu tetap dipakai &ndash; tidak perlu daftar ulang.</li>
        <li>Lengkapi profil toko dan data pencairan.</li>
        <li>Verifikasi identitas (opsional) menambah kepercayaan pembeli.</li>
        <li>Setelah disetujui admin, kamu bisa memposting barang.</li>
      </ol>

      <form action="../../../backend/seller/proses_jadi_penjual.php" method="POST" enctype="multipart/form-data">
        <section>
          <h3>Profil Toko</h3>

          <label for="nama_toko">Nama Toko:</label><br />
          <input type="text" id="nama_toko" name="nama_toko" value="<?= $namaToko ?>" maxlength="100" required /><br /><br />

          <label for="foto_toko">Foto Profil Toko (opsional):</label><br />
          <input type="file" id="foto_toko" name="foto_toko" accept="image/jpeg, image/png, image/webp" /><br />
          <small>JPG, PNG, atau WEBP, maksimal 2 MB.</small><br /><br />

          <label for="deskripsi_toko">Deskripsi Toko:</label><br />
          <textarea id="deskripsi_toko" name="deskripsi_toko" rows="4" cols="50" maxlength="500"><?= $deskripsiToko ?></textarea><br /><br />

          <label for="lokasi_toko">Lokasi Toko:</label><br />
          <input type="text" id="lokasi_toko" name="lokasi_toko" value="<?= $lokasiToko ?>" placeholder="Contoh: Bandung, Jawa Barat" maxlength="150" required />
        </section>

        <hr />

        <section>
          <h3>Kontak &amp; Verifikasi</h3>

          <label for="no_hp">Nomor HP / WhatsApp:</label><br />
          <input type="tel" id="no_hp" name="no_hp" value="<?= $noHp ?>" pattern="[0-9+ ]{9,15}" required /><br /><br />

          <label for="foto_ktp">Foto KTP (opsional):</label><br />
          <input type="file" id="foto_ktp" name="foto_ktp" accept="image/jpeg, image/png" /><br /><br />

          <input type="checkbox" id="izin_ktp" name="izin_ktp" value="1" />
          <label for="izin_ktp">Saya setuju data KTP disimpan hanya untuk verifikasi.</label>
        </section>

        <hr />

        <section>
          <h3>Rekening Pencairan</h3>

          <label for="bank">Bank:</label><br />
          <select id="bank" name="bank" required>
            <option value="">-- Pilih Bank --</option>
            <?php foreach ($daftarBank as $bank): ?>
              <option value="<?= htmlspecialchars($bank) ?>" <?= $bankTerpilih === $bank ? "selected" : "" ?>><?= htmlspecialchars($bank) ?></option>
            <?php endforeach; ?>
          </select><br /><br />

          <label for="no_rekening">Nomor Rekening:</label><br />
          <input type="text" id="no_rekening" name="no_rekening" value="<?= $noRekening ?>" pattern="[0-9]{6,20}" required /><br /><br />

          <label for="nama_rekening">Nama Pemilik Rekening:</label><br />
          <input type="text" id="nama_rekening" name="nama_rekening" value="<?= $namaRekening ?>" maxlength="100" required />
        </section>

        <hr />

        <input type="checkbox" id="setuju_penjual" name="setuju_penjual" value="1" required />
        <label for="setuju_penjual">Saya setuju dengan syarat penjual, kebijakan retur, dan biaya layanan platform.</label>

        <hr />

        <button type="submit">Ajukan Jadi Penjual</button>
        <a href="../../dashboard.php"><button type="button">Batal</button></a>
      </form>
    <?php endif; ?>
  </main>

  <hr />

  <footer>
    <p>&copy; 2026 Narahika Preloved Store</p>
  </footer>
</body>
</html>
