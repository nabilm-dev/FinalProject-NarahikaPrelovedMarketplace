<?php
session_start();
require_once __DIR__ . "/../koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/pages/auth/form_daftar.php");
    exit;
}

$nama     = trim($_POST["nama"] ?? "");
$email    = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

$errors = [];

if (strlen($nama) < 2) {
    $errors[] = "Nama lengkap minimal 2 karakter.";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Format email tidak valid.";
}
if (strlen($password) < 8) {
    $errors[] = "Password minimal 8 karakter.";
}

if (!$errors) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        $errors[] = "Email sudah terdaftar.";
    }
}

if ($errors) {
    $_SESSION["flash_error"] = implode(" ", $errors);
    $_SESSION["flash_nama"]  = $nama;
    $_SESSION["flash_email"] = $email;
    header("Location: ../../frontend/pages/auth/form_daftar.php");
    exit;
}

$stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'buyer')");
$stmt->execute([$nama, $email, password_hash($password, PASSWORD_DEFAULT)]);

$_SESSION["flash_success"] = "Akun berhasil dibuat. Silakan masuk.";
$_SESSION["flash_email"]   = $email;

header("Location: ../../frontend/pages/auth/form_masuk.php");
exit;
