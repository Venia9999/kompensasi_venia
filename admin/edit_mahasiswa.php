<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('login.php');

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('mahasiswa.php');

$mhs = $conn->query("SELECT m.*, k.total_jam, k.jam_selesai, k.sisa_jam FROM mahasiswa m LEFT JOIN kompensasi k ON m.id_mahasiswa = k.id_mahasiswa WHERE m.id_mahasiswa = $id")->fetch_assoc();
if (!$mhs) redirect('mahasiswa.php');

$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profil') {
        $nama     = sanitize($_POST['nama']);
        $prodi    = sanitize($_POST['prodi']);
        $semester = (int)$_POST['semester'];
        $email    = sanitize($_POST['email']);
        $conn->query("UPDATE mahasiswa SET nama='$nama', prodi='$prodi', semester=$semester, email='$email' WHERE id_mahasiswa=$id");
        $msg = 'Data mahasiswa berhasil diperbarui!';
    }

    if ($action === 'update_kompensasi') {
        $total_jam   = (int)$_POST['total_jam'];
        $jam_selesai = (int)$_POST['jam_selesai'];
        $sisa_jam    = max(0, $total_jam - $jam_selesai);

        $cek = $conn->query("SELECT id_kompensasi FROM kompensasi WHERE id_mahasiswa=$id");
        if ($cek->num_rows > 0) {
            $conn->query("UPDATE kompensasi SET total_jam=$total_jam, jam_selesai=$jam_selesai, sisa_jam=$sisa_jam WHERE id_mahasiswa=$id");
        } else {
            $conn->query("INSERT INTO kompensasi (id_mahasiswa, total_jam, jam_selesai, sisa_jam) VALUES ($id, $total_jam, $jam_selesai, $sisa_jam)");
        }
        $msg = 'Data kompensasi berhasil diperbarui!';
    }

    if ($action === 'reset_password') {
        $newpass = $_POST['new_password'];
        if (strlen($newpass) < 6) {
            $error = 'Password minimal 6 karakter!';
        } else {
            $hash = password_hash($newpass, PASSWORD_DEFAULT);
            $conn->query("UPDATE mahasiswa SET password='$hash' WHERE id_mahasiswa=$id");
            $msg = 'Password berhasil direset!';
        }
    }

    // Refresh data
    $mhs = $conn->query("SELECT m.*, k.total_jam, k.jam_selesai, k.sisa_jam FROM mahasiswa m LEFT JOIN kompensasi k ON m.id_mahasiswa = k.id_mahasiswa WHERE m.id_mahasiswa = $id")->fetch_assoc();
}

