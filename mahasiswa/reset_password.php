<?php
require_once '../config/koneksi.php';

$token = sanitize($_GET['token'] ?? '');
if (!$token) redirect('login.php');

$msg = '';
$error = '';

$sql = "SELECT id_mahasiswa FROM mahasiswa WHERE reset_token='$token'";
$res = $conn->query($sql);

if (!$res || $res->num_rows === 0) {
    die('<div style="font-family:sans-serif; text-align:center; padding:50px;"><h2>Token Tidak Valid</h2><p>Link reset password tidak valid atau sudah kedaluwarsa. Silakan ajukan ulang <a href="lupa_password.php" style="color:#2E5BA8">di sini</a>.</p></div>');
}

$mhs = $res->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass1 = $_POST['pass1'];
    $pass2 = $_POST['pass2'];
    
    if (strlen($pass1) < 5) {
        $error = "Password minimal 5 karakter.";
    } elseif ($pass1 !== $pass2) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        $hash = password_hash($pass1, PASSWORD_DEFAULT);
        $id = $mhs['id_mahasiswa'];
        $conn->query("UPDATE mahasiswa SET password='$hash', reset_token=NULL WHERE id_mahasiswa=$id");
        $msg = "Password berhasil diubah! Anda bisa login sekarang.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - SIKOMA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #F0F4FA; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .card { background: #fff; width: 100%; max-width: 450px; border-radius: 20px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,.05); text-align: center; }
        .icon-wrap { width: 64px; height: 64px; background: rgba(22,163,74,.1); color: #16A34A; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 20px; }
        h2 { color: #1A2B4A; font-size: 22px; font-weight: 800; margin-bottom: 10px; }
        p { color: #6B7A99; font-size: 14px; margin-bottom: 30px; line-height: 1.6; }
        .form-group { text-align: left; margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: 700; color: #1A2B4A; margin-bottom: 8px; }
        input { width: 100%; padding: 14px 16px; border: 1.5px solid #D8E2F0; border-radius: 10px; font-family: inherit; font-size: 14px; outline: none; }
        input:focus { border-color: #2E5BA8; }
        .btn { width: 100%; padding: 15px; background: #16A34A; color: #fff; border: none; border-radius: 10px; font-family: inherit; font-size: 15px; font-weight: 700; cursor: pointer; transition: all .2s; }
        .btn:hover { background: #15803D; }
        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; text-align: left; margin-bottom: 20px; font-weight: 500; display:flex; align-items:center; gap:8px;}
        .alert-error { background: #FEF2F2; color: #DC2626; border: 1px solid #FCA5A5; }
        .alert-success { background: #F0FDF4; color: #16A34A; border: 1px solid #86EFAC; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-wrap"><i class="fa fa-shield-alt"></i></div>
        <h2>Buat Password Baru</h2>
        <p>Silakan masukkan password baru yang kuat untuk akun Anda.</p>

        <?php if($error): ?><div class="alert alert-error"><i class="fa fa-times-circle"></i><?= $error ?></div><?php endif; ?>
        
        <?php if($msg): ?>
            <div class="alert alert-success"><i class="fa fa-check-circle"></i><?= $msg ?></div>
            <a href="login.php" class="btn" style="display:inline-block; text-decoration:none;">Pergi ke Halaman Login</a>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="pass1" required placeholder="Minimal 5 karakter">
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <input type="password" name="pass2" required placeholder="Ketik ulang password">
                </div>
                <button type="submit" class="btn">Simpan Password Baru</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
