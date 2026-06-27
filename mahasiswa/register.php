<?php
require_once '../config/koneksi.php';
if (isLoggedInMahasiswa()) redirect('dashboard.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim      = sanitize($_POST['nim']);
    $nama     = sanitize($_POST['nama']);
    $prodi    = sanitize($_POST['prodi']);
    $semester = (int)$_POST['semester'];
    $email    = sanitize($_POST['email']);
    $password = $_POST['password'];
    $konfirm  = $_POST['konfirmasi'];

    if (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $konfirm) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        $cek = $conn->query("SELECT id_mahasiswa FROM mahasiswa WHERE nim='$nim'");
        if ($cek->num_rows > 0) {
            $error = 'NIM sudah terdaftar! Gunakan NIM lain atau langsung login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $conn->query("INSERT INTO mahasiswa (nim,nama,prodi,semester,email,password) VALUES ('$nim','$nama','$prodi',$semester,'$email','$hash')");
            $new_id = $conn->insert_id;
            // Buat record kompensasi default
            $conn->query("INSERT INTO kompensasi (id_mahasiswa, total_jam, jam_selesai, sisa_jam) VALUES ($new_id, 120, 0, 120)");
            $success = 'Registrasi berhasil! Silakan login dengan NIM dan password kamu.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Mahasiswa - SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --navy: #1A2B4A; --blue: #2E5BA8; --gold: #E8A020; --gold-light: #F5C460;
            --bg: #F0F4FA; --white: #fff; --muted: #6B7A99;
            --border: #D8E2F0; --danger: #DC2626; --success: #16A34A;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #1B3464 0%, var(--navy) 100%);
            display: flex; align-items: center; justify-content: center; padding: 32px 16px;
        }
        .card {
            background: var(--white); border-radius: 24px;
            width: 100%; max-width: 560px;
            box-shadow: 0 24px 80px rgba(0,0,0,.3);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, var(--navy), #1B3464);
            padding: 32px 36px;
            display: flex; align-items: center; gap: 14px;
        }
        .header-logo {
            width: 48px; height: 48px; border-radius: 12px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; font-weight: 800; color: var(--navy);
        }
        .header-text .title { color: #fff; font-size: 20px; font-weight: 800; }
        .header-text .sub   { color: #94A9C9; font-size: 12px; }
        .card-body { padding: 32px 36px; }
        .page-title { font-size: 22px; font-weight: 800; color: var(--navy); margin-bottom: 4px; }
        .page-sub   { font-size: 13px; color: var(--muted); margin-bottom: 24px; }
        .alert {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 13px 16px; border-radius: 10px;
            font-size: 14px; font-weight: 500; margin-bottom: 20px;
        }
        .alert-error   { background: #FEF2F2; border: 1px solid #FCA5A5; color: var(--danger); }
        .alert-success { background: #F0FDF4; border: 1px solid #86EFAC; color: var(--success); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 700; color: var(--navy); margin-bottom: 6px; }
        .required { color: var(--danger); }
        .input-wrap { position: relative; }
        .input-wrap i.ic { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 13px; pointer-events: none; }
        input, select {
            width: 100%; padding: 12px 14px 12px 40px;
            border: 1.5px solid var(--border); border-radius: 10px;
            font-family: inherit; font-size: 14px; color: var(--navy);
            background: var(--bg); outline: none; transition: all .2s;
        }
        select { padding-left: 40px; }
        input:focus, select:focus {
            border-color: var(--blue); background: var(--white);
            box-shadow: 0 0 0 3px rgba(46,91,168,.1);
        }
        .toggle-pass {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: var(--muted); cursor: pointer; font-size: 13px;
        }
        .strength-bar { margin-top: 6px; display: flex; gap: 4px; }
        .str-seg { height: 4px; flex: 1; border-radius: 100px; background: var(--border); transition: background .3s; }
        .str-label { font-size: 11px; color: var(--muted); margin-top: 4px; }
        .btn-submit {
            width: 100%; padding: 15px;
            background: linear-gradient(135deg, var(--blue), var(--navy));
            color: var(--white); border: none; border-radius: 12px;
            font-family: inherit; font-size: 16px; font-weight: 700;
            cursor: pointer; transition: all .25s; margin-top: 8px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,43,74,.3); }
        .login-link {
            text-align: center; margin-top: 20px; font-size: 14px; color: var(--muted);
        }
        .login-link a { color: var(--blue); font-weight: 700; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }
        @media (max-width: 480px) { .form-row { grid-template-columns: 1fr; } .card-body { padding: 24px 20px; } }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <div class="header-logo">S</div>
        <div class="header-text">
            <div class="title">SIKOMA</div>
            <div class="sub">Sistem Informasi Kompensasi Mahasiswa</div>
        </div>
    </div>
    <div class="card-body">
        <div class="page-title">Daftar Akun Mahasiswa</div>
        <div class="page-sub">Isi data diri kamu dengan benar untuk membuat akun.</div>

        <?php if ($error): ?>
        <div class="alert alert-error"><i class="fa fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><i class="fa fa-check-circle"></i><?= $success ?> <a href="login.php" style="color:var(--success);font-weight:700;">Login sekarang →</a></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label>NIM <span class="required">*</span></label>
                    <div class="input-wrap">
                        <i class="fa fa-id-card ic"></i>
                        <input type="text" name="nim" placeholder="Contoh: 12345678" required value="<?= htmlspecialchars($_POST['nim'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Semester <span class="required">*</span></label>
                    <div class="input-wrap">
                        <i class="fa fa-calendar ic"></i>
                        <select name="semester" required>
                            <option value="">Pilih semester</option>
                            <?php for ($i=1;$i<=8;$i++): ?>
                            <option value="<?=$i?>" <?= (($_POST['semester']??'') == $i)?'selected':'' ?>>Semester <?=$i?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label>Nama Lengkap <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fa fa-user ic"></i>
                    <input type="text" name="nama" placeholder="Nama lengkap sesuai KTM" required value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Program Studi <span class="required">*</span></label>
                <div class="input-wrap">
                    <i class="fa fa-graduation-cap ic"></i>
                    <input type="text" name="prodi" placeholder="Contoh: Teknik Informatika" required value="<?= htmlspecialchars($_POST['prodi'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <div class="input-wrap">
                    <i class="fa fa-envelope ic"></i>
                    <input type="email" name="email" placeholder="email@mahasiswa.ac.id" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Password <span class="required">*</span></label>
                    <div class="input-wrap">
                        <i class="fa fa-lock ic"></i>
                        <input type="password" name="password" id="pass1" placeholder="Min. 6 karakter" required oninput="checkStrength(this.value)">
                        <button type="button" class="toggle-pass" onclick="togglePass('pass1','eye1')"><i class="fa fa-eye" id="eye1"></i></button>
                    </div>
                    <div class="strength-bar"><div class="str-seg" id="s1"></div><div class="str-seg" id="s2"></div><div class="str-seg" id="s3"></div><div class="str-seg" id="s4"></div></div>
                    <div class="str-label" id="strLabel">Masukkan password</div>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password <span class="required">*</span></label>
                    <div class="input-wrap">
                        <i class="fa fa-lock ic"></i>
                        <input type="password" name="konfirmasi" id="pass2" placeholder="Ulangi password" required>
                        <button type="button" class="toggle-pass" onclick="togglePass('pass2','eye2')"><i class="fa fa-eye" id="eye2"></i></button>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn-submit"><i class="fa fa-user-plus"></i> Buat Akun Sekarang</button>
        </form>
        <?php endif; ?>

        <div class="login-link">Sudah punya akun? <a href="login.php">Login di sini</a></div>
    </div>
</div>
<script>
function togglePass(id, iconId) {
    const inp = document.getElementById(id);
    const ic  = document.getElementById(iconId);
    inp.type  = inp.type === 'password' ? 'text' : 'password';
    ic.className = inp.type === 'password' ? 'fa fa-eye' : 'fa fa-eye-slash';
}
function checkStrength(val) {
    const segs   = ['s1','s2','s3','s4'];
    const label  = document.getElementById('strLabel');
    const colors = ['#DC2626','#D97706','#2E5BA8','#16A34A'];
    const labels = ['Lemah','Cukup','Baik','Kuat'];
    let score = 0;
    if (val.length >= 6) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    segs.forEach((s, i) => {
        document.getElementById(s).style.background = i < score ? colors[Math.min(score-1,3)] : '#D8E2F0';
    });
    label.textContent = val.length === 0 ? 'Masukkan password' : 'Kekuatan: ' + (labels[score-1] || 'Lemah');
    label.style.color = score > 0 ? colors[Math.min(score-1,3)] : '#6B7A99';
}
</script>
</body>
</html>
