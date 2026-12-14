<?php

/**
 * Helper global untuk seluruh aplikasi.
 * Dimuat sekali dari public/index.php.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect(string $url): void
{
    if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
        $base = defined('BASE_URL') ? BASE_URL : '';
        if ($base !== '' && $url !== $base && !str_starts_with($url, $base . '/')) {
            $url = $base . $url;
        }
    }
    header('Location: ' . $url);
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_role(string $role): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Silakan masuk terlebih dahulu.';
        redirect('/login');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        $_SESSION['flash_error'] = 'Kamu tidak memiliki akses ke halaman tersebut.';
        redirect('/');
    }
}

function require_post_csrf(string $redirectTo = '/'): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        redirect($redirectTo);
    }
    if (!verify_csrf()) {
        $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Muat ulang halaman dan coba lagi.';
        redirect($redirectTo);
    }
}

function sync_session_user(): void
{
    if (!is_logged_in()) {
        return;
    }

    $pdo = $GLOBALS['pdo'] ?? null;
    if (!$pdo instanceof \PDO) {
        return;
    }

    $stmt = $pdo->prepare('SELECT id_user AS id, nama, email, role, status FROM users WHERE id_user = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'aktif') {
        $_SESSION = [];
        return;
    }

    $_SESSION['nama']  = $user['nama'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role']  = $user['role'];
    $_SESSION['user']  = [
        'id'    => (int) $user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Bangun URL dengan BASE_URL: url('produk/detail', ['id' => 3])
 */
function url(string $path = '', array $params = []): string
{
    $basePrefix = defined('BASE_URL') ? BASE_URL : '';
    $clean      = ltrim($path, '/');
    $base       = $clean === '' ? ($basePrefix !== '' ? $basePrefix . '/' : '/') : $basePrefix . '/' . $clean;
    return $base . (!empty($params) ? '?' . http_build_query($params) : '');
}

/**
 * URL halaman saat ini dengan sebagian query diubah/dibuang.
 * Dipakai untuk filter dan pagination.
 */
function query_url(array $perubahan = []): string
{
    $params = array_filter(
        array_merge($_GET, $perubahan),
        fn($nilai) => $nilai !== '' && $nilai !== null
    );

    $basePrefix = defined('BASE_URL') ? BASE_URL : '';
    return $basePrefix . '/' . (!empty($params) ? '?' . http_build_query($params) : '');
}

function simpan_notifikasi(int $userId, string $judul, string $pesan, ?string $link = null): void
{
    $pdo = $GLOBALS['pdo'] ?? \App\Core\Database::getInstance()->getConnection();
    $stmt = $pdo->prepare('INSERT INTO notifikasi (user_id, judul, pesan, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $judul, $pesan, $link]);
}

function ambil_notifikasi_terbaru(int $userId, int $limit = 8, bool $tandaiDibaca = true): array
{
    if ($userId <= 0) {
        return [];
    }

    $pdo  = $GLOBALS['pdo'] ?? \App\Core\Database::getInstance()->getConnection();
    $stmt = $pdo->prepare(
        'SELECT id_notifikasi, judul, pesan, link, dibaca, created_at
         FROM notifikasi
         WHERE user_id = ?
         ORDER BY created_at DESC
         LIMIT ?'
    );
    $stmt->bindValue(1, $userId, \PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
    $stmt->execute();
    $notifikasi = $stmt->fetchAll();

    if ($tandaiDibaca && $notifikasi) {
        $pdo->prepare('UPDATE notifikasi SET dibaca = 1 WHERE user_id = ? AND dibaca = 0')
            ->execute([$userId]);
    }

    return $notifikasi;
}

function upload_gambar(array $file, string $folder, int $maxBytes = 2097152): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new \RuntimeException('Upload file gagal.');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        $maxMb = (int) round($maxBytes / (1024 * 1024));
        throw new \RuntimeException("Ukuran file maksimal {$maxMb} MB.");
    }

    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;

    if ($ext === null) {
        throw new \RuntimeException('Format file harus JPG, PNG, atau WEBP.');
    }

    $dir = BASE_PATH . '/public/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $nama = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $nama)) {
        throw new \RuntimeException('Gagal menyimpan file.');
    }

    return 'uploads/' . $folder . '/' . $nama;
}

/**
 * Render view. $pdo disuntikkan supaya view yang masih query langsung tetap jalan.
 */
function view(string $viewPath, array $data = []): void
{
    $pdo = $GLOBALS['pdo'] ?? null;

    extract($data);
    $viewFile = dirname(__DIR__, 2) . '/views/' . str_replace('.', '/', $viewPath) . '.php';

    if (!file_exists($viewFile)) {
        throw new \RuntimeException('View tidak ditemukan: ' . $viewPath);
    }

    require $viewFile;
}

/**
 * Pembaca .env sederhana (tanpa composer) supaya proyek tetap jalan
 * walau `composer install` belum dijalankan.
 */
function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);

        if (strlen($value) >= 2) {
            $first = $value[0];
            $last  = substr($value, -1);
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        $_ENV[$key]    = $value;
        $_SERVER[$key] = $value;
    }
}
