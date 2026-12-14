-- Database: `api_wa_fonnte`
CREATE DATABASE IF NOT EXISTS `api_wa_fonnte` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `api_wa_fonnte`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `log_whatsapp`;
DROP TABLE IF EXISTS `users`;

-- 1. Tabel users
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(120) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_no_hp` (`no_hp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel log_whatsapp
CREATE TABLE `log_whatsapp` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `no_tujuan` VARCHAR(20) NOT NULL,
  `pesan` TEXT NOT NULL,
  `status` ENUM('Terkirim', 'Gagal', 'Pending') NOT NULL DEFAULT 'Pending',
  `response` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_user_id` (`user_id`),
  CONSTRAINT `fk_log_whatsapp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- 5 Akun Contoh untuk Pengujian (Password default semua akun contoh: password)
INSERT INTO `users` (`nama`, `email`, `no_hp`, `alamat`, `password`) VALUES
('Andi Pratama', 'andi.pratama@example.com', '6281234567801', 'Jl. Soekarno Hatta No. 12, Ponorogo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Sinta Maharani', 'sinta.maharani@example.com', '6281234567802', 'Jl. Jenderal Sudirman No. 45, Madiun', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Bagus Setiawan', 'bagus.setiawan@example.com', '6281234567803', 'Jl. Diponegoro No. 88, Surabaya', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Rina Kusuma', 'rina.kusuma@example.com', '6281234567804', 'Jl. Ahmad Yani No. 19, Malang', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Dimas Saputra', 'dimas.saputra@example.com', '6281234567805', 'Jl. Pahlawan No. 7, Kediri', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Data Contoh Log WhatsApp (Terkirim, Gagal, Pending)
INSERT INTO `log_whatsapp` (`user_id`, `no_tujuan`, `pesan`, `status`, `response`) VALUES
(1, '6281234567801', '🎉 REGISTRASI BERHASIL
Selamat! Kak Andi Pratama! 👋
Akun Anda berhasil dibuat.', 'Terkirim', '{"status":true,"detail":"sent"}'),
(2, '6281234567802', '🎉 REGISTRASI BERHASIL
Selamat! Kak Sinta Maharani! 👋
Akun Anda berhasil dibuat.', 'Gagal', '{"status":false,"reason":"invalid token"}'),
(3, '6281234567803', '🎉 REGISTRASI BERHASIL
Selamat! Kak Bagus Setiawan! 👋
Akun Anda berhasil dibuat.', 'Pending', '{"status":false,"test_mode":true,"reason":"Mode Pengujian Aktif"}');
