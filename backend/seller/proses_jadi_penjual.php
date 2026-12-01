<?php
session_start();
require_once __DIR__ . "/../koneksi.php";

function kembali(string $pesan, array $old = []): void
{
    $_SESSION["flash_error"] = $pesan;
    $_SESSION["flash_old"]   = $old;
    header("Location: ../../frontend/pages/seller/jadi_penjual.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../../frontend/pages/seller/jadi_penjual.php");
    exit;
}

if (!isset($_SESSION["user_id"])) {
    header("Location: ../../frontend/pages/auth/form_masuk.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: ../../frontend/pages/auth/form_masuk.php");
    exit;
}

if ($user["role"] === "admin") {
    kembali("Akun admin tidak bisa mendaftar sebagai penjual.");
}

$stmt = $pdo->prepare("SELECT id, status_verifikasi FROM toko WHERE user_id = ? LIMIT 1");
$stmt->execute([$userId]);
$toko = $stmt->fetch();

if ($toko && in_array($toko["status_verifikasi"], ["menunggu", "terverifikasi"], true)) {
    header("Location: ../../frontend/pages/seller/jadi_penjual.php");
    exit;
}

$namaToko     = trim($_POST["nama_toko"] ?? "");
$deskripsi    = trim($_POST["deskripsi_toko"] ?? "");
$lokasi       = trim($_POST["lokasi_toko"] ?? "");
$noHp         = trim($_POST["no_hp"] ?? "");
$bank         = trim($_POST["bank"] ?? "");
$noRekening   = trim($_POST["no_rekening"] ?? "");
$namaRekening = trim($_POST["nama_rekening"] ?? "");
$setuju       = isset($_POST["setuju_penjual"]);

$old = [
    "nama_toko"      => $namaToko,
    "deskripsi_toko" => $deskripsi,
    "lokasi_toko"    => $lokasi,
    "no_hp"          => $noHp,
    "bank"           => $bank,
    "no_rekening"    => $noRekening,
    "nama_rekening"  => $namaRekening,
];

$daftarBank = ["BCA", "BRI", "BNI", "Mandiri", "CIMB Niaga", "Permata", "Lainnya"];

if (strlen($namaToko) < 2 || strlen($namaToko) > 100) {
    kembali("Nama toko harus 2-100 karakter.", $old);
}
if (strlen($lokasi) < 3 || strlen($lokasi) > 150) {
    kembali("Lokasi toko wajib diisi (minimal 3 karakter).", $old);
}
if (!preg_match('/^[0-9+ ]{9,15}$/', $noHp)) {
    kembali("Nomor HP tidak valid (9-15 digit).", $old);
}
if (!in_array($bank, $daftarBank, true)) {
    kembali("Pilih bank pencairan yang benar.", $old);
}
if (!preg_match('/^[0-9]{6,20}$/', $noRekening)) {
    kembali("Nomor rekening harus 6-20 angka.", $old);
}
if (strlen($namaRekening) < 2 || strlen($namaRekening) > 100) {
    kembali("Nama pemilik rekening wajib diisi.", $old);
}
if (!$setuju) {
    kembali("Kamu harus menyetujui syarat penjual.", $old);
}

$adaKtp = ($_FILES["foto_ktp"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
if ($adaKtp && !isset($_POST["izin_ktp"])) {
    kembali("Centang izin penggunaan data KTP.", $old);
}

function simpanGambar(array $file, string $folder): ?string
{
    if (($file["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Upload file gagal.");
    }
    if ($file["size"] > 2 * 1024 * 1024) {
        throw new RuntimeException("Ukuran file maksimal 2 MB.");
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file["tmp_name"]);
    $ext  = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"][$mime] ?? null;

    if ($ext === null) {
        throw new RuntimeException("Format file harus JPG, PNG, atau WEBP.");
    }

    $dir = __DIR__ . "/../../" . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $nama = bin2hex(random_bytes(16)) . "." . $ext;
    if (!move_uploaded_file($file["tmp_name"], $dir . "/" . $nama)) {
        throw new RuntimeException("Gagal menyimpan file.");
    }

    return $folder . "/" . $nama;
}

try {
    $logo = simpanGambar($_FILES["foto_toko"] ?? [], "uploads/profil");
    $ktp  = simpanGambar($_FILES["foto_ktp"] ?? [], "uploads/ktp");
} catch (RuntimeException $e) {
    kembali($e->getMessage(), $old);
}

$bagian   = array_map("trim", explode(",", $lokasi));
$provinsi = count($bagian) > 1 ? array_pop($bagian) : "";
$kota     = $bagian ? implode(", ", $bagian) : $lokasi;

$slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($namaToko)), '-');
$slug = ($slug !== "" ? $slug : "toko") . "-" . $userId;

if ($toko) {
    $sql = "UPDATE toko SET
                nama_toko = ?, slug = ?, deskripsi = ?,
                logo = COALESCE(?, logo), foto_ktp = COALESCE(?, foto_ktp),
                provinsi = ?, kota = ?, alamat_pickup = ?, no_hp = ?,
                bank = ?, no_rekening = ?, nama_rekening = ?,
                status_verifikasi = 'menunggu', alasan_tolak = NULL,
                diverifikasi_oleh = NULL, diverifikasi_at = NULL
            WHERE user_id = ?";
    $pdo->prepare($sql)->execute([
        $namaToko, $slug, $deskripsi, $logo, $ktp,
        $provinsi, $kota, $lokasi, $noHp,
        $bank, $noRekening, $namaRekening, $userId,
    ]);
} else {
    $sql = "INSERT INTO toko
                (user_id, nama_toko, slug, deskripsi, logo, foto_ktp,
                 provinsi, kota, alamat_pickup, no_hp, bank, no_rekening, nama_rekening, status_verifikasi)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')";
    $pdo->prepare($sql)->execute([
        $userId, $namaToko, $slug, $deskripsi, $logo, $ktp,
        $provinsi, $kota, $lokasi, $noHp,
        $bank, $noRekening, $namaRekening,
    ]);
}

$_SESSION["flash_success"] = "Pengajuan toko terkirim. Tunggu verifikasi admin.";
header("Location: ../../frontend/pages/seller/jadi_penjual.php");
exit;
