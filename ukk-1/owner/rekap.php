<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['owner']);

$conn = koneksi();
$page_title = "Rekap Transaksi";

$filter   = $_GET['filter'] ?? 'hari';
$tgl_dari = $_GET['tgl_dari'] ?? date('Y-m-d');
$tgl_sampai = $_GET['tgl_sampai'] ?? date('Y-m-d');
$jenis_filter = $_GET['jenis'] ?? '';

switch ($filter) {
    case 'hari':
        $tgl_dari = $tgl_sampai = date('Y-m-d');
        break;
    case 'minggu':
        $tgl_dari = date('Y-m-d', strtotime('monday this week'));
        $tgl_sampai = date('Y-m-d', strtotime('sunday this week'));
        break;
    case 'bulan':
        $tgl_dari = date('Y-m-01');
        $tgl_sampai = date('Y-m-t');
        break;
    case 'custom':
        $tgl_dari = $_GET['tgl_dari'] ?? date('Y-m-d');
        $tgl_sampai = $_GET['tgl_sampai'] ?? date('Y-m-d');
        break;
}

$where = "WHERE t.status = 'keluar' AND DATE(t.waktu_keluar) BETWEEN '$tgl_dari' AND '$tgl_sampai'";
if ($jenis_filter) {
    $jenis_esc = $conn->real_escape_string($jenis_filter);
    $where .= " AND k.jenis_kendaraan = '$jenis_esc'";
}

