<?php
require_once __DIR__ . '/../api/register.php';

$hasilProses = null;
$old = [
    'nama'   => '',
    'email'  => '',
    'no_hp'  => '',
    'alamat' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $hasilProses = [
            'registrasi_berhasil' => false,
            'message'             => 'Token keamanan tidak valid. Silakan muat ulang halaman.',
            'errors'              => []
        ];
    } else {
        $old = [
            'nama'   => trim($_POST['nama'] ?? ''),
            'email'  => trim($_POST['email'] ?? ''),
            'no_hp'  => trim($_POST['no_hp'] ?? ''),
            'alamat' => trim($_POST['alamat'] ?? '')
        ];
        $hasilProses = prosesRegistrasiPengguna($pdo, $_POST);

        if ($hasilProses['registrasi_berhasil']) {
            // Kosongkan input form setelah registrasi sukses
            $old = ['nama' => '', 'email' => '', 'no_hp' => '', 'alamat' => ''];
        }
    }
}

$pageTitle = 'Registrasi Pengguna | API_WA';
require_once __DIR__ . '/../includes/header.php';
?>
<main class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-7">

                <!-- Hasil Registrasi & Status Pengiriman WhatsApp (Dipisahkan secara jelas) -->
                <?php if ($hasilProses !== null): ?>
                    <?php if ($hasilProses['registrasi_berhasil']): 
                        $u  = $hasilProses['user'];
                        $wa = $hasilProses['wa_result'];
                    ?>
                        <div class="card-clean p-4 mb-4 border-success">
                            <!-- 1. Status Registrasi Database -->
                            <div class="alert alert-success mb-3">
                                <h5 class="alert-heading fw-bold mb-1">
                                    <i class="bi bi-check-circle-fill me-2"></i>Status Registrasi: BERHASIL
                                </h5>
                                <p class="mb-0 small"><?= e($hasilProses['message']) ?></p>
                            </div>

                            <!-- 2. Status Pengiriman WhatsApp (Terpisah dari status registrasi) -->
                            <?php
                            $waAlertClass = $wa['success']
                                ? 'alert-success'
                                : ($wa['status_log'] === 'Pending' ? 'alert-warning' : 'alert-danger');
                            $waIcon = $wa['success']
                                ? 'bi-whatsapp'
                                : ($wa['status_log'] === 'Pending' ? 'bi-hourglass-split' : 'bi-exclamation-triangle-fill');
                            ?>
                            <div class="alert <?= $waAlertClass ?> mb-4">
                                <div class="fw-bold mb-1">
                                    <i class="bi <?= $waIcon ?> me-2"></i>Status Notifikasi WhatsApp: <?= strtoupper(e($wa['status_log'])) ?>
                                </div>
                                <div class="small"><?= e($wa['message']) ?></div>
                            </div>

                            <!-- Ringkasan Data Pengguna Tersimpan -->
                            <h6 class="fw-bold mb-2">Detail Akun Terdaftar:</h6>
                            <table class="table table-sm table-bordered mb-3">
                                <tr><th class="bg-light" style="width:170px;">Nama Lengkap</th><td><?= e($u['nama']) ?></td></tr>
                                <tr><th class="bg-light">Email</th><td><?= e($u['email']) ?></td></tr>
                                <tr><th class="bg-light">Nomor WhatsApp</th><td class="font-monospace"><?= e($u['no_hp']) ?></td></tr>
                                <tr><th class="bg-light">Alamat</th><td><?= e($u['alamat']) ?></td></tr>
                                <tr><th class="bg-light">Waktu Daftar</th><td><?= e($u['created_at']) ?></td></tr>
                            </table>

                            <!-- Pratinjau Pesan WhatsApp Dinamis -->
                            <h6 class="fw-bold mb-2">Isi Pesan WhatsApp yang Diproses:</h6>
                            <div class="wa-preview-box mb-3"><?= e($hasilProses['pesan_wa']) ?></div>

                            <div class="d-flex flex-wrap gap-2">
                                <a href="<?= BASE_URL ?>/pages/laporan.php" class="btn btn-primary btn-sm px-3">
                                    <i class="bi bi-journal-check me-1"></i>Buka Laporan WhatsApp
                                </a>
                                <a href="<?= BASE_URL ?>/pages/register.php" class="btn btn-outline-secondary btn-sm px-3">
                                    Daftarkan Pengguna Lain
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger shadow-sm mb-4">
                            <div class="fw-bold mb-1"><i class="bi bi-x-circle-fill me-2"></i>Registrasi Gagal</div>
                            <div class="small"><?= e($hasilProses['message']) ?></div>
                            <?php if (!empty($hasilProses['errors'])): ?>
                                <ul class="small mb-0 mt-2 ps-3">
                                    <?php foreach ($hasilProses['errors'] as $errMsg): ?>
                                        <li><?= e($errMsg) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Form Registrasi -->
                <div class="card-clean p-4 p-md-5">
                    <div class="mb-4">
                        <h4 class="fw-bold mb-1">Form Registrasi Pengguna</h4>
                        <p class="text-muted small mb-0">Isi data di bawah ini untuk membuat akun dan menerima konfirmasi via WhatsApp.</p>
                    </div>

                    <form method="POST" action="" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">

                        <div class="mb-3">
                            <label for="nama" class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" id="nama" name="nama" class="form-control <?= isset($hasilProses['errors']['nama']) ? 'is-invalid' : '' ?>" placeholder="Masukkan nama lengkap Anda" value="<?= e($old['nama']) ?>" required>
                            <div class="invalid-feedback"><?= e($hasilProses['errors']['nama'] ?? 'Nama lengkap wajib diisi.') ?></div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                                <input type="email" id="email" name="email" class="form-control <?= isset($hasilProses['errors']['email']) ? 'is-invalid' : '' ?>" placeholder="nama@email.com" value="<?= e($old['email']) ?>" required>
                                <div class="invalid-feedback"><?= e($hasilProses['errors']['email'] ?? 'Masukkan alamat email yang valid.') ?></div>
                            </div>
                            <div class="col-md-6">
                                <label for="no_hp" class="form-label small fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                                <input type="text" id="no_hp" name="no_hp" class="form-control <?= isset($hasilProses['errors']['no_hp']) ? 'is-invalid' : '' ?>" placeholder="081234567890" value="<?= e($old['no_hp']) ?>" required>
                                <div class="form-text small">Otomatis dinormalisasi ke format <code>628xxx</code>.</div>
                                <div class="invalid-feedback"><?= e($hasilProses['errors']['no_hp'] ?? 'Nomor WhatsApp wajib diisi.') ?></div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="alamat" class="form-label small fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                            <textarea id="alamat" name="alamat" rows="2" class="form-control <?= isset($hasilProses['errors']['alamat']) ? 'is-invalid' : '' ?>" placeholder="Masukkan alamat lengkap tempat tinggal" required><?= e($old['alamat']) ?></textarea>
                            <div class="invalid-feedback"><?= e($hasilProses['errors']['alamat'] ?? 'Alamat wajib diisi.') ?></div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="password" class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <input type="password" id="password" name="password" minlength="6" class="form-control <?= isset($hasilProses['errors']['password']) ? 'is-invalid' : '' ?>" placeholder="Minimal 6 karakter" required>
                                <div class="invalid-feedback"><?= e($hasilProses['errors']['password'] ?? 'Password minimal 6 karakter.') ?></div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label small fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                                <input type="password" id="confirm_password" name="confirm_password" minlength="6" class="form-control <?= isset($hasilProses['errors']['confirm_password']) ? 'is-invalid' : '' ?>" placeholder="Ulangi password" required>
                                <div class="invalid-feedback"><?= e($hasilProses['errors']['confirm_password'] ?? 'Konfirmasi password harus sama dengan password.') ?></div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                            <i class="bi bi-send-check me-2"></i>Daftar &amp; Kirim Notifikasi WhatsApp
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
