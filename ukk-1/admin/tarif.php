<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['admin']);

$conn = koneksi();
$page_title = "Tarif Parkir";
$pesan = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $jenis = bersihkan($_POST['jenis_kendaraan'] ?? '');
    $tarif = (int)$_POST['tarif_per_jam'];

    if ($aksi === 'tambah') {
        $stmt = $conn->prepare("INSERT INTO tb_ukk_siswa_tarif (jenis_kendaraan, tarif_per_jam) VALUES (?,?)");
        $stmt->bind_param("si", $jenis, $tarif);
        $stmt->execute() ? $pesan = "Tarif berhasil ditambahkan!" : $error = "Gagal menambahkan tarif!";
        $stmt->close();
        logAktivitas($_SESSION['id_user'], "Tambah tarif: $jenis");
    }
    if ($aksi === 'edit') {
        $id = (int)$_POST['id_tarif'];
        $stmt = $conn->prepare("UPDATE tb_ukk_siswa_tarif SET jenis_kendaraan=?, tarif_per_jam=? WHERE id_tarif=?");
        $stmt->bind_param("sii", $jenis, $tarif, $id);
        $stmt->execute() ? $pesan = "Tarif berhasil diperbarui!" : $error = "Gagal update tarif!";
        $stmt->close();
        logAktivitas($_SESSION['id_user'], "Edit tarif ID: $id");
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM tb_ukk_siswa_tarif WHERE id_tarif = $id LIMIT 1");
    $pesan = "Tarif berhasil dihapus!";
    logAktivitas($_SESSION['id_user'], "Hapus tarif ID: $id");
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM tb_ukk_siswa_tarif WHERE id_tarif = $id LIMIT 1");
    $edit_data = $res->fetch_assoc();
}

$tarif_list = getTarif();
$conn->close();

include '../includes/header.php';
?>
<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card">
    <div class="card-title"><?= $edit_data ? '✏️ Edit Tarif' : '➕ Tambah Tarif' ?></div>
    <form method="POST">
        <input type="hidden" name="aksi" value="<?= $edit_data ? 'edit' : 'tambah' ?>">
        <?php if ($edit_data): ?><input type="hidden" name="id_tarif" value="<?= $edit_data['id_tarif'] ?>"><?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Jenis Kendaraan</label>
                <select name="jenis_kendaraan" class="form-control">
                    <?php foreach (['motor','mobil','lainnya'] as $j): ?>
                    <option value="<?= $j ?>" <?= ($edit_data['jenis_kendaraan'] ?? '') === $j ? 'selected' : '' ?>><?= ucfirst($j) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tarif Per Jam (Rp)</label>
                <input type="number" name="tarif_per_jam" class="form-control" required min="0"
                       value="<?= $edit_data['tarif_per_jam'] ?? '' ?>">
            </div>
        </div>
        <div class="gap-2">
            <button type="submit" class="btn btn-primary">💾 Simpan</button>
            <?php if ($edit_data): ?><a href="tarif.php" class="btn btn-secondary">❌ Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">💰 Daftar Tarif</div>
    <table>
        <thead><tr><th>#</th><th>Jenis Kendaraan</th><th>Tarif/Jam</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($tarif_list as $i => $t): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><?= ucfirst($t['jenis_kendaraan']) ?></td>
            <td><?= formatRupiah($t['tarif_per_jam']) ?></td>
            <td><div class="gap-2">
                <a href="?edit=<?= $t['id_tarif'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                <a href="?hapus=<?= $t['id_tarif'] ?>" class="btn btn-danger btn-sm" onclick="return konfirmasiHapus()">🗑️ Hapus</a>
            </div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
