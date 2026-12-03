<?php
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';

$produkModel    = new \App\Models\Produk();
$daftarKategori = $produkModel->kategori();
$daftarUkuran   = $produkModel->ukuran();

$error  = $_SESSION['flash_error'] ?? '';
$sukses = $_SESSION['flash_success'] ?? '';
$old    = $_SESSION['flash_old'] ?? [];
unset($_SESSION['flash_error'], $_SESSION['flash_success'], $_SESSION['flash_old']);

$pageTitle = 'Posting Barang - Narahika Preloved Store';
require dirname(__DIR__) . '/partials/header.php';
?>

  <main>
    <div class="page-head">
      <div>
        <h1>Posting Barang Preloved</h1>
        <p>Isi detail barang dengan lengkap dan jujur. Admin akan memvalidasi sebelum tampil di katalog.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(url('dashboard')) ?>">Kembali ke Dashboard</a>
    </div>

    <?php if ($error !== ''): ?><p class="pesan pesan-error"><?= e($error) ?></p><?php endif; ?>
    <?php if ($sukses !== ''): ?><p class="pesan pesan-sukses"><?= e($sukses) ?></p><?php endif; ?>

    <?php if (!$sudahLogin): ?>
      <section class="kosong">
        <h3>Masuk Dulu, Yuk</h3>
        <p>Halaman ini khusus penjual. Silakan masuk atau daftar akun terlebih dahulu.</p>
        <a class="btn btn-primary" href="<?= e(url('login')) ?>">Masuk / Daftar</a>
      </section>
    <?php elseif (!$adalahPenjual): ?>
      <section class="kosong">
        <h3>Akun Kamu Masih Pembeli</h3>
        <p>Untuk memposting barang, buka toko terlebih dahulu. Akun pembeli kamu tetap sama dan tidak perlu daftar ulang.</p>
        <a class="btn btn-primary" href="<?= e(url('seller/daftar')) ?>">Buka Toko (Jadi Penjual)</a>
      </section>
    <?php else: ?>
      <form action="<?= e(url('produk/posting')) ?>" method="POST" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>

        <section class="panel">
          <h3>1. Foto Barang</h3>
          <p><small>Unggah 1&ndash;8 foto (JPG, PNG, WEBP, maks. 5 MB/foto). Foto pertama akan menjadi sampul.</small></p>
          <div class="form-group mb-0">
            <label for="foto">Pilih Foto</label>
            <input type="file" id="foto" name="foto[]" accept="image/jpeg, image/png, image/webp" multiple required />
          </div>
        </section>

        <section class="panel">
          <h3>2. Informasi Barang</h3>
          <div class="grid-2">
            <div class="form-group" style="grid-column:1 / -1;">
              <label for="judul">Judul Barang</label>
              <input type="text" id="judul" name="judul" value="<?= e($old['judul'] ?? '') ?>" placeholder="Contoh: Jaket Denim Levi's Original" maxlength="150" required />
            </div>

            <div class="form-group">
              <label for="kategori">Kategori</label>
              <select id="kategori" name="kategori" required>
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($daftarKategori as $kategori): ?>
                  <option value="<?= e($kategori) ?>" <?= ($old['kategori'] ?? '') === $kategori ? 'selected' : '' ?>><?= e($kategori) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="ukuran">Ukuran</label>
              <select id="ukuran" name="ukuran" required>
                <option value="">-- Pilih Ukuran --</option>
                <?php foreach ($daftarUkuran as $ukuran): ?>
                  <option value="<?= e($ukuran) ?>" <?= ($old['ukuran'] ?? '') === $ukuran ? 'selected' : '' ?>><?= e($ukuran) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="berat">Berat Barang (gram)</label>
              <input type="number" id="berat" name="berat" value="<?= e($old['berat'] ?? '') ?>" min="1" max="50000" placeholder="Contoh: 500" required />
              <small>Dipakai untuk menghitung ongkos kirim.</small>
            </div>

            <div class="form-group">
              <label>Kondisi Barang</label>
              <?php $kondisiOld = $old['kondisi'] ?? ''; ?>
              <div class="stack" style="gap:8px;">
                <label class="method-card" for="kondisi_like_new" style="margin:0;">
                  <input type="radio" id="kondisi_like_new" name="kondisi" value="like_new" <?= $kondisiOld === 'like_new' ? 'checked' : '' ?> required />
                  <span><strong>Like New</strong> &ndash; <small>jarang / belum pernah dipakai</small></span>
                </label>
                <label class="method-card" for="kondisi_bekas_baik" style="margin:0;">
                  <input type="radio" id="kondisi_bekas_baik" name="kondisi" value="bekas_baik" <?= $kondisiOld === 'bekas_baik' ? 'checked' : '' ?> />
                  <span><strong>Bekas Baik</strong> &ndash; <small>masih bagus dan sangat layak</small></span>
                </label>
                <label class="method-card" for="kondisi_ada_minus" style="margin:0;">
                  <input type="radio" id="kondisi_ada_minus" name="kondisi" value="ada_minus" <?= $kondisiOld === 'ada_minus' ? 'checked' : '' ?> />
                  <span><strong>Ada Minus</strong> &ndash; <small>ada kekurangan, jelaskan di deskripsi</small></span>
                </label>
              </div>
            </div>
          </div>

          <div class="form-group mb-0 mt-12">
            <label for="deskripsi">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="2000" placeholder="Ceritakan bahan, brand, pemakaian, dan minus barang (jika ada)." required><?= e($old['deskripsi'] ?? '') ?></textarea>
          </div>
        </section>

        <section class="panel">
          <h3>3. Harga &amp; Lokasi</h3>
          <div class="grid-2">
            <div class="form-group">
              <label for="harga">Harga (Rp)</label>
              <input type="number" id="harga" name="harga" value="<?= e($old['harga'] ?? '') ?>" min="1000" step="1000" placeholder="Contoh: 150000" required />
              <div class="mt-12">
                <label style="display:inline-flex;align-items:center;gap:8px;font-weight:500;">
                  <input type="checkbox" id="bisa_nego" name="bisa_nego" value="1" <?= !empty($old['bisaNego']) ? 'checked' : '' ?> />
                  Harga masih bisa dinegosiasi
                </label>
              </div>
            </div>

            <div class="form-group">
              <label for="lokasi">Lokasi Barang</label>
              <input type="text" id="lokasi" name="lokasi" value="<?= e($old['lokasi'] ?? '') ?>" placeholder="Contoh: Bandung, Jawa Barat" maxlength="150" required />
            </div>
          </div>

          <div class="form-group mb-0">
            <label>Metode Penyerahan</label>
            <?php $metodeOld = $old['metode'] ?? ''; ?>
            <div class="grid-3">
              <label class="method-card" for="metode_kirim" style="margin:0;">
                <input type="radio" id="metode_kirim" name="metode" value="kirim" <?= $metodeOld === 'kirim' ? 'checked' : '' ?> required />
                <span>Kirim via ekspedisi</span>
              </label>
              <label class="method-card" for="metode_cod" style="margin:0;">
                <input type="radio" id="metode_cod" name="metode" value="cod" <?= $metodeOld === 'cod' ? 'checked' : '' ?> />
                <span>COD (ketemuan)</span>
              </label>
              <label class="method-card" for="metode_keduanya" style="margin:0;">
                <input type="radio" id="metode_keduanya" name="metode" value="keduanya" <?= $metodeOld === 'keduanya' ? 'checked' : '' ?> />
                <span>Keduanya</span>
              </label>
            </div>
          </div>
        </section>

        <div class="row-actions">
          <button type="submit" name="aksi" value="posting" class="btn-lg">Posting Barang</button>
          <a class="btn btn-outline btn-lg" href="<?= e(url('dashboard')) ?>">Batal</a>
        </div>
      </form>
    <?php endif; ?>
  </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
