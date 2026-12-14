<?php
$pageTitle = 'Laporan Notifikasi WhatsApp | API_WA';
require_once __DIR__ . '/../includes/header.php';

$flashLaporan = null;
if (isset($_SESSION['flash_laporan'])) {
    $flashLaporan = $_SESSION['flash_laporan'];
    unset($_SESSION['flash_laporan']);
}

$filterStatus = $_GET['status'] ?? '';
$allowedStatus = ['Terkirim', 'Gagal', 'Pending'];

$sql = "SELECT 
            u.id AS user_id,
            u.nama,
            u.email,
            u.no_hp,
            u.created_at AS tgl_registrasi,
            lw.id AS log_id,
            lw.status AS status_wa,
            lw.response AS response_api,
            lw.created_at AS waktu_kirim
        FROM users u
        LEFT JOIN log_whatsapp lw ON lw.id = (
            SELECT id FROM log_whatsapp 
            WHERE user_id = u.id 
            ORDER BY id DESC LIMIT 1
        )";

$params = [];
if (in_array($filterStatus, $allowedStatus, true)) {
    $sql .= " WHERE lw.status = ?";
    $params[] = $filterStatus;
}

$sql .= " ORDER BY u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
?>
<main class="py-5">
    <div class="container">
        <?php if ($flashLaporan): ?>
            <div class="alert alert-<?= e($flashLaporan['type']) ?> alert-dismissible fade show shadow-sm mb-4">
                <?= e($flashLaporan['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card-clean p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h4 class="fw-bold mb-1">Laporan Registrasi &amp; Notifikasi WhatsApp</h4>
                    <p class="text-muted small mb-0">Data sinkron dari tabel <code>users</code> dan <code>log_whatsapp</code> (password tidak pernah ditampilkan).</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form method="GET" action="" class="d-flex gap-2">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">Semua Status WA</option>
                            <option value="Terkirim" <?= $filterStatus === 'Terkirim' ? 'selected' : '' ?>>Terkirim</option>
                            <option value="Gagal" <?= $filterStatus === 'Gagal' ? 'selected' : '' ?>>Gagal</option>
                            <option value="Pending" <?= $filterStatus === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        </select>
                    </form>
                    <a href="<?= BASE_URL ?>/pages/register.php" class="btn btn-success btn-sm px-3">
                        <i class="bi bi-plus-lg me-1"></i>Registrasi Baru
                    </a>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama Pengguna</th>
                            <th>Nomor WhatsApp</th>
                            <th>Email</th>
                            <th>Tanggal Registrasi</th>
                            <th>Status Registrasi</th>
                            <th>Status WhatsApp</th>
                            <th>Response API</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data registrasi pengguna.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rows as $i => $r): 
                                $statusWa = $r['status_wa'] ?? 'Pending';
                                $badgeClass = match ($statusWa) {
                                    'Terkirim' => 'bg-success',
                                    'Gagal'    => 'bg-danger',
                                    default    => 'bg-warning text-dark',
                                };
                            ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= e($r['nama']) ?></td>
                                <td class="font-monospace small"><?= e($r['no_hp']) ?></td>
                                <td class="small text-muted"><?= e($r['email']) ?></td>
                                <td class="small"><?= date('d-m-Y H:i', strtotime($r['tgl_registrasi'])) ?></td>
                                <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">Terdaftar</span></td>
                                <td><span class="badge <?= $badgeClass ?>"><?= e($statusWa) ?></span></td>
                                <td>
                                    <div class="response-code text-muted" title="<?= e($r['response_api'] ?? '-') ?>">
                                        <?= e($r['response_api'] ?? '-') ?>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="<?= BASE_URL ?>/api/whatsapp.php" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$r['user_id'] ?>">
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Kirim Ulang Notifikasi WhatsApp">
                                            <i class="bi bi-arrow-repeat"></i> Kirim Ulang
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
