<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['admin']);

$conn = koneksi();
$page_title = "Dashboard Admin";

$stats = [];
$queries = [
    'total_user'       => "SELECT COUNT(*) as total FROM tb_ukk_siswa_user WHERE status_aktif = 1",
    'total_kendaraan'  => "SELECT COUNT(*) as total FROM tb_ukk_siswa_kendaraan",
    'parkir_aktif'     => "SELECT COUNT(*) as total FROM tb_ukk_siswa_transaksi WHERE status = 'masuk'",
    'pendapatan_hari'  => "SELECT IFNULL(SUM(biaya_total),0) as total FROM tb_ukk_siswa_transaksi WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'",
];

foreach ($queries as $key => $sql) {
    $res = $conn->query($sql);
    $row = $res->fetch_assoc();
    $stats[$key] = $row['total'];
}

$transaksi_terbaru = [];
$result = $conn->query("
    SELECT t.*, k.plat_nomor, k.jenis_kendaraan, u.nama_lengkap
    FROM tb_ukk_siswa_transaksi t
    LEFT JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN tb_ukk_siswa_user u ON t.id_user = u.id_user
    ORDER BY t.waktu_masuk DESC LIMIT 8
");
while ($row = $result->fetch_assoc()) {
    $transaksi_terbaru[] = $row;
}
$conn->close();

include '../includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-info">
            <div class="label">Total User Aktif</div>
            <div class="value"><?= $stats['total_user'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🚗</div>
        <div class="stat-info">
            <div class="label">Total Kendaraan</div>
            <div class="value"><?= $stats['total_kendaraan'] ?></div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">🅿️</div>
        <div class="stat-info">
            <div class="label">Parkir Aktif</div>
            <div class="value"><?= $stats['parkir_aktif'] ?></div>
        </div>
    </div>
    <div class="stat-card orange">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="label">Pendapatan Hari Ini</div>
            <div class="value" style="font-size:16px"><?= formatRupiah($stats['pendapatan_hari']) ?></div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-title">📋 Transaksi Terbaru</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Plat Nomor</th>
                    <th>Jenis</th>
                    <th>Waktu Masuk</th>
                    <th>Status</th>
                    <th>Biaya</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaksi_terbaru)): ?>
                <tr><td colspan="6" class="no-data">Belum ada transaksi.</td></tr>
                <?php else: ?>
                <?php foreach ($transaksi_terbaru as $i => $t): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= htmlspecialchars($t['plat_nomor']) ?></strong></td>
                    <td><?= ucfirst($t['jenis_kendaraan']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($t['waktu_masuk'])) ?></td>
                    <td>
                        <?php if ($t['status'] === 'masuk'): ?>
                        <span class="badge badge-success">Parkir</span>
                        <?php else: ?>
                        <span class="badge badge-secondary">Keluar</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $t['biaya_total'] > 0 ? formatRupiah($t['biaya_total']) : '-' ?></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
