<?php
require_once '../config/koneksi.php';
if (!isLoggedInMahasiswa()) redirect('login.php');
$id  = $_SESSION['mahasiswa_id'];
$mhs = $conn->query("SELECT * FROM mahasiswa WHERE id_mahasiswa=$id")->fetch_assoc();

// Notifikasi
$notif_list = $conn->query("SELECT * FROM notifikasi WHERE id_mahasiswa=$id ORDER BY id_notif DESC LIMIT 5");
$unread_q = $conn->query("SELECT COUNT(*) as c FROM notifikasi WHERE id_mahasiswa=$id AND is_read=0")->fetch_assoc();
$unread = $unread_q['c'];

$msg = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profil'])) {
        $nama     = sanitize($_POST['nama']);
        $email    = sanitize($_POST['email']);
        $prodi    = sanitize($_POST['prodi']);
        $semester = (int)$_POST['semester'];
        
        $fotoQuery = "";
        if (!empty($_FILES['foto']['name'])) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $filename = 'profil_' . time() . '_' . $id . '.' . $ext;
                $upload_dir = '../uploads/profil/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $filename)) {
                    $fotoQuery = ", foto='$filename'";
                    if (!empty($mhs['foto']) && file_exists($upload_dir.$mhs['foto'])) unlink($upload_dir.$mhs['foto']);
                }
            } else {
                $error = "Format foto tidak valid. Gunakan JPG atau PNG.";
            }
        }

        if (!$error) {
            $conn->query("UPDATE mahasiswa SET nama='$nama',email='$email',prodi='$prodi',semester=$semester $fotoQuery WHERE id_mahasiswa=$id");
            $_SESSION['mahasiswa_nama'] = $nama;
            $mhs = $conn->query("SELECT * FROM mahasiswa WHERE id_mahasiswa=$id")->fetch_assoc();
            $msg = 'Profil berhasil diperbarui!';
        }
    } elseif (isset($_POST['ganti_password'])) {
        $lama  = $_POST['password_lama'];
        $baru  = $_POST['password_baru'];
        $konfirm = $_POST['password_konfirm'];
        $valid = ($lama === $mhs['password']) || password_verify($lama, $mhs['password']);
        if (!$valid) {
            $error = 'Password lama salah!';
        } elseif (strlen($baru) < 6) {
            $error = 'Password baru minimal 6 karakter!';
        } elseif ($baru !== $konfirm) {
            $error = 'Konfirmasi password tidak cocok!';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            $conn->query("UPDATE mahasiswa SET password='$hash' WHERE id_mahasiswa=$id");
            $msg = 'Password berhasil diubah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Profil Saya - SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
        :root{--navy:#1A2B4A;--blue:#2E5BA8;--blue-light:#4A7FD4;--gold:#E8A020;--gold-light:#F5C460;--bg:#F0F4FA;--white:#fff;--text:#1A2B4A;--muted:#6B7A99;--border:#D8E2F0;--success:#16A34A;--danger:#DC2626}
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
        .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:0 32px;height:68px;display:flex;align-items:center}
        .topbar h1{font-size:18px;font-weight:700;color:var(--navy)}.topbar p{font-size:13px;color:var(--muted)}
        .content{padding:28px 32px;flex:1}
        .page-grid{display:grid;grid-template-columns:300px 1fr;gap:24px;align-items:start}
        .profile-card{background:var(--white);border:1px solid var(--border);border-radius:16px;padding:28px;text-align:center}
        .avatar-big{width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--blue),var(--navy));display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:800;color:#fff;margin:0 auto 16px}
        .profile-name{font-size:18px;font-weight:800;color:var(--navy)}
        .profile-nim{color:var(--muted);font-size:13px;margin-top:4px}
        .profile-badge{display:inline-flex;align-items:center;gap:6px;background:rgba(46,91,168,.08);border:1px solid rgba(46,91,168,.2);color:var(--blue);padding:5px 14px;border-radius:100px;font-size:12px;font-weight:600;margin-top:12px}
        .profile-divider{height:1px;background:var(--border);margin:20px 0}
        .profile-detail{display:flex;flex-direction:column;gap:12px;text-align:left}
        .pd-item{display:flex;align-items:center;gap:10px}
        .pd-icon{width:32px;height:32px;border-radius:8px;background:var(--bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--blue);flex-shrink:0}
        .pd-label{font-size:11px;color:var(--muted)}.pd-val{font-size:13px;font-weight:600;color:var(--navy)}
        .card{background:var(--white);border:1px solid var(--border);border-radius:16px;overflow:hidden;margin-bottom:20px}
        .card-header{padding:20px 24px;border-bottom:1px solid var(--border)}
        .card-header h2{font-size:16px;font-weight:800;color:var(--navy)}.card-header p{font-size:13px;color:var(--muted);margin-top:4px}
        .card-body{padding:24px}
        .alert{display:flex;align-items:center;gap:10px;padding:13px 16px;border-radius:10px;font-size:14px;font-weight:500;margin-bottom:20px}
        .alert-success{background:#F0FDF4;border:1px solid #86EFAC;color:var(--success)}
        .alert-error{background:#FEF2F2;border:1px solid #FCA5A5;color:var(--danger)}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .form-group{margin-bottom:16px}
        label{display:block;font-size:13px;font-weight:700;color:var(--navy);margin-bottom:7px}
        .input-wrap{position:relative}
        .input-wrap i.ic{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:13px;pointer-events:none}
        input,select{width:100%;padding:11px 14px 11px 40px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:14px;color:var(--navy);background:var(--bg);outline:none;transition:all .2s}
        input:focus,select:focus{border-color:var(--blue);background:var(--white);box-shadow:0 0 0 3px rgba(46,91,168,.1)}
        .btn-save{background:var(--blue);color:var(--white);padding:12px 24px;border-radius:10px;font-family:inherit;font-size:14px;font-weight:700;border:none;cursor:pointer;display:flex;align-items:center;gap:8px;transition:all .2s}
        .btn-save:hover{background:var(--navy)}
        .toggle-pass{position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--muted);cursor:pointer;font-size:13px}
    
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
        <a href="riwayat.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Pengajuan</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Admin</a>
        <div class="nav-label">Akun</div>
        <a href="profil.php" class="nav-item active"><i class="fa fa-user"></i> Profil Saya</a>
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
    <div class="topbar"><div><h1>Profil Saya</h1><p>Kelola informasi akun kamu</p></div></div>
    <div class="content">
        <?php if ($msg): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i><?= $msg ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><i class="fa fa-exclamation-circle"></i><?= $error ?></div><?php endif; ?>
        <div class="page-grid">
            <!-- Profile card -->
            <div class="profile-card">
                <?php if (!empty($mhs['foto']) && file_exists("../uploads/profil/".$mhs['foto'])): ?>
                    <img src="../uploads/profil/<?= $mhs['foto'] ?>" class="avatar-big" style="object-fit:cover;">
                <?php else: ?>
                    <div class="avatar-big"><?= strtoupper(substr($mhs['nama'],0,1)) ?></div>
                <?php endif; ?>
                <div class="profile-name"><?= htmlspecialchars($mhs['nama']) ?></div>
                <div class="profile-nim"><?= $mhs['nim'] ?></div>
                <div class="profile-badge"><i class="fa fa-graduation-cap"></i><?= htmlspecialchars($mhs['prodi']) ?></div>
                <div class="profile-divider"></div>
                <div class="profile-detail">
                    <div class="pd-item"><div class="pd-icon"><i class="fa fa-envelope"></i></div><div><div class="pd-label">Email</div><div class="pd-val"><?= $mhs['email'] ?: '-' ?></div></div></div>
                    <div class="pd-item"><div class="pd-icon"><i class="fa fa-calendar"></i></div><div><div class="pd-label">Semester</div><div class="pd-val">Semester <?= $mhs['semester'] ?></div></div></div>
                    <div class="pd-item"><div class="pd-icon"><i class="fa fa-clock"></i></div><div><div class="pd-label">Bergabung</div><div class="pd-val"><?= date('d M Y', strtotime($mhs['created_at'])) ?></div></div></div>
                </div>
            </div>
            <div>
                <!-- Update profil -->
                <div class="card">
                    <div class="card-header"><h2>Edit Profil</h2><p>Perbarui informasi data diri kamu</p></div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="update_profil" value="1">
                            <div class="form-row">
                                <div class="form-group"><label>NIM</label><div class="input-wrap"><i class="fa fa-id-card ic"></i><input type="text" value="<?= htmlspecialchars($mhs['nim']) ?>" disabled style="opacity:.6;cursor:not-allowed"></div></div>
                                <div class="form-group"><label>Semester</label><div class="input-wrap"><i class="fa fa-calendar ic"></i>
                                    <select name="semester">
                                        <?php for($i=1;$i<=8;$i++): ?><option value="<?=$i?>" <?= $mhs['semester']==$i?'selected':'' ?>>Semester <?=$i?></option><?php endfor; ?>
                                    </select>
                                </div></div>
                            </div>
                            <div class="form-group"><label>Foto Profil (Opsional - JPG/PNG)</label><input type="file" name="foto" accept=".jpg,.jpeg,.png" style="padding: 8px 14px; cursor: pointer;"></div>
                            <div class="form-group"><label>Nama Lengkap</label><div class="input-wrap"><i class="fa fa-user ic"></i><input type="text" name="nama" value="<?= htmlspecialchars($mhs['nama']) ?>" required></div></div>
                            <div class="form-group"><label>Program Studi</label><div class="input-wrap"><i class="fa fa-graduation-cap ic"></i><input type="text" name="prodi" value="<?= htmlspecialchars($mhs['prodi']) ?>" required></div></div>
                            <div class="form-group"><label>Email</label><div class="input-wrap"><i class="fa fa-envelope ic"></i><input type="email" name="email" value="<?= htmlspecialchars($mhs['email']) ?>"></div></div>
                            <button type="submit" class="btn-save"><i class="fa fa-save"></i> Simpan Perubahan</button>
                        </form>
                    </div>
                </div>
                <!-- Ganti password -->
                <div class="card">
                    <div class="card-header"><h2>Ganti Password</h2><p>Pastikan password baru kuat dan mudah diingat</p></div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="ganti_password" value="1">
                            <div class="form-group"><label>Password Lama</label><div class="input-wrap"><i class="fa fa-lock ic"></i><input type="password" name="password_lama" id="pl" required><button type="button" class="toggle-pass" onclick="tp('pl','e1')"><i class="fa fa-eye" id="e1"></i></button></div></div>
                            <div class="form-row">
                                <div class="form-group"><label>Password Baru</label><div class="input-wrap"><i class="fa fa-lock ic"></i><input type="password" name="password_baru" id="pb" required><button type="button" class="toggle-pass" onclick="tp('pb','e2')"><i class="fa fa-eye" id="e2"></i></button></div></div>
                                <div class="form-group"><label>Konfirmasi</label><div class="input-wrap"><i class="fa fa-lock ic"></i><input type="password" name="password_konfirm" id="pk" required><button type="button" class="toggle-pass" onclick="tp('pk','e3')"><i class="fa fa-eye" id="e3"></i></button></div></div>
                            </div>
                            <button type="submit" class="btn-save" style="background:var(--navy)"><i class="fa fa-key"></i> Ubah Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function tp(id,iconId){const i=document.getElementById(id);const ic=document.getElementById(iconId);i.type=i.type==='password'?'text':'password';ic.className=i.type==='password'?'fa fa-eye':'fa fa-eye-slash'}
</script>
</body>
</html>