<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('../mahasiswa/login.php');

// Detail view
$detail = null;
if (isset($_GET['detail'])) {
    $id = (int)$_GET['detail'];
    $r = $conn->query("SELECT p.*, m.nama, m.nim, m.prodi, m.email, m.semester FROM pengajuan p JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa WHERE p.id_pengajuan = $id");
    if ($r && $r->num_rows) $detail = $r->fetch_assoc();
}

// Filter
$filter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['q'] ?? '');

$where_clauses = [];
if ($filter) $where_clauses[] = "p.status = '$filter'";
if ($search) $where_clauses[] = "(m.nama LIKE '%$search%' OR m.nim LIKE '%$search%')";

$where = !empty($where_clauses) ? "WHERE " . implode(' AND ', $where_clauses) : '';

$list = $conn->query("
    SELECT p.*, m.nama, m.nim, m.prodi
    FROM pengajuan p
    JOIN mahasiswa m ON p.id_mahasiswa = m.id_mahasiswa
    $where
    ORDER BY p.id_pengajuan DESC
");

$counts = [];
foreach (['Menunggu','Disetujui','Ditolak'] as $s) {
    $counts[$s] = $conn->query("SELECT COUNT(*) as c FROM pengajuan WHERE status='$s'")->fetch_assoc()['c'];
}
$counts['Semua'] = array_sum($counts);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan - SIKOMA Admin</title>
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
        .badge-nav { margin-left: auto; background: var(--gold); color: var(--navy); font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 100px; }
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

        /* Filter tabs */
        .filter-tabs { display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap; }
        .tab {
            padding: 9px 20px; border-radius: 10px; border: 1.5px solid var(--border);
            background: var(--white); font-family: inherit; font-size: 14px; font-weight: 600;
            color: var(--muted); cursor: pointer; text-decoration: none; display: flex; align-items: center; gap: 6px;
            transition: all .2s;
        }
        .tab:hover { border-color: var(--blue); color: var(--blue); }
        .tab.active { background: var(--blue); border-color: var(--blue); color: var(--white); }
        .tab .cnt { background: rgba(255,255,255,.25); font-size: 12px; padding: 1px 7px; border-radius: 100px; }
        .tab:not(.active) .cnt { background: var(--bg); color: var(--muted); }

        .card { background: var(--white); border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--bg); padding: 12px 16px; font-size: 12px; font-weight: 700; color: var(--muted); text-align: left; text-transform: uppercase; letter-spacing: .5px; }
        tbody td { padding: 14px 16px; border-bottom: 1px solid var(--border); font-size: 14px; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(240,244,250,.5); }
        .badge { display: inline-flex; align-items: center; gap: 4px; font-size: 12px; font-weight: 600; padding: 4px 12px; border-radius: 100px; }
        .b-warn { background: rgba(217,119,6,.1); color: var(--warn); }
        .b-success { background: rgba(22,163,74,.1); color: var(--success); }
        .b-danger { background: rgba(220,38,38,.1); color: var(--danger); }
        .mhs-name { font-weight: 700; color: var(--navy); }
        .mhs-nim { font-size: 12px; color: var(--muted); }
        .action-btns { display: flex; gap: 6px; }
        .btn-xs { padding: 5px 12px; border-radius: 6px; font-family: inherit; font-size: 12px; font-weight: 600; cursor: pointer; border: none; transition: all .2s; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
        .bx-green { background: rgba(22,163,74,.1); color: var(--success); }
        .bx-green:hover { background: var(--success); color: var(--white); }
        .bx-red { background: rgba(220,38,38,.1); color: var(--danger); }
        .bx-red:hover { background: var(--danger); color: var(--white); }
        .bx-blue { background: rgba(46,91,168,.1); color: var(--blue); }
        .bx-blue:hover { background: var(--blue); color: var(--white); }
        .empty-state { text-align: center; padding: 48px; color: var(--muted); }
        .empty-state i { font-size: 48px; margin-bottom: 12px; display: block; opacity: .3; }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 200; align-items: center; justify-content: center; }
        .modal-overlay.show { display: flex; }
        .modal { background: var(--white); border-radius: 20px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; margin: 20px; }
        .modal-header { padding: 24px 28px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { font-size: 18px; font-weight: 800; color: var(--navy); }
        .modal-close { background: none; border: none; font-size: 20px; color: var(--muted); cursor: pointer; }
        .modal-body { padding: 28px; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .detail-item label { display: block; font-size: 12px; font-weight: 700; color: var(--muted); text-transform: uppercase; letter-spacing: .5px; margin-bottom: 6px; }
        .detail-item p { font-size: 14px; color: var(--navy); font-weight: 500; }
        .detail-full { grid-column: 1/-1; }
        .detail-deskripsi { background: var(--bg); border-radius: 10px; padding: 14px; font-size: 14px; color: var(--text); line-height: 1.6; margin-top: 6px; }
        .modal-actions { padding: 20px 28px; border-top: 1px solid var(--border); display: flex; gap: 10px; justify-content: flex-end; }
        .btn-modal { padding: 11px 22px; border-radius: 10px; font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer; border: none; transition: all .2s; display: flex; align-items: center; gap: 6px; text-decoration: none; }
        .btn-modal-green { background: var(--success); color: var(--white); }
        .btn-modal-green:hover { opacity: .9; }
        .btn-modal-red { background: var(--danger); color: var(--white); }
        .btn-modal-red:hover { opacity: .9; }
        .btn-modal-gray { background: var(--bg); color: var(--muted); border: 1px solid var(--border); }
        .catatan-input { width: 100%; padding: 10px 14px; border: 1.5px solid var(--border); border-radius: 8px; font-family: inherit; font-size: 14px; resize: vertical; margin-top: 16px; }
        .catatan-input:focus { outline: none; border-color: var(--blue); }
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
        <a href="pengajuan.php" class="nav-item active">
            <i class="fa fa-file-alt"></i> Pengajuan
            <?php if ($counts['Menunggu'] > 0): ?><span class="badge-nav"><?= $counts['Menunggu'] ?></span><?php endif; ?>
        </a>
        <a href="mahasiswa.php" class="nav-item"><i class="fa fa-user-graduate"></i> Mahasiswa</a>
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
        <div><h1>Manajemen Pengajuan</h1><p>Verifikasi dan kelola pengajuan kompensasi mahasiswa</p></div>
    </div>
    <div class="content">
        <!-- Filter tabs & Search -->
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; flex-wrap:wrap; gap:16px;">
            <div class="filter-tabs" style="margin-bottom:0;">
                <a href="pengajuan.php" class="tab <?= !$filter ? 'active' : '' ?>">Semua <span class="cnt"><?= $counts['Semua'] ?></span></a>
                <a href="pengajuan.php?status=Menunggu" class="tab <?= $filter === 'Menunggu' ? 'active' : '' ?>">⏳ Menunggu <span class="cnt"><?= $counts['Menunggu'] ?></span></a>
                <a href="pengajuan.php?status=Disetujui" class="tab <?= $filter === 'Disetujui' ? 'active' : '' ?>">✅ Disetujui <span class="cnt"><?= $counts['Disetujui'] ?></span></a>
                <a href="pengajuan.php?status=Ditolak" class="tab <?= $filter === 'Ditolak' ? 'active' : '' ?>">❌ Ditolak <span class="cnt"><?= $counts['Ditolak'] ?></span></a>
            </div>
            <form method="GET" style="display:flex; gap:10px;">
                <?php if($filter): ?><input type="hidden" name="status" value="<?= htmlspecialchars($filter) ?>"><?php endif; ?>
                <input type="text" name="q" value="<?= htmlspecialchars($_GET['q'] ?? '') ?>" placeholder="Cari Nama atau NIM..." style="padding:10px 14px; border:1.5px solid var(--border); border-radius:10px; font-family:inherit; font-size:14px; outline:none; min-width:240px;">
                <button type="submit" style="background:var(--bg); border:1px solid var(--border); color:var(--text); padding:10px 14px; border-radius:10px; cursor:pointer;"><i class="fa fa-search"></i></button>
                <?php if(!empty($_GET['q'])): ?>
                <a href="pengajuan.php<?= $filter ? '?status='.htmlspecialchars($filter) : '' ?>" style="background:rgba(220,38,38,.1); border:1px solid rgba(220,38,38,.2); color:var(--danger); padding:10px 14px; border-radius:10px; text-decoration:none;"><i class="fa fa-times"></i></a>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <table>
                <thead>
                    <tr><th>#</th><th>Mahasiswa</th><th>Kegiatan</th><th>Jumlah Jam</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($list && $list->num_rows > 0): $no = 1; while ($r = $list->fetch_assoc()): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><div class="mhs-name"><?= htmlspecialchars($r['nama']) ?></div><div class="mhs-nim"><?= $r['nim'] ?></div></td>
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
                            <button class="btn-xs bx-blue" onclick='openDetail(<?= json_encode($r) ?>)'><i class="fa fa-eye"></i> Detail</button>
                            <?php if ($r['status'] === 'Menunggu'): ?>
                            <a href="verif_action.php?id=<?= $r['id_pengajuan'] ?>&action=setujui" class="btn-xs bx-green" onclick="return confirm('Setujui pengajuan ini?')"><i class="fa fa-check"></i></a>
                            <a href="verif_action.php?id=<?= $r['id_pengajuan'] ?>&action=tolak" class="btn-xs bx-red" onclick="return confirm('Tolak pengajuan ini?')"><i class="fa fa-times"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="7"><div class="empty-state"><i class="fa fa-inbox"></i>Tidak ada data pengajuan</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL DETAIL -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header">
            <h3>Detail Pengajuan</h3>
            <button class="modal-close" onclick="closeDetail()"><i class="fa fa-times"></i></button>
        </div>
        <div class="modal-body">
            <div class="detail-grid">
                <div class="detail-item"><label>Nama Mahasiswa</label><p id="d-nama">-</p></div>
                <div class="detail-item"><label>NIM</label><p id="d-nim">-</p></div>
                <div class="detail-item"><label>Program Studi</label><p id="d-prodi">-</p></div>
                <div class="detail-item"><label>Jumlah Jam</label><p id="d-jam">-</p></div>
                <div class="detail-item detail-full"><label>Kegiatan</label><p id="d-kegiatan">-</p></div>
                <div class="detail-item detail-full"><label>Deskripsi</label><div class="detail-deskripsi" id="d-deskripsi">-</div></div>
                <div class="detail-item"><label>Tanggal Pengajuan</label><p id="d-tgl">-</p></div>
                <div class="detail-item"><label>Status</label><p id="d-status">-</p></div>
                <div class="detail-item detail-full"><label>Bukti</label><div id="d-bukti" style="margin-top:6px;">-</div></div>
            </div>
            <textarea class="catatan-input" id="d-catatan" rows="3" placeholder="Catatan verifikasi (opsional)..."></textarea>
        </div>
        <div class="modal-actions" id="modal-actions">
            <button class="btn-modal btn-modal-gray" onclick="closeDetail()">Tutup</button>
        </div>
    </div>
</div>

<!-- MODAL LIGHTBOX -->
<div class="modal-overlay" id="lightboxOverlay" style="z-index:9999; background:rgba(0,0,0,0.85);" onclick="closeLightbox()">
    <img id="lightboxImg" src="" style="max-width:90%; max-height:90%; border-radius:10px; object-fit:contain; cursor:zoom-out;">
</div>

<script>
let currentId = null;
function openDetail(data) {
    currentId = data.id_pengajuan;
    document.getElementById('d-nama').textContent = data.nama;
    document.getElementById('d-nim').textContent = data.nim;
    document.getElementById('d-prodi').textContent = data.prodi;
    document.getElementById('d-jam').textContent = data.jumlah_jam + ' jam';
    document.getElementById('d-kegiatan').textContent = data.kegiatan;
    document.getElementById('d-deskripsi').textContent = data.deskripsi || 'Tidak ada deskripsi';
    document.getElementById('d-tgl').textContent = data.tanggal_pengajuan || '-';
    document.getElementById('d-status').textContent = data.status;

    const buktiContainer = document.getElementById('d-bukti');
    if (data.bukti) {
        const ext = data.bukti.split('.').pop().toLowerCase();
        const path = '../uploads/bukti/' + encodeURIComponent(data.bukti);
        if (['jpg', 'jpeg', 'png'].includes(ext)) {
            buktiContainer.innerHTML = `
                <a href="${path}" onclick="openLightbox(event, '${path}')" style="display:inline-block; margin-bottom:10px; cursor:zoom-in;">
                    <img src="${path}" alt="Bukti" style="max-width:100%; max-height:160px; border-radius:8px; border:1px solid var(--border); box-shadow:0 4px 10px rgba(0,0,0,0.08);">
                </a>
                <br>
                <a href="${path}" target="_blank" class="btn-xs bx-blue" style="display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                    <i class="fa fa-external-link-alt"></i> Buka Gambar di Tab Baru
                </a>
            `;
        } else {
            buktiContainer.innerHTML = `
                <a href="${path}" target="_blank" class="btn-xs bx-blue" style="display:inline-flex; align-items:center; gap:6px; text-decoration:none; padding:8px 14px; font-size:13px; font-weight:700;">
                    <i class="fa fa-file-download"></i> Buka / Unduh File Bukti (${ext.toUpperCase()})
                </a>
            `;
        }
    } else {
        buktiContainer.innerHTML = '<span style="color:var(--muted); font-style:italic;">Tidak ada bukti diunggah</span>';
    }

    const actions = document.getElementById('modal-actions');
    actions.innerHTML = '<button class="btn-modal btn-modal-gray" onclick="closeDetail()">Tutup</button>';
    if (data.status === 'Menunggu') {
        actions.innerHTML += `
            <button class="btn-modal btn-modal-green" onclick="doAction('setujui')"><i class="fa fa-check"></i> Setujui</button>
            <button class="btn-modal btn-modal-red" onclick="doAction('tolak')"><i class="fa fa-times"></i> Tolak</button>
        `;
    }
    document.getElementById('modalOverlay').classList.add('show');
}
function closeDetail() { document.getElementById('modalOverlay').classList.remove('show'); }
function openLightbox(e, src) {
    e.preventDefault();
    document.getElementById('lightboxImg').src = src;
    document.getElementById('lightboxOverlay').classList.add('show');
}
function closeLightbox() { document.getElementById('lightboxOverlay').classList.remove('show'); }
function doAction(action) {
    const catatan = document.getElementById('d-catatan').value;
    if (confirm(action === 'setujui' ? 'Setujui pengajuan ini?' : 'Tolak pengajuan ini?')) {
        window.location.href = `verif_action.php?id=${currentId}&action=${action}&catatan=` + encodeURIComponent(catatan);
    }
}
document.getElementById('modalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeDetail();
});

<?php if ($detail): ?>
document.addEventListener('DOMContentLoaded', () => {
    openDetail(<?= json_encode($detail) ?>);
});
<?php endif; ?>
</script>
</body>
</html>