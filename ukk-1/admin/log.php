<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['admin']);

$conn = koneksi();
$page_title = "Log Aktivitas";

$logs = [];
$result = $conn->query("
    SELECT l.*, u.nama_lengkap, u.role
    FROM tb_ukk_siswa_log_aktivitas l
    LEFT JOIN tb_ukk_siswa_user u ON l.id_user = u.id_user
    ORDER BY l.waktu_aktivitas DESC
    LIMIT 100
");
while ($row = $result->fetch_assoc()) {
    $logs[] = $row;
}
$conn->close();

include '../includes/header.php';
?>

<div class="card">
    <div class="card-title">📋 Log Aktivitas Sistem (100 Terbaru)</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>#</th><th>Waktu</th><th>User</th><th>Role</th><th>Aktivitas</th></tr>
            </thead>
            <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="5" class="no-data">Belum ada log.</td></tr>
            <?php else: ?>
            <?php foreach ($logs as $i => $l): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= date('d/m/Y H:i:s', strtotime($l['waktu_aktivitas'])) ?></td>
                    <td><?= htmlspecialchars($l['nama_lengkap'] ?? 'Dihapus') ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($l['role'] ?? '-') ?></span></td>
                    <td><?= htmlspecialchars($l['aktivitas']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
