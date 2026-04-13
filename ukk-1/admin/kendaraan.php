<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['admin']);

$conn = koneksi();
$page_title = "Kelola Kendaraan";
$pesan = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $plat = strtoupper(bersihkan($_POST['plat_nomor'] ?? ''));
    $jenis = bersihkan($_POST['jenis_kendaraan'] ?? '');
    $warna = bersihkan($_POST['warna'] ?? '');
    $pemilik = bersihkan($_POST['pemilik'] ?? '');

    if ($aksi === 'tambah') {
        $stmt = $conn->prepare("INSERT INTO tb_ukk_siswa_kendaraan (plat_nomor, jenis_kendaraan, warna, pemilik) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $plat, $jenis, $warna, $pemilik);
        $stmt->execute() ? $pesan = "Kendaraan berhasil ditambahkan!" : $error = "Gagal!";
        $stmt->close();
        logAktivitas($_SESSION['id_user'], "Tambah kendaraan: $plat");
    }
    if ($aksi === 'edit') {
        $id = (int)$_POST['id_kendaraan'];
        $stmt = $conn->prepare("UPDATE tb_ukk_siswa_kendaraan SET plat_nomor=?, jenis_kendaraan=?, warna=?, pemilik=? WHERE id_kendaraan=?");
        $stmt->bind_param("ssssi", $plat, $jenis, $warna, $pemilik, $id);
        $stmt->execute() ? $pesan = "Kendaraan berhasil diperbarui!" : $error = "Gagal!";
        $stmt->close();
        logAktivitas($_SESSION['id_user'], "Edit kendaraan ID: $id");
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM tb_ukk_siswa_kendaraan WHERE id_kendaraan = $id LIMIT 1");
    $pesan = "Kendaraan berhasil dihapus!";
    logAktivitas($_SESSION['id_user'], "Hapus kendaraan ID: $id");
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM tb_ukk_siswa_kendaraan WHERE id_kendaraan = $id LIMIT 1");
    $edit_data = $res->fetch_assoc();
}

$kendaraan_list = [];
$result = $conn->query("SELECT * FROM tb_ukk_siswa_kendaraan ORDER BY id_kendaraan DESC LIMIT 50");
while ($row = $result->fetch_assoc()) {
    $kendaraan_list[] = $row;
}
$conn->close();

include '../includes/header.php';
?>
<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card">
    <div class="card-title"><?= $edit_data ? '✏️ Edit Kendaraan' : '➕ Tambah Kendaraan' ?></div>
    <form method="POST">
        <input type="hidden" name="aksi" value="<?= $edit_data ? 'edit' : 'tambah' ?>">
        <?php if ($edit_data): ?><input type="hidden" name="id_kendaraan" value="<?= $edit_data['id_kendaraan'] ?>"><?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Plat Nomor</label>
                <input type="text" id="plat_nomor" name="plat_nomor" class="form-control" required value="<?= htmlspecialchars($edit_data['plat_nomor'] ?? '') ?>" placeholder="B 1234 ABC">
            </div>
            <div class="form-group">
                <label>Jenis Kendaraan</label>
                <select name="jenis_kendaraan" class="form-control">
                    <?php foreach (['motor','mobil','lainnya'] as $j): ?>
                    <option value="<?= $j ?>" <?= ($edit_data['jenis_kendaraan'] ?? '') === $j ? 'selected' : '' ?>><?= ucfirst($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Warna</label>
                <input type="text" name="warna" class="form-control" value="<?= htmlspecialchars($edit_data['warna'] ?? '') ?>" placeholder="Merah, Hitam, dll">
            </div>
            <div class="form-group">
                <label>Nama Pemilik</label>
                <input type="text" name="pemilik" class="form-control" value="<?= htmlspecialchars($edit_data['pemilik'] ?? '') ?>">
            </div>
        </div>
        <div class="gap-2">
            <button type="submit" class="btn btn-primary">💾 Simpan</button>
            <?php if ($edit_data): ?><a href="kendaraan.php" class="btn btn-secondary">❌ Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">🚗 Daftar Kendaraan</div>
    <div class="table-responsive">
        <table>
            <thead><tr><th>#</th><th>Plat Nomor</th><th>Jenis</th><th>Warna</th><th>Pemilik</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php if (empty($kendaraan_list)): ?>
                <tr><td colspan="6" class="no-data">Belum ada data kendaraan.</td></tr>
            <?php else: ?>
            <?php foreach ($kendaraan_list as $i => $k): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><strong><?= htmlspecialchars($k['plat_nomor']) ?></strong></td>
                <td><?= ucfirst($k['jenis_kendaraan']) ?></td>
                <td><?= htmlspecialchars($k['warna'] ?: '-') ?></td>
                <td><?= htmlspecialchars($k['pemilik'] ?: '-') ?></td>
                <td><div class="gap-2">
                    <a href="?edit=<?= $k['id_kendaraan'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                    <a href="?hapus=<?= $k['id_kendaraan'] ?>" class="btn btn-danger btn-sm" onclick="return konfirmasiHapus()">🗑️ Hapus</a>
                </div></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