$pct = ($mhs['total_jam'] ?? 0) > 0 ? min(100, round(($mhs['jam_selesai'] / $mhs['total_jam']) * 100)) : 0;
$pengajuan_list = $conn->query("SELECT * FROM pengajuan WHERE id_mahasiswa=$id ORDER BY id_pengajuan DESC LIMIT 10");
$total_peng  = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE id_mahasiswa=$id")->fetch_assoc()['c'];
$disetujui   = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE id_mahasiswa=$id AND status='Disetujui'")->fetch_assoc()['c'];
$menunggu_nav = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='Menunggu'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit Mahasiswa - SIKOMA Admin</title>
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
        .badge-nav{margin-left:auto;background:var(--gold);color:var(--navy);font-size:11px;font-weight:800;padding:2px 8px;border-radius:100px}
        .sidebar-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,.08)}
        .admin-info{display:flex;align-items:center;gap:10px;margin-bottom:12px}
        .admin-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--blue-light));display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;font-weight:700}
        .admin-name{color:#fff;font-size:14px;font-weight:600}.admin-role{color:#94A9C9;font-size:12px}
        .btn-logout{display:flex;align-items:center;gap:8px;width:100%;padding:10px 14px;background:rgba(220,38,38,.15);color:#F87171;border:1px solid rgba(220,38,38,.3);border-radius:8px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .2s}
        .main{margin-left:260px;flex:1;display:flex;flex-direction:column}
        .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:0 32px;height:68px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:40}
        .topbar-left h1{font-size:18px;font-weight:700;color:var(--navy)}.topbar-left p{font-size:13px;color:var(--muted)}
        .btn-back{display:flex;align-items:center;gap:6px;padding:9px 18px;border-radius:9px;background:var(--bg);border:1.5px solid var(--border);color:var(--muted);font-family:inherit;font-size:14px;font-weight:600;text-decoration:none;transition:all .2s}
        .btn-back:hover{border-color:var(--blue);color:var(--blue)}
        .content{padding:28px 32px;flex:1}
        .alert{display:flex;align-items:center;gap:10px;padding:13px 16px;border-radius:10px;font-size:14px;font-weight:500;margin-bottom:20px}
        .alert-success{background:#F0FDF4;border:1px solid #86EFAC;color:var(--success)}
        .alert-error{background:#FEF2F2;border:1px solid #FCA5A5;color:var(--danger)}
        .page-grid{display:grid;grid-template-columns:280px 1fr;gap:24px;align-items:start}

        /* Profile sidebar */
        .profile-card{background:var(--white);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .profile-header{background:linear-gradient(135deg,var(--navy),#1B3464);padding:28px;text-align:center}
        .profile-avatar{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--gold-light));display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:800;color:var(--navy);margin:0 auto 14px;border:3px solid rgba(255,255,255,.2)}
        .profile-name{color:#fff;font-size:17px;font-weight:800}
        .profile-nim{color:#94A9C9;font-size:12px;margin-top:4px}
        .profile-body{padding:20px}
        .pstat{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);font-size:13px}
        .pstat:last-child{border-bottom:none}
        .pstat-label{color:var(--muted)}.pstat-val{font-weight:700;color:var(--navy)}

        /* Progress ring */
        .progress-section{padding:20px;border-top:1px solid var(--border);text-align:center}
        .ring-wrap{position:relative;width:100px;height:100px;margin:0 auto 10px}
        .ring-wrap svg{transform:rotate(-90deg)}
        .ring-bg{fill:none;stroke:var(--border);stroke-width:8}
        .ring-fill{fill:none;stroke:url(#rg);stroke-width:8;stroke-linecap:round;transition:stroke-dashoffset 1s}
        .ring-txt{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center}
        .ring-pct{font-size:20px;font-weight:800;color:var(--navy)}
        .ring-lbl{font-size:10px;color:var(--muted)}
        .jam-row{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px}
        .jam-box{background:var(--bg);border-radius:8px;padding:10px;text-align:center}
        .jam-val{font-size:18px;font-weight:800;color:var(--navy)}.jam-lbl{font-size:10px;color:var(--muted)}

        /* Cards */
        .card{background:var(--white);border:1px solid var(--border);border-radius:16px;overflow:hidden;margin-bottom:20px}
        .card:last-child{margin-bottom:0}
        .card-header{padding:18px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
        .card-header h2{font-size:15px;font-weight:800;color:var(--navy);flex:1}
        .ch-icon{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0}
        .chi-blue{background:rgba(46,91,168,.1);color:var(--blue)}
        .chi-gold{background:rgba(232,160,32,.1);color:var(--gold)}
        .chi-red{background:rgba(220,38,38,.1);color:var(--danger)}
        .chi-green{background:rgba(22,163,74,.1);color:var(--success)}
        .card-body{padding:22px 24px}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .form-group{margin-bottom:16px}
        label{display:block;font-size:12px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px}
        .input-wrap{position:relative}
        .input-wrap i.ic{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:13px;pointer-events:none}
        input,select{width:100%;padding:11px 14px 11px 40px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:14px;color:var(--navy);background:var(--bg);outline:none;transition:all .2s}
        input:focus,select:focus{border-color:var(--blue);background:var(--white);box-shadow:0 0 0 3px rgba(46,91,168,.1)}
        input[disabled]{opacity:.55;cursor:not-allowed}
        .btn-save{padding:11px 22px;border-radius:9px;font-family:inherit;font-size:14px;font-weight:700;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:7px;transition:all .2s}
        .btn-blue{background:var(--blue);color:#fff}.btn-blue:hover{background:var(--navy)}
        .btn-gold{background:var(--gold);color:var(--navy)}.btn-gold:hover{background:var(--gold-light)}
        .btn-red{background:var(--danger);color:#fff}.btn-red:hover{opacity:.88}
        .toggle-pass{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);cursor:pointer;font-size:13px}

        /* Mini table */
        table{width:100%;border-collapse:collapse}
        thead th{background:var(--bg);padding:10px 14px;font-size:11px;font-weight:700;color:var(--muted);text-align:left;text-transform:uppercase}
        tbody td{padding:12px 14px;border-bottom:1px solid var(--border);font-size:13px}
        tbody tr:last-child td{border-bottom:none}
        .badge{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:700;padding:3px 10px;border-radius:100px}
        .b-warn{background:rgba(217,119,6,.1);color:var(--warn)}
        .b-success{background:rgba(22,163,74,.1);color:var(--success)}
        .b-danger{background:rgba(220,38,38,.1);color:var(--danger)}
        .empty-row{text-align:center;padding:24px;color:var(--muted);font-size:13px}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-brand"><div class="sidebar-logo">S</div><div><div class="title">SIKOMA</div><div class="sub">Admin Panel</div></div></div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu Utama</div>
        <a href="dashboard.php" class="nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item"><i class="fa fa-file-alt"></i> Pengajuan<?php if($menunggu_nav>0): ?><span class="badge-nav"><?=$menunggu_nav?></span><?php endif;?></a>
        <a href="mahasiswa.php" class="nav-item active"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Mahasiswa</a>
        <div class="nav-label">Data Master</div>
        <a href="matkul.php" class="nav-item"><i class="fa fa-book"></i> Mata Kuliah</a>
        <a href="verifikasi.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Verifikasi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><?=strtoupper(substr($_SESSION['admin_nama'],0,1))?></div>
            <div><div class="admin-name"><?=htmlspecialchars($_SESSION['admin_nama'])?></div><div class="admin-role">Administrator</div></div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div class="topbar-left">
            <h1>Edit Mahasiswa</h1>
            <p>Detail & pengelolaan data <?=htmlspecialchars($mhs['nama'])?></p>
        </div>
        <a href="mahasiswa.php" class="btn-back"><i class="fa fa-arrow-left"></i> Kembali</a>
    </div>
    <div class="content">
        <?php if($msg): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i><?=$msg?></div><?php endif;?>
        <?php if($error): ?><div class="alert alert-error"><i class="fa fa-exclamation-circle"></i><?=$error?></div><?php endif;?>

        <div class="page-grid">
            <!-- LEFT: profile card -->
            <div>
                <div class="profile-card">
                    <div class="profile-header">
                        <div class="profile-avatar"><?=strtoupper(substr($mhs['nama'],0,1))?></div>
                        <div class="profile-name"><?=htmlspecialchars($mhs['nama'])?></div>
                        <div class="profile-nim"><?=$mhs['nim']?></div>
                    </div>
                    <div class="profile-body">
                        <div class="pstat"><span class="pstat-label">Program Studi</span><span class="pstat-val"><?=htmlspecialchars($mhs['prodi'])?></span></div>
                        <div class="pstat"><span class="pstat-label">Semester</span><span class="pstat-val">Semester <?=$mhs['semester']?></span></div>
                        <div class="pstat"><span class="pstat-label">Email</span><span class="pstat-val"><?=$mhs['email']?:'-'?></span></div>
                        <div class="pstat"><span class="pstat-label">Total Pengajuan</span><span class="pstat-val"><?=$total_peng?> pengajuan</span></div>
                        <div class="pstat"><span class="pstat-label">Disetujui</span><span class="pstat-val" style="color:var(--success)"><?=$disetujui?> kegiatan</span></div>
                    </div>
                    <div class="progress-section">
                        <div class="ring-wrap">
                            <svg width="100" height="100" viewBox="0 0 100 100">
                                <defs><linearGradient id="rg" x1="0%" y1="0%" x2="100%" y2="0%"><stop offset="0%" style="stop-color:#2E5BA8"/><stop offset="100%" style="stop-color:#E8A020"/></linearGradient></defs>
                                <circle class="ring-bg" cx="50" cy="50" r="42"/>
                                <?php $c=2*M_PI*42; $off=$c*(1-$pct/100); ?>
                                <circle class="ring-fill" cx="50" cy="50" r="42" stroke-dasharray="<?=$c?>" stroke-dashoffset="<?=$off?>"/>
                            </svg>
                            <div class="ring-txt"><div class="ring-pct"><?=$pct?>%</div><div class="ring-lbl">Progress</div></div>
                        </div>
                        <div class="jam-row">
                            <div class="jam-box"><div class="jam-val" style="color:var(--success)"><?=$mhs['jam_selesai']??0?></div><div class="jam-lbl">Jam Selesai</div></div>
                            <div class="jam-box"><div class="jam-val" style="color:var(--warn)"><?=$mhs['sisa_jam']??120?></div><div class="jam-lbl">Sisa Jam</div></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: forms -->
            <div>
                <!-- Edit Profil -->
                <div class="card">
                    <div class="card-header">
                        <div class="ch-icon chi-blue"><i class="fa fa-user-edit"></i></div>
                        <h2>Edit Data Mahasiswa</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_profil">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>NIM</label>
                                    <div class="input-wrap"><i class="fa fa-id-card ic"></i><input type="text" value="<?=htmlspecialchars($mhs['nim'])?>" disabled></div>
                                </div>
                                <div class="form-group">
                                    <label>Semester</label>
                                    <div class="input-wrap"><i class="fa fa-calendar ic"></i>
                                        <select name="semester">
                                            <?php for($i=1;$i<=8;$i++): ?><option value="<?=$i?>" <?=$mhs['semester']==$i?'selected':''?>>Semester <?=$i?></option><?php endfor;?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Nama Lengkap</label>
                                <div class="input-wrap"><i class="fa fa-user ic"></i><input type="text" name="nama" value="<?=htmlspecialchars($mhs['nama'])?>" required></div>
                            </div>
                            <div class="form-group">
                                <label>Program Studi</label>
                                <div class="input-wrap"><i class="fa fa-graduation-cap ic"></i><input type="text" name="prodi" value="<?=htmlspecialchars($mhs['prodi'])?>" required></div>
                            </div>
                            <div class="form-group" style="margin-bottom:0">
                                <label>Email</label>
                                <div class="input-wrap"><i class="fa fa-envelope ic"></i><input type="email" name="email" value="<?=htmlspecialchars($mhs['email'])?>"></div>
                            </div>
                            <div style="margin-top:18px"><button type="submit" class="btn-save btn-blue"><i class="fa fa-save"></i> Simpan Perubahan</button></div>
                        </form>
                    </div>
                </div>

                <!-- Edit Kompensasi -->
                <div class="card">
                    <div class="card-header">
                        <div class="ch-icon chi-gold"><i class="fa fa-clock"></i></div>
                        <h2>Kelola Jam Kompensasi</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_kompensasi">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Total Jam Wajib</label>
                                    <div class="input-wrap"><i class="fa fa-clock ic"></i><input type="number" name="total_jam" value="<?=$mhs['total_jam']??120?>" min="1" required></div>
                                </div>
                                <div class="form-group">
                                    <label>Jam Terselesaikan</label>
                                    <div class="input-wrap"><i class="fa fa-check ic"></i><input type="number" name="jam_selesai" value="<?=$mhs['jam_selesai']??0?>" min="0" required></div>
                                </div>
                            </div>
                            <div class="form-group" style="margin-bottom:0">
                                <label>Sisa Jam (otomatis)</label>
                                <div class="input-wrap"><i class="fa fa-hourglass-half ic"></i><input type="number" value="<?=$mhs['sisa_jam']??120?>" disabled></div>
                            </div>
                            <div style="margin-top:18px"><button type="submit" class="btn-save btn-gold"><i class="fa fa-save"></i> Update Kompensasi</button></div>
                        </form>
                    </div>
                </div>

                <!-- Reset Password -->
                <div class="card">
                    <div class="card-header">
                        <div class="ch-icon chi-red"><i class="fa fa-key"></i></div>
                        <h2>Reset Password Mahasiswa</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="reset_password">
                            <div class="form-group" style="margin-bottom:0">
                                <label>Password Baru</label>
                                <div class="input-wrap">
                                    <i class="fa fa-lock ic"></i>
                                    <input type="password" name="new_password" id="newpass" placeholder="Minimal 6 karakter" required>
                                    <button type="button" class="toggle-pass" onclick="tp()"><i class="fa fa-eye" id="eyeIc"></i></button>
                                </div>
                            </div>
                            <div style="margin-top:18px"><button type="submit" class="btn-save btn-red" onclick="return confirm('Reset password mahasiswa ini?')"><i class="fa fa-key"></i> Reset Password</button></div>
                        </form>
                    </div>
                </div>

                <!-- Riwayat Pengajuan -->
                <div class="card">
                    <div class="card-header">
                        <div class="ch-icon chi-green"><i class="fa fa-list"></i></div>
                        <h2>Riwayat Pengajuan (10 Terbaru)</h2>
                    </div>
                    <table>
                        <thead><tr><th>Kegiatan</th><th>Jam</th><th>Tanggal</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if($pengajuan_list && $pengajuan_list->num_rows>0): while($r=$pengajuan_list->fetch_assoc()): ?>
                        <tr>
                            <td><?=htmlspecialchars($r['kegiatan'])?></td>
                            <td><strong><?=$r['jumlah_jam']?> jam</strong></td>
                            <td><?=$r['tanggal_pengajuan']?date('d/m/Y',strtotime($r['tanggal_pengajuan'])):'-'?></td>
                            <td>
                                <?php if($r['status']==='Menunggu'): ?><span class="badge b-warn"><i class="fa fa-clock"></i> Menunggu</span>
                                <?php elseif($r['status']==='Disetujui'): ?><span class="badge b-success"><i class="fa fa-check"></i> Disetujui</span>
                                <?php else: ?><span class="badge b-danger"><i class="fa fa-times"></i> Ditolak</span><?php endif;?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="4" class="empty-row">Belum ada pengajuan</td></tr>
                        <?php endif;?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function tp(){const i=document.getElementById('newpass');const ic=document.getElementById('eyeIc');i.type=i.type==='password'?'text':'password';ic.className=i.type==='password'?'fa fa-eye':'fa fa-eye-slash';}
</script>
</body>
</html>
