<?php
/**
 * Shared Header Partial — Narahika Preloved Marketplace
 */
$sudahLogin    = isset($_SESSION['user_id']);
$role          = $_SESSION['role'] ?? 'buyer';
$adalahPenjual = $sudahLogin && $role === 'seller';
$adalahAdmin   = $sudahLogin && $role === 'admin';
$namaUser      = (string) ($_SESSION['nama'] ?? '');
$namaDepan     = $namaUser !== '' ? explode(' ', trim($namaUser))[0] : 'Akun';

if (!isset($jumlahWishlist) || !isset($jumlahKeranjang)) {
    $semuaProdukHeader = function_exists('daftarProduk') ? daftarProduk() : [];
    $activeIdsHeader   = array_column($semuaProdukHeader, 'id');
    if (!isset($jumlahWishlist) && class_exists('\App\Models\Wishlist')) {
        $jumlahWishlist = (new \App\Models\Wishlist())->count($activeIdsHeader);
    }
    if (!isset($jumlahKeranjang) && class_exists('\App\Models\Keranjang')) {
        $jumlahKeranjang = (new \App\Models\Keranjang())->jumlahQty($activeIdsHeader);
    }
}
$jumlahWishlist  = (int) ($jumlahWishlist ?? 0);
$jumlahKeranjang = (int) ($jumlahKeranjang ?? 0);

