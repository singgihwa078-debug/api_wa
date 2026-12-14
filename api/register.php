<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/fonnte.php';

/**
 * Fungsi pemroses registrasi inti yang dapat dipanggil baik dari form HTML (pages/register.php)
 * maupun melalui endpoint JSON API (api/register.php).
 */
function prosesRegistrasiPengguna(PDO $pdo, array $input): array {
    $nama            = trim($input['nama'] ?? '');
    $email           = trim($input['email'] ?? '');
    $noHpRaw         = trim($input['no_hp'] ?? '');
    $alamat          = trim($input['alamat'] ?? '');
    $password        = (string)($input['password'] ?? '');
    $confirmPassword = (string)($input['confirm_password'] ?? '');

    $errors = [];

    // 1. Validasi semua input wajib diisi
    if ($nama === '') {
        $errors['nama'] = 'Nama lengkap wajib diisi.';
    }
    if ($email === '') {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email tidak valid.';
    }

    if ($noHpRaw === '') {
        $errors['no_hp'] = 'Nomor WhatsApp wajib diisi.';
    } else {
        $noHpNormalized = formatNomor($noHpRaw);
        if ($noHpNormalized === false) {
            $errors['no_hp'] = 'Nomor WhatsApp tidak valid. Gunakan nomor Indonesia yang benar (contoh: 081234567890 atau 6281234567890).';
        }
    }

    if ($alamat === '') {
        $errors['alamat'] = 'Alamat wajib diisi.';
    }
    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password minimal terdiri dari 6 karakter.';
    }
    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Konfirmasi password wajib diisi.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Password dan konfirmasi password tidak sama.';
    }

    if (!empty($errors)) {
        return [
            'registrasi_berhasil' => false,
            'message'             => 'Validasi gagal. Mohon periksa kembali data yang Anda masukkan.',
            'errors'              => $errors
        ];
    }

    // 2. Cek duplikasi Email dan Nomor WhatsApp (normalisasi sudah dilakukan)
    $stmtCekEmail = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmtCekEmail->execute([$email]);
    if ($stmtCekEmail->fetch()) {
        $errors['email'] = "Email '{$email}' sudah terdaftar. Gunakan email lain.";
    }

    $stmtCekHp = $pdo->prepare("SELECT id FROM users WHERE no_hp = ? LIMIT 1");
    $stmtCekHp->execute([$noHpNormalized]);
    if ($stmtCekHp->fetch()) {
        $errors['no_hp'] = "Nomor WhatsApp '{$noHpNormalized}' sudah terdaftar. Gunakan nomor lain.";
    }

    if (!empty($errors)) {
        return [
            'registrasi_berhasil' => false,
            'message'             => 'Registrasi ditolak karena email atau nomor WhatsApp sudah terdaftar. WhatsApp tidak dikirim.',
            'errors'              => $errors
        ];
    }

    // 3. Simpan data ke tabel users dengan password_hash() & prepared statement
    try {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmtInsert = $pdo->prepare("INSERT INTO users (nama, email, no_hp, alamat, password) VALUES (?, ?, ?, ?, ?)");
        $inserted = $stmtInsert->execute([$nama, $email, $noHpNormalized, $alamat, $hashedPassword]);

        if (!$inserted) {
            return [
                'registrasi_berhasil' => false,
                'message'             => 'Gagal menyimpan data pengguna ke database.',
                'errors'              => []
            ];
        }

        $newUserId = (int)$pdo->lastInsertId();

        // 4. Ambil kembali data pengguna yang baru didaftarkan dari database
        $stmtUser = $pdo->prepare("SELECT id, nama, email, no_hp, alamat, created_at FROM users WHERE id = ? LIMIT 1");
        $stmtUser->execute([$newUserId]);
        $newUser = $stmtUser->fetch();

        // 5. Buat pesan WhatsApp dinamis berdasarkan data pengguna baru
        $pesanWa = buatTemplatePesanRegistrasi($newUser);

        // 6. Panggil function kirimWhatsApp() setelah INSERT berhasil
        $hasilWa = kirimWhatsApp($newUser['no_hp'], $pesanWa);

        // 7. Simpan hasil pengiriman ke tabel log_whatsapp
        simpanLogWhatsApp(
            $pdo,
            $newUserId,
            $newUser['no_hp'],
            $pesanWa,
            $hasilWa['status_log'],
            $hasilWa['raw_response']
        );

        return [
            'registrasi_berhasil' => true,
            'message'             => 'Registrasi akun berhasil disimpan ke database.',
            'user'                => $newUser,
            'pesan_wa'            => $pesanWa,
            'wa_result'           => $hasilWa
        ];
    } catch (PDOException $e) {
        return [
            'registrasi_berhasil' => false,
            'message'             => 'Terjadi kesalahan database saat menyimpan data: ' . $e->getMessage(),
            'errors'              => []
        ];
    }
}

// Jika file ini diakses langsung via HTTP POST (JSON / Form API)
if (basename($_SERVER['SCRIPT_FILENAME']) === 'register.php' && str_contains($_SERVER['SCRIPT_NAME'], '/api/')) {
    header('Content-Type: application/json; charset=utf-8');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['registrasi_berhasil' => false, 'message' => 'Gunakan metode HTTP POST.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rawInput = json_decode(file_get_contents('php://input'), true);
    $payload  = is_array($rawInput) ? $rawInput : $_POST;

    $result = prosesRegistrasiPengguna($pdo, $payload);
    http_response_code($result['registrasi_berhasil'] ? 201 : 422);
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
