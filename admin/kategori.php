<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('login.php');

$msg = '';
$error = '';

// Handle CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $nama = sanitize($_POST['nama_kategori']);
        $bobot = (int)$_POST['bobot_jam'];
        $desc = sanitize($_POST['deskripsi']);
        
        if ($nama && $bobot > 0) {
            $conn->query("INSERT INTO kategori_kegiatan (nama_kategori, bobot_jam, deskripsi) VALUES ('$nama', $bobot, '$desc')");
            $msg = "Kategori berhasil ditambahkan!";
        } else {
            $error = "Nama dan Bobot Jam wajib diisi dengan valid!";
        }
    } elseif (isset($_POST['edit'])) {
        $id = (int)$_POST['id_kategori'];
        $nama = sanitize($_POST['nama_kategori']);
        $bobot = (int)$_POST['bobot_jam'];
        $desc = sanitize($_POST['deskripsi']);
        
        if ($id && $nama && $bobot > 0) {
            $conn->query("UPDATE kategori_kegiatan SET nama_kategori='$nama', bobot_jam=$bobot, deskripsi='$desc' WHERE id_kategori=$id");
            $msg = "Kategori berhasil diperbarui!";
        }
    } elseif (isset($_POST['delete'])) {
        $id = (int)$_POST['id_kategori'];
        $conn->query("DELETE FROM kategori_kegiatan WHERE id_kategori=$id");
        $msg = "Kategori berhasil dihapus!";
    }
}