$qHeader        = (string) ($q ?? ($_GET['q'] ?? ''));
$kategoriHeader = (string) ($kategori ?? ($_GET['kategori'] ?? ''));
$daftarKategoriHeader = $daftarKategori ?? (function_exists('daftarKategori') ? daftarKategori() : []);
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
<!doctype html>
<html lang="id" class="scroll-smooth">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script>
    if (localStorage.getItem('nrhk-theme') === 'dark' || (!('nrhk-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>" />
  <title><?= e($pageTitle ?? 'NARAHIKA — Preloved Marketplace Terpercaya') ?></title>
</head>

<body class="<?= e($bodyClass ?? '') ?>">
  <div class="utility-bar">
    <div class="container utility-inner">
      <div class="utility-left">
        <span class="utility-pill">🛡️ REKBER NARAHIKA 100% AMAN</span>
        <span class="utility-desc">Dana diteruskan ke penjual setelah barang seken kamu cek &amp; sesuai deskripsi.</span>
      </div>
      <div class="utility-links">
        <a href="<?= e(url('/')) ?>">Bantuan &amp; Panduan</a>
        <span>&bull;</span>
        <a href="<?= e(url($adalahPenjual ? 'produk/posting' : 'seller/daftar')) ?>">Mulai Jualan</a>
      </div>
    </div>
  </div>

  <header class="situs">
    <div class="container">
      <div class="nav-baris">
        <a class="merek" href="<?= e(url('/')) ?>">
          <svg class="merek-svg" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Logo Narahika">
            <path d="M42 24C42 15 58 15 58 24C58 30 50 32 50 37" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M50 37L23 51C17 54 15 61 17 72C19 82 29 85 41 82C52 79 64 68 64 58C64 50 55 48 50 55C45 48 36 50 36 58C36 65 41 71 46 75" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M50 37L77 51C83 54 85 61 83 72C81 82 71 85 59 82C56 81 54 80 52 79" stroke="currentColor" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <span class="merek-text">
            <span class="merek-title">NARAHIKA</span>
            <span class="merek-sub">PRELOVED MARKETPLACE</span>
          </span>
        </a>

        <form action="<?= e(url('/')) ?>" method="GET" class="cari-nav" role="search">
          <?php if ($kategoriHeader !== ''): ?>
            <input type="hidden" name="kategori" value="<?= e($kategoriHeader) ?>" />
          <?php endif; ?>
          <input type="search" name="q" value="<?= e($qHeader) ?>"
            placeholder="Cari iPhone seken, kamera mirrorless, sneakers original..." maxlength="100" aria-label="Cari barang" />
          <button type="submit">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
            </svg>
            <span>Cari</span>
          </button>
        </form>

        <div class="aksi-nav">
          <a class="btn-jual-cta" href="<?= e(url($adalahPenjual ? 'produk/posting' : 'seller/daftar')) ?>">+ Jual Barang</a>

          <a class="ikon-nav" href="<?= e(url('wishlist')) ?>" aria-label="Wishlist" title="Wishlist">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
            </svg>
            <?php if ($jumlahWishlist > 0): ?>
              <span class="lencana"><?= $jumlahWishlist ?></span>
            <?php endif; ?>
          </a>

          <a class="ikon-nav" href="<?= e(url('keranjang')) ?>" aria-label="Keranjang" title="Keranjang">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
            </svg>
            <?php if ($jumlahKeranjang > 0): ?>
              <span class="lencana"><?= $jumlahKeranjang ?></span>
            <?php endif; ?>
          </a>

          <a class="ikon-nav" href="<?= e(url('chat')) ?>" aria-label="Chat" title="Chat / Pesan">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
            </svg>
          </a>

          <?php if ($sudahLogin): ?>
            <a class="tombol-masuk" href="<?= e(url('dashboard')) ?>">
              <span class="avatar-mini"><?= e(mb_strtoupper(mb_substr($namaDepan, 0, 1))) ?></span>
              <span><?= e($namaDepan) ?></span>
            </a>
          <?php else: ?>
            <a class="tombol-masuk" href="<?= e(url('login')) ?>">Masuk</a>
          <?php endif; ?>

          <button type="button" class="theme-toggle" id="theme-toggle-btn" onclick="toggleTheme()" aria-label="Ganti Light / Dark Mode" title="Ganti Light / Dark Mode">
            <svg class="icon-sun" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
            </svg>
            <svg class="icon-moon" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
            </svg>
          </button>
        </div>
      </div>
    </div>

    <?php if (empty($hideNavBawah)): ?>
      <div class="nav-subbar">
        <div class="container">
          <nav class="nav-bawah" aria-label="Navigasi utama">
            <?php if (!empty($daftarKategoriHeader)): ?>
              <details class="menu-kategori">
                <summary>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>
                  </svg>
                  Kategori
                </summary>
                <div class="isi-kategori">
                  <a href="<?= e(url('/')) ?>">Semua Kategori</a>
                  <?php foreach ($daftarKategoriHeader as $namaKat): ?>
                    <a href="<?= e(url('/', ['kategori' => $namaKat])) ?>"><?= e($namaKat) ?></a>
                  <?php endforeach; ?>
                </div>
              </details>
            <?php endif; ?>

            <a class="<?= ($currentPath === '/' || str_ends_with($currentPath, '/public/')) && empty($adaCari) ? 'aktif' : '' ?>" href="<?= e(url('/')) ?>">🛍️ Katalog</a>

            <?php if (isset($daftarUrutan) && is_array($daftarUrutan)): ?>
              <?php foreach ($daftarUrutan as $kodeUrut => $labelUrut): ?>
                <a class="<?= ($urutan ?? '') === $kodeUrut && !empty($adaCari) ? 'aktif' : '' ?>" href="<?= e(query_url(['urutan' => $kodeUrut, 'hal' => ''])) ?>"><?= e($labelUrut) ?></a>
              <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($adalahPenjual): ?>
              <a class="<?= str_contains($currentPath, 'produk/posting') ? 'aktif' : '' ?>" href="<?= e(url('produk/posting')) ?>">🏪 Jual Barang</a>
              <a class="<?= str_contains($currentPath, 'seller/saldo') ? 'aktif' : '' ?>" href="<?= e(url('seller/saldo')) ?>">Saldo Toko</a>
            <?php elseif ($sudahLogin && !$adalahAdmin): ?>
              <a class="<?= str_contains($currentPath, 'seller/daftar') ? 'aktif' : '' ?>" href="<?= e(url('seller/daftar')) ?>">🏪 Buka Toko</a>
            <?php endif; ?>

            <?php if ($adalahAdmin): ?>
              <a class="<?= str_contains($currentPath, 'admin') ? 'aktif' : '' ?>" href="<?= e(url('admin')) ?>">🛡️ Admin Web</a>
            <?php endif; ?>

            <?php if ($sudahLogin): ?>
              <a class="<?= str_contains($currentPath, 'dashboard') ? 'aktif' : '' ?>" href="<?= e(url('dashboard')) ?>">Dashboard</a>
              <a class="<?= str_contains($currentPath, 'chat') ? 'aktif' : '' ?>" href="<?= e(url('chat')) ?>">💬 Chat</a>
              <a class="<?= str_contains($currentPath, 'profil/riwayat') ? 'aktif' : '' ?>" href="<?= e(url('profil/riwayat')) ?>">📦 Pesanan</a>
              <a class="<?= str_contains($currentPath, 'profil/pembeli') || str_contains($currentPath, 'profil/penjual') ? 'aktif' : '' ?>" href="<?= e(url('profil/' . ($adalahPenjual ? 'penjual' : 'pembeli'))) ?>">Profil</a>
              <a class="nav-keluar" href="<?= e(url('logout')) ?>">Keluar</a>
            <?php else: ?>
              <a href="<?= e(url('register')) ?>">Daftar</a>
            <?php endif; ?>
          </nav>
        </div>
      </div>
    <?php endif; ?>
  </header>

  <script>
    function toggleTheme() {
      var html = document.documentElement;
      var isDark = html.classList.toggle('dark');
      localStorage.setItem('nrhk-theme', isDark ? 'dark' : 'light');
    }
  </script>
