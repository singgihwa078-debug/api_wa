<?php
session_start();
require_once "../config/database.php";

/*
 * ASUMSI: tabel `users` punya kolom `role` ENUM('admin','user') DEFAULT 'user'.
 * Kalau kolom ini belum ada, jalankan dulu:
 *
 *   ALTER TABLE users ADD COLUMN role ENUM('admin','user') NOT NULL DEFAULT 'user' AFTER password;
 *   UPDATE users SET role = 'admin' WHERE email = 'emailadmin@kamu.com';
 */

if (isset($_SESSION["admin_id"])) {
    header("Location: users.php");
    exit;
}

if (empty($_SESSION["admin_login_csrf"])) {
    $_SESSION["admin_login_csrf"] = bin2hex(random_bytes(32));
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!hash_equals($_SESSION["admin_login_csrf"], $_POST["csrf_token"] ?? "")) {
        $error = "Sesi form sudah kedaluwarsa, silakan coba lagi.";
    } else {
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        $stmt = $conn->prepare("SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$admin || !password_verify($password, $admin["password"])) {
            $error = "Email atau password salah.";
        } elseif ($admin["role"] !== "admin") {
            $error = "Akun ini tidak memiliki akses admin.";
        } else {
            $_SESSION["admin_id"] = $admin["id"];
            $_SESSION["admin_nama"] = $admin["nama"];
            $_SESSION["admin_email"] = $admin["email"];
            $_SESSION["admin_csrf"] = bin2hex(random_bytes(32));
            header("Location: users.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login · API_WA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
</head>
<body class="login-body">

<div class="login-card">
    <div class="login-brand"><span class="brand-dot" aria-hidden="true"></span>API_WA <span class="login-brand-sub">Admin</span></div>
    <p class="login-sub">Masuk untuk mengelola data pengguna.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["admin_login_csrf"]) ?>">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autofocus>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn-primary btn-block">Masuk</button>
    </form>
</div>

</body>
</html>