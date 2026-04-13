<?php
session_start();
require_once 'config/koneksi.php';
require_once 'includes/functions.php';

if (isset($_SESSION['id_user'])) {
    logAktivitas($_SESSION['id_user'], "Logout dari sistem");
    session_destroy();
}

header("Location: index.php?logout=1");
exit();
