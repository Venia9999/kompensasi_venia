<?php
require_once '../config/koneksi.php';

if (isLoggedInMahasiswa()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nim = sanitize($_POST['nim']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM mahasiswa WHERE nim='$nim'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows == 1) {

        $mahasiswa = $result->fetch_assoc();

        if (password_verify($password, $mahasiswa['password']) || $password === $mahasiswa['password']) {

            $_SESSION['mahasiswa_id']   = $mahasiswa['id_mahasiswa'];
            $_SESSION['mahasiswa_nama'] = $mahasiswa['nama'];
            $_SESSION['mahasiswa_nim']  = $mahasiswa['nim'];

            redirect('dashboard.php');

        } else {
            $error = 'Password salah!';
        }

    } else {
        $error = 'NIM tidak ditemukan!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Mahasiswa - SIKOMA</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        :root {
            --navy:#1A2B4A;
            --blue:#2E5BA8;
            --gold:#E8A020;
            --bg:#F0F4FA;
            --white:#FFFFFF;
            --muted:#6B7A99;
            --border:#D8E2F0;
            --danger:#DC2626;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, var(--navy) 0%, #1B3464 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrap {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            max-width: 900px;
            background: var(--white);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 24px 80px rgba(0,0,0,.35);
        }

        .login-left {
            background: linear-gradient(135deg, var(--navy), #1B3464);
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .brand-logo {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--gold), #F5C460);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: 800;
            color: var(--navy);
        }

        .brand-text .name {
            color: #fff;
            font-size: 20px;
            font-weight: 800;
        }

        .brand-text .sub {
            color: #94A9C9;
            font-size: 12px;
        }

        .left-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 20px;
            padding: 24px 0;
        }

        .admin-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(232,160,32,.15);
            border: 1px solid rgba(232,160,32,.4);
            color: var(--gold);
            padding: 7px 16px;
            border-radius: 100px;
            font-size: 13px;
            font-weight: 600;
            width: fit-content;
        }

        .left-content h2 {
            color: #fff;
            font-size: 28px;
            font-weight: 800;
            line-height: 1.3;
        }

        .left-content p {
            color: #94A9C9;
            font-size: 14px;
            line-height: 1.7;
        }

        .info-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .info-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #94A9C9;
            font-size: 14px;
        }

        .info-list li i {
            color: var(--gold);
            width: 16px;
        }

        .left-footer {
            color: #4A6090;
            font-size: 12px;
        }

        .login-right {
            padding: 48px 44px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-right h3 {
            font-size: 26px;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 6px;
        }

        .login-right p {
            color: var(--muted);
            font-size: 14px;
            margin-bottom: 32px;
        }

        .alert-error {
            background: #FEF2F2;
            border: 1px solid #FCA5A5;
            color: var(--danger);
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--muted);
        }

        input[type=text],
        input[type=password] {
            width: 100%;
            padding: 13px 16px 13px 44px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: inherit;
            font-size: 15px;
            background: var(--bg);
            outline: none;
        }

        .btn-login {
            width: 100%;
            padding: 15px;
            background: #E8A020;
            color: #1A2B4A;
            border: none;
            border-radius: 10px;
            font-family: inherit;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all .2s;
            box-shadow: 0 4px 20px rgba(232,160,32,.4);
    }

        .btn-login:hover {
            background: #F5C460;
            transform: translateY(-2px);
        }

        .back-link {
            display: flex;
            justify-content: center;
            margin-top: 20px;
            text-decoration: none;
            color: var(--muted);
        }

        @media(max-width:768px){
            .login-wrap{
                grid-template-columns:1fr;
            }

            .login-left{
                display:none;
            }
        }
    </style>
</head>
<body>

<div class="login-wrap">

    <div class="login-left">
        <div class="brand">
            <div class="brand-logo">S</div>
            <div class="brand-text">
                <div class="name">SIKOMA</div>
                <div class="sub">Sistem Kompensasi Mahasiswa</div>
            </div>
        </div>

        <div class="left-content">
            <div class="admin-badge">
                <i class="fa fa-user-graduate"></i>
                Portal Mahasiswa
            </div>

            <h2>Pantau dan Kelola Kompensasi Anda Secara Digital</h2>

            <p>
                Portal mahasiswa untuk mengajukan kegiatan kompensasi,
                memantau progress jam kompensasi, dan melihat status
                verifikasi secara real-time.
            </p>

            <ul class="info-list">
                <li><i class="fa fa-check"></i> Pengajuan kompensasi online</li>
                <li><i class="fa fa-check"></i> Upload bukti kegiatan</li>
                <li><i class="fa fa-check"></i> Monitoring progress jam</li>
                <li><i class="fa fa-check"></i> Riwayat pengajuan lengkap</li>
            </ul>
        </div>

        <div class="left-footer">
            © <?= date('Y') ?> SIKOMA. Hak cipta dilindungi.
        </div>
    </div>

    <div class="login-right">

        <h3>Masuk Mahasiswa</h3>
        <p>Gunakan NIM dan password untuk mengakses dashboard mahasiswa.</p>

        <?php if($error): ?>
        <div class="alert-error">
            <i class="fa fa-exclamation-circle"></i>
            <?= $error ?>
        </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>NIM</label>
                <div class="input-wrap">
                    <i class="fa fa-id-card"></i>
                    <input type="text"
                           name="nim"
                           required
                           placeholder="Masukkan NIM">
                </div>
            </div>

            <div class="form-group">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <label style="margin-bottom:0;">Password</label>
                    <a href="lupa_password.php" style="font-size:12px; color:var(--blue); text-decoration:none; font-weight:600;">Lupa Password?</a>
                </div>
                <div class="input-wrap">
                    <i class="fa fa-lock"></i>
                    <input type="password"
                           name="password"
                           required
                           placeholder="Masukkan Password">
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="fa fa-sign-in-alt"></i>
                Masuk ke Dashboard
            </button>

        </form>

        <a href="../index.php" class="back-link">
            <i class="fa fa-arrow-left"></i>&nbsp;
            Kembali ke Beranda
        </a>

    </div>

</div>

</body>
</html>

