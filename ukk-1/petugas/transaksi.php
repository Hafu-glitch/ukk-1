<?php
session_start();
require_once '../config/koneksi.php';
require_once '../includes/functions.php';
define('BASE_URL', '..');
cekRole(['petugas']);

$conn = koneksi();
$page_title = "Transaksi Parkir";
$pesan = ''; $error = '';
$struk = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['aksi'] === 'masuk') {
    $plat = strtoupper(bersihkan($_POST['plat_nomor']));
    $jenis = bersihkan($_POST['jenis_kendaraan']);
    $warna = bersihkan($_POST['warna'] ?? '');
    $pemilik = bersihkan($_POST['pemilik'] ?? '');
    $id_area = (int)$_POST['id_area'];
    $waktu_masuk = date('Y-m-d H:i:s');

    $cek = $conn->query("
        SELECT t.id_parkir FROM tb_ukk_siswa_transaksi t
        JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
        WHERE k.plat_nomor = '$plat' AND t.status = 'masuk' LIMIT 1
    ");
    if ($cek->num_rows > 0) {
        $error = "Kendaraan dengan plat $plat masih dalam status parkir!";
    } else {    
        $res_k = $conn->query("SELECT id_kendaraan FROM tb_ukk_siswa_kendaraan WHERE plat_nomor = '$plat' LIMIT 1");
        if ($res_k->num_rows > 0) {
            $kendaraan = $res_k->fetch_assoc();
            $id_kendaraan = $kendaraan['id_kendaraan'];
        } else {
            $stmt = $conn->prepare("INSERT INTO tb_ukk_siswa_kendaraan (plat_nomor, jenis_kendaraan, warna, pemilik) VALUES (?,?,?,?)");
            $stmt->bind_param("ssss", $plat, $jenis, $warna, $pemilik);
            $stmt->execute();
            $id_kendaraan = $conn->insert_id;
            $stmt->close();
        }

        $tarif = getTarifByJenis($jenis);
        $id_tarif = $tarif ? $tarif['id_tarif'] : 1;

    
        $id_user = $_SESSION['id_user'];
        $status_transaksi = "masuk";
        $stmt = $conn->prepare("INSERT INTO tb_ukk_siswa_transaksi (id_kendaraan, waktu_masuk, id_tarif, status, id_user, id_area) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("isisii", $id_kendaraan, $waktu_masuk, $id_tarif, $status_transaksi, $id_user, $id_area);
        $stmt->execute();
        $id_parkir = $conn->insert_id;
        $stmt->close();

        $conn->query("UPDATE tb_ukk_siswa_area_parkir SET terisi = terisi + 1 WHERE id_area = $id_area");

        logAktivitas($id_user, "Transaksi masuk: $plat");
        $pesan = "Kendaraan $plat berhasil masuk parkir!";
    }
}

if (isset($_GET['keluar']) || (isset($_POST['aksi']) && $_POST['aksi'] === 'keluar')) {
    $id_parkir = (int)($_GET['keluar'] ?? $_POST['id_parkir']);
    $waktu_keluar = date('Y-m-d H:i:s');

    $res = $conn->query("
        SELECT t.*, k.plat_nomor, k.jenis_kendaraan, tf.tarif_per_jam, a.nama_area
        FROM tb_ukk_siswa_transaksi t
        JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
        JOIN tb_ukk_siswa_tarif tf ON t.id_tarif = tf.id_tarif
        LEFT JOIN tb_ukk_siswa_area_parkir a ON t.id_area = a.id_area
        WHERE t.id_parkir = $id_parkir AND t.status = 'masuk' LIMIT 1
    ");

    if ($res->num_rows === 1) {
        $data = $res->fetch_assoc();
        $durasi = hitungDurasi($data['waktu_masuk'], $waktu_keluar);
        $biaya = hitungBiaya($durasi, $data['tarif_per_jam']);

    
        $stmt = $conn->prepare("UPDATE tb_ukk_siswa_transaksi SET waktu_keluar=?, durasi_jam=?, biaya_total=?, status='keluar' WHERE id_parkir=?");
        $stmt->bind_param("sidi", $waktu_keluar, $durasi, $biaya, $id_parkir);
        $stmt->execute();
        $stmt->close();
    
        if ($data['id_area']) {
            $conn->query("UPDATE tb_ukk_siswa_area_parkir SET terisi = GREATEST(terisi-1, 0) WHERE id_area = " . (int)$data['id_area']);
        }

        logAktivitas($_SESSION['id_user'], "Transaksi keluar: " . $data['plat_nomor']);

        $struk = [
            'id_parkir'      => $id_parkir,
            'plat_nomor'     => $data['plat_nomor'],
            'jenis'          => ucfirst($data['jenis_kendaraan']),
            'area'           => $data['nama_area'] ?? '-',
            'waktu_masuk'    => $data['waktu_masuk'],
            'waktu_keluar'   => $waktu_keluar,
            'durasi'         => $durasi,
            'tarif'          => $data['tarif_per_jam'],
            'biaya'          => $biaya,
            'petugas'        => $_SESSION['nama_lengkap'],
        ];
    } else {
        $error = "Data transaksi tidak ditemukan atau sudah keluar!";
    }
}

$area_list = getArea();
$tarif_list = getTarif();

include '../includes/header.php';
?>
<?php if ($pesan && !$struk): ?><div class="alert alert-success"><?= $pesan ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<?php if ($struk): ?>
<div class="card no-print" style="border: 2px solid #28a745;">
    <div class="alert alert-success">✅ Kendaraan <strong><?= $struk['plat_nomor'] ?></strong> berhasil keluar. Total biaya: <strong><?= formatRupiah($struk['biaya']) ?></strong></div>
</div>
<div class="struk" id="struk-cetak">
    <h3>🚗 PARKIR</h3>
    <div class="sub">Struk Parkir Digital</div>
    <hr>
    <div class="row"><span>No. Struk</span><span>#<?= str_pad($struk['id_parkir'], 5, '0', STR_PAD_LEFT) ?></span></div>
    <div class="row"><span>Plat Nomor</span><span><?= htmlspecialchars($struk['plat_nomor']) ?></span></div>
    <div class="row"><span>Jenis</span><span><?= $struk['jenis'] ?></span></div>
    <div class="row"><span>Area</span><span><?= htmlspecialchars($struk['area']) ?></span></div>
    <hr>
    <div class="row"><span>Masuk</span><span><?= date('d/m/Y H:i', strtotime($struk['waktu_masuk'])) ?></span></div>
    <div class="row"><span>Keluar</span><span><?= date('d/m/Y H:i', strtotime($struk['waktu_keluar'])) ?></span></div>
    <div class="row"><span>Durasi</span><span><?= $struk['durasi'] ?> jam</span></div>
    <div class="row"><span>Tarif/Jam</span><span><?= formatRupiah($struk['tarif']) ?></span></div>
    <hr>
    <div class="row total"><span>TOTAL</span><span><?= formatRupiah($struk['biaya']) ?></span></div>
    <hr>
    <div style="text-align:center; font-size:11px; color:#666; margin-top:8px;">
        Petugas: <?= htmlspecialchars($struk['petugas']) ?><br>
        <?= date('d/m/Y H:i:s') ?><br>
        Terima kasih telah menggunakan parkir kami!
    </div>
</div>
<div class="mt-3 no-print" style="text-align:center">
    <button onclick="printStruk()" class="btn btn-primary">🖨️ Cetak Struk</button>
    <a href="transaksi.php" class="btn btn-secondary">🎫 Transaksi Baru</a>
</div>

<?php else: ?>

<div class="card">
    <div class="card-title">🚘 Kendaraan Masuk</div>
    <form method="POST">
        <input type="hidden" name="aksi" value="masuk">
        <div class="form-row">
            <div class="form-group">
                <label>Plat Nomor</label>
                <input type="text" id="plat_nomor" name="plat_nomor" class="form-control" required placeholder="B 1234 ABC">
            </div>
            <div class="form-group">
                <label>Jenis Kendaraan</label>
                <select name="jenis_kendaraan" class="form-control" id="jenis_kendaraan">
                    <?php foreach ($tarif_list as $t): ?>
                    <option value="<?= $t['jenis_kendaraan'] ?>"><?= ucfirst($t['jenis_kendaraan']) ?> - <?= formatRupiah($t['tarif_per_jam']) ?>/jam</option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Warna Kendaraan</label>
                <input type="text" name="warna" class="form-control" placeholder="Opsional">
            </div>
            <div class="form-group">
                <label>Nama Pemilik</label>
                <input type="text" name="pemilik" class="form-control" placeholder="Opsional">
            </div>
        </div>
        <div class="form-group">
            <label>Area Parkir</label>
            <select name="id_area" class="form-control">
                <?php foreach ($area_list as $a): ?>
                <?php $sisa = $a['kapasitas'] - $a['terisi']; ?>
                <option value="<?= $a['id_area'] ?>" <?= $sisa <= 0 ? 'disabled' : '' ?>>
                    <?= htmlspecialchars($a['nama_area']) ?> (Sisa: <?= $sisa ?>)
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-success">🚗 Masukkan Kendaraan</button>
    </form>
</div>

<?php
$aktif_list = [];
$result = $conn->query("
    SELECT t.id_parkir, k.plat_nomor, k.jenis_kendaraan, t.waktu_masuk, a.nama_area
    FROM tb_ukk_siswa_transaksi t
    JOIN tb_ukk_siswa_kendaraan k ON t.id_kendaraan = k.id_kendaraan
    LEFT JOIN tb_ukk_siswa_area_parkir a ON t.id_area = a.id_area
    WHERE t.status = 'masuk'
    ORDER BY t.waktu_masuk ASC LIMIT 30
");
while ($row = $result->fetch_assoc()) {
    $aktif_list[] = $row;
}
$conn->close();
?>

<div class="card">
    <div class="card-title">🅿️ Kendaraan Sedang Parkir</div>
    <table>
        <thead><tr><th>#</th><th>Plat</th><th>Jenis</th><th>Masuk</th><th>Area</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if (empty($aktif_list)): ?>
            <tr><td colspan="6" class="no-data">Tidak ada kendaraan yang sedang parkir.</td></tr>
        <?php else: ?>
        <?php foreach ($aktif_list as $i => $t): ?>
        <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($t['plat_nomor']) ?></strong></td>
            <td><?= ucfirst($t['jenis_kendaraan']) ?></td>
            <td><?= date('d/m H:i', strtotime($t['waktu_masuk'])) ?></td>
            <td><?= htmlspecialchars($t['nama_area'] ?? '-') ?></td>
            <td>
                <a href="?keluar=<?= $t['id_parkir'] ?>" class="btn btn-warning btn-sm"
                   onclick="return confirm('Proses kendaraan <?= $t['plat_nomor'] ?> keluar?')">
                   🚪 Keluar
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
