<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('../mahasiswa/login.php');

$msg = '';
// Tambah mahasiswa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'tambah') {
    $nim      = sanitize($_POST['nim']);
    $nama     = sanitize($_POST['nama']);
    $prodi    = sanitize($_POST['prodi']);
    $semester = (int)$_POST['semester'];
    $email    = sanitize($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $check = $conn->query("SELECT id_mahasiswa FROM mahasiswa WHERE nim='$nim'");
    if ($check->num_rows > 0) {
        $msg = '<div class="alert alert-danger"><i class="fa fa-exclamation-circle"></i> NIM sudah terdaftar!</div>';
    } else {
        $conn->query("INSERT INTO mahasiswa (nim,nama,prodi,semester,email,password) VALUES ('$nim','$nama','$prodi',$semester,'$email','$password')");
        $new_id = $conn->insert_id;
        $conn->query("INSERT INTO kompensasi (id_mahasiswa, total_jam, jam_selesai, sisa_jam) VALUES ($new_id, 120, 0, 120)");
        $msg = '<div class="alert alert-success"><i class="fa fa-check-circle"></i> Mahasiswa berhasil ditambahkan!</div>';
    }
}
// Hapus mahasiswa
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM mahasiswa WHERE id_mahasiswa = $id");
    redirect('mahasiswa.php?deleted=1');
}

$search = sanitize($_GET['q'] ?? '');
$where = $search ? "WHERE m.nama LIKE '%$search%' OR m.nim LIKE '%$search%'" : '';

