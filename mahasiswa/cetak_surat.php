<?php
require_once '../config/koneksi.php';
if (!isLoggedInMahasiswa()) redirect('login.php');

$id = $_SESSION['mahasiswa_id'];

// Ambil data mahasiswa dan kompensasi
$mhs = $conn->query("SELECT * FROM mahasiswa WHERE id_mahasiswa = $id")->fetch_assoc();
$komp = $conn->query("SELECT * FROM kompensasi WHERE id_mahasiswa = $id")->fetch_assoc();

if (!$komp || $komp['sisa_jam'] > 0 || $komp['jam_selesai'] < $komp['total_jam']) {
    die("Akses Ditolak. Anda belum menyelesaikan jam kompensasi.");
}

// Format tanggal ke Bahasa Indonesia (misal: 25 Juni 2026)
$bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$tgl_sekarang = date('j') . ' ' . $bulan[date('n')-1] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Keterangan Lunas Kompensasi - <?= htmlspecialchars($mhs['nim']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Times+New+Roman:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #e2e8f0;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }
        .surat-container {
            background: #fff;
            width: 21cm;
            min-height: 29.7cm; /* A4 size */
            padding: 2cm 2.5cm;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: relative;
        }
        .kop-surat {
            text-align: center;
            border-bottom: 3px solid #000;
            padding-bottom: 15px;
            margin-bottom: 30px;
        }
        .kop-surat h1 {
            font-size: 20px;
            margin: 0 0 5px;
            text-transform: uppercase;
        }
        .kop-surat h2 {
            font-size: 16px;
            margin: 0 0 5px;
            font-weight: normal;
        }
        .kop-surat p {
            font-size: 12px;
            margin: 0;
        }
        .judul-surat {
            text-align: center;
            margin-bottom: 40px;
        }
        .judul-surat h3 {
            font-size: 16px;
            text-decoration: underline;
            margin: 0 0 5px;
            text-transform: uppercase;
        }
        .judul-surat p {
            font-size: 14px;
            margin: 0;
        }
        .isi-surat {
            font-size: 14px;
            line-height: 1.6;
            text-align: justify;
        }
        .tabel-biodata {
            width: 100%;
            margin: 20px 0 20px 40px;
            border-collapse: collapse;
        }
        .tabel-biodata td {
            padding: 5px;
            vertical-align: top;
            font-size: 14px;
        }
        .tabel-biodata td:first-child {
            width: 150px;
        }
        .ttd-area {
            margin-top: 60px;
            float: right;
            text-align: left;
            width: 250px;
        }
        .ttd-area p {
            margin: 0 0 80px;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .surat-container {
                box-shadow: none;
                width: 100%;
                height: 100%;
                padding: 0;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="surat-container">
        <!-- KOP SURAT -->
        <div class="kop-surat">
            <h1>KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI</h1>
            <h2>POLITEKNIK NEGERI SIKOMA</h2>
            <p>Jalan Pendidikan No. 123, Kota Pelajar, Provinsi Ilmu Pengetahuan</p>
            <p>Telepon: (021) 1234567, Email: info@sikoma.ac.id, Website: www.sikoma.ac.id</p>
        </div>

        <!-- JUDUL -->
        <div class="judul-surat">
            <h3>SURAT KETERANGAN LUNAS KOMPENSASI</h3>
            <p>Nomor: 123/SIKOMA/KM/<?= date('Y') ?></p>
        </div>

        <!-- ISI -->
        <div class="isi-surat">
            <p>Yang bertanda tangan di bawah ini, Kepala Bagian Administrasi Akademik Politeknik Negeri SIKOMA menerangkan dengan sesungguhnya bahwa mahasiswa tersebut di bawah ini:</p>
            
            <table class="tabel-biodata">
                <tr>
                    <td>Nama</td>
                    <td>: <strong><?= htmlspecialchars($mhs['nama']) ?></strong></td>
                </tr>
                <tr>
                    <td>Nomor Induk Mahasiswa</td>
                    <td>: <?= $mhs['nim'] ?></td>
                </tr>
                <tr>
                    <td>Program Studi</td>
                    <td>: <?= htmlspecialchars($mhs['prodi']) ?></td>
                </tr>
                <tr>
                    <td>Semester</td>
                    <td>: <?= $mhs['semester'] ?></td>
                </tr>
            </table>

            <p>Telah melaksanakan dan menyelesaikan kewajiban jam kompensasi (hukuman disiplin/akademik) dengan total beban sebanyak <strong><?= $komp['total_jam'] ?> jam kerja</strong>. Mahasiswa yang bersangkutan dinyatakan <strong>BEBAS / LUNAS</strong> dari seluruh tanggungan jam kompensasi.</p>
            
            <p>Demikian surat keterangan ini dibuat agar dapat dipergunakan sebagaimana mestinya, khususnya sebagai syarat pendaftaran kelulusan / yudisium / pengambilan ijazah.</p>
        </div>

        <!-- TANDA TANGAN -->
        <div class="ttd-area">
            <p>Kota Pelajar, <?= $tgl_sekarang ?><br>Kepala Bagian Administrasi Akademik,</p>
            <p><strong>Bapak/Ibu Administrator</strong><br>NIP. 19800101 200501 1 001</p>
        </div>
    </div>
</body>
</html>
