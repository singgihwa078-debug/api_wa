<?php
/**
 * Endpoint Kirim Ulang (Resend) Notifikasi WhatsApp dari Halaman Laporan
 * Token Fonnte tetap berada di sisi server (tidak pernah dikirim dari browser).
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/fonnte.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/pages/laporan.php");
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['flash_laporan'] = [
        'type'    => 'danger',
        'message' => 'Token keamanan tidak valid.'
    ];
    header("Location: " . BASE_URL . "/pages/laporan.php");
    exit;
}

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
if (!$userId) {
    $_SESSION['flash_laporan'] = [
        'type'    => 'danger',
        'message' => 'ID pengguna tidak valid.'
    ];
    header("Location: " . BASE_URL . "/pages/laporan.php");
    exit;
}

$stmt = $pdo->prepare("SELECT id, nama, email, no_hp, alamat FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash_laporan'] = [
        'type'    => 'warning',
        'message' => 'Data pengguna tidak ditemukan.'
    ];
    header("Location: " . BASE_URL . "/pages/laporan.php");
    exit;
}

$pesanWa = buatTemplatePesanRegistrasi($user);
$hasilWa = kirimWhatsApp($user['no_hp'], $pesanWa);

simpanLogWhatsApp(
    $pdo,
    (int)$user['id'],
    $user['no_hp'],
    $pesanWa,
    $hasilWa['status_log'],
    $hasilWa['raw_response']
);

$_SESSION['flash_laporan'] = [
    'type'    => $hasilWa['success'] ? 'success' : ($hasilWa['status_log'] === 'Pending' ? 'warning' : 'danger'),
    'message' => "Kirim ulang notifikasi untuk {$user['nama']}: " . $hasilWa['message']
];

header("Location: " . BASE_URL . "/pages/laporan.php");
exit;
