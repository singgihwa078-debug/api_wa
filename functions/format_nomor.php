<?php
/**
 * Membersihkan dan menormalisasi nomor WhatsApp ke format standar Indonesia (628xxxxxxxxxx)
 * Contoh:
 * - "081234567890"     -> "6281234567890"
 * - "6281234567890"    -> "6281234567890"
 * - "+62 812-3456-7890"-> "6281234567890"
 *
 * Mengembalikan string nomor ternormalisasi jika valid, atau false jika tidak valid.
 */
function formatNomor(string $nomor): string|false {
    // Hapus spasi, tanda hubung (-), tanda tambah (+), titik, kurung, dan karakter non-digit lainnya
    $clean = preg_replace('/[^0-9]/', '', trim($nomor));

    if ($clean === '' || $clean === null) {
        return false;
    }

    // Jika diawali 08 -> ubah menjadi 628
    if (str_starts_with($clean, '08')) {
        $clean = '62' . substr($clean, 1);
    } elseif (str_starts_with($clean, '8')) {
        // Jika pengguna mengetik langsung 812xxxx
        $clean = '62' . $clean;
    }

    // Validasi: harus diawali 628 dan memiliki panjang total 11 - 15 digit
    if (!preg_match('/^628[0-9]{8,12}$/', $clean)) {
        return false;
    }

    return $clean;
}
