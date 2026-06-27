<?php

session_start();

/* Koneksi Database */
$host = "localhost";
$user = "root";
$pass = "";
$db   = "kompensasi_mahasiswa";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$conn->set_charset("utf8");

/* Buat tabel pesan jika belum ada (Auto-migrate untuk fitur chat) */
$conn->query("CREATE TABLE IF NOT EXISTS pesan (
    id_pesan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengirim INT NOT NULL,
    tipe_pengirim ENUM('admin', 'mahasiswa') NOT NULL,
    id_penerima INT NOT NULL,
    tipe_penerima ENUM('admin', 'mahasiswa') NOT NULL,
    pesan TEXT NOT NULL,
    waktu_kirim DATETIME DEFAULT CURRENT_TIMESTAMP,
    status_baca TINYINT(1) DEFAULT 0
)");

/* Auto-migrate untuk tabel notifikasi */
$conn->query("CREATE TABLE IF NOT EXISTS notifikasi (
    id_notif INT AUTO_INCREMENT PRIMARY KEY,
    id_penerima INT NOT NULL,
    tipe_penerima ENUM('admin', 'mahasiswa') NOT NULL,
    pesan TEXT NOT NULL,
    tautan VARCHAR(255),
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

/* Auto-migrate untuk tabel pengumuman */
$conn->query("CREATE TABLE IF NOT EXISTS pengumuman (
    id_pengumuman INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    isi TEXT NOT NULL,
    id_admin INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

/* Fungsi Login Admin */
function isLoggedInAdmin() {
    return isset($_SESSION['admin_id']);
}

/* Fungsi Login Mahasiswa */
function isLoggedInMahasiswa() {
    return isset($_SESSION['mahasiswa_id']);
}

/* Redirect */
function redirect($url) {
    header("Location: $url");
    exit;
}

/* Sanitasi Input */
function sanitize($data) {
    global $conn;
    return $conn->real_escape_string(trim($data));
}
