<?php
require_once '../config/koneksi.php';
if (!isLoggedInMahasiswa()) redirect('login.php');

$id  = $_SESSION['mahasiswa_id'];
$mhs = $conn->query("SELECT * FROM mahasiswa WHERE id_mahasiswa=$id")->fetch_assoc();
$komp = $conn->query("SELECT * FROM kompensasi WHERE id_mahasiswa=$id")->fetch_assoc();
if (!$komp) $komp = ['total_jam'=>120,'jam_selesai'=>0,'sisa_jam'=>120];

// Fetch kategori
$kategori_list = $conn->query("SELECT * FROM kategori_kegiatan ORDER BY nama_kategori");


// Notifikasi
$notif_list = $conn->query("SELECT * FROM notifikasi WHERE id_mahasiswa=$id ORDER BY id_notif DESC LIMIT 5");
$unread_q = $conn->query("SELECT COUNT(*) as c FROM notifikasi WHERE id_mahasiswa=$id AND is_read=0")->fetch_assoc();
$unread = $unread_q['c'];

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_kategori = (int)($_POST['id_kategori'] ?? 0);
    $keg_data = $conn->query("SELECT * FROM kategori_kegiatan WHERE id_kategori = $id_kategori")->fetch_assoc();

    if (!$keg_data) {
        $error = 'Pilih kategori kegiatan yang valid!';
    } else {
        $kegiatan = sanitize($keg_data['nama_kategori']);
        $jumlah_jam = (int)$keg_data['bobot_jam'];
        $deskripsi = sanitize($_POST['deskripsi'] ?? '');
        $tanggal = sanitize($_POST['tanggal'] ?? '');
        $bukti = '';

    // Upload file
    if (!empty($_FILES['bukti']['name'])) {
        $ext = strtolower(pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','pdf','doc','docx'];
        if (!in_array($ext, $allowed)) {
            $error = 'Format file tidak didukung! Gunakan JPG, PNG, PDF, DOC, atau DOCX.';
        } elseif ($_FILES['bukti']['size'] > 5*1024*1024) {
            $error = 'Ukuran file maksimal 5MB!';
        } else {
            $filename = 'bukti_' . time() . '_' . $id . '.' . $ext;
            $upload_dir = '../uploads/bukti/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            move_uploaded_file($_FILES['bukti']['tmp_name'], $upload_dir . $filename);
            $bukti = $filename;
        }
    }

    if (!$error) {
        if (empty($kegiatan) || $jumlah_jam < 1) {
            $error = 'Data kegiatan tidak valid!';
        } else {
            $conn->query("INSERT INTO pengajuan (id_mahasiswa, kegiatan, deskripsi, jumlah_jam, bukti, tanggal_pengajuan, status)
                VALUES ($id, '$kegiatan', '$deskripsi', $jumlah_jam, '$bukti', '$tanggal', 'Menunggu')");
            $msg = 'Pengajuan berhasil dikirim! Menunggu verifikasi admin.';
        }
    }
    } // end else valid kategori
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Ajukan Kompensasi - SIKOMA</title>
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
        .btn-logout:hover{background:rgba(220,38,38,.25)}
        .main{margin-left:260px;flex:1;display:flex;flex-direction:column}
        .topbar{background:var(--white);border-bottom:1px solid var(--border);padding:0 32px;height:68px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:40}
        .topbar h1{font-size:18px;font-weight:700;color:var(--navy)}.topbar p{font-size:13px;color:var(--muted)}
        .content{padding:28px 32px;flex:1}
        .page-grid{display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start}
        .card{background:var(--white);border:1px solid var(--border);border-radius:16px;overflow:hidden}
        .card-header{padding:22px 28px;border-bottom:1px solid var(--border)}
        .card-header h2{font-size:17px;font-weight:800;color:var(--navy)}
        .card-header p{font-size:13px;color:var(--muted);margin-top:4px}
        .card-body{padding:28px}
        .alert{display:flex;align-items:flex-start;gap:10px;padding:14px 18px;border-radius:10px;font-size:14px;font-weight:500;margin-bottom:20px}
        .alert-success{background:#F0FDF4;border:1px solid #86EFAC;color:var(--success)}
        .alert-error{background:#FEF2F2;border:1px solid #FCA5A5;color:var(--danger)}
        .form-group{margin-bottom:20px}
        label{display:block;font-size:13px;font-weight:700;color:var(--navy);margin-bottom:7px}
        .required{color:var(--danger)}
        .hint{font-size:12px;color:var(--muted);margin-top:5px;display:flex;align-items:center;gap:5px}
        .hint i{color:var(--blue)}
        input[type=text],input[type=number],input[type=date],textarea,select{
            width:100%;padding:12px 16px;border:1.5px solid var(--border);border-radius:10px;
            font-family:inherit;font-size:14px;color:var(--navy);background:var(--bg);outline:none;transition:all .2s}
        input:focus,textarea:focus,select:focus{border-color:var(--blue);background:var(--white);box-shadow:0 0 0 3px rgba(46,91,168,.1)}
        textarea{resize:vertical;min-height:100px}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}

        /* Upload area */
        .upload-area{
            border:2px dashed var(--border);border-radius:10px;
            padding:28px;text-align:center;cursor:pointer;
            transition:all .2s;position:relative;background:var(--bg);
        }
        .upload-area:hover,.upload-area.dragover{border-color:var(--blue);background:rgba(46,91,168,.04)}
        .upload-area input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
        .upload-icon{font-size:32px;color:var(--blue);margin-bottom:10px;display:block}
        .upload-title{font-size:14px;font-weight:700;color:var(--navy);margin-bottom:4px}
        .upload-sub{font-size:12px;color:var(--muted)}
        .upload-preview{display:none;align-items:center;gap:10px;background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.3);border-radius:8px;padding:10px 14px;margin-top:12px}
        .upload-preview.show{display:flex}
        .upload-preview i{color:var(--success);font-size:16px}
        .upload-preview span{font-size:13px;color:var(--navy);font-weight:600}

        .btn-submit{width:100%;padding:15px;background:linear-gradient(135deg,var(--blue),var(--navy));color:var(--white);border:none;border-radius:12px;font-family:inherit;font-size:16px;font-weight:700;cursor:pointer;transition:all .25s;display:flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 4px 16px rgba(26,43,74,.25)}
        .btn-submit:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(26,43,74,.35)}

        /* Sidebar info cards */
        .info-card{background:var(--white);border:1px solid var(--border);border-radius:16px;padding:22px;margin-bottom:16px}
        .info-card h3{font-size:14px;font-weight:800;color:var(--navy);margin-bottom:16px;display:flex;align-items:center;gap:8px}
        .progress-row{margin-bottom:12px}
        .pr-top{display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px}
        .pr-label{color:var(--muted);font-weight:500}
        .pr-val{color:var(--navy);font-weight:800}
        .progress-bar{height:8px;background:var(--border);border-radius:100px;overflow:hidden}
        .progress-fill{height:100%;border-radius:100px;background:linear-gradient(90deg,var(--blue),var(--gold))}
        .stat-mini{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px}
        .stat-mini-item{background:var(--bg);border-radius:10px;padding:12px;text-align:center}
        .stat-mini-val{font-size:20px;font-weight:800;color:var(--navy)}
        .stat-mini-lbl{font-size:11px;color:var(--muted)}
        .rule-list{list-style:none;display:flex;flex-direction:column;gap:10px}
        .rule-list li{display:flex;align-items:flex-start;gap:10px;font-size:13px;color:var(--text)}
        .rule-list li i{color:var(--blue);margin-top:2px;flex-shrink:0}
        @media(max-width:900px){.page-grid{grid-template-columns:1fr}}
    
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
        <a href="pengajuan.php" class="nav-item active"><i class="fa fa-paper-plane"></i> Ajukan Kegiatan</a>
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
                <div class="mhs-avatar"><?= strtoupper(substr($mhs['nama'],0,1)) ?></div>
            <?php endif; ?>
            <div><div class="mhs-name"><?= htmlspecialchars($mhs['nama']) ?></div><div class="mhs-nim"><?= $mhs['nim'] ?></div></div>
        </div>
        <a href="logout.php" class="btn-logout"><i class="fa fa-sign-out-alt"></i> Keluar</a>
    </div>
</aside>

<div class="main">
    <div class="topbar">
        <div><h1>Ajukan Kegiatan Kompensasi</h1><p>Isi formulir pengajuan dengan lengkap dan benar</p></div>
    </div>
    <div class="content">
        <div class="page-grid">
            <!-- FORM -->
            <div>
                <?php if ($msg): ?><div class="alert alert-success"><i class="fa fa-check-circle fa-lg"></i><div><?= $msg ?> <a href="riwayat.php" style="color:var(--success);font-weight:700">Lihat riwayat →</a></div></div><?php endif; ?>
                <?php if ($error): ?><div class="alert alert-error"><i class="fa fa-exclamation-circle fa-lg"></i><?= $error ?></div><?php endif; ?>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fa fa-paper-plane" style="color:var(--blue)"></i> Form Pengajuan Kompensasi</h2>
                        <p>Pastikan semua data yang kamu isi sudah benar sebelum mengirim.</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="form-group">
                                <label>Kategori Kegiatan <span class="required">*</span></label>
                                <select name="id_kategori" id="kategoriSelect" required onchange="updateJam()">
                                    <option value="" disabled selected>-- Pilih Kategori Kegiatan --</option>
                                    <?php while($k = $kategori_list->fetch_assoc()): ?>
                                    <option value="<?= $k['id_kategori'] ?>" data-jam="<?= $k['bobot_jam'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?> (<?= $k['bobot_jam'] ?> Jam)</option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Deskripsi Kegiatan</label>
                                <textarea name="deskripsi" placeholder="Jelaskan kegiatan yang kamu lakukan, termasuk tempat, waktu, dan peran kamu..."><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Jumlah Jam (Otomatis) <span class="required">*</span></label>
                                    <input type="number" id="inputJam" placeholder="0" readonly style="background:#e2e8f0;cursor:not-allowed;font-weight:bold;">
                                    <div class="hint"><i class="fa fa-info-circle"></i> Sisa jam kamu: <strong style="color:var(--navy)"><?= $komp['sisa_jam'] ?> jam</strong></div>
                                </div>
                                <div class="form-group">
                                    <label>Tanggal Kegiatan <span class="required">*</span></label>
                                    <input type="date" name="tanggal" required value="<?= htmlspecialchars($_POST['tanggal'] ?? date('Y-m-d')) ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Bukti Kegiatan</label>
                                <div class="upload-area" id="uploadArea">
                                    <input type="file" name="bukti" id="fileInput" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" onchange="previewFile(this)">
                                    <i class="fa fa-cloud-upload-alt upload-icon"></i>
                                    <div class="upload-title">Klik atau drag & drop file di sini</div>
                                    <div class="upload-sub">JPG, PNG, PDF, DOC, DOCX &bull; Maks. 5 MB</div>
                                </div>
                                <div class="upload-preview" id="uploadPreview">
                                    <i class="fa fa-check-circle"></i>
                                    <span id="fileName">-</span>
                                </div>
                            </div>
                            <button type="submit" class="btn-submit"><i class="fa fa-paper-plane"></i> Kirim Pengajuan</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- SIDEBAR INFO -->
            <div>
                <div class="info-card">
                    <h3><i class="fa fa-chart-pie" style="color:var(--blue)"></i> Status Kompensasi Kamu</h3>
                    <?php $pct = $komp['total_jam']>0 ? min(100,round($komp['jam_selesai']/$komp['total_jam']*100)) : 0; ?>
                    <div class="progress-row">
                        <div class="pr-top"><span class="pr-label">Progress</span><span class="pr-val"><?= $pct ?>%</span></div>
                        <div class="progress-bar"><div class="progress-fill" style="width:<?= $pct ?>%"></div></div>
                    </div>
                    <div class="stat-mini">
                        <div class="stat-mini-item"><div class="stat-mini-val"><?= $komp['total_jam'] ?></div><div class="stat-mini-lbl">Total Jam</div></div>
                        <div class="stat-mini-item"><div class="stat-mini-val" style="color:var(--success)"><?= $komp['jam_selesai'] ?></div><div class="stat-mini-lbl">Terselesai</div></div>
                        <div class="stat-mini-item"><div class="stat-mini-val" style="color:var(--warn)"><?= $komp['sisa_jam'] ?></div><div class="stat-mini-lbl">Sisa Jam</div></div>
                        <div class="stat-mini-item"><div class="stat-mini-val" style="color:var(--blue)"><?= $komp['total_jam']-$komp['jam_selesai'] ?></div><div class="stat-mini-lbl">Kurang</div></div>
                    </div>
                </div>
                <div class="info-card">
                    <h3><i class="fa fa-info-circle" style="color:var(--gold)"></i> Ketentuan Pengajuan</h3>
                    <ul class="rule-list">
                        <li><i class="fa fa-check-circle"></i> Kegiatan harus bermanfaat bagi masyarakat atau lingkungan kampus</li>
                        <li><i class="fa fa-check-circle"></i> Sertakan bukti kegiatan yang jelas (foto, sertifikat, atau dokumen)</li>
                        <li><i class="fa fa-check-circle"></i> Jumlah jam disesuaikan dengan durasi kegiatan sebenarnya</li>
                        <li><i class="fa fa-check-circle"></i> Pengajuan akan diverifikasi dalam 3×24 jam kerja</li>
                        <li><i class="fa fa-check-circle"></i> Kegiatan yang sudah dilaporkan tidak bisa diubah</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function updateJam() {
    const sel = document.getElementById('kategoriSelect');
    const val = sel.options[sel.selectedIndex].getAttribute('data-jam');
    document.getElementById('inputJam').value = val || '';
}
function previewFile(input) {
    const preview = document.getElementById('uploadPreview');
    const name = document.getElementById('fileName');
    if (input.files && input.files[0]) {
        name.textContent = input.files[0].name + ' (' + (input.files[0].size/1024).toFixed(1) + ' KB)';
        preview.classList.add('show');
    }
}
const ua = document.getElementById('uploadArea');
ua.addEventListener('dragover', e => { e.preventDefault(); ua.classList.add('dragover'); });
ua.addEventListener('dragleave', () => ua.classList.remove('dragover'));
ua.addEventListener('drop', e => { e.preventDefault(); ua.classList.remove('dragover'); });
</script>
</body>
</html>