<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('login.php');

$list = $conn->query("
    SELECT v.*, p.kegiatan, p.jumlah_jam, p.status,
           m.nama, m.nim, a.nama_admin
    FROM verifikasi v
    JOIN pengajuan p ON v.id_pengajuan = p.id_pengajuan
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    JOIN admin a ON v.id_admin = a.id_admin
    ORDER BY v.tanggal_verifikasi DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Riwayat Verifikasi - SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--navy:#1A2B4A;--blue:#2E5BA8;--blue-light:#4A7FD4;--gold:#E8A020;--gold-light:#F5C460;--bg:#F0F4FA;--white:#FFFFFF;--text:#1A2B4A;--muted:#6B7A99;--border:#D8E2F0;--success:#16A34A;--danger:#DC2626;--warn:#D97706}
        body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}
        .sidebar{width:260px;min-height:100vh;position:fixed;top:0;left:0;z-index:50;background:var(--navy);display:flex;flex-direction:column}
        .sidebar-brand{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.08);display:flex;align-items:center;gap:12px}
        .sidebar-logo{width:42px;height:42px;border-radius:10px;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:800;color:var(--navy);flex-shrink:0}
        .sidebar-brand .title{color:#fff;font-size:16px;font-weight:700}.sidebar-brand .sub{color:#94A9C9;font-size:11px}
        .sidebar-nav{flex:1;padding:20px 12px;display:flex;flex-direction:column;gap:4px}
        .nav-label{color:#4A6090;font-size:11px;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;padding:12px 10px 6px}
        .nav-item{display:flex;align-items:center;gap:12px;padding:11px 14px;border-radius:10px;color:#94A9C9;text-decoration:none;font-size:14px;font-weight:500;transition:all .2s}
        .nav-item:hover{background:rgba(255,255,255,.07);color:#fff}.nav-item.active{background:var(--blue);color:#fff}.nav-item i{width:18px;text-align:center}
        .sidebar-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,.08)}
        .admin-info{display:flex;align-items:center;gap:10px;margin-bottom:12px}
        .admin-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--blue-light));display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;font-weight:700}
        .admin-name{color:#fff;font-size:14px;font-weight:600}.admin-role{color:#94A9C9;font-size:12px}
        .btn-logout{display:flex;align-items:center;gap:8px;width:100%;padding:10px 14px;background:rgba(220,38,38,.15);color:#F87171;border:1px solid rgba(220,38,38,.3);border-radius:8px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .2s}
        .btn-logout:hover{background:rgba(220,38,38,.25)}
        .main{margin-left:260px;flex:1}
        .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:0 32px;height:68px;display:flex;align-items:center;justify-content:space-between}
        .topbar h1{font-size:18px;font-weight:700}.topbar p{font-size:13px;color:var(--muted)}
        .content{padding:28px 32px}
        .card{background:var(--white);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        table{width:100%;border-collapse:collapse}
        thead th{background:var(--bg);padding:12px 16px;font-size:12px;font-weight:700;color:var(--muted);text-align:left;text-transform:uppercase;letter-spacing:.5px}
        tbody td{padding:14px 16px;border-bottom:1px solid var(--border);font-size:14px;vertical-align:middle}
        tbody tr:last-child td{border-bottom:none}
        tbody tr:hover{background:rgba(240,244,250,.5)}
        .badge{display:inline-flex;align-items:center;gap:4px;font-size:12px;font-weight:600;padding:4px 12px;border-radius:100px}
        .b-success{background:rgba(22,163,74,.1);color:var(--success)}.b-danger{background:rgba(220,38,38,.1);color:var(--danger)}
        .mhs-name{font-weight:700;color:var(--navy)}.mhs-nim{font-size:12px;color:var(--muted)}
        .empty-state{text-align:center;padding:48px;color:var(--muted)}.empty-state i{font-size:48px;margin-bottom:12px;display:block;opacity:.3}
        .catatan{font-size:13px;color:var(--muted);font-style:italic}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-brand"><div class="sidebar-logo">S</div><div><div class="title">SIKOMA</div><div class="sub">Admin Panel</div></div></div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu Utama</div>
        <a href="dashboard.php" class="nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item"><i class="fa fa-file-alt"></i> Pengajuan</a>
        <a href="mahasiswa.php" class="nav-item"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Mahasiswa</a>
        <div class="nav-label">Data Master</div>`n        <a href="kategori.php" class="nav-item"><i class="fa fa-tags"></i> Kategori Kegiatan</a>`n        <a href="matkul.php" class="nav-item"><i class="fa fa-book"></i> Mata Kuliah</a>
        <a href="verifikasi.php" class="nav-item active"><i class="fa fa-history"></i> Riwayat Verifikasi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info"><div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_nama'],0,1)) ?></div><div><div class="admin-name"><?= htmlspecialchars($_SESSION['admin_nama']) ?></div><div class="admin-role">Administrator</div></div></div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>
<div class="main">
    <div class="topbar"><div><h1>Riwayat Verifikasi</h1><p>Log semua verifikasi yang telah dilakukan</p></div></div>
    <div class="content">
        <div class="card">
            <table>
                <thead><tr><th>#</th><th>Mahasiswa</th><th>Kegiatan</th><th>Jam</th><th>Status</th><th>Catatan</th><th>Diverifikasi Oleh</th><th>Tanggal</th></tr></thead>
                <tbody>
                <?php if ($list && $list->num_rows > 0): $no = 1; while ($r = $list->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><div class="mhs-name"><?= htmlspecialchars($r['nama']) ?></div><div class="mhs-nim"><?= $r['nim'] ?></div></td>
                    <td><?= htmlspecialchars($r['kegiatan']) ?></td>
                    <td><?= $r['jumlah_jam'] ?> jam</td>
                    <td><?php if ($r['status']==='Disetujui'): ?><span class="badge b-success"><i class="fa fa-check"></i> Disetujui</span><?php else: ?><span class="badge b-danger"><i class="fa fa-times"></i> Ditolak</span><?php endif; ?></td>
                    <td><span class="catatan"><?= htmlspecialchars($r['catatan'] ?: '-') ?></span></td>
                    <td><?= htmlspecialchars($r['nama_admin']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($r['tanggal_verifikasi'])) ?></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="8"><div class="empty-state"><i class="fa fa-history"></i>Belum ada riwayat verifikasi</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>