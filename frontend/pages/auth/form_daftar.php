<?php
session_start();

$error = $_SESSION["flash_error"] ?? "";
$nama  = $_SESSION["flash_nama"] ?? "";
$email = $_SESSION["flash_email"] ?? "";

unset($_SESSION["flash_error"], $_SESSION["flash_nama"], $_SESSION["flash_email"]);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Form Daftar</title>
</head>
<body>
  <h2>Daftar Akun Baru</h2>

  <?php if ($error !== ""): ?><p style="color: red"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <form action="../../../backend/auth/proses_daftar.php" method="POST">
    <label for="nama">Nama Lengkap:</label><br />
    <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama) ?>" maxlength="100" required /><br /><br />

    <label for="email">Email:</label><br />
    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" maxlength="150" required /><br /><br />

    <label for="password">Password:</label><br />
    <input type="password" id="password" name="password" minlength="8" required /><br />
    <small>Minimal 8 karakter.</small><br /><br />

    <button type="submit">Daftar</button>
  </form>

  <br />
  <a href="form_masuk.php"><button type="button">Sudah punya akun? Masuk</button></a>
</body>
</html>
