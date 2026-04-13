<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['admin']);

$conn = koneksi();
$page_title = "Kelola User";
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah') {
        $nama = bersihkan($_POST['nama_lengkap']);
        $username = bersihkan($_POST['username']);
        $password = md5($_POST['password']);
        $role = bersihkan($_POST['role']);
        $status = (int)$_POST['status_aktif'];

    
        $cek = $conn->query("SELECT id_user FROM tb_ukk_siswa_user WHERE username = '$username' LIMIT 1");
        if ($cek->num_rows > 0) {
            $error = "Username sudah digunakan!";
        } else {
            $stmt = $conn->prepare("INSERT INTO tb_ukk_siswa_user (nama_lengkap, username, password, role, status_aktif) VALUES (?,?,?,?,?)");
            $stmt->bind_param("ssssi", $nama, $username, $password, $role, $status);
            if ($stmt->execute()) {
                logAktivitas($_SESSION['id_user'], "Tambah user: $username");
                $pesan = "User berhasil ditambahkan!";
            }
            $stmt->close();
        }
    }

    if ($aksi === 'edit') {
        $id = (int)$_POST['id_user'];
        $nama = bersihkan($_POST['nama_lengkap']);
        $username = bersihkan($_POST['username']);
        $role = bersihkan($_POST['role']);
        $status = (int)$_POST['status_aktif'];

        if (!empty($_POST['password'])) {
            $password = md5($_POST['password']);
            $stmt = $conn->prepare("UPDATE tb_ukk_siswa_user SET nama_lengkap=?, username=?, password=?, role=?, status_aktif=? WHERE id_user=?");
            $stmt->bind_param("ssssii", $nama, $username, $password, $role, $status, $id);
        } else {
            $stmt = $conn->prepare("UPDATE tb_ukk_siswa_user SET nama_lengkap=?, username=?, role=?, status_aktif=? WHERE id_user=?");
            $stmt->bind_param("sssii", $nama, $username, $role, $status, $id);
        }
        if ($stmt->execute()) {
            logAktivitas($_SESSION['id_user'], "Edit user ID: $id");
            $pesan = "User berhasil diperbarui!";
        }
        $stmt->close();
    }
}

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id !== $_SESSION['id_user']) {
        $conn->query("DELETE FROM tb_ukk_siswa_user WHERE id_user = $id LIMIT 1");
        logAktivitas($_SESSION['id_user'], "Hapus user ID: $id");
        $pesan = "User berhasil dihapus!";
    } else {
        $error = "Tidak bisa menghapus akun sendiri!";
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $res = $conn->query("SELECT * FROM tb_ukk_siswa_user WHERE id_user = $id LIMIT 1");
    $edit_data = $res->fetch_assoc();
}

$users = [];
$result = $conn->query("SELECT * FROM tb_ukk_siswa_user ORDER BY id_user LIMIT 50");
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
$conn->close();

include '../includes/header.php';
?>

<?php if ($pesan): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<div class="card">
    <div class="card-title"><?= $edit_data ? '✏️ Edit User' : '➕ Tambah User' ?></div>
    <form method="POST" action="">
        <input type="hidden" name="aksi" value="<?= $edit_data ? 'edit' : 'tambah' ?>">
        <?php if ($edit_data): ?>
        <input type="hidden" name="id_user" value="<?= $edit_data['id_user'] ?>">
        <?php endif; ?>
        <div class="form-row">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" required
                       value="<?= htmlspecialchars($edit_data['nama_lengkap'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required
                       value="<?= htmlspecialchars($edit_data['username'] ?? '') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Password <?= $edit_data ? '(kosongkan jika tidak diubah)' : '' ?></label>
                <input type="password" name="password" class="form-control" <?= !$edit_data ? 'required' : '' ?> placeholder="Password baru">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" class="form-control">
                    <?php foreach (['admin','petugas','owner'] as $r): ?>
                    <option value="<?= $r ?>" <?= ($edit_data['role'] ?? '') === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status_aktif" class="form-control">
                <option value="1" <?= ($edit_data['status_aktif'] ?? 1) == 1 ? 'selected' : '' ?>>Aktif</option>
                <option value="0" <?= ($edit_data['status_aktif'] ?? 1) == 0 ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="gap-2">
            <button type="submit" class="btn btn-primary">💾 Simpan</button>
            <?php if ($edit_data): ?>
            <a href="user.php" class="btn btn-secondary">❌ Batal</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-title">👥 Daftar User</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr><th>#</th><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="6" class="no-data">Belum ada data user.</td></tr>
            <?php else: ?>
            <?php foreach ($users as $i => $u): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($u['nama_lengkap']) ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><span class="badge badge-info"><?= ucfirst($u['role']) ?></span></td>
                    <td><?= $u['status_aktif'] ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-danger">Nonaktif</span>' ?></td>
                    <td>
                        <div class="gap-2">
                            <a href="?edit=<?= $u['id_user'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                            <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                            <a href="?hapus=<?= $u['id_user'] ?>" class="btn btn-danger btn-sm" onclick="return konfirmasiHapus()">🗑️ Hapus</a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
