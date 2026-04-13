<?php
session_start();
require_once 'config/koneksi.php';
require_once 'includes/functions.php';

if (isset($_SESSION['id_user'])) {
    header("Location: " . $_SESSION['role'] . "/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = bersihkan($_POST['username'] ?? '');
    $password = md5($_POST['password'] ?? '');

    if (empty($username) || empty($_POST['password'])) {
        $error = "Username dan password harus diisi!";
    } else {
        $conn = koneksi();
        $stmt = $conn->prepare("SELECT * FROM tb_ukk_siswa_user WHERE username = ? AND password = ? AND status_aktif = 1 LIMIT 1");
        $stmt->bind_param("ss", $username, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $_SESSION['id_user']     = $user['id_user'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username']    = $user['username'];
            $_SESSION['role']        = $user['role'];

            logAktivitas($user['id_user'], "Login ke sistem");

            header("Location: " . $user['role'] . "/dashboard.php");
            exit();
        } else {
            $error = "Username atau password salah, atau akun tidak aktif!";
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Parkir</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <div class="login-logo">
            <!-- <div class="icon">🚗</div> -->
            <h2>ParkingApp</h2>
            <p>Sistem Manajemen Parkir</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['error']) && $_GET['error'] === 'akses'): ?>
        <div class="alert alert-danger">Anda tidak memiliki akses ke halaman tersebut.</div>
        <?php endif; ?>
        <?php if (isset($_GET['logout'])): ?>
        <div class="alert alert-success">Berhasil logout. Sampai jumpa!</div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control"
                       placeholder="Masukkan username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="padding:11px">🔐 Masuk</button>
        </form>

        <!-- <div style="margin-top:20px; padding:12px; background:#f8f9fa; border-radius:8px; font-size:12px; color:#555;">
            <strong>Demo Login:</strong><br>
            Admin: admin / admin123<br>
            Petugas: petugas / petugas123<br>
            Owner: owner / owner123
        </div> -->
    </div>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
