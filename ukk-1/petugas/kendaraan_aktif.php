<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['petugas']);

$conn = koneksi();
$page_title = "Kendaraan Aktif";

$data = [];
$result = $conn->query("
    SELECT t.id_parkir, k.plat_nomor, k.jenis_kendaraan, k.warna, k.pemilik,
           t.waktu_masuk, a.nama_area, tf.tarif_per_jam
    FROM tb_ukk_siswa_transaksi t
    JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
    JOIN tb_ukk_siswa_tarif tf ON t.id_tarif = tf.id_tarif
    LEFT JOIN tb_ukk_siswa_area_parkir a ON t.id_area = a.id_area
    WHERE t.status = 'masuk'
    ORDER BY t.waktu_masuk ASC
    LIMIT 50
");
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}
$conn->close();

$now = date('Y-m-d H:i:s');
include '../includes/header.php';
?>

<div class="card">
    <div class="card-title">🚘 Semua Kendaraan Parkir Aktif (<?= count($data) ?>)</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>#</th><th>Plat</th><th>Jenis</th><th>Warna</th><th>Pemilik</th><th>Area</th><th>Masuk</th><th>Estimasi Biaya</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (empty($data)): ?>
                <tr><td colspan="9" class="no-data">Tidak ada kendaraan yang sedang parkir.</td></tr>
            <?php else: ?>
            <?php foreach ($data as $i => $t): ?>
            <?php
                $durasi = hitungDurasi($t['waktu_masuk'], $now);
                $estimasi = hitungBiaya($durasi, $t['tarif_per_jam']);
            ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($t['plat_nomor']) ?></strong></td>
                <td><?= ucfirst($t['jenis_kendaraan']) ?></td>
                <td><?= htmlspecialchars($t['warna'] ?: '-') ?></td>
                <td><?= htmlspecialchars($t['pemilik'] ?: '-') ?></td>
                <td><?= htmlspecialchars($t['nama_area'] ?? '-') ?></td>
                <td><?= date('d/m H:i', strtotime($t['waktu_masuk'])) ?></td>
                <td><?= formatRupiah($estimasi) ?> <small class="text-muted">(<?= $durasi ?> jam)</small></td>
                <td>
                    <a href="transaksi.php?keluar=<?= $t['id_parkir'] ?>" class="btn btn-warning btn-sm"
                       onclick="return confirm('Proses keluar?')">🚪 Keluar</a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
