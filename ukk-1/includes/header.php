<?php
$role = $_SESSION['role'] ?? '';
$nama = $_SESSION['nama_lengkap'] ?? '';
$roleLabel = ['admin' => 'Administrator', 'petugas' => 'Petugas', 'owner' => 'Owner'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Aplikasi Parkir' ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="wrapper">
    <nav class="sidebar">
        <div class="sidebar-header">
            <div class="logo">🚗</div>
            <div class="logo-text">
                <strong>ParkingApp</strong>
                <small><?= $roleLabel[$role] ?? '' ?></small>
            </div>
        </div>
        <div class="user-info">
            <div class="avatar"><?= strtoupper(substr($nama, 0, 1)) ?></div>
            <span><?= htmlspecialchars($nama) ?></span>
        </div>
        <ul class="nav-menu">
            <?php if ($role === 'admin'): ?>
            <li><a href="<?= BASE_URL ?>/admin/dashboard.php" <?= (strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) ? 'class="active"' : '' ?>>📊 Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/admin/user.php" <?= (strpos($_SERVER['PHP_SELF'], 'user') !== false) ? 'class="active"' : '' ?>>👥 Kelola User</a></li>
            <li><a href="<?= BASE_URL ?>/admin/tarif.php" <?= (strpos($_SERVER['PHP_SELF'], 'tarif') !== false) ? 'class="active"' : '' ?>>💰 Tarif Parkir</a></li>
            <li><a href="<?= BASE_URL ?>/admin/area.php" <?= (strpos($_SERVER['PHP_SELF'], 'area') !== false) ? 'class="active"' : '' ?>>🗺️ Area Parkir</a></li>
            <li><a href="<?= BASE_URL ?>/admin/kendaraan.php" <?= (strpos($_SERVER['PHP_SELF'], 'kendaraan') !== false) ? 'class="active"' : '' ?>>🚗 Kendaraan</a></li>
            <li><a href="<?= BASE_URL ?>/admin/log.php" <?= (strpos($_SERVER['PHP_SELF'], 'log') !== false) ? 'class="active"' : '' ?>>📋 Log Aktivitas</a></li>
            <?php elseif ($role === 'petugas'): ?>
            <li><a href="<?= BASE_URL ?>/petugas/dashboard.php" <?= (strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) ? 'class="active"' : '' ?>>📊 Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/petugas/transaksi.php" <?= (strpos($_SERVER['PHP_SELF'], 'transaksi') !== false) ? 'class="active"' : '' ?>>🎫 Transaksi</a></li>
            <li><a href="<?= BASE_URL ?>/petugas/kendaraan_aktif.php" <?= (strpos($_SERVER['PHP_SELF'], 'kendaraan_aktif') !== false) ? 'class="active"' : '' ?>>🚘 Kendaraan Aktif</a></li>
            <?php elseif ($role === 'owner'): ?>
            <li><a href="<?= BASE_URL ?>/owner/dashboard.php" <?= (strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) ? 'class="active"' : '' ?>>📊 Dashboard</a></li>
            <li><a href="<?= BASE_URL ?>/owner/rekap.php" <?= (strpos($_SERVER['PHP_SELF'], 'rekap') !== false) ? 'class="active"' : '' ?>>📈 Rekap Transaksi</a></li>
            <?php endif; ?>
        </ul>
        <a href="<?= BASE_URL ?>/logout.php" class="btn-logout">🚪 Logout</a>
    </nav>
    <main class="content">
        <div class="topbar">
            <h1><?= $page_title ?? '' ?></h1>
            <span class="date"><?= date('d M Y, H:i') ?></span>
        </div>
        <div class="page-body">
