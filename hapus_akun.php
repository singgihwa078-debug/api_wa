<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";
require_once "functions/fonnte.php";

/*
 * ASUMSI SKEMA — sesuaikan jika berbeda di project kamu:
 * 1. Tabel pengguna bernama `users` dengan kolom: id, nama, email, no_hp, password (hashed dgn password_hash).
 * 2. Tabel log_whatsapp punya kolom user_id yang mengacu ke users.id (dihapus dulu sebelum user dihapus,
 *    supaya aman meski tidak ada ON DELETE CASCADE).
 * Fungsi kirimWhatsApp() diambil dari functions/fonnte.php.
 */

$user_id = $_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$stmtUser = $conn->prepare("SELECT nama, email, no_hp, password FROM users WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$user = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$user) {
    header("Location: login.php");
    exit;
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $errors[] = "Sesi form sudah kedaluwarsa, silakan coba lagi.";
    }

    $password = $_POST["password"] ?? "";
    $konfirmasi_teks = trim($_POST["konfirmasi_teks"] ?? "");

    if (!password_verify($password, $user["password"])) {
        $errors[] = "Password yang kamu masukkan salah.";
    }
    if (strtoupper($konfirmasi_teks) !== "HAPUS") {
        $errors[] = 'Ketik "HAPUS" pada kolom konfirmasi untuk melanjutkan.';
    }

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            // Kirim notifikasi WA SEBELUM data no_hp ikut terhapus
            $pesan = "Halo {$user['nama']}, akun API_WA kamu (email: {$user['email']}) telah berhasil dihapus permanen pada " . date("d-m-Y H:i") . ". Terima kasih pernah menggunakan layanan kami.";
            kirimWhatsApp(formatNomor($user["no_hp"]), $pesan);

            $stmtDelLog = $conn->prepare("DELETE FROM log_whatsapp WHERE user_id = ?");
            $stmtDelLog->bind_param("i", $user_id);
            $stmtDelLog->execute();
            $stmtDelLog->close();

            $stmtDelUser = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmtDelUser->bind_param("i", $user_id);
            $stmtDelUser->execute();
            $stmtDelUser->close();

            $conn->commit();

            session_unset();
            session_destroy();
            header("Location: login.php?akun_dihapus=1");
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Terjadi kesalahan saat menghapus akun. Silakan coba lagi.";
        }
    }
}

$nama = $user["nama"];
$inisial = strtoupper(substr($nama, 0, 1));
$kata = explode(" ", trim($nama));
if (count($kata) > 1) {
    $inisial = strtoupper(substr($kata[0], 0, 1) . substr($kata[1], 0, 1));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hapus Akun · API_WA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="form.css">
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand"><span class="brand-dot" aria-hidden="true"></span>API_WA</div>
    <div class="navbar-user">
        <div class="user-chip">
            <span class="user-chip-avatar"><?= htmlspecialchars($inisial) ?></span>
            <span class="user-chip-name"><?= htmlspecialchars($nama) ?></span>
        </div>
        <a href="api/logout.php" class="btn-logout">Keluar</a>
    </div>
</nav>

<main class="dash-wrapper form-wrapper">

    <a href="dashboard.php" class="back-link">
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15 18l-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Kembali ke Dashboard
    </a>

    <div class="form-card form-card-danger">
        <div class="form-card-head">
            <span class="danger-icon">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 9v4M12 17h.01M10.29 3.86l-8.18 14.14A1.5 1.5 0 0 0 3.5 20h17a1.5 1.5 0 0 0 1.39-1.99l-8.18-14.15a1.5 1.5 0 0 0-2.42 0z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <h1>Hapus Akun</h1>
            <p>Tindakan ini permanen. Semua data akun, riwayat notifikasi WhatsApp, dan akses API kamu akan dihapus dan tidak bisa dikembalikan.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <ul class="danger-list">
            <li>Kamu akan langsung keluar dari sesi ini.</li>
            <li>Nomor WhatsApp kamu akan menerima notifikasi konfirmasi penghapusan.</li>
            <li>Semua riwayat notifikasi WA yang tercatat ikut terhapus.</li>
        </ul>

        <form method="post" action="hapus_akun.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <div class="form-group">
                <label for="password">Masukkan Password Kamu</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>

            <div class="form-group">
                <label for="konfirmasi_teks">Ketik <strong>HAPUS</strong> untuk konfirmasi</label>
                <input type="text" id="konfirmasi_teks" name="konfirmasi_teks" placeholder="HAPUS" required>
            </div>

            <div class="form-actions">
                <a href="dashboard.php" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-danger-solid">Ya, Hapus Akun Saya</button>
            </div>
        </form>
    </div>

</main>

</body>
</html>