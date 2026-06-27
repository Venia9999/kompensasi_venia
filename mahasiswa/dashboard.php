<?php
require_once '../config/koneksi.php';
if (!isLoggedInMahasiswa()) redirect('login.php');

$id = $_SESSION['mahasiswa_id'];

// Data mahasiswa
$mhs = $conn->query("SELECT * FROM mahasiswa WHERE id_mahasiswa = $id")->fetch_assoc();

// Data kompensasi
$komp = $conn->query("SELECT * FROM kompensasi WHERE id_mahasiswa = $id")->fetch_assoc();
if (!$komp) {
    $conn->query("INSERT INTO kompensasi (id_mahasiswa, total_jam, jam_selesai, sisa_jam) VALUES ($id, 120, 0, 120)");
    $komp = ['total_jam' => 120, 'jam_selesai' => 0, 'sisa_jam' => 120];
}

$pct = $komp['total_jam'] > 0 ? min(100, round(($komp['jam_selesai'] / $komp['total_jam']) * 100)) : 0;

// Statistik pengajuan
$total_peng   = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE id_mahasiswa=$id")->fetch_assoc()['c'];
$menunggu     = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE id_mahasiswa=$id AND status='Menunggu'")->fetch_assoc()['c'];
$disetujui    = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE id_mahasiswa=$id AND status='Disetujui'")->fetch_assoc()['c'];
$ditolak      = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE id_mahasiswa=$id AND status='Ditolak'")->fetch_assoc()['c'];

