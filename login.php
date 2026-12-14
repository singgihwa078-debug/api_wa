<?php
session_start();

// Kalau sudah login, langsung arahkan ke dashboard
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">

        <div class="auth-panel-left">
            <h2>Baru di sini?</h2>
            <p>Daftar sekarang dan nikmati berbagai fitur menarik dari layanan kami.</p>
            <a href="index.php" class="btn-outline">Register</a>
        </div>

        <div class="auth-panel-right">
            <h1>Login</h1>

            <?php if (isset($_GET["error"])): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($_GET["error"]) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET["success"])): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($_GET["success"]) ?>
                </div>
            <?php endif; ?>

            <form action="api/login.php" method="POST">

                <div class="input-group">
                    <span class="input-icon">&#128100;</span>
                    <input type="email" name="email" placeholder="Email" required>
                </div>

                <div class="input-group">
                    <span class="input-icon">&#128274;</span>
                    <input type="password" name="password" placeholder="Password" required>
                </div>

                <button type="submit" class="btn-login">Login</button>

            </form>

        </div>

    </div>
</div>

</body>
</html>