<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('login.php');

$msg = '';
$error = '';

// Tambah
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tambah') {
    $kode = sanitize($_POST['kode_matkul']);
    $nama = sanitize($_POST['nama_matkul']);
    $sks  = (int)$_POST['sks'];
    $cek  = $conn->query("SELECT id_matkul FROM mata_kuliah WHERE kode_matkul='$kode'");
    if ($cek->num_rows > 0) {
        $error = 'Kode mata kuliah sudah ada!';
    } else {
        $conn->query("INSERT INTO mata_kuliah (kode_matkul, nama_matkul, sks) VALUES ('$kode','$nama',$sks)");
        $msg = 'Mata kuliah berhasil ditambahkan!';
    }
}

// Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $id   = (int)$_POST['id_matkul'];
    $kode = sanitize($_POST['kode_matkul']);
    $nama = sanitize($_POST['nama_matkul']);
    $sks  = (int)$_POST['sks'];
    $conn->query("UPDATE mata_kuliah SET kode_matkul='$kode', nama_matkul='$nama', sks=$sks WHERE id_matkul=$id");
    $msg = 'Mata kuliah berhasil diperbarui!';
}

// Hapus
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM mata_kuliah WHERE id_matkul=$id");
    redirect('matkul.php?deleted=1');
}

$list = $conn->query("SELECT * FROM mata_kuliah ORDER BY kode_matkul ASC");
$total = $conn->query("SELECT COUNT(*) as c FROM mata_kuliah")->fetch_assoc()['c'];
$total_sks = $conn->query("SELECT SUM(sks) as s FROM mata_kuliah")->fetch_assoc()['s'] ?? 0;

