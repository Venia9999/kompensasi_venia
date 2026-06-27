<?php
require_once '../config/koneksi.php';

$msg = '';
$error = '';
$reset_link = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim = sanitize($_POST['nim']);
    $sql = "SELECT id_mahasiswa, nama FROM mahasiswa WHERE nim='$nim'";
    $res = $conn->query($sql);
    
    if ($res && $res->num_rows > 0) {
        $mhs = $res->fetch_assoc();
        $token = bin2hex(random_bytes(32));
        $id = $mhs['id_mahasiswa'];
        $conn->query("UPDATE mahasiswa SET reset_token='$token' WHERE id_mahasiswa=$id");
        
        // Construct reset link
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $reset_link = "http://$host/kompensasi_mahasiswa1/mahasiswa/reset_password.php?token=$token";
        $msg = "Permintaan reset password berhasil diproses!";
    } else {
        $error = "Data NIM tidak ditemukan dalam sistem.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F0F4FA; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { background: #fff; width: 100%; max-width: 450px; border-radius: 20px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,.05); text-align: center; }
        .icon-wrap { width: 64px; height: 64px; background: rgba(46,91,168,.1); color: #2E5BA8; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 20px; }
        h2 { color: #1A2B4A; font-size: 22px; font-weight: 800; margin-bottom: 10px; }
        p { color: #6B7A99; font-size: 14px; margin-bottom: 30px; line-height: 1.6; }
        .form-group { text-align: left; margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #1A2B4A; margin-bottom: 8px; }
        input { width: 100%; padding: 14px 16px; border: 1.5px solid #D8E2F0; border-radius: 10px; font-family: inherit; font-size: 14px; outline: none; }
        input:focus { border-color: #2E5BA8; }
        .btn { width: 100%; padding: 15px; background: #2E5BA8; color: #fff; border: none; border-radius: 10px; font-family: inherit; font-size: 15px; font-weight: 700; cursor: pointer; transition: all .2s; }
        .btn:hover { background: #1A2B4A; }
        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; text-align: left; margin-bottom: 20px; font-weight: 500; display:flex; align-items:center; gap:8px;}
        .alert-error { background: #FEF2F2; color: #DC2626; border: 1px solid #FCA5A5; }
        .alert-success { background: #F0FDF4; color: #16A34A; border: 1px solid #86EFAC; }
        .mock-email { background: #F8FAFC; border: 1px dashed #94A9C9; border-radius: 10px; padding: 20px; margin-top: 20px; text-align: left; font-size: 13px; color: #1A2B4A; }
        .mock-email a { color: #2E5BA8; font-weight: 700; word-break: break-all; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-wrap"><i class="fa fa-unlock-alt"></i></div>
        <h2>Lupa Password?</h2>
        <p>Masukkan NIM Anda di bawah ini, dan kami akan membantu Anda mereset password akun SIKOMA Anda.</p>

        <?php if($error): ?><div class="alert alert-error"><i class="fa fa-times-circle"></i><?= $error ?></div><?php endif; ?>
        <?php if($msg): ?>
            <div class="alert alert-success"><i class="fa fa-check-circle"></i><?= $msg ?></div>
            <div class="mock-email">
                <i class="fa fa-envelope" style="color:#6B7A99; margin-bottom:10px; display:block; font-size:20px;"></i>
                <strong>Simulasi Email Terkirim</strong><br>
                Halo mahasiswa, klik link di bawah ini untuk membuat password baru Anda:<br><br>
                <a href="<?= $reset_link ?>"><?= $reset_link ?></a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Nomor Induk Mahasiswa (NIM)</label>
                    <input type="text" name="nim" required placeholder="Contoh: 1941720000">
                </div>
                <button type="submit" class="btn">Kirim Link Reset</button>
            </form>
        <?php endif; ?>

        <a href="login.php" style="display:inline-block; margin-top:20px; font-size:13px; color:#6B7A99; text-decoration:none; font-weight:600;"><i class="fa fa-arrow-left"></i> Kembali ke Login</a>
    </div>
</body>
</html>
