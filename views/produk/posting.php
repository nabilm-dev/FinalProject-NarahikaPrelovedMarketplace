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
      <a class="btn btn-outline" href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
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
            <div id="preview-foto" style="display:flex;flex-wrap:wrap;gap:12px;margin-top:12px;"></div>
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
              <small>Pilih template cepat atau isi manual (dipakai untuk ongkir):</small>
              <div id="template-berat" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                <?php
                $templateBerat = [
                    'Kaos / Baju'    => 250,
                    'Kemeja'         => 300,
                    'Celana / Rok'   => 450,
                    'Dress'          => 400,
                    'Jaket / Hoodie' => 800,
                    'Sepatu'         => 1000,
                    'Tas'            => 600,
                    'Aksesoris'      => 150,
                ];
                foreach ($templateBerat as $labelBerat => $gramBerat):
                ?>
                  <button type="button" class="btn btn-outline btn-sm preset-berat" data-berat="<?= $gramBerat ?>">
                    <?= e($labelBerat) ?> (<?= $gramBerat ?>g)
                  </button>
                <?php endforeach; ?>
              </div>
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
          <a class="btn btn-outline btn-lg" href="<?= e(url('/')) ?>">Batal</a>
        </div>
      </form>
    <?php endif; ?>
  </main>

  <script>
    (function () {
      var inputBerat = document.getElementById('berat');
      var selectKat = document.getElementById('kategori');
      var tombols = document.querySelectorAll('.preset-berat');
      if (!inputBerat) return;

      var defaultKategori = {
        'Atasan': 250,
        'Bawahan': 450,
        'Dress': 400,
        'Outerwear': 800,
        'Sepatu': 1000,
        'Tas': 600,
        'Aksesoris': 150,
        'Lainnya': 300
      };
      var autoFilled = inputBerat.value === '';

      function tandaiAktif(nilai) {
        tombols.forEach(function (btn) {
          var sama = String(btn.dataset.berat) === String(nilai);
          btn.classList.toggle('btn-primary', sama);
          btn.classList.toggle('btn-outline', !sama);
        });
      }

      tombols.forEach(function (btn) {
        btn.addEventListener('click', function () {
          inputBerat.value = btn.dataset.berat;
          autoFilled = true;
          tandaiAktif(btn.dataset.berat);
        });
      });

      inputBerat.addEventListener('input', function () {
        autoFilled = false;
        tandaiAktif(inputBerat.value);
      });

      if (selectKat) {
        selectKat.addEventListener('change', function () {
          var saran = defaultKategori[selectKat.value];
          if (saran && (inputBerat.value === '' || autoFilled)) {
            inputBerat.value = saran;
            autoFilled = true;
            tandaiAktif(saran);
          }
        });
      }

      tandaiAktif(inputBerat.value);
    })();
  </script>

  <div id="crop-modal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.82);align-items:center;justify-content:center;padding:16px;">
    <div class="panel" style="max-width:520px;width:100%;padding:20px;">
      <div class="page-head" style="margin-bottom:12px;">
        <h3 style="margin:0;">Crop Foto Barang</h3>
        <button type="button" id="crop-batal" class="btn-outline btn-sm">&times; Tutup</button>
      </div>

      <div class="row-actions" style="gap:6px;margin-bottom:12px;">
        <button type="button" class="btn btn-primary btn-sm crop-rasio" data-w="4" data-h="3">4:3 (Katalog)</button>
        <button type="button" class="btn btn-outline btn-sm crop-rasio" data-w="1" data-h="1">1:1 (Kotak)</button>
        <button type="button" class="btn btn-outline btn-sm crop-rasio" data-w="3" data-h="4">3:4 (Potret)</button>
      </div>

      <div style="display:flex;justify-content:center;background:#0b1120;border-radius:10px;padding:10px;border:1px solid var(--line);">
        <canvas id="crop-canvas" style="max-width:100%;cursor:grab;touch-action:none;border-radius:6px;"></canvas>
      </div>
      <small style="display:block;text-align:center;color:var(--muted);margin-top:6px;">Geser gambar di dalam kotak, lalu atur zoom di bawah.</small>

      <div style="margin:12px 0;">
        <label for="crop-zoom" style="display:flex;justify-content:space-between;">
          <span>Zoom</span>
          <span id="crop-zoom-val">100%</span>
        </label>
        <input type="range" id="crop-zoom" min="1" max="3" step="0.05" value="1" />
      </div>

      <div class="row-actions" style="justify-content:flex-end;gap:8px;">
        <button type="button" id="crop-batal-2" class="btn-outline">Batal</button>
        <button type="button" id="crop-simpan" class="btn-primary">Simpan Crop</button>
      </div>
    </div>
  </div>

  <script>
    (function () {
      var inputFoto = document.getElementById('foto');
      var previewBox = document.getElementById('preview-foto');
      var modal = document.getElementById('crop-modal');
      var canvas = document.getElementById('crop-canvas');
      var zoomInput = document.getElementById('crop-zoom');
      var zoomVal = document.getElementById('crop-zoom-val');
      var btnSimpan = document.getElementById('crop-simpan');
      var btnBatal1 = document.getElementById('crop-batal');
      var btnBatal2 = document.getElementById('crop-batal-2');
      var rasioBtns = document.querySelectorAll('.crop-rasio');
      if (!inputFoto || !previewBox || !canvas) return;

      var ctx = canvas.getContext('2d');
      var fileList = [];
      var activeIdx = -1;
      var activeImg = null;
      var ratioW = 4, ratioH = 3;
      var zoom = 1;
      var offsetX = 0, offsetY = 0;
      var dragging = false, startX = 0, startY = 0;

      function syncInputFiles() {
        var dt = new DataTransfer();
        fileList.forEach(function (f) { dt.items.add(f); });
        inputFoto.files = dt.files;
      }

      function renderPreview() {
        previewBox.innerHTML = '';
        fileList.forEach(function (file, idx) {
          var url = URL.createObjectURL(file);
          var card = document.createElement('div');
          card.style.cssText = 'width:128px;border:1px solid var(--line);border-radius:10px;padding:6px;background:var(--surface-2);display:flex;flex-direction:column;gap:6px;';
          card.innerHTML =
            '<div style="position:relative;aspect-ratio:4/3;border-radius:6px;overflow:hidden;background:#0b1120;">' +
              '<img src="' + url + '" style="width:100%;height:100%;object-fit:cover;" />' +
              (idx === 0 ? '<span class="badge badge-brand" style="position:absolute;top:4px;left:4px;font-size:10px;padding:2px 6px;">Sampul</span>' : '') +
            '</div>' +
            '<div style="display:flex;gap:4px;">' +
              '<button type="button" class="btn btn-outline btn-sm" style="flex:1;padding:4px 6px;font-size:12px;" data-crop="' + idx + '">Crop</button>' +
              '<button type="button" class="btn-danger btn-sm" style="padding:4px 8px;font-size:12px;" data-hapus="' + idx + '">&times;</button>' +
            '</div>';
          previewBox.appendChild(card);
        });
      }

      function setCanvasSize() {
        var maxW = 440;
        var w = maxW;
        var h = Math.round(maxW * (ratioH / ratioW));
        if (h > 360) {
          h = 360;
          w = Math.round(h * (ratioW / ratioH));
        }
        canvas.width = w;
        canvas.height = h;
      }

      function clampOffset() {
        if (!activeImg) return;
        var baseScale = Math.max(canvas.width / activeImg.width, canvas.height / activeImg.height);
        var drawW = activeImg.width * baseScale * zoom;
        var drawH = activeImg.height * baseScale * zoom;
        var maxX = Math.max(0, (drawW - canvas.width) / 2);
        var maxY = Math.max(0, (drawH - canvas.height) / 2);
        offsetX = Math.max(-maxX, Math.min(maxX, offsetX));
        offsetY = Math.max(-maxY, Math.min(maxY, offsetY));
      }

      function drawCanvas() {
        if (!activeImg) return;
        clampOffset();
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        var baseScale = Math.max(canvas.width / activeImg.width, canvas.height / activeImg.height);
        var drawW = activeImg.width * baseScale * zoom;
        var drawH = activeImg.height * baseScale * zoom;
        var x = (canvas.width - drawW) / 2 + offsetX;
        var y = (canvas.height - drawH) / 2 + offsetY;
        ctx.drawImage(activeImg, x, y, drawW, drawH);
      }

      function bukaCrop(idx) {
        activeIdx = idx;
        var reader = new FileReader();
        reader.onload = function (ev) {
          var img = new Image();
          img.onload = function () {
            activeImg = img;
            zoom = 1;
            offsetX = 0;
            offsetY = 0;
            zoomInput.value = '1';
            zoomVal.textContent = '100%';
            setCanvasSize();
            drawCanvas();
            modal.style.display = 'flex';
          };
          img.src = ev.target.result;
        };
        reader.readAsDataURL(fileList[idx]);
      }

      function tutupCrop() {
        modal.style.display = 'none';
        activeImg = null;
        activeIdx = -1;
      }

      inputFoto.addEventListener('change', function () {
        var baru = Array.from(inputFoto.files || []);
        if (baru.length > 8) {
          baru = baru.slice(0, 8);
        }
        fileList = baru;
        syncInputFiles();
        renderPreview();
      });

      previewBox.addEventListener('click', function (e) {
        var cBtn = e.target.closest('[data-crop]');
        if (cBtn) {
          bukaCrop(parseInt(cBtn.getAttribute('data-crop'), 10));
          return;
        }
        var hBtn = e.target.closest('[data-hapus]');
        if (hBtn) {
          fileList.splice(parseInt(hBtn.getAttribute('data-hapus'), 10), 1);
          syncInputFiles();
          renderPreview();
        }
      });

      rasioBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          ratioW = parseInt(btn.dataset.w, 10);
          ratioH = parseInt(btn.dataset.h, 10);
          rasioBtns.forEach(function (b) {
            var aktif = b === btn;
            b.classList.toggle('btn-primary', aktif);
            b.classList.toggle('btn-outline', !aktif);
          });
          setCanvasSize();
          drawCanvas();
        });
      });

      zoomInput.addEventListener('input', function () {
        zoom = parseFloat(zoomInput.value);
        zoomVal.textContent = Math.round(zoom * 100) + '%';
        drawCanvas();
      });

      canvas.addEventListener('pointerdown', function (e) {
        dragging = true;
        startX = e.clientX;
        startY = e.clientY;
        canvas.setPointerCapture(e.pointerId);
        canvas.style.cursor = 'grabbing';
      });
      canvas.addEventListener('pointermove', function (e) {
        if (!dragging) return;
        offsetX += e.clientX - startX;
        offsetY += e.clientY - startY;
        startX = e.clientX;
        startY = e.clientY;
        drawCanvas();
      });
      canvas.addEventListener('pointerup', function () {
        dragging = false;
        canvas.style.cursor = 'grab';
      });

      btnSimpan.addEventListener('click', function () {
        if (!activeImg || activeIdx < 0) return;
        var outW = ratioW === 1 ? 1000 : (ratioW === 4 ? 1200 : 900);
        var outH = Math.round(outW * (ratioH / ratioW));
        var outCanvas = document.createElement('canvas');
        outCanvas.width = outW;
        outCanvas.height = outH;
        var outCtx = outCanvas.getContext('2d');

        var baseScale = Math.max(canvas.width / activeImg.width, canvas.height / activeImg.height);
        var drawW = activeImg.width * baseScale * zoom;
        var drawH = activeImg.height * baseScale * zoom;
        var x = (canvas.width - drawW) / 2 + offsetX;
        var y = (canvas.height - drawH) / 2 + offsetY;
        var scaleRatio = outW / canvas.width;

        outCtx.drawImage(activeImg, x * scaleRatio, y * scaleRatio, drawW * scaleRatio, drawH * scaleRatio);
        outCanvas.toBlob(function (blob) {
          if (!blob) return;
          var orig = fileList[activeIdx].name.replace(/\.[^.]+$/, '');
          fileList[activeIdx] = new File([blob], orig + '-crop.jpg', { type: 'image/jpeg' });
          syncInputFiles();
          renderPreview();
          tutupCrop();
        }, 'image/jpeg', 0.92);
      });

      btnBatal1.addEventListener('click', tutupCrop);
      btnBatal2.addEventListener('click', tutupCrop);
    })();
  </script>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