$menunggu = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='Menunggu'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Mata Kuliah - SIKOMA Admin</title>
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
        .topbar h1{font-size:18px;font-weight:700;color:var(--navy)}.topbar p{font-size:13px;color:var(--muted)}
        .content{padding:28px 32px;flex:1}

        .alert{display:flex;align-items:center;gap:10px;padding:13px 16px;border-radius:10px;font-size:14px;font-weight:500;margin-bottom:20px}
        .alert-success{background:#F0FDF4;border:1px solid #86EFAC;color:var(--success)}
        .alert-error{background:#FEF2F2;border:1px solid #FCA5A5;color:var(--danger)}

        /* Summary */
        .sum-row{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px}
        .sum-card{background:var(--white);border:1px solid var(--border);border-radius:14px;padding:20px;display:flex;align-items:center;gap:14px}
        .sum-icon{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0}
        .si-blue{background:rgba(46,91,168,.1);color:var(--blue)}
        .si-gold{background:rgba(232,160,32,.1);color:var(--gold)}
        .si-green{background:rgba(22,163,74,.1);color:var(--success)}
        .sum-val{font-size:22px;font-weight:800;color:var(--navy)}.sum-lbl{font-size:12px;color:var(--muted)}

        .top-row{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
        .btn-primary{background:var(--blue);color:var(--white);padding:10px 20px;border-radius:10px;font-family:inherit;font-size:14px;font-weight:700;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none;transition:all .2s}
        .btn-primary:hover{background:var(--navy)}

        /* Table */
        .card{background:var(--white);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        table{width:100%;border-collapse:collapse}
        thead th{background:var(--bg);padding:12px 16px;font-size:12px;font-weight:700;color:var(--muted);text-align:left;text-transform:uppercase;letter-spacing:.5px}
        tbody td{padding:14px 16px;border-bottom:1px solid var(--border);font-size:14px;vertical-align:middle}
        tbody tr:last-child td{border-bottom:none}
        tbody tr:hover{background:rgba(240,244,250,.5)}
        .kode-badge{display:inline-flex;align-items:center;background:rgba(46,91,168,.08);border:1px solid rgba(46,91,168,.2);color:var(--blue);padding:4px 12px;border-radius:6px;font-size:13px;font-weight:700;font-family:monospace}
        .sks-badge{display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:50%;background:var(--bg);border:1.5px solid var(--border);font-weight:800;font-size:13px;color:var(--navy)}
        .action-btns{display:flex;gap:6px}
        .btn-xs{padding:5px 12px;border-radius:6px;font-family:inherit;font-size:12px;font-weight:600;cursor:pointer;border:none;transition:all .2s;text-decoration:none;display:inline-flex;align-items:center;gap:4px}
        .bx-blue{background:rgba(46,91,168,.1);color:var(--blue)}.bx-blue:hover{background:var(--blue);color:#fff}
        .bx-red{background:rgba(220,38,38,.1);color:var(--danger)}.bx-red:hover{background:var(--danger);color:#fff}
        .empty-state{text-align:center;padding:48px;color:var(--muted)}.empty-state i{font-size:48px;margin-bottom:12px;display:block;opacity:.3}

        /* Modal */
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center}
        .modal-overlay.show{display:flex}
        .modal{background:var(--white);border-radius:20px;width:100%;max-width:480px;margin:20px}
        .modal-header{padding:24px 28px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center}
        .modal-header h3{font-size:18px;font-weight:800;color:var(--navy)}
        .modal-close{background:none;border:none;font-size:20px;color:var(--muted);cursor:pointer}
        .modal-body{padding:28px;display:flex;flex-direction:column;gap:16px}
        .form-group label{display:block;font-size:13px;font-weight:700;color:var(--navy);margin-bottom:7px}
        .input-wrap{position:relative}
        .input-wrap i.ic{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:13px;pointer-events:none}
        .form-group input,.form-group select{width:100%;padding:11px 14px 11px 40px;border:1.5px solid var(--border);border-radius:10px;font-family:inherit;font-size:14px;background:var(--bg);color:var(--navy);outline:none}
        .form-group input:focus,.form-group select:focus{border-color:var(--blue);background:var(--white)}
        .modal-footer{padding:20px 28px;border-top:1px solid var(--border);display:flex;gap:10px;justify-content:flex-end}
        .btn-cancel{padding:10px 20px;border-radius:8px;font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;background:var(--bg);color:var(--muted);border:1px solid var(--border)}
        .btn-submit{padding:10px 24px;border-radius:8px;font-family:inherit;font-size:14px;font-weight:700;cursor:pointer;background:var(--blue);color:#fff;border:none;display:flex;align-items:center;gap:8px}
    </style>
</head>
<body>
<aside class="sidebar">
    <div class="sidebar-brand"><div class="sidebar-logo">S</div><div><div class="title">SIKOMA</div><div class="sub">Admin Panel</div></div></div>
    <nav class="sidebar-nav">
        <div class="nav-label">Menu Utama</div>
        <a href="dashboard.php" class="nav-item"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="pengajuan.php" class="nav-item">
            <i class="fa fa-file-alt"></i> Pengajuan
            <?php if ($menunggu>0): ?><span class="badge-nav"><?= $menunggu ?></span><?php endif; ?>
        </a>
        <a href="mahasiswa.php" class="nav-item"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
        <a href="chat.php" class="nav-item"><i class="fa fa-comments"></i> Chat Mahasiswa</a>
        <div class="nav-label">Data Master</div>`n        <a href="kategori.php" class="nav-item"><i class="fa fa-tags"></i> Kategori Kegiatan</a>`n        <a href="matkul.php" class="nav-item active"><i class="fa fa-book"></i> Mata Kuliah</a>
        <a href="verifikasi.php" class="nav-item"><i class="fa fa-history"></i> Riwayat Verifikasi</a>
    </nav>
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_nama'],0,1)) ?></div>
            <div><div class="admin-name"><?= htmlspecialchars($_SESSION['admin_nama']) ?></div><div class="admin-role">Administrator</div></div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div><h1>Data Mata Kuliah</h1><p>Kelola daftar mata kuliah yang tersedia</p></div>
    </div>
    <div class="content">
        <?php if ($msg): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i><?= $msg ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><i class="fa fa-exclamation-circle"></i><?= $error ?></div><?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i>Mata kuliah berhasil dihapus!</div><?php endif; ?>

        <!-- Summary -->
        <div class="sum-row">
            <div class="sum-card"><div class="sum-icon si-blue"><i class="fa fa-book"></i></div><div><div class="sum-val"><?= $total ?></div><div class="sum-lbl">Total Mata Kuliah</div></div></div>
            <div class="sum-card"><div class="sum-icon si-gold"><i class="fa fa-layer-group"></i></div><div><div class="sum-val"><?= $total_sks ?></div><div class="sum-lbl">Total SKS</div></div></div>
            <div class="sum-card"><div class="sum-icon si-green"><i class="fa fa-calculator"></i></div><div><div class="sum-val"><?= $total > 0 ? round($total_sks/$total, 1) : 0 ?></div><div class="sum-lbl">Rata-rata SKS</div></div></div>
        </div>

        <div class="top-row">
            <div></div>
            <button class="btn-primary" onclick="openModal()"><i class="fa fa-plus"></i> Tambah Mata Kuliah</button>
        </div>

        <div class="card">
            <table>
                <thead>
                    <tr><th>#</th><th>Kode</th><th>Nama Mata Kuliah</th><th style="text-align:center">SKS</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($list && $list->num_rows > 0): $no=1; $list->data_seek(0); while ($r=$list->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><span class="kode-badge"><?= htmlspecialchars($r['kode_matkul']) ?></span></td>
                    <td><strong><?= htmlspecialchars($r['nama_matkul']) ?></strong></td>
                    <td style="text-align:center"><span class="sks-badge"><?= $r['sks'] ?></span></td>
                    <td>
                        <div class="action-btns">
                            <button class="btn-xs bx-blue" onclick='openEdit(<?= json_encode($r) ?>)'><i class="fa fa-edit"></i> Edit</button>
                            <a href="matkul.php?hapus=<?= $r['id_matkul'] ?>" class="btn-xs bx-red" onclick="return confirm('Hapus mata kuliah ini?')"><i class="fa fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="5"><div class="empty-state"><i class="fa fa-book-open"></i>Belum ada data mata kuliah</div></td></tr>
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
            <h3 id="modalTitle">Tambah Mata Kuliah</h3>
            <button class="modal-close" onclick="closeModal()"><i class="fa fa-times"></i></button>
        </div>
        <form method="POST" id="matkulForm">
            <input type="hidden" name="action" id="formAction" value="tambah">
            <input type="hidden" name="id_matkul" id="idMatkul" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label>Kode Mata Kuliah <span style="color:red">*</span></label>
                    <div class="input-wrap"><i class="fa fa-hashtag ic"></i><input type="text" name="kode_matkul" id="f_kode" placeholder="Contoh: MK001, IF201" required></div>
                </div>
                <div class="form-group">
                    <label>Nama Mata Kuliah <span style="color:red">*</span></label>
                    <div class="input-wrap"><i class="fa fa-book ic"></i><input type="text" name="nama_matkul" id="f_nama" placeholder="Contoh: Pemrograman Web" required></div>
                </div>
                <div class="form-group">
                    <label>Jumlah SKS <span style="color:red">*</span></label>
                    <div class="input-wrap"><i class="fa fa-layer-group ic"></i>
                        <select name="sks" id="f_sks" required>
                            <?php for ($i=1;$i<=6;$i++): ?><option value="<?=$i?>"><?=$i?> SKS</option><?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal()">Batal</button>
                <button type="submit" class="btn-submit"><i class="fa fa-save"></i> <span id="btnText">Simpan</span></button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Mata Kuliah';
    document.getElementById('formAction').value = 'tambah';
    document.getElementById('idMatkul').value = '';
    document.getElementById('f_kode').value = '';
    document.getElementById('f_nama').value = '';
    document.getElementById('f_sks').value = '2';
    document.getElementById('btnText').textContent = 'Simpan';
    document.getElementById('modalTambah').classList.add('show');
}
function openEdit(data) {
    document.getElementById('modalTitle').textContent = 'Edit Mata Kuliah';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('idMatkul').value = data.id_matkul;
    document.getElementById('f_kode').value = data.kode_matkul;
    document.getElementById('f_nama').value = data.nama_matkul;
    document.getElementById('f_sks').value = data.sks;
    document.getElementById('btnText').textContent = 'Update';
    document.getElementById('modalTambah').classList.add('show');
}
function closeModal() { document.getElementById('modalTambah').classList.remove('show'); }
document.getElementById('modalTambah').addEventListener('click', function(e){ if(e.target===this) closeModal(); });
</script>
</body>
</html>