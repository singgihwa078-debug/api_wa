<?php
$pageTitle = 'Beranda | API_WA Fonnte Gateway';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/functions/fonnte.php';

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalTerkirim = (int)$pdo->query("SELECT COUNT(*) FROM log_whatsapp WHERE status = 'Terkirim'")->fetchColumn();
$totalGagal = (int)$pdo->query("SELECT COUNT(*) FROM log_whatsapp WHERE status = 'Gagal'")->fetchColumn();
$totalPending = (int)$pdo->query("SELECT COUNT(*) FROM log_whatsapp WHERE status = 'Pending'")->fetchColumn();
$isReady = isFonnteReady();
?>
<main class="py-5">
    <div class="container">
        <div class="row align-items-center gy-4 mb-5">
            <div class="col-lg-7">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-3">
                    <i class="bi bi-whatsapp me-1"></i> PHP NATIVE + MYSQL + FONNTE API
                </span>
                <h1 class="fw-bold display-5 mb-3">Registrasi Pengguna dengan Notifikasi WhatsApp Otomatis</h1>
                <p class="lead text-muted mb-4">
                    Aplikasi web pendaftaran akun yang memvalidasi data secara aman, menormalisasi nomor telepon Indonesia, dan mengirimkan notifikasi real-time melalui WhatsApp Gateway Fonnte.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= BASE_URL ?>/pages/register.php" class="btn btn-success btn-lg px-4 fw-semibold">
                        <i class="bi bi-person-plus-fill me-2"></i>Mulai Registrasi
                    </a>
                    <a href="<?= BASE_URL ?>/pages/laporan.php" class="btn btn-outline-secondary btn-lg px-4 fw-semibold">
                        <i class="bi bi-table me-2"></i>Lihat Laporan WA
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card-clean p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold text-dark">Status Gateway Fonnte</span>
                        <?php if ($isReady): ?>
                            <span class="badge bg-success">LIVE MODE AKTIF</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">MODE PENGUJIAN</span>
                        <?php endif; ?>
                    </div>
                    <p class="small text-muted mb-3">
                        <?php if ($isReady): ?>
                            Token Fonnte telah dikonfigurasi di sisi server. Pesan WhatsApp akan dikirim langsung ke nomor pendaftar.
                        <?php else: ?>
                            Token Fonnte belum diatur pada <code>config/fonnte.php</code>. Registrasi tetap berjalan normal dan status pengiriman dicatat sebagai <strong>Pending</strong> tanpa mengklaim pesan terkirim.
                        <?php endif; ?>
                    </p>
                    <div class="row g-2 text-center">
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-primary"><?= $totalUsers ?></div>
                                <div class="small text-muted">Total Pengguna</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-success"><?= $totalTerkirim ?></div>
                                <div class="small text-muted">WA Terkirim</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-warning"><?= $totalPending ?></div>
                                <div class="small text-muted">WA Pending</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-light border">
                                <div class="fs-4 fw-bold text-danger"><?= $totalGagal ?></div>
                                <div class="small text-muted">WA Gagal</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