$list = $conn->query("SELECT * FROM kategori_kegiatan ORDER BY bobot_jam DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Kegiatan - SIKOMA Admin</title>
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
        
        .alert { display: flex; align-items: center; gap: 10px; padding: 13px 16px; border-radius: 10px; font-size: 14px; font-weight: 500; margin-bottom: 20px; }
        .alert-success { background: #F0FDF4; border: 1px solid #86EFAC; color: var(--success); }
        .alert-error { background: #FEF2F2; border: 1px solid #FCA5A5; color: var(--danger); }
        
        .top-row { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .btn-primary { background: var(--blue); color: var(--white); padding: 10px 18px; border-radius: 10px; font-family: inherit; font-size: 14px; font-weight: 700; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; transition: all .2s; }
        .btn-primary:hover { background: var(--navy); }
        
        .card { background: var(--white); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--bg); padding: 12px 16px; font-size: 12px; font-weight: 700; color: var(--muted); text-align: left; text-transform: uppercase; letter-spacing: .5px; }
        tbody td { padding: 14px 16px; border-bottom: 1px solid var(--border); font-size: 14px; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(240,244,250,.5); }
        
        .action-btns { display: flex; gap: 6px; }
        .btn-xs { padding: 6px 10px; border-radius: 6px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; border: none; transition: all .2s; }
        .bx-blue { background: rgba(46,91,168,.1); color: var(--blue); }
        .bx-blue:hover { background: var(--blue); color: var(--white); }
        .bx-red { background: rgba(220,38,38,.1); color: var(--danger); }
        .bx-red:hover { background: var(--danger); color: var(--white); }
        
        /* Modal */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 200; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal { background: var(--white); border-radius: 20px; width: 100%; max-width: 500px; }
        .modal-header { padding: 20px 24px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { font-size: 18px; font-weight: 800; color: var(--navy); margin:0;}
        .modal-close { background: none; border: none; font-size: 20px; color: var(--muted); cursor: pointer; }
        .modal-body { padding: 24px; }
        
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 700; color: var(--navy); margin-bottom: 7px; }
        input[type=text], input[type=number], textarea { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 10px; font-family: inherit; font-size: 14px; color: var(--navy); background: var(--bg); outline: none; transition: all .2s; }
        input:focus, textarea:focus { border-color: var(--blue); background: var(--white); box-shadow: 0 0 0 3px rgba(46,91,168,.1); }
        .btn-submit { width: 100%; padding: 12px; background: var(--blue); color: var(--white); border: none; border-radius: 10px; font-family: inherit; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; }
        .btn-submit:hover { background: var(--navy); }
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
        <a href="mahasiswa.php" class="nav-item"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Mahasiswa</a>
        <div class="nav-label">Data Master</div>
        <a href="kategori.php" class="nav-item active"><i class="fa fa-tags"></i> Kategori Kegiatan</a>
        <a href="matkul.php" class="nav-item"><i class="fa fa-book"></i> Mata Kuliah</a>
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
        <div><h1>Kategori Kegiatan</h1><p>Kelola master data standar kategori kompensasi</p></div>
    </div>
    <div class="content">
        <?php if ($msg): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $msg ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
        
        <div class="top-row">
            <div></div>
            <button class="btn-primary" onclick="openAddModal()"><i class="fa fa-plus"></i> Tambah Kategori</button>
        </div>
        
        <div class="card">
            <table>
                <thead>
                    <tr><th>#</th><th>Nama Kategori</th><th>Bobot Jam</th><th>Deskripsi</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if ($list && $list->num_rows > 0): $no=1; while ($r = $list->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($r['nama_kategori']) ?></strong></td>
                        <td><span style="color:var(--success); font-weight:800; font-size:16px;"><?= $r['bobot_jam'] ?></span> jam</td>
                        <td style="max-width:300px; color:var(--muted); font-size:13px;"><?= htmlspecialchars($r['deskripsi']) ?></td>
                        <td>
                            <div class="action-btns">
                                <button class="btn-xs bx-blue" onclick='openEditModal(<?= json_encode($r) ?>)'><i class="fa fa-edit"></i></button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus kategori ini?')">
                                    <input type="hidden" name="delete" value="1">
                                    <input type="hidden" name="id_kategori" value="<?= $r['id_kategori'] ?>">
                                    <button type="submit" class="btn-xs bx-red"><i class="fa fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5" style="text-align:center; padding:30px; color:var(--muted);">Belum ada kategori kegiatan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit -->
<div class="modal-overlay" id="modalForm">
    <div class="modal">
        <div class="modal-header">
            <h3 id="modalTitle">Tambah Kategori</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fa fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST">
                <input type="hidden" name="add" id="formAction" value="1">
                <input type="hidden" name="id_kategori" id="formId" value="">
                
                <div class="form-group">
                    <label>Nama Kategori Kegiatan</label>
                    <input type="text" name="nama_kategori" id="formNama" required placeholder="Contoh: Panitia Acara BEM">
                </div>
                <div class="form-group">
                    <label>Bobot Jam Kompensasi</label>
                    <input type="number" name="bobot_jam" id="formBobot" required min="1" placeholder="Contoh: 15">
                </div>
                <div class="form-group">
                    <label>Deskripsi (Opsional)</label>
                    <textarea name="deskripsi" id="formDesc" rows="3" placeholder="Deskripsi singkat kegiatan..."></textarea>
                </div>
                <button type="submit" class="btn-submit">Simpan Kategori</button>
            </form>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Kategori';
    document.getElementById('formAction').name = 'add';
    document.getElementById('formId').value = '';
    document.getElementById('formNama').value = '';
    document.getElementById('formBobot').value = '';
    document.getElementById('formDesc').value = '';
    document.getElementById('modalForm').classList.add('show');
}
function openEditModal(data) {
    document.getElementById('modalTitle').textContent = 'Edit Kategori';
    document.getElementById('formAction').name = 'edit';
    document.getElementById('formId').value = data.id_kategori;
    document.getElementById('formNama').value = data.nama_kategori;
    document.getElementById('formBobot').value = data.bobot_jam;
    document.getElementById('formDesc').value = data.deskripsi;
    document.getElementById('modalForm').classList.add('show');
}
function closeModal() {
    document.getElementById('modalForm').classList.remove('show');
}
document.getElementById('modalForm').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

</body>
</html>
