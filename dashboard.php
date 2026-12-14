<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

require_once "config/database.php";

$user_id = $_SESSION["user_id"];
$nama = $_SESSION["nama"] ?? "";
$email = $_SESSION["email"] ?? "";
$no_hp = $_SESSION["no_hp"] ?? "";

// Inisial untuk avatar (2 huruf pertama dari nama)
$inisial = strtoupper(substr($nama, 0, 1));
$kata = explode(" ", trim($nama));
if (count($kata) > 1) {
    $inisial = strtoupper(substr($kata[0], 0, 1) . substr($kata[1], 0, 1));
}

// ========================================
// AMBIL RINGKASAN STATUS NOTIFIKASI WA
// ========================================

$stats = [
    "success" => 0,
    "failed"  => 0,
    "pending" => 0,
];

$stmt = $conn->prepare(
    "SELECT status, COUNT(*) AS jumlah
     FROM log_whatsapp
     WHERE user_id = ?
     GROUP BY status"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $stats[$row["status"]] = (int) $row["jumlah"];
}
$stmt->close();

// Ambil pesan notifikasi terakhir
$stmtLast = $conn->prepare(
    "SELECT status, created_at
     FROM log_whatsapp
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 1"
);
$stmtLast->bind_param("i", $user_id);
$stmtLast->execute();
$lastLog = $stmtLast->get_result()->fetch_assoc();
$stmtLast->close();

// Tingkat keberhasilan pengiriman, dipakai untuk ring stat pada hero
$totalPesan = $stats["success"] + $stats["failed"] + $stats["pending"];
$successRate = $totalPesan > 0 ? (int) round(($stats["success"] / $totalPesan) * 100) : 0;

$statusLabel = [
    "success" => "Terkirim",
    "failed"  => "Gagal",
    "pending" => "Pending",
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard · API_WA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashboard.css">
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

<main class="dash-wrapper">

    <section class="hero">
        <div class="hero-intro">
            <div class="avatar-ring">
                <div class="avatar"><?= htmlspecialchars($inisial) ?></div>
            </div>
            <div class="hero-text">
                <h1>Halo, <?= htmlspecialchars($nama) ?></h1>
                <p>Ini ringkasan status notifikasi WhatsApp kamu hari ini.</p>
            </div>
        </div>

        <div class="hero-rate" style="--rate: <?= $successRate ?>;">
            <div class="rate-ring">
                <div class="rate-ring-inner">
                    <span class="rate-value"><?= $successRate ?>%</span>
                </div>
            </div>
            <span class="rate-label">Tingkat Keberhasilan</span>
        </div>
    </section>

    <section class="stats-strip">
        <div class="stat-chip">
            <span class="stat-dot dot-success"></span>
            <div class="stat-body">
                <div class="stat-value"><?= $stats["success"] ?></div>
                <div class="stat-label">WhatsApp Terkirim</div>
            </div>
        </div>

        <div class="stat-chip">
            <span class="stat-dot dot-failed"></span>
            <div class="stat-body">
                <div class="stat-value"><?= $stats["failed"] ?></div>
                <div class="stat-label">WhatsApp Gagal</div>
            </div>
        </div>

        <div class="stat-chip">
            <span class="stat-dot dot-pending"></span>
            <div class="stat-body">
                <div class="stat-value"><?= $stats["pending"] ?></div>
                <div class="stat-label">WhatsApp Pending</div>
            </div>
        </div>
    </section>

    <section class="detail-grid">

        <div class="detail-card">
            <h2>Informasi Akun</h2>

            <div class="detail-row">
                <span class="detail-label">Nama</span>
                <span class="detail-value"><?= htmlspecialchars($nama) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Email</span>
                <span class="detail-value"><?= htmlspecialchars($email) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">No. WhatsApp</span>
                <span class="detail-value detail-value-mono"><?= htmlspecialchars($no_hp) ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Notifikasi Terakhir</span>
                <span class="detail-value">
                    <?php if ($lastLog): ?>
                        <span class="badge badge-<?= $lastLog['status'] ?>">
                            <?= $statusLabel[$lastLog['status']] ?? "-" ?>
                        </span>
                        <small><?= htmlspecialchars($lastLog['created_at']) ?></small>
                    <?php else: ?>
                        <span class="badge badge-pending">Belum ada</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <div class="detail-card actions-card">
            <h2>Menu Cepat</h2>

            <a href="laporan.php" class="action-btn">
                <span class="action-icon">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M4 20V10M12 20V4M20 20V14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                Lihat Laporan WhatsApp
            </a>
            <a href="update_profile.php" class="action-btn">
                <span class="action-icon">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 3.6-6 8-6s8 2 8 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                Update Profil
            </a>
            <a href="hapus_akun.php" class="action-btn action-btn-danger">
                <span class="action-icon">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0-1 14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2L4 6h16z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                Hapus Akun
            </a>
            <a href="api/logout.php" class="action-btn action-btn-danger">
                <span class="action-icon">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                Logout
            </a>
        </div>

    </section>

</main>

</body>
</html>