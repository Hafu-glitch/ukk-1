<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['admin']);

$conn = koneksi();
$page_title = "Area Parkir";
$pesan = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nama = bersihkan($_POST['nama_area'] ?? '');
    $kapasitas = (int)$_POST['kapasitas'];

    if ($aksi === 'tambah') {
        $stmt = $conn->prepare("INSERT INTO tb_ukk_siswa_area_parkir (nama_area, kapasitas, terisi) VALUES (?,?,0)");
        $stmt->bind_param("si", $nama, $kapasitas);
        $stmt->execute() ? $pesan = "Area berhasil ditambahkan!" : $error = "Gagal!";
        $stmt->close();
        logAktivitas($_SESSION['id_user'], "Tambah area: $nama");
    }
    if ($aksi === 'edit') {
        $id = (int)$_POST['id_area'];
        $stmt = $conn->prepare("UPDATE tb_ukk_siswa_area_parkir SET nama_area=?, kapasitas=? WHERE id_area=?");
        $stmt->bind_param("sii", $nama, $kapasitas, $id);
        $stmt->execute() ? $pesan = "Area berhasil diperbarui!" : $error = "Gagal!";
        $stmt->close();
        logAktivitas($_SESSION['id_user'], "Edit area ID: $id");
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM tb_ukk_siswa_area_parkir WHERE id_area = $id LIMIT 1");
    $pesan = "Area berhasil dihapus!";
    logAktivitas($_SESSION['id_user'], "Hapus area ID: $id");
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM tb_ukk_siswa_area_parkir WHERE id_area = $id LIMIT 1");
    $edit_data = $res->fetch_assoc();
}

$area_list = getArea();
$conn->close();

include '../includes/header.php';
?>
<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card">
    <div class="card-title"><?= $edit_data ? '✏️ Edit Area' : '➕ Tambah Area' ?></div>
    <form method="POST">
        <input type="hidden" name="aksi" value="<?= $edit_data ? 'edit' : 'tambah' ?>">
        <?php if ($edit_data): ?><input type="hidden" name="id_area" value="<?= $edit_data['id_area'] ?>"><?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Nama Area</label>
                <input type="text" name="nama_area" class="form-control" required value="<?= htmlspecialchars($edit_data['nama_area'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Kapasitas</label>
                <input type="number" name="kapasitas" class="form-control" required min="1" value="<?= $edit_data['kapasitas'] ?? '' ?>">
            </div>
        </div>
        <div class="gap-2">
            <button type="submit" class="btn btn-primary">💾 Simpan</button>
            <?php if ($edit_data): ?><a href="area.php" class="btn btn-secondary">❌ Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">🗺️ Daftar Area Parkir</div>
    <table>
        <thead><tr><th>#</th><th>Nama Area</th><th>Kapasitas</th><th>Terisi</th><th>Sisa</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($area_list as $i => $a): ?>
        <?php $sisa = $a['kapasitas'] - $a['terisi']; ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><?= htmlspecialchars($a['nama_area']) ?></td>
            <td><?= $a['kapasitas'] ?></td>
            <td><?= $a['terisi'] ?></td>
            <td><span class="badge <?= $sisa > 0 ? 'badge-success' : 'badge-danger' ?>"><?= $sisa ?></span></td>
            <td><div class="gap-2">
                <a href="?edit=<?= $a['id_area'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                <a href="?hapus=<?= $a['id_area'] ?>" class="btn btn-danger btn-sm" onclick="return konfirmasiHapus()">🗑️ Hapus</a>
            </div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
