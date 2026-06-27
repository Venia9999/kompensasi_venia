<?php
require_once '../config/koneksi.php';
if (!isLoggedInMahasiswa()) redirect('login.php');

$id  = $_SESSION['mahasiswa_id'];
$mhs = $conn->query("SELECT * FROM mahasiswa WHERE id_mahasiswa=$id")->fetch_assoc();

$filter = sanitize($_GET['status'] ?? '');
$where  = $filter ? "AND p.status='$filter'" : '';

$list = $conn->query("SELECT p.*, v.catatan, v.tanggal_verifikasi, a.nama_admin
    FROM pengajuan p
    LEFT JOIN verifikasi v ON p.id_pengajuan = v.id_pengajuan
    LEFT JOIN admin a ON v.id_admin = a.id_admin
    WHERE p.id_mahasiswa=$id $where
    ORDER BY p.id_pengajuan DESC");

$counts = [];
foreach (['Menunggu','Disetujui','Ditolak'] as $s) {
    $counts[$s] = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE id_mahasiswa=$id AND status='$s'")->fetch_assoc()['c'];
}
$counts['Semua'] = array_sum($counts);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Riwayat Pengajuan - SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--navy:#1A2B4A;--blue:#2E5BA8;--blue-light:#4A7FD4;--gold:#E8A020;--gold-light:#F5C460;--bg:#F0F4FA;--white:#fff;--text:#1A2B4A;--muted:#6B7A99;--border:#D8E2F0;--success:#16A34A;--danger:#DC2626;--warn:#D97706}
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
        .mhs-info{display:flex;align-items:center;gap:10px;margin-bottom:12px}
        .mhs-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:800;color:var(--navy);flex-shrink:0}
        .mhs-name{color:#fff;font-size:13px;font-weight:700}.mhs-nim{color:#94A9C9;font-size:11px}
        .btn-logout{display:flex;align-items:center;gap:8px;width:100%;padding:10px 14px;background:rgba(220,38,38,.15);color:#F87171;border:1px solid rgba(220,38,38,.3);border-radius:8px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .2s}
        .main{margin-left:260px;flex:1;display:flex;flex-direction:column}
        .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:0 32px;height:68px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:40}
        .topbar h1{font-size:18px;font-weight:700;color:var(--navy)}.topbar p{font-size:13px;color:var(--muted)}
        .btn-ajukan{background:var(--blue);color:var(--white);padding:9px 18px;border-radius:9px;font-family:inherit;font-size:14px;font-weight:700;border:none;cursor:pointer;text-decoration:none;display:flex;align-items:center;gap:6px;transition:all .2s}
        .btn-ajukan:hover{background:var(--navy)}
        .content{padding:28px 32px;flex:1}

        /* Summary cards */
        .summary-row{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px}
        .sum-card{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:18px 20px;display:flex;align-items:center;gap:14px}
        .sum-icon{width:44px;height:44px;border-radius:11px;display:flex;align-items:center;justify-content:center;font-size:17px;flex-shrink:0}
        .si-blue{background:rgba(46,91,168,.1);color:var(--blue)}
        .si-warn{background:rgba(217,119,6,.1);color:var(--warn)}
        .si-green{background:rgba(22,163,74,.1);color:var(--success)}
        .si-red{background:rgba(220,38,38,.1);color:var(--danger)}
        .sum-val{font-size:22px;font-weight:800;color:var(--navy)}.sum-lbl{font-size:12px;color:var(--muted)}

        /* Tabs */
        .filter-tabs{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap}
        .tab{padding:8px 18px;border-radius:9px;border:1.5px solid var(--border);background:var(--white);font-family:inherit;font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;text-decoration:none;display:flex;align-items:center;gap:6px;transition:all .2s}
        .tab:hover{border-color:var(--blue);color:var(--blue)}
        .tab.active{background:var(--blue);border-color:var(--blue);color:var(--white)}
        .tab .cnt{background:rgba(255,255,255,.25);font-size:11px;padding:1px 7px;border-radius:100px}
        .tab:not(.active) .cnt{background:var(--bg);color:var(--muted)}

        /* Timeline cards */
        .timeline{display:flex;flex-direction:column;gap:14px}
        .tl-card{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:20px 24px;display:grid;grid-template-columns:auto 1fr auto;gap:16px;align-items:start;transition:all .2s}
        .tl-card:hover{box-shadow:0 4px 16px rgba(26,43,74,.08);border-color:var(--blue-light)}
        .tl-num{width:36px;height:36px;border-radius:50%;background:var(--bg);border:1.5px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:var(--muted);flex-shrink:0;margin-top:2px}
        .tl-body{}
        .tl-title{font-size:15px;font-weight:700;color:var(--navy);margin-bottom:6px}
        .tl-meta{display:flex;flex-wrap:wrap;gap:14px;font-size:12px;color:var(--muted);margin-bottom:8px}
        .tl-meta span{display:flex;align-items:center;gap:4px}
        .tl-desc{font-size:13px;color:var(--text);background:var(--bg);border-radius:8px;padding:10px 14px;margin-bottom:8px;line-height:1.6}
        .tl-catatan{font-size:13px;color:var(--warn);background:rgba(217,119,6,.06);border:1px solid rgba(217,119,6,.2);border-radius:8px;padding:8px 14px;display:flex;align-items:flex-start;gap:7px}
        .tl-catatan.approved{color:var(--success);background:rgba(22,163,74,.06);border-color:rgba(22,163,74,.2)}
        .tl-right{display:flex;flex-direction:column;align-items:flex-end;gap:8px;flex-shrink:0}
        .badge{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;padding:5px 14px;border-radius:100px}
        .b-warn{background:rgba(217,119,6,.1);color:var(--warn)}
        .b-success{background:rgba(22,163,74,.1);color:var(--success)}
        .b-danger{background:rgba(220,38,38,.1);color:var(--danger)}
        .tl-jam{font-size:18px;font-weight:800;color:var(--navy)}
        .tl-jam small{font-size:11px;color:var(--muted);font-weight:500}

        .empty-state{text-align:center;padding:60px 20px;background:var(--white);border:1px solid var(--border);border-radius:16px}
        .empty-state i{font-size:48px;color:var(--border);display:block;margin-bottom:16px}
        .empty-state h3{font-size:18px;font-weight:700;color:var(--navy);margin-bottom:8px}
        .empty-state p{color:var(--muted);font-size:14px;margin-bottom:20px}
        .btn-primary{background:var(--blue);color:var(--white);padding:11px 22px;border-radius:10px;font-family:inherit;font-size:14px;font-weight:700;border:none;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:8px}
    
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
    <div class="sidebar-brand"><div class="sidebar-logo">S</div><div><div class="title">SIKOMA</div><div class="sub">Portal Mahasiswa</div></div></div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu</div>
        <a href="dashboard.php" class="nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item"><i class="fa fa-paper-plane"></i> Ajukan Kegiatan</a>
        <a href="riwayat.php" class="nav-item active"><i class="fa fa-history"></i> Riwayat Pengajuan</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Admin</a>
        <div class="nav-label">Akun</div>
        <a href="profil.php" class="nav-item"><i class="fa fa-user"></i> Profil Saya</a>
    </nav>
    <div class="sidebar-footer">
        <div class="mhs-info">
            <?php if (!empty($mhs['foto']) && file_exists("../uploads/profil/".$mhs['foto'])): ?>
                <img src="../uploads/profil/<?= $mhs['foto'] ?>" class="mhs-avatar" style="object-fit:cover;">
            <?php else: ?>
                <div class="mhs-avatar"><?= strtoupper(substr($mhs['nama'],0,1)) ?></div>
            <?php endif; ?>
            <div><div class="mhs-name"><?= htmlspecialchars($mhs['nama']) ?></div><div class="mhs-nim"><?= $mhs['nim'] ?></div></div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div><h1>Riwayat Pengajuan</h1><p>Seluruh riwayat pengajuan kompensasi kamu</p></div>
        <a href="pengajuan.php" class="btn-ajukan"><i class="fa fa-plus"></i> Ajukan Baru</a>
    </div>
    <div class="content">
        <!-- Summary -->
        <div class="summary-row">
            <div class="sum-card"><div class="sum-icon si-blue"><i class="fa fa-list"></i></div><div><div class="sum-val"><?= $counts['Semua'] ?></div><div class="sum-lbl">Total Pengajuan</div></div></div>
            <div class="sum-card"><div class="sum-icon si-warn"><i class="fa fa-hourglass-half"></i></div><div><div class="sum-val"><?= $counts['Menunggu'] ?></div><div class="sum-lbl">Menunggu</div></div></div>
            <div class="sum-card"><div class="sum-icon si-green"><i class="fa fa-check-circle"></i></div><div><div class="sum-val"><?= $counts['Disetujui'] ?></div><div class="sum-lbl">Disetujui</div></div></div>
            <div class="sum-card"><div class="sum-icon si-red"><i class="fa fa-times-circle"></i></div><div><div class="sum-val"><?= $counts['Ditolak'] ?></div><div class="sum-lbl">Ditolak</div></div></div>
        </div>

        <!-- Filter -->
        <div class="filter-tabs">
            <a href="riwayat.php" class="tab <?= !$filter?'active':'' ?>">Semua <span class="cnt"><?= $counts['Semua'] ?></span></a>
            <a href="riwayat.php?status=Menunggu" class="tab <?= $filter==='Menunggu'?'active':'' ?>">⏳ Menunggu <span class="cnt"><?= $counts['Menunggu'] ?></span></a>
            <a href="riwayat.php?status=Disetujui" class="tab <?= $filter==='Disetujui'?'active':'' ?>">✅ Disetujui <span class="cnt"><?= $counts['Disetujui'] ?></span></a>
            <a href="riwayat.php?status=Ditolak" class="tab <?= $filter==='Ditolak'?'active':'' ?>">❌ Ditolak <span class="cnt"><?= $counts['Ditolak'] ?></span></a>
        </div>

        <!-- Timeline -->
        <?php if ($list && $list->num_rows > 0): ?>
        <div class="timeline">
            <?php $no=1; while ($r=$list->fetch_assoc()): ?>
            <div class="tl-card">
                <div class="tl-num"><?= $no++ ?></div>
                <div class="tl-body">
                    <div class="tl-title"><?= htmlspecialchars($r['kegiatan']) ?></div>
                    <div class="tl-meta">
                        <span><i class="fa fa-calendar"></i><?= $r['tanggal_pengajuan'] ? date('d M Y', strtotime($r['tanggal_pengajuan'])) : '-' ?></span>
                        <?php if ($r['tanggal_verifikasi']): ?>
                        <span><i class="fa fa-check"></i>Diverifikasi <?= date('d M Y H:i', strtotime($r['tanggal_verifikasi'])) ?></span>
                        <?php endif; ?>
                        <?php if ($r['nama_admin']): ?>
                        <span><i class="fa fa-user-shield"></i><?= htmlspecialchars($r['nama_admin']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($r['deskripsi']): ?>
                    <div class="tl-desc"><?= nl2br(htmlspecialchars($r['deskripsi'])) ?></div>
                    <?php endif; ?>
                    <?php if ($r['catatan']): ?>
                    <div class="tl-catatan <?= $r['status']==='Disetujui'?'approved':'' ?>">
                        <i class="fa fa-comment-alt"></i>
                        <span><strong>Catatan admin:</strong> <?= htmlspecialchars($r['catatan']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($r['bukti']): ?>
                    <div style="margin-top:8px;font-size:12px;color:var(--muted);display:flex;align-items:center;gap:6px">
                        <i class="fa fa-paperclip" style="color:var(--blue)"></i>
                        Bukti: <a href="../uploads/bukti/<?= urlencode($r['bukti']) ?>" target="_blank" style="color:var(--blue);text-decoration:none;font-weight:600;"><?= htmlspecialchars($r['bukti']) ?> <i class="fa fa-external-link-alt" style="font-size:10px;"></i></a>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="tl-right">
                    <?php if ($r['status']==='Menunggu'): ?>
                        <span class="badge b-warn"><i class="fa fa-clock"></i> Menunggu</span>
                    <?php elseif ($r['status']==='Disetujui'): ?>
                        <span class="badge b-success"><i class="fa fa-check"></i> Disetujui</span>
                    <?php else: ?>
                        <span class="badge b-danger"><i class="fa fa-times"></i> Ditolak</span>
                    <?php endif; ?>
                    <div class="tl-jam"><?= $r['jumlah_jam'] ?> <small>jam</small></div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <i class="fa fa-inbox"></i>
            <h3>Belum Ada Pengajuan</h3>
            <p>Kamu belum mengajukan kegiatan kompensasi apapun<?= $filter ? " dengan status <strong>$filter</strong>" : '' ?>.</p>
            <a href="pengajuan.php" class="btn-primary"><i class="fa fa-plus"></i> Ajukan Sekarang</a>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>