$list = $conn->query("
    SELECT m.*, k.total_jam, k.jam_selesai, k.sisa_jam,
           (SELECT COUNT(*) FROM pengajuan p WHERE p.id_mahasiswa = m.id_mahasiswa) as total_pengajuan
    FROM mahasiswa m
    LEFT JOIN kompensasi k ON m.id_mahasiswa = k.id_mahasiswa
    $where
    ORDER BY m.nama ASC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mahasiswa - SIKOMA Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --navy:#1A2B4A; --blue:#2E5BA8; --blue-light:#4A7FD4; --gold:#E8A020; --gold-light:#F5C460; --bg:#F0F4FA; --white:#FFFFFF; --text:#1A2B4A; --muted:#6B7A99; --border:#D8E2F0; --success:#16A34A; --danger:#DC2626; --warn:#D97706; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--text); display: flex; min-height: 100vh; }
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
        .admin-info { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .admin-avatar { width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, var(--blue), var(--blue-light)); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 14px; font-weight: 700; }
        .admin-name { color: #fff; font-size: 14px; font-weight: 600; }
        .admin-role { color: #94A9C9; font-size: 12px; }
        .btn-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 10px 14px; background: rgba(220,38,38,.15); color: #F87171; border: 1px solid rgba(220,38,38,.3); border-radius: 8px; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; transition: all .2s; }
        .btn-logout:hover { background: rgba(220,38,38,.25); }
        .main { margin-left: 260px; flex: 1; }
        .topbar { background: var(--white); border-bottom: 1px solid var(--border); padding: 0 32px; height: 68px; display: flex; align-items: center; justify-content: space-between; }
        .topbar h1 { font-size: 18px; font-weight: 700; }
        .topbar p { font-size: 13px; color: var(--muted); }
        .content { padding: 28px 32px; }
        .alert { padding: 12px 16px; border-radius: 10px; font-size: 14px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .alert-success { background: #F0FDF4; border: 1px solid #86EFAC; color: var(--success); }
        .alert-danger  { background: #FEF2F2; border: 1px solid #FCA5A5; color: var(--danger); }
        .top-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn-primary { background: var(--blue); color: var(--white); padding: 10px 20px; border-radius: 10px; font-family: inherit; font-size: 14px; font-weight: 700; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: all .2s; }
        .btn-primary:hover { background: var(--navy); }
        .card { background: var(--white); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--bg); padding: 12px 16px; font-size: 12px; font-weight: 700; color: var(--muted); text-align: left; text-transform: uppercase; letter-spacing: .5px; }
        tbody td { padding: 14px 16px; border-bottom: 1px solid var(--border); font-size: 14px; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(240,244,250,.5); }
        .mhs-name { font-weight: 700; color: var(--navy); }
        .mhs-nim { font-size: 12px; color: var(--muted); }
        .progress-wrap { display: flex; align-items: center; gap: 10px; }
        .progress-bar { flex: 1; height: 6px; background: var(--border); border-radius: 100px; overflow: hidden; min-width: 80px; }
        .progress-fill { height: 100%; border-radius: 100px; background: linear-gradient(90deg, var(--blue), var(--gold)); }
        .progress-pct { font-size: 12px; font-weight: 700; color: var(--navy); white-space: nowrap; }
        .action-btns { display: flex; gap: 6px; }
        .btn-xs { padding: 5px 12px; border-radius: 6px; font-family: inherit; font-size: 12px; font-weight: 600; cursor: pointer; border: none; transition: all .2s; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .bx-red { background: rgba(220,38,38,.1); color: var(--danger); }
        .bx-red:hover { background: var(--danger); color: var(--white); }
        .bx-blue { background: rgba(46,91,168,.1); color: var(--blue); }
        .bx-blue:hover { background: var(--blue); color: var(--white); }
        .bx-gold { background: rgba(232,160,32,.1); color: var(--gold); }
        .bx-gold:hover { background: var(--gold); color: var(--navy); }
        .empty-state { text-align: center; padding: 48px; color: var(--muted); }
        .empty-state i { font-size: 48px; margin-bottom: 12px; display: block; opacity: .3; }

        /* Modal Form Tambah */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 200; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal { background: var(--white); border-radius: 20px; width: 100%; max-width: 540px; margin: 20px; }
        .modal-header { padding: 24px 28px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { font-size: 18px; font-weight: 800; color: var(--navy); }
        .modal-close { background: none; border: none; font-size: 20px; color: var(--muted); cursor: pointer; }
        .modal-body { padding: 28px; display: flex; flex-direction: column; gap: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 700; color: var(--navy); margin-bottom: 6px; }
        .form-group input, .form-group select { width: 100%; padding: 11px 14px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 14px; background: var(--bg); color: var(--navy); outline: none; }
        .form-group input:focus, .form-group select:focus { border-color: var(--blue); background: var(--white); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .modal-footer { padding: 20px 28px; border-top: 1px solid var(--border); display: flex; gap: 10px; justify-content: flex-end; }
        .btn-cancel { padding: 10px 20px; border-radius: 8px; font-family: inherit; font-size: 14px; font-weight: 600; cursor: pointer; background: var(--bg); color: var(--muted); border: 1px solid var(--border); }
        .btn-submit { padding: 10px 20px; border-radius: 8px; font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer; background: var(--blue); color: var(--white); border: none; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">S</div>
        <div><div class="title">SIKOMA</div><div class="sub">Admin Panel</div></div>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu Utama</div>
        <a href="dashboard.php" class="nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item"><i class="fa fa-file-alt"></i> Pengajuan</a>
        <a href="mahasiswa.php" class="nav-item active"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Mahasiswa</a>
        <div class="nav-label">Data Master</div>`n        <a href="kategori.php" class="nav-item"><i class="fa fa-tags"></i> Kategori Kegiatan</a>`n        <a href="matkul.php" class="nav-item"><i class="fa fa-book"></i> Mata Kuliah</a>
        <a href="verifikasi.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Verifikasi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_nama'], 0, 1)) ?></div>
            <div><div class="admin-name"><?= htmlspecialchars($_SESSION['admin_nama']) ?></div><div class="admin-role">Administrator</div></div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div><h1>Manajemen Mahasiswa</h1><p>Kelola data dan status kompensasi mahasiswa</p></div>
    </div>
    <div class="content">
        <?= $msg ?>
        <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> Mahasiswa berhasil dihapus!</div><?php endif; ?>
        <div class="top-row">
            <form method="GET" style="display:flex; gap:10px;">
                <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Cari Nama atau NIM..." style="padding:10px 14px; border:1.5px solid var(--border); border-radius:10px; font-family:inherit; font-size:14px; outline:none; min-width:260px;">
                <button type="submit" class="btn-primary" style="background:var(--bg); border:1px solid var(--border); color:var(--text);"><i class="fa fa-search"></i></button>
                <?php if(!empty($_GET['q'])): ?>
                <a href="mahasiswa.php" class="btn-primary" style="background:rgba(220,38,38,.1); color:var(--danger);"><i class="fa fa-times"></i></a>
                <?php endif; ?>
            </form>
            <div style="display:flex; gap:10px;">
                <a href="cetak_laporan.php" target="_blank" class="btn-primary" style="background:var(--success); border:1px solid #15803d;"><i class="fa fa-print"></i> Cetak Laporan (PDF)</a>
                <button class="btn-primary" onclick="document.getElementById('modalTambah').classList.add('show')"><i class="fa fa-plus"></i> Tambah Mahasiswa</button>
            </div>
        </div>
        <div class="card">
            <table>
                <thead>
                    <tr><th>#</th><th>Mahasiswa</th><th>Program Studi</th><th>Semester</th><th>Progress Kompensasi</th><th>Pengajuan</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($list && $list->num_rows > 0): $no = 1; while ($r = $list->fetch_assoc()): 
                    $pct = $r['total_jam'] > 0 ? min(100, round(($r['jam_selesai'] / $r['total_jam']) * 100)) : 0;
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><div class="mhs-name"><?= htmlspecialchars($r['nama']) ?></div><div class="mhs-nim"><?= $r['nim'] ?></div></td>
                    <td><?= htmlspecialchars($r['prodi']) ?></td>
                    <td>Semester <?= $r['semester'] ?></td>
                    <td>
                        <div class="progress-wrap">
                            <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
                            <div class="progress-pct"><?= $pct ?>%</div>
                        </div>
                        <div style="font-size:11px;color:var(--muted);margin-top:4px"><?= $r['jam_selesai'] ?? 0 ?> / <?= $r['total_jam'] ?? 120 ?> jam</div>
                    </td>
                    <td><strong><?= $r['total_pengajuan'] ?></strong> pengajuan</td>
                    <td>
                        <div class="action-btns">
                            <a href="pengajuan.php?mhs=<?= $r['id_mahasiswa'] ?>" class="btn-xs bx-blue"><i class="fa fa-list"></i></a>
                            <a href="edit_mahasiswa.php?id=<?= $r['id_mahasiswa'] ?>" class="btn-xs bx-gold"><i class="fa fa-edit"></i></a>
                            <a href="mahasiswa.php?hapus=<?= $r['id_mahasiswa'] ?>" class="btn-xs bx-red" onclick="return confirm('Hapus mahasiswa ini?')"><i class="fa fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa fa-users"></i>Belum ada data mahasiswa</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Mahasiswa Baru</h3>
            <button class="modal-close" onclick="document.getElementById('modalTambah').classList.remove('show')"><i class="fa fa-times"></i></button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group"><label>NIM <span style="color:red">*</span></label><input type="text" name="nim" required placeholder="Contoh: 12345678"></div>
                    <div class="form-group"><label>Semester <span style="color:red">*</span></label>
                        <select name="semester" required>
                            <?php for ($i=1;$i<=8;$i++): ?><option value="<?=$i?>">Semester <?=$i?></option><?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label>Nama Lengkap <span style="color:red">*</span></label><input type="text" name="nama" required placeholder="Nama lengkap mahasiswa"></div>
                <div class="form-group"><label>Program Studi <span style="color:red">*</span></label><input type="text" name="prodi" required placeholder="Contoh: Teknik Informatika"></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" placeholder="email@mahasiswa.ac.id"></div>
                <div class="form-group"><label>Password <span style="color:red">*</span></label><input type="password" name="password" required placeholder="Minimal 6 karakter"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="document.getElementById('modalTambah').classList.remove('show')">Batal</button>
                <button type="submit" class="btn-submit"><i class="fa fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>