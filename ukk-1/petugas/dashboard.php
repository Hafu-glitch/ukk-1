<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['petugas']);

$conn = koneksi();
$page_title = "Dashboard Petugas";

$stats = [];
$queries = [
    'parkir_aktif' => "SELECT COUNT(*) as total FROM tb_ukk_siswa_transaksi WHERE status = 'masuk'",
    'keluar_hari'  => "SELECT COUNT(*) as total FROM tb_ukk_siswa_transaksi WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'",
    'total_hari'   => "SELECT IFNULL(SUM(biaya_total),0) as total FROM tb_ukk_siswa_transaksi WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'",
];
foreach ($queries as $key => $sql) {
    $res = $conn->query($sql);
    $row = $res->fetch_assoc();
    $stats[$key] = $row['total'];
}

$aktif = [];
$result = $conn->query("
    SELECT t.*, k.plat_nomor, k.jenis_kendaraan, a.nama_area
    FROM tb_ukk_siswa_transaksi t
    LEFT JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN tb_ukk_siswa_area_parkir a ON t.id_area = a.id_area
    WHERE t.status = 'masuk'
    ORDER BY t.waktu_masuk DESC LIMIT 10
");
while ($row = $result->fetch_assoc()) {
    $aktif[] = $row;
}
$conn->close();

include '../includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card green">
        <div class="stat-icon">🅿️</div>
        <div class="stat-info">
            <div class="label">Kendaraan Parkir Aktif</div>
            <div class="value"><?= $stats['parkir_aktif'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🚪</div>
        <div class="stat-info">
            <div class="label">Keluar Hari Ini</div>
            <div class="value"><?= $stats['keluar_hari'] ?></div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="label">Total Biaya Hari Ini</div>
            <div class="value" style="font-size:16px"><?= formatRupiah($stats['total_hari']) ?></div>
        </div>
    </div>
</div>

<div style="text-align:right; margin-bottom:16px">
    <a href="transaksi.php" class="btn btn-success">🎫 + Transaksi Masuk</a>
</div>

<div class="card">
    <div class="card-title">🚘 Kendaraan Sedang Parkir (10 Terbaru)</div>
    <table>
        <thead><tr><th>#</th><th>Plat</th><th>Jenis</th><th>Masuk</th><th>Area</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (empty($aktif)): ?>
            <tr><td colspan="6" class="no-data">Tidak ada kendaraan parkir saat ini.</td></tr>
        <?php else: ?>
        <?php foreach ($aktif as $i => $t): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($t['plat_nomor']) ?></strong></td>
            <td><?= ucfirst($t['jenis_kendaraan']) ?></td>
            <td><?= date('d/m H:i', strtotime($t['waktu_masuk'])) ?></td>
            <td><?= htmlspecialchars($t['nama_area'] ?? '-') ?></td>
            <td><a href="transaksi.php?keluar=<?= $t['id_parkir'] ?>" class="btn btn-warning btn-sm">🚪 Keluar</a></td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
