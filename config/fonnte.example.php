<?php
/**
 * Template Konfigurasi Rahasia Fonnte WhatsApp Gateway
 * Salin file ini menjadi config/fonnte.php dan isi token perangkat Fonnte Anda.
 * File config/fonnte.php terdaftar dalam .gitignore agar token tidak terunggah ke GitHub.
 */

define('FONNTE_TOKEN', 'MASUKKAN_TOKEN_FONNTE_ANDA_DI_SINI');
define('FONNTE_URL', 'https://api.fonnte.com/send');
define('FONNTE_COUNTRY_CODE', '62');
define('FONNTE_TIMEOUT', 20);

// Ubah menjadi true jika ingin memaksa mode pengujian tanpa mengirim request ke server Fonnte
define('FONNTE_TEST_MODE', false);
