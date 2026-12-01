<?php
session_start();
require_once __DIR__ . "/../koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/pages/auth/form_masuk.php");
    exit;
}

$email    = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

$stmt = $pdo->prepare("SELECT id, nama, email, password, role, status FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user["password"])) {
    $_SESSION["flash_error"] = "Email atau password salah.";
    $_SESSION["flash_email"] = $email;
    header("Location: ../../frontend/pages/auth/form_masuk.php");
    exit;
}

if ($user["status"] !== "aktif") {
    $_SESSION["flash_error"] = "Akun ini sedang nonaktif.";
    $_SESSION["flash_email"] = $email;
    header("Location: ../../frontend/pages/auth/form_masuk.php");
    exit;
}

session_regenerate_id(true);

$_SESSION["user_id"] = (int) $user["id"];
$_SESSION["nama"]    = $user["nama"];
$_SESSION["email"]   = $user["email"];
$_SESSION["role"]    = $user["role"];

header("Location: ../../frontend/dashboard.php");
exit;
