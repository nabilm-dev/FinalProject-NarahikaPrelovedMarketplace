<?php

namespace App\Controllers;

use App\Services\AuthService;

class AuthController
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function showLogin(): void
    {
        if ($this->auth->isLoggedIn()) {
            redirect('/');
        }
        view('auth.login', ['title' => 'Masuk']);
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/login');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/login');
        }

        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $_SESSION['flash_error'] = 'Email dan password wajib diisi.';
            $_SESSION['flash_email'] = $email;
            redirect('/login');
        }

        $hasil = $this->auth->login($email, $password);

        if (!$hasil['success']) {
            $_SESSION['flash_error'] = $hasil['message'];
            $_SESSION['flash_email'] = $email;
            redirect('/login');
        }

        redirect('/dashboard');
    }

    public function showRegister(): void
    {
        if ($this->auth->isLoggedIn()) {
            redirect('/');
        }
        view('auth.register', ['title' => 'Daftar']);
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/register');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/register');
        }

        $nama     = trim((string) ($_POST['nama'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        $errors = [];
        if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
            $errors[] = 'Nama lengkap harus 2-100 karakter.';
        }
        if (!validate_email($email) || strlen($email) > 150) {
            $errors[] = 'Format email tidak valid atau terlalu panjang.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password minimal 8 karakter.';
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            $_SESSION['flash_nama']  = $nama;
            $_SESSION['flash_email'] = $email;
            redirect('/register');
        }

        $hasil = $this->auth->register($nama, $email, $password);

        if (!$hasil['success']) {
            $_SESSION['flash_error'] = $hasil['message'];
            $_SESSION['flash_nama']  = $nama;
            $_SESSION['flash_email'] = $email;
            redirect('/register');
        }

        $_SESSION['flash_success'] = 'Akun berhasil dibuat. Silakan masuk.';
        $_SESSION['flash_email']   = $email;
        redirect('/login');
    }

    public function showForgotPassword(): void
    {
        view('auth.forgot_password', ['title' => 'Lupa Sandi']);
    }

    public function forgotPassword(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/forgot-password');
        }

        if (!verify_csrf()) {
            $_SESSION['flash_error'] = 'Sesi kedaluwarsa. Coba lagi.';
            redirect('/forgot-password');
        }

        $email = trim((string) ($_POST['email'] ?? ''));

        if (!validate_email($email)) {
            $_SESSION['flash_error'] = 'Format email tidak valid.';
            redirect('/forgot-password');
        }

        // Pesan selalu sama supaya email terdaftar tidak bisa ditebak.
        $_SESSION['flash_success'] = 'Kalau email terdaftar, tautan reset sudah dikirim. Cek kotak masuk kamu.';
        redirect('/forgot-password');
    }

    public function logout(): void
    {
        $this->auth->logout();
        redirect('/login');
    }

    /**
     * Langkah 1 login Google: buat state anti-CSRF lalu lempar ke Google.
     */
    public function google(): void
    {
        $cfg = $this->googleConfig();

        if ($cfg['client_id'] === '' || $cfg['client_secret'] === '') {
            $_SESSION['flash_error'] = 'Login Google belum dikonfigurasi (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET).';
            redirect('/login');
        }

        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;

        $query = http_build_query([
            'client_id'     => $cfg['client_id'],
            'redirect_uri'  => $cfg['redirect_uri'],
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);

        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $query);
        exit;
    }

    /**
     * Langkah 2 login Google: tukar code jadi token, ambil profil, buat sesi.
     */
    public function googleCallback(): void
    {
        $cfg = $this->googleConfig();

        if (isset($_GET['error'])) {
            $this->googleError('Login Google dibatalkan.');
        }

        $code  = (string) ($_GET['code'] ?? '');
        $state = (string) ($_GET['state'] ?? '');
        $harap = $_SESSION['oauth_state'] ?? '';
        unset($_SESSION['oauth_state']);

        if ($code === '' || $harap === '' || !hash_equals($harap, $state)) {
            $this->googleError('Sesi login Google tidak valid. Coba lagi.');
        }

        $token = $this->panggilJson('https://oauth2.googleapis.com/token', [
            CURLOPT_POST       => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'code'          => $code,
                'client_id'     => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'redirect_uri'  => $cfg['redirect_uri'],
                'grant_type'    => 'authorization_code',
            ]),
        ]);

        if ($token === null || empty($token['access_token'])) {
            $this->googleError('Gagal menukar kode login Google.');
        }

        $profil = $this->panggilJson('https://www.googleapis.com/oauth2/v3/userinfo', [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token['access_token']],
        ]);

        if ($profil === null || empty($profil['email'])) {
            $this->googleError('Gagal mengambil profil Google.');
        }

        if (isset($profil['email_verified']) && $profil['email_verified'] === false) {
            $this->googleError('Email Google belum terverifikasi.');
        }

        $email = strtolower(trim((string) $profil['email']));
        $nama  = trim((string) ($profil['name'] ?? '')) ?: strstr($email, '@', true);
        $nama  = mb_substr((string) $nama, 0, 100);

        $user = (new \App\Models\User())->findByEmail($email);

        if (!$user) {
            // Kolom password NOT NULL; user ini login lewat Google.
            (new \App\Models\User())->create(
                $nama,
                $email,
                bin2hex(random_bytes(16)),
                'buyer'
            );
            $user = (new \App\Models\User())->findByEmail($email);
        }

        if (!$user) {
            $this->googleError('Gagal membuat akun dari Google.');
        }

        if ($user['status'] !== 'aktif') {
            $this->googleError('Akun ini sedang nonaktif.');
        }

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['nama']    = $user['nama'];
        $_SESSION['email']   = $user['email'];
        $_SESSION['role']    = $user['role'];
        $_SESSION['user']    = [
            'id'    => (int) $user['id'],
            'nama'  => $user['nama'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];

        redirect('/dashboard');
    }

    private function googleError(string $pesan): void
    {
        $_SESSION['flash_error'] = $pesan;
        redirect('/login');
    }

    private function googleConfig(): array
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base   = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
        $defaultRedirect = $scheme . '://' . $host . $base . '/auth/google/callback';

        return [
            'client_id'     => getenv('GOOGLE_CLIENT_ID') ?: ($_ENV['GOOGLE_CLIENT_ID'] ?? ''),
            'client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: ($_ENV['GOOGLE_CLIENT_SECRET'] ?? ''),
            'redirect_uri'  => getenv('GOOGLE_REDIRECT_URI') ?: ($_ENV['GOOGLE_REDIRECT_URI'] ?? $defaultRedirect),
        ];
    }

    private function panggilJson(string $url, array $opsi = []): ?array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, $opsi + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
        ]);
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $http !== 200) {
            return null;
        }

        $data = json_decode((string) $body, true);
        return is_array($data) ? $data : null;
    }
}
