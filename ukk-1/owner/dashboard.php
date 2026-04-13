<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['owner']);

$conn = koneksi();
$page_title = "Dashboard Owner";

$stats = [];
$queries = [
    'pendapatan_hari'  => "SELECT IFNULL(SUM(biaya_total),0) as total FROM tb_ukk_siswa_transaksi WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'",
    'pendapatan_bulan' => "SELECT IFNULL(SUM(biaya_total),0) as total FROM tb_ukk_siswa_transaksi WHERE MONTH(waktu_keluar) = MONTH(CURDATE()) AND YEAR(waktu_keluar) = YEAR(CURDATE()) AND status = 'keluar'",
    'transaksi_hari'   => "SELECT COUNT(*) as total FROM tb_ukk_siswa_transaksi WHERE DATE(waktu_keluar) = CURDATE() AND status = 'keluar'",
    'parkir_aktif'     => "SELECT COUNT(*) as total FROM tb_ukk_siswa_transaksi WHERE status = 'masuk'",
];
foreach ($queries as $key => $sql) {
    $res = $conn->query($sql);
    $row = $res->fetch_assoc();
    $stats[$key] = $row['total'];
}

$per_jenis = [];
$result = $conn->query("
    SELECT k.jenis_kendaraan, COUNT(*) as jumlah, IFNULL(SUM(t.biaya_total),0) as total
    FROM tb_ukk_siswa_transaksi t
    JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
    WHERE DATE(t.waktu_keluar) = CURDATE() AND t.status = 'keluar'
    GROUP BY k.jenis_kendaraan
");
while ($row = $result->fetch_assoc()) {
    $per_jenis[] = $row;
}

$grafik = [];
$result = $conn->query("
    SELECT DATE(waktu_keluar) as tanggal, IFNULL(SUM(biaya_total),0) as total
    FROM tb_ukk_siswa_transaksi
    WHERE waktu_keluar >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND status = 'keluar'
    GROUP BY DATE(waktu_keluar)
    ORDER BY tanggal ASC
");
while ($row = $result->fetch_assoc()) {
    $grafik[] = $row;
}
$conn->close();

include '../includes/header.php';
?>

<div class="stat-grid">
    <div class="stat-card orange">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="label">Pendapatan Hari Ini</div>
            <div class="value" style="font-size:15px"><?= formatRupiah($stats['pendapatan_hari']) ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-info">
            <div class="label">Pendapatan Bulan Ini</div>
            <div class="value" style="font-size:15px"><?= formatRupiah($stats['pendapatan_bulan']) ?></div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">🎫</div>
        <div class="stat-info">
            <div class="label">Transaksi Hari Ini</div>
            <div class="value"><?= $stats['transaksi_hari'] ?></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🅿️</div>
        <div class="stat-info">
            <div class="label">Sedang Parkir</div>
            <div class="value"><?= $stats['parkir_aktif'] ?></div>
        </div>
    </div>
</div>

<!-- Pendapatan per jenis -->
<?php if (!empty($per_jenis)): ?>
<div class="card">
    <div class="card-title">📊 Pendapatan Per Jenis Kendaraan (Hari Ini)</div>
    <table>
        <thead><tr><th>Jenis Kendaraan</th><th>Jumlah Transaksi</th><th>Total Pendapatan</th></tr></thead>
        <tbody>
        <?php foreach ($per_jenis as $p): ?>
        <tr>
            <td><?= ucfirst($p['jenis_kendaraan']) ?></td>
            <td><?= $p['jumlah'] ?> kendaraan</td>
            <td><strong><?= formatRupiah($p['total']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Grafik 7 hari sederhana -->
<?php if (!empty($grafik)): ?>
<div class="card">
    <div class="card-title">📈 Pendapatan 7 Hari Terakhir</div>
    <?php
    $max = max(array_column($grafik, 'total'));
    if ($max == 0) $max = 1;
    ?>
    <div style="display:flex; align-items:flex-end; gap:8px; height:160px; padding: 8px 0;">
        <?php foreach ($grafik as $g): ?>
        <?php $pct = round(($g['total'] / $max) * 100); ?>
        <div style="flex:1; display:flex; flex-direction:column; align-items:center; gap:4px;">
            <div style="font-size:10px; color:#666;"><?= formatRupiah($g['total']) ?></div>
            <div style="width:100%; background:#1a73e8; border-radius:4px 4px 0 0; height:<?= max(8, $pct) ?>%; min-height:8px;"></div>
            <div style="font-size:10px; color:#666;"><?= date('d/m', strtotime($g['tanggal'])) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div style="text-align:right">
    <a href="rekap.php" class="btn btn-primary">📈 Lihat Rekap Lengkap</a>
</div>

<?php include '../includes/footer.php'; ?>
