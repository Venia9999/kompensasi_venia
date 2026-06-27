<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('../mahasiswa/login.php');

// Stats
$total_mhs   = $conn->query("SELECT COUNT(*) as c FROM mahasiswa")->fetch_assoc()['c'];
$total_jam   = $conn->query("SELECT SUM(jam_selesai) as s FROM kompensasi")->fetch_assoc()['s'] ?? 0;
$menunggu    = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='Menunggu'")->fetch_assoc()['c'];
$disetujui   = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='Disetujui'")->fetch_assoc()['c'];
$ditolak     = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='Ditolak'")->fetch_assoc()['c'];
$total_peng  = $conn->query("SELECT COUNT(*) as c FROM pengajuan")->fetch_assoc()['c'];

// Recent pengajuan
$recent = $conn->query("
    SELECT p.*, m.nama, m.nim, m.prodi
    FROM pengajuan p
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    ORDER BY p.id_pengajuan DESC LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --navy:#1A2B4A; --blue:#2E5BA8; --blue-light:#4A7FD4;
            --gold:#E8A020; --gold-light:#F5C460;
            --bg:#F0F4FA; --white:#FFFFFF; --text:#1A2B4A;
            --muted:#6B7A99; --border:#D8E2F0;
            --success:#16A34A; --danger:#DC2626; --warn:#D97706;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar {
            width: 260px; min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 50;
            background: var(--navy); display: flex; flex-direction: column;
            transition: transform .3s;
        }
        .sidebar-brand {
            padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,.08);
            display: flex; align-items: center; gap: 12px;
        }
        .sidebar-logo {
            width: 42px; height: 42px; border-radius: 10px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; font-weight: 800; color: var(--navy); flex-shrink: 0;
        }
        .sidebar-brand .title { color: #fff; font-size: 16px; font-weight: 700; }
        .sidebar-brand .sub   { color: #94A9C9; font-size: 11px; }
        .sidebar-nav { flex: 1; padding: 20px 12px; display: flex; flex-direction: column; gap: 4px; }
        .nav-label { color: #4A6090; font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: 12px 10px 6px; }
        .nav-item {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: 10px;
            color: #94A9C9; text-decoration: none; font-size: 14px; font-weight: 500;
            transition: all .2s; position: relative;
        }
        .nav-item:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-item.active { background: var(--blue); color: #fff; }
        .nav-item i { width: 18px; text-align: center; font-size: 14px; }
        .badge-nav {
            margin-left: auto; background: var(--gold); color: var(--navy);
            font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 100px;
        }
        .sidebar-footer {
            padding: 16px 20px; border-top: 1px solid rgba(255,255,255,.08);
        }
        .admin-info { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .admin-avatar {
            width: 38px; height: 38px; border-radius: 50%;
            background: linear-gradient(135deg, var(--blue), var(--blue-light));
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 14px; font-weight: 700; flex-shrink: 0;
        }
        .admin-name { color: #fff; font-size: 14px; font-weight: 600; }
        .admin-role { color: #94A9C9; font-size: 12px; }
        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            width: 100%; padding: 10px 14px;
            background: rgba(220,38,38,.15); color: #F87171;
            border: 1px solid rgba(220,38,38,.3); border-radius: 8px;
            font-family: inherit; font-size: 14px; font-weight: 600;
            cursor: pointer; text-decoration: none; transition: all .2s;
        }
        .btn-logout:hover { background: rgba(220,38,38,.25); }

        /* MAIN */
        .main { margin-left: 260px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar {
            background: var(--white); border-bottom: 1px solid var(--border);
            padding: 0 32px; height: 68px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 40;
        }
        .topbar-left h1 { font-size: 18px; font-weight: 700; color: var(--navy); }
        .topbar-left p  { font-size: 13px; color: var(--muted); }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-date {
            background: var(--bg); border: 1px solid var(--border);
            padding: 8px 14px; border-radius: 8px; font-size: 13px; color: var(--muted);
            display: flex; align-items: center; gap: 6px;
        }
        .notif-btn {
            width: 38px; height: 38px; border-radius: 50%;
            background: var(--bg); border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            color: var(--muted); cursor: pointer; position: relative;
        }
        .notif-dot {
            position: absolute; top: 6px; right: 6px;
            width: 8px; height: 8px; border-radius: 50%;
            background: var(--danger); border: 2px solid var(--white);
        }

        /* CONTENT */
        .content { padding: 28px 32px; flex: 1; }

        /* STATS CARDS */
        .stats-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px; margin-bottom: 28px; }
        .stat-card {
            background: var(--white); border: 1px solid var(--border);
            border-radius: 14px; padding: 20px;
            display: flex; align-items: center; gap: 14px;
        }
        .stat-card-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; flex-shrink: 0;
        }
        .si-blue  { background: rgba(46,91,168,.1);  color: var(--blue); }
        .si-gold  { background: rgba(232,160,32,.1); color: var(--gold); }
        .si-green { background: rgba(22,163,74,.1);  color: var(--success); }
        .si-red   { background: rgba(220,38,38,.1);  color: var(--danger); }
        .si-warn  { background: rgba(217,119,6,.1);  color: var(--warn); }
        .stat-card-val { font-size: 24px; font-weight: 800; color: var(--navy); }
        .stat-card-label { font-size: 12px; color: var(--muted); font-weight: 500; }

        /* TABLE */
        .card {
            background: var(--white); border: 1px solid var(--border);
            border-radius: 16px; overflow: hidden;
        }
        .card-header {
            padding: 20px 24px; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .card-header h2 { font-size: 16px; font-weight: 700; color: var(--navy); }
        .card-header p  { font-size: 13px; color: var(--muted); }
        .btn-sm {
            padding: 8px 16px; border-radius: 8px; font-family: inherit;
            font-size: 13px; font-weight: 600; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
            border: none; transition: all .2s;
        }
        .btn-blue  { background: var(--blue); color: var(--white); }
        .btn-blue:hover { background: var(--navy); }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: var(--bg); padding: 12px 16px;
            font-size: 12px; font-weight: 700; color: var(--muted);
            text-align: left; text-transform: uppercase; letter-spacing: .5px;
        }
        tbody td { padding: 14px 16px; border-bottom: 1px solid var(--border); font-size: 14px; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(240,244,250,.5); }
        .badge {
            display: inline-flex; align-items: center; gap: 4px;
            font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 100px;
        }
        .b-warn    { background: rgba(217,119,6,.1);  color: var(--warn); }
        .b-success { background: rgba(22,163,74,.1);  color: var(--success); }
        .b-danger  { background: rgba(220,38,38,.1);  color: var(--danger); }
        .mhs-info  { display: flex; flex-direction: column; }
        .mhs-name  { font-weight: 700; color: var(--navy); }
        .mhs-nim   { font-size: 12px; color: var(--muted); }
        .action-btns { display: flex; gap: 6px; }
        .btn-xs {
            padding: 5px 12px; border-radius: 6px; font-family: inherit;
            font-size: 12px; font-weight: 600; cursor: pointer;
            border: none; transition: all .2s; text-decoration: none;
        }
        .bx-green { background: rgba(22,163,74,.1); color: var(--success); }
        .bx-green:hover { background: var(--success); color: var(--white); }
        .bx-red   { background: rgba(220,38,38,.1); color: var(--danger); }
        .bx-red:hover { background: var(--danger); color: var(--white); }
        .bx-blue  { background: rgba(46,91,168,.1); color: var(--blue); }
        .bx-blue:hover { background: var(--blue); color: var(--white); }

        .empty-state { text-align: center; padding: 48px; color: var(--muted); }
        .empty-state i { font-size: 48px; margin-bottom: 12px; display: block; opacity: .3; }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">S</div>
        <div><div class="title">SIKOMA</div><div class="sub">Admin Panel</div></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu Utama</div>
        <a href="dashboard.php" class="nav-item active"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item">
            <i class="fa fa-file-alt"></i> Pengajuan
            <?php if ($menunggu > 0): ?><span class="badge-nav"><?= $menunggu ?></span><?php endif; ?>
        </a>
        <a href="mahasiswa.php" class="nav-item"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Mahasiswa</a>
        <div class="nav-label">Data Master</div>`n        <a href="kategori.php" class="nav-item"><i class="fa fa-tags"></i> Kategori Kegiatan</a>`n        <a href="matkul.php" class="nav-item"><i class="fa fa-book"></i> Mata Kuliah</a>
        <a href="verifikasi.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Verifikasi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_nama'], 0, 1)) ?></div>
            <div>
                <div class="admin-name"><?= htmlspecialchars($_SESSION['admin_nama']) ?></div>
                <div class="admin-role">Administrator</div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Dashboard</h1>
            <p>Selamat datang, <?= htmlspecialchars($_SESSION['admin_nama']) ?>!</p>
        </div>
        <div class="topbar-right">
            <div class="topbar-date"><i class="fa fa-calendar"></i><?= date('d F Y') ?></div>
            <div class="notif-btn"><i class="fa fa-bell"></i><?php if ($menunggu > 0): ?><span class="notif-dot"></span><?php endif; ?></div>
        </div>
    </div>

    <div class="content">
        <!-- STAT CARDS -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-card-icon si-blue"><i class="fa fa-users"></i></div>
                <div><div class="stat-card-val"><?= $total_mhs ?></div><div class="stat-card-label">Total Mahasiswa</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon si-gold"><i class="fa fa-clock"></i></div>
                <div><div class="stat-card-val"><?= number_format($total_jam) ?></div><div class="stat-card-label">Jam Terselesaikan</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon si-warn"><i class="fa fa-hourglass-half"></i></div>
                <div><div class="stat-card-val"><?= $menunggu ?></div><div class="stat-card-label">Menunggu Review</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon si-green"><i class="fa fa-check-circle"></i></div>
                <div><div class="stat-card-val"><?= $disetujui ?></div><div class="stat-card-label">Disetujui</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-card-icon si-red"><i class="fa fa-times-circle"></i></div>
                <div><div class="stat-card-val"><?= $ditolak ?></div><div class="stat-card-label">Ditolak</div></div>
            </div>
        </div>

        <!-- RECENT PENGAJUAN -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h2>Pengajuan Terbaru</h2>
                    <p>Daftar pengajuan kompensasi yang masuk</p>
                </div>
                <a href="pengajuan.php" class="btn-sm btn-blue"><i class="fa fa-list"></i> Lihat Semua</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Mahasiswa</th>
                        <th>Kegiatan</th>
                        <th>Jam</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recent->num_rows > 0): $no = 1; while ($r = $recent->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <div class="mhs-info">
                            <span class="mhs-name"><?= htmlspecialchars($r['nama']) ?></span>
                            <span class="mhs-nim"><?= $r['nim'] ?> &bull; <?= htmlspecialchars($r['prodi']) ?></span>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($r['kegiatan']) ?></td>
                    <td><strong><?= $r['jumlah_jam'] ?> jam</strong></td>
                    <td><?= $r['tanggal_pengajuan'] ? date('d/m/Y', strtotime($r['tanggal_pengajuan'])) : '-' ?></td>
                    <td>
                        <?php if ($r['status'] === 'Menunggu'): ?>
                            <span class="badge b-warn"><i class="fa fa-clock"></i> Menunggu</span>
                        <?php elseif ($r['status'] === 'Disetujui'): ?>
                            <span class="badge b-success"><i class="fa fa-check"></i> Disetujui</span>
                        <?php else: ?>
                            <span class="badge b-danger"><i class="fa fa-times"></i> Ditolak</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="action-btns">
                            <a href="pengajuan.php?detail=<?= $r['id_pengajuan'] ?>" class="btn-xs bx-blue"><i class="fa fa-eye"></i></a>
                            <?php if ($r['status'] === 'Menunggu'): ?>
                            <a href="verif_action.php?id=<?= $r['id_pengajuan'] ?>&action=setujui" class="btn-xs bx-green" onclick="return confirm('Setujui pengajuan ini?')"><i class="fa fa-check"></i></a>
                            <a href="verif_action.php?id=<?= $r['id_pengajuan'] ?>&action=tolak" class="btn-xs bx-red" onclick="return confirm('Tolak pengajuan ini?')"><i class="fa fa-times"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="7">
                    <div class="empty-state"><i class="fa fa-inbox"></i>Belum ada pengajuan</div>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>