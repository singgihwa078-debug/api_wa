<?php
require_once __DIR__ . '/format_nomor.php';

$fonnteConfigPath = __DIR__ . '/../config/fonnte.php';
if (file_exists($fonnteConfigPath)) {
    require_once $fonnteConfigPath;
} else {
    define('FONNTE_TOKEN', '');
    define('FONNTE_URL', 'https://api.fonnte.com/send');
    define('FONNTE_COUNTRY_CODE', '62');
    define('FONNTE_TIMEOUT', 20);
    define('FONNTE_TEST_MODE', true);
}

/**
 * Mengecek apakah token Fonnte sudah dikonfigurasi dengan token asli
 */
function isFonnteReady(): bool {
    if (defined('FONNTE_TEST_MODE') && FONNTE_TEST_MODE === true) {
        return false;
    }
    $token = defined('FONNTE_TOKEN') ? trim((string)FONNTE_TOKEN) : '';
    return ($token !== '' && $token !== 'MASUKKAN_TOKEN_FONNTE_ANDA_DI_SINI');
}

/**
 * Membangun template pesan WhatsApp dinamis berdasarkan data user
 */
function buatTemplatePesanRegistrasi(array $user): string {
    $nama   = $user['nama'] ?? '-';
    $email  = $user['email'] ?? '-';
    $nomor  = $user['no_hp'] ?? '-';
    $alamat = $user['alamat'] ?? '-';

    return "🎉 REGISTRASI BERHASIL
"
         . "Selamat! Kak {$nama}! 👋
"
         . "Akun Anda berhasil dibuat.
"
         . "Nama: {$nama}
"
         . "Email: {$email}
"
         . "Nomor WhatsApp: {$nomor}
"
         . "Alamat: {$alamat}
"
         . "Terima kasih telah melakukan registrasi.";
}

/**
 * Mengirim pesan WhatsApp menggunakan API resmi Fonnte (PHP cURL POST)
 *
 * @param string $nomor Nomor tujuan
 * @param string $pesan Isi pesan WhatsApp
 * @return array ['success' => bool, 'status_log' => 'Terkirim'|'Gagal'|'Pending', 'nomor' => string, 'message' => string, 'raw_response' => string]
 */
function kirimWhatsApp(string $nomor, string $pesan): array {
    // 1. Validasi & Normalisasi Nomor WhatsApp
    $nomorValid = formatNomor($nomor);
    if ($nomorValid === false) {
        $errMsg = "Nomor WhatsApp tidak valid ({$nomor}). Pengiriman dibatalkan sebelum memanggil API Fonnte.";
        return [
            'success'      => false,
            'status_log'   => 'Gagal',
            'nomor'        => $nomor,
            'message'      => $errMsg,
            'raw_response' => json_encode(['status' => false, 'reason' => $errMsg], JSON_UNESCAPED_UNICODE)
        ];
    }

    // 2. Mode Pengujian jika token Fonnte belum dikonfigurasi
    // Tidak mengklaim pesan benar-benar terkirim ke perangkat WhatsApp sungguhan
    if (!isFonnteReady()) {
        $simResponse = json_encode([
            'status'    => false,
            'test_mode' => true,
            'target'    => $nomorValid,
            'reason'    => 'Mode Pengujian Aktif: Token Fonnte belum dikonfigurasi di config/fonnte.php. Pesan tidak dikirim ke jaringan WhatsApp sungguhan.'
        ], JSON_UNESCAPED_UNICODE);

        return [
            'success'      => false,
            'status_log'   => 'Pending',
            'nomor'        => $nomorValid,
            'message'      => 'Mode Pengujian Aktif (Token Fonnte belum diatur). Pesan dicatat sebagai Pending dan belum dikirim ke WA sungguhan.',
            'raw_response' => $simResponse
        ];
    }

    // 3. Pastikan ekstensi PHP cURL tersedia
    if (!function_exists('curl_init')) {
        $errCurl = 'Ekstensi PHP cURL tidak aktif pada server XAMPP.';
        return [
            'success'      => false,
            'status_log'   => 'Gagal',
            'nomor'        => $nomorValid,
            'message'      => $errCurl,
            'raw_response' => json_encode(['status' => false, 'reason' => $errCurl], JSON_UNESCAPED_UNICODE)
        ];
    }

    // 4. Kirim HTTP POST ke Endpoint Resmi Fonnte
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => FONNTE_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING       => '',
        CURLOPT_MAXREDIRS      => 10,
        CURLOPT_TIMEOUT        => defined('FONNTE_TIMEOUT') ? FONNTE_TIMEOUT : 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST  => 'POST',
        CURLOPT_POSTFIELDS     => [
            'target'      => $nomorValid,
            'message'     => $pesan,
            'countryCode' => defined('FONNTE_COUNTRY_CODE') ? FONNTE_COUNTRY_CODE : '62',
        ],
        CURLOPT_HTTPHEADER     => [
            'Authorization: ' . FONNTE_TOKEN
        ],
    ]);

    $response = curl_exec($curl);
    $curlErr  = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    // 5. Tangani Error Koneksi cURL
    if ($curlErr) {
        $errMsg = "cURL Error: {$curlErr}";
        return [
            'success'      => false,
            'status_log'   => 'Gagal',
            'nomor'        => $nomorValid,
            'message'      => "Gagal terhubung ke server Fonnte ({$errMsg}).",
            'raw_response' => json_encode(['status' => false, 'curl_error' => $curlErr], JSON_UNESCAPED_UNICODE)
        ];
    }

    $rawStr  = (string)$response;
    $decoded = json_decode($rawStr, true);

    // 6. Evaluasi Response Resmi Fonnte ('status' === true)
    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded) && isset($decoded['status']) && $decoded['status'] === true) {
        $detail = $decoded['detail'] ?? 'Pesan berhasil dikirim ke antrean Fonnte.';
        return [
            'success'      => true,
            'status_log'   => 'Terkirim',
            'nomor'        => $nomorValid,
            'message'      => "WhatsApp berhasil dikirim ke {$nomorValid} ({$detail}).",
            'raw_response' => $rawStr
        ];
    }

    $reason = is_array($decoded)
        ? ($decoded['reason'] ?? ($decoded['detail'] ?? 'API Fonnte mengembalikan status gagal.'))
        : "HTTP Status {$httpCode}";

    return [
        'success'      => false,
        'status_log'   => 'Gagal',
        'nomor'        => $nomorValid,
        'message'      => "Pengiriman WhatsApp gagal: {$reason}",
        'raw_response' => $rawStr !== '' ? $rawStr : json_encode(['status' => false, 'http_code' => $httpCode], JSON_UNESCAPED_UNICODE)
    ];
}

/**
 * Menyimpan hasil pengiriman WhatsApp ke tabel log_whatsapp
 */
function simpanLogWhatsApp(PDO $pdo, ?int $userId, string $noTujuan, string $pesan, string $status, string $response): int {
    $stmt = $pdo->prepare("INSERT INTO log_whatsapp (user_id, no_tujuan, pesan, status, response) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $noTujuan, $pesan, $status, $response]);
    return (int)$pdo->lastInsertId();
}
