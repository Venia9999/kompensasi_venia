<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('login.php');

$id      = (int)($_GET['id'] ?? 0);
$action  = sanitize($_GET['action'] ?? '');
$catatan = sanitize($_GET['catatan'] ?? '');

if (!$id || !in_array($action, ['setujui', 'tolak'])) {
    redirect('pengajuan.php');
}

$status = $action === 'setujui' ? 'Disetujui' : 'Ditolak';

// Get pengajuan
$pResult = $conn->query("SELECT * FROM pengajuan WHERE id_pengajuan = $id");
if (!$pResult || $pResult->num_rows === 0) redirect('pengajuan.php');
$pengajuan = $pResult->fetch_assoc();

// Update status pengajuan
$conn->query("UPDATE pengajuan SET status = '$status' WHERE id_pengajuan = $id");

// Update kompensasi jika disetujui
if ($action === 'setujui') {
    $mhs_id = $pengajuan['id_mahasiswa'];
    $jam    = $pengajuan['jumlah_jam'];

    // Cek apakah sudah ada record kompensasi
    $kResult = $conn->query("SELECT * FROM kompensasi WHERE id_mahasiswa = $mhs_id");
    if ($kResult && $kResult->num_rows > 0) {
        $k = $kResult->fetch_assoc();
        $jam_selesai = $k['jam_selesai'] + $jam;
        $sisa        = max(0, $k['total_jam'] - $jam_selesai);
        $conn->query("UPDATE kompensasi SET jam_selesai = $jam_selesai, sisa_jam = $sisa WHERE id_mahasiswa = $mhs_id");
    } else {
        $total = 120; // default total jam
        $sisa  = max(0, $total - $jam);
        $conn->query("INSERT INTO kompensasi (id_mahasiswa, total_jam, jam_selesai, sisa_jam) VALUES ($mhs_id, $total, $jam, $sisa)");
    }
}

// Simpan riwayat verifikasi
$admin_id = $_SESSION['admin_id'];
$conn->query("INSERT INTO verifikasi (id_pengajuan, id_admin, catatan) VALUES ($id, $admin_id, '$catatan')");

// Tambah notifikasi ke mahasiswa
$mhs_id_notif = $pengajuan['id_mahasiswa'];
$keg_nama = sanitize($pengajuan['kegiatan']);
if ($action === 'setujui') {
    $pesan = "Hore! Pengajuan kegiatan '$keg_nama' telah disetujui oleh admin.";
} else {
    $pesan = "Maaf, pengajuan '$keg_nama' ditolak. Catatan: " . ($catatan ? $catatan : '-');
}
$conn->query("INSERT INTO notifikasi (id_mahasiswa, pesan) VALUES ($mhs_id_notif, '$pesan')");

redirect('pengajuan.php?status=' . ($action === 'setujui' ? 'Disetujui' : 'Ditolak'));
?>