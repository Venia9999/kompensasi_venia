<?php
require_once '../config/koneksi.php';
if (!isLoggedInMahasiswa()) redirect('login.php');

$id = $_SESSION['mahasiswa_id'];
$conn->query("UPDATE notifikasi SET is_read=1 WHERE id_mahasiswa=$id");
$ref = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
header("Location: $ref");
exit;
?>
