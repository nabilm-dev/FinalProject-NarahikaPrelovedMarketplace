<?php
session_start();

$error  = $_SESSION["flash_error"] ?? "";
$sukses = $_SESSION["flash_success"] ?? "";
$email  = $_SESSION["flash_email"] ?? "";

unset($_SESSION["flash_error"], $_SESSION["flash_success"], $_SESSION["flash_email"]);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Form Masuk</title>
</head>
<body>
  <h2>Masuk</h2>

  <?php if ($error !== ""): ?><p style="color: red"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($sukses !== ""): ?><p style="color: green"><?= htmlspecialchars($sukses) ?></p><?php endif; ?>

  <form action="../../../backend/auth/proses_masuk.php" method="POST">
    <label for="email">Email:</label><br />
    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required /><br /><br />

    <label for="password">Password:</label><br />
    <input type="password" id="password" name="password" required /><br /><br />

    <button type="submit">Masuk</button>
  </form>

  <br />
  <a href="form_daftar.php"><button type="button">Belum punya akun? Daftar</button></a>
  <a href="lupa_sandi.php"><button type="button">Lupa Sandi</button></a>
</body>
</html>