// Pengajuan terbaru
$recent = $conn->query("SELECT * FROM pengajuan WHERE id_mahasiswa=$id ORDER BY id_pengajuan DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard - SIKOMA Mahasiswa</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --navy: #1A2B4A; --blue: #2E5BA8; --blue-light: #4A7FD4;
            --gold: #E8A020; --gold-light: #F5C460;
            --bg: #F0F4FA; --white: #fff; --text: #1A2B4A;
            --muted: #6B7A99; --border: #D8E2F0;
            --success: #16A34A; --danger: #DC2626; --warn: #D97706;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: 260px; min-height: 100vh; position: fixed; top: 0; left: 0; z-index: 50; background: var(--navy); display: flex; flex-direction: column; }
        .sidebar-brand { padding: 24px 20px; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; align-items: center; gap: 12px; }
        .sidebar-logo { width: 42px; height: 42px; border-radius: 10px; background: linear-gradient(135deg, var(--gold), var(--gold-light)); display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 800; color: var(--navy); flex-shrink: 0; }
        .sidebar-brand .title { color: #fff; font-size: 16px; font-weight: 700; }
        .sidebar-brand .sub { color: #94A9C9; font-size: 11px; }
        .sidebar-nav { flex: 1; padding: 20px 12px; display: flex; flex-direction: column; gap: 4px; }
        .nav-label { color: #4A6090; font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: 12px 10px 6px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 10px; color: #94A9C9; text-decoration: none; font-size: 14px; font-weight: 500; transition: all .2s; }
        .nav-item:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-item.active { background: var(--blue); color: #fff; }
        .nav-item i { width: 18px; text-align: center; }
        .sidebar-footer { padding: 16px 20px; border-top: 1px solid rgba(255,255,255,.08); }
        .mhs-info { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .mhs-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--gold), var(--gold-light)); display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 800; color: var(--navy); flex-shrink: 0; }
        .mhs-name { color: #fff; font-size: 13px; font-weight: 700; }
        .mhs-nim  { color: #94A9C9; font-size: 11px; }
        .btn-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 10px 14px; background: rgba(220,38,38,.15); color: #F87171; border: 1px solid rgba(220,38,38,.3); border-radius: 8px; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .2s; }
        .btn-logout:hover { background: rgba(220,38,38,.25); }

        /* MAIN */
        .main { margin-left: 260px; flex: 1; display: flex; flex-direction: column; }
        .topbar { background: var(--white); border-bottom: 1px solid var(--border); padding: 0 32px; height: 68px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 40; }
        .topbar-left h1 { font-size: 18px; font-weight: 700; color: var(--navy); }
        .topbar-left p  { font-size: 13px; color: var(--muted); }
        .topbar-right { display: flex; align-items: center; gap: 12px; }
        .topbar-date { background: var(--bg); border: 1px solid var(--border); padding: 8px 14px; border-radius: 8px; font-size: 13px; color: var(--muted); display: flex; align-items: center; gap: 6px; }
        .btn-ajukan { background: var(--blue); color: var(--white); padding: 9px 18px; border-radius: 9px; font-family: inherit; font-size: 14px; font-weight: 700; border: none; cursor: pointer; text-decoration: none; display: flex; align-items: center; gap: 6px; transition: all .2s; }
        .btn-ajukan:hover { background: var(--navy); }
        .content { padding: 28px 32px; flex: 1; }

        /* HERO KOMPENSASI CARD */
        .hero-card {
            background: linear-gradient(135deg, var(--navy) 0%, #1B3464 100%);
            border-radius: 20px; padding: 32px;
            display: grid; grid-template-columns: 1fr auto;
            gap: 32px; align-items: center;
            margin-bottom: 24px;
            position: relative; overflow: hidden;
        }
        .hero-card::before {
            content: '';
            position: absolute; top: -60px; right: -60px;
            width: 200px; height: 200px; border-radius: 50%;
            background: rgba(46,91,168,.3);
        }
        .hero-card::after {
            content: '';
            position: absolute; bottom: -40px; left: 200px;
            width: 150px; height: 150px; border-radius: 50%;
            background: rgba(232,160,32,.1);
        }
        .hero-left { position: relative; z-index: 1; }
        .hero-greeting { color: #94A9C9; font-size: 14px; margin-bottom: 6px; }
        .hero-name { color: #fff; font-size: 26px; font-weight: 800; margin-bottom: 16px; }
        .hero-badges { display: flex; gap: 8px; flex-wrap: wrap; }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 100px;
            font-size: 12px; font-weight: 600; border: 1px solid;
        }
        .hb-blue  { background: rgba(46,91,168,.3);  border-color: rgba(100,149,237,.4); color: #7EB3FF; }
        .hb-gold  { background: rgba(232,160,32,.2); border-color: rgba(232,160,32,.4);  color: var(--gold); }
        .hero-right { text-align: center; position: relative; z-index: 1; }
        .circle-progress { position: relative; width: 140px; height: 140px; margin: 0 auto 12px; }
        .circle-progress svg { transform: rotate(-90deg); }
        .circle-bg   { fill: none; stroke: rgba(255,255,255,.1); stroke-width: 10; }
        .circle-fill { fill: none; stroke: url(#grad); stroke-width: 10; stroke-linecap: round; transition: stroke-dashoffset 1s ease; }
        .circle-text { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .circle-pct  { color: #fff; font-size: 28px; font-weight: 800; line-height: 1; }
        .circle-lbl  { color: #94A9C9; font-size: 11px; font-weight: 600; margin-top: 2px; }
        .hero-jam-info { color: #94A9C9; font-size: 13px; }
        .hero-jam-info strong { color: #fff; }

        /* STAT CARDS */
        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--white); border: 1px solid var(--border); border-radius: 14px; padding: 20px; display: flex; align-items: center; gap: 14px; }
        .stat-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .si-blue  { background: rgba(46,91,168,.1);  color: var(--blue); }
        .si-warn  { background: rgba(217,119,6,.1);  color: var(--warn); }
        .si-green { background: rgba(22,163,74,.1);  color: var(--success); }
        .si-red   { background: rgba(220,38,38,.1);  color: var(--danger); }
        .stat-val   { font-size: 24px; font-weight: 800; color: var(--navy); }
        .stat-label { font-size: 12px; color: var(--muted); }

        /* TABLE */
        .card { background: var(--white); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        .card-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .card-header h2 { font-size: 16px; font-weight: 700; color: var(--navy); }
        .card-header p  { font-size: 13px; color: var(--muted); }
        .btn-sm { padding: 8px 16px; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; border: none; transition: all .2s; }
        .btn-blue { background: var(--blue); color: var(--white); }
        .btn-blue:hover { background: var(--navy); }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--bg); padding: 12px 16px; font-size: 12px; font-weight: 700; color: var(--muted); text-align: left; text-transform: uppercase; letter-spacing: .5px; }
        tbody td { padding: 14px 16px; border-bottom: 1px solid var(--border); font-size: 14px; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(240,244,250,.5); }
        .badge { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 100px; }
        .b-warn    { background: rgba(217,119,6,.1);  color: var(--warn); }
        .b-success { background: rgba(22,163,74,.1);  color: var(--success); }
        .b-danger  { background: rgba(220,38,38,.1);  color: var(--danger); }
        .empty-state { text-align: center; padding: 48px; color: var(--muted); }
        .empty-state i { font-size: 40px; display: block; margin-bottom: 12px; opacity: .3; }
        .empty-state a { color: var(--blue); font-weight: 700; text-decoration: none; }

        /* STATUS INFO CARD */
        .status-info {
            background: linear-gradient(135deg, rgba(232,160,32,.08), rgba(232,160,32,.03));
            border: 1px solid rgba(232,160,32,.3);
            border-radius: 14px; padding: 18px 20px;
            display: flex; align-items: center; gap: 16px;
            margin-bottom: 24px;
        }
        .status-info i { color: var(--gold); font-size: 22px; flex-shrink: 0; }
        .status-info p { font-size: 13px; color: var(--text); line-height: 1.6; }
        .status-info strong { color: var(--navy); }
    
        .notif-wrap { position:relative; margin-left:auto; display:flex; align-items:center; }
        .btn-notif { background:var(--bg); border:1px solid var(--border); width:40px; height:40px; border-radius:10px; color:var(--navy); font-size:16px; cursor:pointer; position:relative; display:flex; align-items:center; justify-content:center; transition:all .2s; }
        .btn-notif:hover { background:var(--white); border-color:var(--blue); color:var(--blue); }
        .notif-badge { position:absolute; top:-5px; right:-5px; background:var(--danger); color:#fff; font-size:10px; font-weight:800; width:18px; height:18px; border-radius:50%; display:flex; align-items:center; justify-content:center; border:2px solid var(--white); }
        .notif-dropdown { position:absolute; top:50px; right:0; background:var(--white); border:1px solid var(--border); border-radius:12px; width:300px; box-shadow:0 10px 25px rgba(0,0,0,.05); display:none; flex-direction:column; z-index:100; overflow:hidden; }
        .notif-dropdown.show { display:flex; }
        .nd-header { padding:14px 18px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
        .nd-header h4 { font-size:14px; font-weight:800; color:var(--navy); margin:0; }
        .nd-header a { font-size:11px; color:var(--blue); font-weight:600; text-decoration:none; }
        .nd-body { max-height:300px; overflow-y:auto; }
        .nd-item { padding:14px 18px; border-bottom:1px solid var(--border); display:flex; gap:12px; align-items:flex-start; text-decoration:none; color:inherit; }
        .nd-item:hover { background:var(--bg); }
        .nd-item.unread { background:rgba(46,91,168,.05); }
        .nd-icon { width:32px; height:32px; border-radius:50%; background:var(--blue); color:#fff; display:flex; align-items:center; justify-content:center; font-size:12px; flex-shrink:0; }
        .nd-text { font-size:12px; color:var(--text); line-height:1.5; }
        .nd-time { font-size:10px; color:var(--muted); margin-top:4px; display:block; }
        .nd-empty { padding:30px; text-align:center; color:var(--muted); font-size:13px; }
</style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">S</div>
        <div><div class="title">SIKOMA</div><div class="sub">Portal Mahasiswa</div></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu</div>
        <a href="dashboard.php" class="nav-item active"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item"><i class="fa fa-paper-plane"></i> Ajukan Kegiatan</a>
        <a href="riwayat.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Pengajuan</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Admin</a>
        <div class="nav-label">Akun</div>
        <a href="profil.php" class="nav-item"><i class="fa fa-user"></i> Profil Saya</a>
    </nav>
    <div class="sidebar-footer">
        <div class="mhs-info">
            <?php if (!empty($mhs['foto']) && file_exists("../uploads/profil/".$mhs['foto'])): ?>
                <img src="../uploads/profil/<?= $mhs['foto'] ?>" class="mhs-avatar" style="object-fit:cover;">
            <?php else: ?>
                <div class="mhs-avatar"><?= strtoupper(substr($mhs['nama'], 0, 1)) ?></div>
            <?php endif; ?>
            <div>
                <div class="mhs-name"><?= htmlspecialchars($mhs['nama']) ?></div>
                <div class="mhs-nim"><?= $mhs['nim'] ?></div>
            </div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Dashboard</h1>
            <p><?= htmlspecialchars($mhs['prodi']) ?> &bull; Semester <?= $mhs['semester'] ?></p>
        </div>
        <div class="topbar-right">
            <div class="topbar-date"><i class="fa fa-calendar"></i><?= date('d F Y') ?></div>
            <?php if ($komp['sisa_jam'] <= 0 && $komp['jam_selesai'] >= $komp['total_jam']): ?>
            <a href="cetak_surat.php" target="_blank" class="btn-ajukan" style="background:var(--success);"><i class="fa fa-print"></i> Cetak Surat Lunas</a>
            <?php endif; ?>
            <a href="pengajuan.php" class="btn-ajukan"><i class="fa fa-plus"></i> Ajukan Kompensasi</a>
        </div>
    </div>

    <div class="content">

        <!-- INFO PENGUMUMAN -->
        <?php if ($menunggu > 0): ?>
        <div class="status-info">
            <i class="fa fa-info-circle"></i>
            <p>Kamu memiliki <strong><?= $menunggu ?> pengajuan</strong> yang sedang menunggu verifikasi dari admin. Pantau statusnya di <a href="riwayat.php" style="color:var(--gold);font-weight:700;">Riwayat Pengajuan</a>.</p>
        </div>
        <?php endif; ?>

        <!-- HERO PROGRESS CARD -->
        <div class="hero-card">
            <div class="hero-left">
                <div class="hero-greeting">Halo, selamat datang kembali 👋</div>
                <div class="hero-name"><?= htmlspecialchars($mhs['nama']) ?></div>
                <div class="hero-badges">
                    <span class="hero-badge hb-blue"><i class="fa fa-graduation-cap"></i><?= htmlspecialchars($mhs['prodi']) ?></span>
                    <span class="hero-badge hb-gold"><i class="fa fa-calendar"></i>Semester <?= $mhs['semester'] ?></span>
                    <span class="hero-badge hb-blue"><i class="fa fa-id-card"></i><?= $mhs['nim'] ?></span>
                </div>
            </div>
            <div class="hero-right">
                <div class="circle-progress">
                    <svg width="140" height="140" viewBox="0 0 140 140">
                        <defs>
                            <linearGradient id="grad" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" style="stop-color:#2E5BA8"/>
                                <stop offset="100%" style="stop-color:#E8A020"/>
                            </linearGradient>
                        </defs>
                        <circle class="circle-bg" cx="70" cy="70" r="60"/>
                        <?php
                            $circumference = 2 * M_PI * 60;
                            $offset = $circumference * (1 - $pct / 100);
                        ?>
                        <circle class="circle-fill" cx="70" cy="70" r="60"
                            stroke-dasharray="<?= $circumference ?>"
                            stroke-dashoffset="<?= $offset ?>"/>
                    </svg>
                    <div class="circle-text">
                        <div class="circle-pct"><?= $pct ?>%</div>
                        <div class="circle-lbl">Selesai</div>
                    </div>
                </div>
                <div class="hero-jam-info">
                    <strong><?= $komp['jam_selesai'] ?></strong> / <?= $komp['total_jam'] ?> jam &bull; Sisa <strong><?= $komp['sisa_jam'] ?> jam</strong>
                </div>
            </div>
        </div>

        <!-- STAT CARDS -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon si-blue"><i class="fa fa-file-alt"></i></div>
                <div><div class="stat-val"><?= $total_peng ?></div><div class="stat-label">Total Pengajuan</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-warn"><i class="fa fa-hourglass-half"></i></div>
                <div><div class="stat-val"><?= $menunggu ?></div><div class="stat-label">Menunggu Review</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-green"><i class="fa fa-check-circle"></i></div>
                <div><div class="stat-val"><?= $disetujui ?></div><div class="stat-label">Disetujui</div></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-red"><i class="fa fa-times-circle"></i></div>
                <div><div class="stat-val"><?= $ditolak ?></div><div class="stat-label">Ditolak</div></div>
            </div>
        </div>

        <!-- RECENT -->
        <div class="card">
            <div class="card-header">
                <div>
                    <h2>Pengajuan Terbaru</h2>
                    <p>5 pengajuan terakhir kamu</p>
                </div>
                <a href="riwayat.php" class="btn-sm btn-blue"><i class="fa fa-list"></i> Lihat Semua</a>
            </div>
            <table>
                <thead>
                    <tr><th>#</th><th>Kegiatan</th><th>Jumlah Jam</th><th>Tanggal</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php if ($recent && $recent->num_rows > 0): $no=1; while ($r=$recent->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($r['kegiatan']) ?></td>
                    <td><strong><?= $r['jumlah_jam'] ?> jam</strong></td>
                    <td><?= $r['tanggal_pengajuan'] ? date('d/m/Y', strtotime($r['tanggal_pengajuan'])) : '-' ?></td>
                    <td>
                        <?php if ($r['status']==='Menunggu'): ?><span class="badge b-warn"><i class="fa fa-clock"></i> Menunggu</span>
                        <?php elseif ($r['status']==='Disetujui'): ?><span class="badge b-success"><i class="fa fa-check"></i> Disetujui</span>
                        <?php else: ?><span class="badge b-danger"><i class="fa fa-times"></i> Ditolak</span><?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="5">
                    <div class="empty-state">
                        <i class="fa fa-inbox"></i>
                        Belum ada pengajuan. <a href="pengajuan.php">Ajukan sekarang →</a>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

</body>
</html>