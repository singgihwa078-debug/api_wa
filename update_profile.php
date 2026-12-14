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
 * Tabel pengguna bernama `users` dengan kolom: id, nama, email, no_hp, password (hashed dgn password_hash).
 * Fungsi kirimWhatsApp() dan formatNomor() diambil dari functions/fonnte.php.
 */

$user_id = $_SESSION["user_id"];

// CSRF token sederhana
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Ambil data terbaru dari DB (bukan dari session, biar akurat)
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
$success = false;

$nama = $user["nama"];
$email = $user["email"];
$no_hp = $user["no_hp"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $errors[] = "Sesi form sudah kedaluwarsa, silakan coba lagi.";
    }

    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = formatNomor(trim($_POST["no_hp"] ?? ""));
    $password_lama = $_POST["password_lama"] ?? "";
    $password_baru = $_POST["password_baru"] ?? "";
    $password_konfirmasi = $_POST["password_konfirmasi"] ?? "";

    if ($nama === "") {
        $errors[] = "Nama tidak boleh kosong.";
    }
    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }
    if ($no_hp === "" || !preg_match('/^62[0-9]{8,14}$/', $no_hp)) {
        $errors[] = "No. WhatsApp tidak valid. Contoh yang benar: 08123456789 atau 628123456789.";
    }

    $ingin_ganti_password = $password_baru !== "" || $password_konfirmasi !== "" || $password_lama !== "";

    if ($ingin_ganti_password) {
        if (!password_verify($password_lama, $user["password"])) {
            $errors[] = "Password saat ini salah.";
        }
        if (strlen($password_baru) < 8) {
            $errors[] = "Password baru minimal 8 karakter.";
        }
        if ($password_baru !== $password_konfirmasi) {
            $errors[] = "Konfirmasi password baru tidak sama.";
        }
    }

    // Cek email / no_hp sudah dipakai user lain
    if (empty($errors)) {
        $stmtCek = $conn->prepare("SELECT id FROM users WHERE (email = ? OR no_hp = ?) AND id != ? LIMIT 1");
        $stmtCek->bind_param("ssi", $email, $no_hp, $user_id);
        $stmtCek->execute();
        if ($stmtCek->get_result()->fetch_assoc()) {
            $errors[] = "Email atau No. WhatsApp sudah dipakai akun lain.";
        }
        $stmtCek->close();
    }

    if (empty($errors)) {
        if ($ingin_ganti_password) {
            $hash = password_hash($password_baru, PASSWORD_DEFAULT);
            $stmtUpdate = $conn->prepare("UPDATE users SET nama = ?, email = ?, no_hp = ?, password = ? WHERE id = ?");
            $stmtUpdate->bind_param("ssssi", $nama, $email, $no_hp, $hash, $user_id);
        } else {
            $stmtUpdate = $conn->prepare("UPDATE users SET nama = ?, email = ?, no_hp = ? WHERE id = ?");
            $stmtUpdate->bind_param("sssi", $nama, $email, $no_hp, $user_id);
        }
        $stmtUpdate->execute();
        $stmtUpdate->close();

        // Sinkronkan session dengan data baru
        $_SESSION["nama"] = $nama;
        $_SESSION["email"] = $email;
        $_SESSION["no_hp"] = $no_hp;

        // Kirim notifikasi WA
        $pesan = "Halo {$nama}, profil akun API_WA kamu baru saja diperbarui pada " . date("d-m-Y H:i") . ". Kalau ini bukan kamu, segera hubungi admin.";
        $hasilKirim = kirimWhatsApp($no_hp, $pesan);
        $terkirim = $hasilKirim["success"];
        $statusLog = $terkirim ? "success" : "failed";

        $stmtLog = $conn->prepare("INSERT INTO log_whatsapp (user_id, status, created_at) VALUES (?, ?, NOW())");
        $stmtLog->bind_param("is", $user_id, $statusLog);
        $stmtLog->execute();
        $stmtLog->close();

        $success = true;
        // Regenerasi csrf token setelah submit sukses
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
}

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
    <title>Update Profil · API_WA</title>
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

    <div class="form-card">
        <div class="form-card-head">
            <h1>Update Profil</h1>
            <p>Perbarui data akun kamu. Kamu akan mendapat notifikasi WhatsApp setiap kali profil diubah.</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                Profil berhasil diperbarui<?= $terkirim ? " dan notifikasi WA sudah dikirim ke " . htmlspecialchars($no_hp) . "." : ", tapi notifikasi WA gagal terkirim (status dicatat sebagai gagal)." ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="update_profile.php" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <div class="form-group">
                <label for="nama">Nama</label>
                <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="no_hp">No. WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp" value="<?= htmlspecialchars($no_hp) ?>" placeholder="628123456789" required>
            </div>

            <div class="form-divider">
                <span>Ganti Password <small>(opsional)</small></span>
            </div>

            <div class="form-group">
                <label for="password_lama">Password Saat Ini</label>
                <input type="password" id="password_lama" name="password_lama" placeholder="Isi hanya jika ingin ganti password" autocomplete="current-password">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password_baru">Password Baru</label>
                    <input type="password" id="password_baru" name="password_baru" placeholder="Minimal 8 karakter" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="password_konfirmasi">Konfirmasi Password Baru</label>
                    <input type="password" id="password_konfirmasi" name="password_konfirmasi" autocomplete="new-password">
                </div>
            </div>

            <div class="form-actions">
                <a href="dashboard.php" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>

</main>

</body>
</html>