$transaksi = [];
$result = $conn->query("
    SELECT t.id_parkir, k.plat_nomor, k.jenis_kendaraan, k.pemilik,
           t.waktu_masuk, t.waktu_keluar, t.durasi_jam, t.biaya_total,
           tf.tarif_per_jam, a.nama_area, u.nama_lengkap as petugas
    FROM tb_ukk_siswa_transaksi t
    JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
    JOIN tb_ukk_siswa_tarif tf ON t.id_tarif = tf.id_tarif
    LEFT JOIN tb_ukk_siswa_area_parkir a ON t.id_area = a.id_area
    LEFT JOIN tb_ukk_siswa_user u ON t.id_user = u.id_user
    $where
    ORDER BY t.waktu_keluar DESC
    LIMIT 200
");
while ($row = $result->fetch_assoc()) {
    $transaksi[] = $row;
}

$total_query = $conn->query("SELECT COUNT(*) as jml, IFNULL(SUM(t.biaya_total),0) as total FROM tb_ukk_siswa_transaksi t JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan $where");
$total_row = $total_query->fetch_assoc();

$per_jenis = [];
$result_jenis = $conn->query("
    SELECT k.jenis_kendaraan, COUNT(*) as jumlah, IFNULL(SUM(t.biaya_total),0) as total
    FROM tb_ukk_siswa_transaksi t
    JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
    $where
    GROUP BY k.jenis_kendaraan
");
while ($row = $result_jenis->fetch_assoc()) {
    $per_jenis[] = $row;
}

$conn->close();

include '../includes/header.php';
?>

<!-- FILTER -->
<div class="card">
    <div class="card-title">🔍 Filter Rekap</div>
    <form method="GET" action="">
        <div class="form-row">
            <div class="form-group">
                <label>Periode</label>
                <select name="filter" class="form-control" onchange="this.form.submit()">
                    <?php foreach (['hari'=>'Hari Ini','minggu'=>'Minggu Ini','bulan'=>'Bulan Ini','custom'=>'Pilih Tanggal'] as $v => $l): ?>
                    <option value="<?= $v ?>" <?= $filter === $v ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Jenis Kendaraan</label>
                <select name="jenis" class="form-control">
                    <option value="">Semua</option>
                    <?php foreach (['motor','mobil','lainnya'] as $j): ?>
                    <option value="<?= $j ?>" <?= $jenis_filter === $j ? 'selected' : '' ?>><?= ucfirst($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php if ($filter === 'custom'): ?>
        <div class="form-row">
            <div class="form-group">
                <label>Dari Tanggal</label>
                <input type="date" name="tgl_dari" class="form-control" value="<?= $tgl_dari ?>">
            </div>
            <div class="form-group">
                <label>Sampai Tanggal</label>
                <input type="date" name="tgl_sampai" class="form-control" value="<?= $tgl_sampai ?>">
            </div>
        </div>
        <?php else: ?>
            <input type="hidden" name="tgl_dari" value="<?= $tgl_dari ?>">
            <input type="hidden" name="tgl_sampai" value="<?= $tgl_sampai ?>">
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">🔍 Tampilkan</button>
        <a href="?filter=hari" class="btn btn-secondary">🔄 Reset</a>
        <a href="?filter=<?= $filter ?>&jenis=<?= $jenis_filter ?>&tgl_dari=<?= $tgl_dari ?>&tgl_sampai=<?= $tgl_sampai ?>&cetak=1"
           class="btn btn-warning" target="_blank">🖨️ Cetak Rekap</a>
    </form>
</div>

<!-- RINGKASAN -->
<div class="stat-grid">
    <div class="stat-card orange">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="label">Total Pendapatan</div>
            <div class="value" style="font-size:15px"><?= formatRupiah($total_row['total']) ?></div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">🎫</div>
        <div class="stat-info">
            <div class="label">Jumlah Transaksi</div>
            <div class="value"><?= $total_row['jml'] ?></div>
        </div>
    </div>
    <?php if ($total_row['jml'] > 0): ?>
    <div class="stat-card">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
            <div class="label">Rata-rata Per Transaksi</div>
            <div class="value" style="font-size:15px"><?= formatRupiah($total_row['total'] / $total_row['jml']) ?></div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Rekap per jenis -->
<?php if (!empty($per_jenis)): ?>
<div class="card">
    <div class="card-title">📊 Rekap Per Jenis Kendaraan</div>
    <table>
        <thead><tr><th>Jenis</th><th>Jumlah</th><th>Total Pendapatan</th></tr></thead>
        <tbody>
        <?php foreach ($per_jenis as $p): ?>
        <tr>
            <td><?= ucfirst($p['jenis_kendaraan']) ?></td>
            <td><?= $p['jumlah'] ?></td>
            <td><strong><?= formatRupiah($p['total']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- TABEL TRANSAKSI -->
<div class="card">
    <div class="card-title">
        📋 Detail Transaksi
        (<?= date('d/m/Y', strtotime($tgl_dari)) ?> - <?= date('d/m/Y', strtotime($tgl_sampai)) ?>)
    </div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Plat</th>
                    <th>Jenis</th>
                    <th>Area</th>
                    <th>Masuk</th>
                    <th>Keluar</th>
                    <th>Durasi</th>
                    <th>Biaya</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($transaksi)): ?>
                <tr><td colspan="9" class="no-data">Tidak ada data transaksi pada periode ini.</td></tr>
            <?php else: ?>
            <?php foreach ($transaksi as $i => $t): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($t['plat_nomor']) ?></strong></td>
                <td><?= ucfirst($t['jenis_kendaraan']) ?></td>
                <td><?= htmlspecialchars($t['nama_area'] ?? '-') ?></td>
                <td><?= date('d/m H:i', strtotime($t['waktu_masuk'])) ?></td>
                <td><?= date('d/m H:i', strtotime($t['waktu_keluar'])) ?></td>
                <td><?= $t['durasi_jam'] ?> jam</td>
                <td><?= formatRupiah($t['biaya_total']) ?></td>
                <td><?= htmlspecialchars($t['petugas'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <?php if (!empty($transaksi)): ?>
            <tfoot>
                <tr style="font-weight:bold; background:#f8f9fa;">
                    <td colspan="7" class="text-right">TOTAL:</td>
                    <td><?= formatRupiah($total_row['total']) ?></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
