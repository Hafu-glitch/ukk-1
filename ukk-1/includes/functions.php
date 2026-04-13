<?php

require_once __DIR__ . '/../config/koneksi.php';

function cekLogin() {
    if (!isset($_SESSION['id_user'])) {
        header("Location: " . BASE_URL . "/index.php");
        exit();
    }
}

function cekRole($role_diizinkan = []) {
    cekLogin();
    if (!in_array($_SESSION['role'], $role_diizinkan)) {
        header("Location: " . BASE_URL . "/index.php?error=akses");
        exit();
    }
}

function logAktivitas($id_user, $aktivitas) {
    $conn = koneksi();
    $id_user = (int)$id_user;
    $aktivitas = $conn->real_escape_string($aktivitas);
    $conn->query("INSERT INTO tb_ukk_siswa_log_aktivitas (id_user, aktivitas) VALUES ($id_user, '$aktivitas')");
    $conn->close();
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function hitungDurasi($waktu_masuk, $waktu_keluar) {
    $selisih = strtotime($waktu_keluar) - strtotime($waktu_masuk);
    $jam = ceil($selisih / 3600);
    return max(1, $jam);
}

function hitungBiaya($durasi_jam, $tarif_per_jam) {
    return $durasi_jam * $tarif_per_jam;
}

function bersihkan($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function getTarif() {
    $conn = koneksi();
    $result = $conn->query("SELECT * FROM tb_ukk_siswa_tarif LIMIT 10");
    $tarif = [];
    while ($row = $result->fetch_assoc()) {
        $tarif[] = $row;
    }
    $conn->close();
    return $tarif;
}

function getTarifByJenis($jenis) {
    $conn = koneksi();
    $jenis = $conn->real_escape_string($jenis);
    $result = $conn->query("SELECT * FROM tb_ukk_siswa_tarif WHERE jenis_kendaraan = '$jenis' LIMIT 1");
    $tarif = $result->fetch_assoc();
    $conn->close();
    return $tarif;
}

function getArea() {
    $conn = koneksi();
    $result = $conn->query("SELECT * FROM tb_ukk_siswa_area_parkir ORDER BY id_area LIMIT 20");
    $area = [];
    while ($row = $result->fetch_assoc()) {
        $area[] = $row;
    }
    $conn->close();
    return $area;
}

define('BASE_URL', '');
