<?php
require_once __DIR__ . '/../config/database.php';
$pageTitle = $pageTitle ?? 'API_WA - Registrasi & Notifikasi WhatsApp Fonnte';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light navbar-clean sticky-top py-3">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <span class="bg-success text-white rounded-3 d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                <i class="bi bi-whatsapp"></i>
            </span>
            <span>API_<span class="text-success">WA</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active fw-semibold text-success' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="bi bi-house-door me-1"></i>Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'register.php' ? 'active fw-semibold text-success' : '' ?>" href="<?= BASE_URL ?>/pages/register.php">
                        <i class="bi bi-person-plus me-1"></i>Form Registrasi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'laporan.php' ? 'active fw-semibold text-success' : '' ?>" href="<?= BASE_URL ?>/pages/laporan.php">
                        <i class="bi bi-journal-check me-1"></i>Laporan WhatsApp
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
