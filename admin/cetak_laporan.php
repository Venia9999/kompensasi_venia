<?php
require_once '../config/koneksi.php';
if (!isLoggedInAdmin()) redirect('login.php');

$query = "SELECT m.*, 
            IFNULL(k.total_jam, 120) as total_jam, 
            IFNULL(k.jam_selesai, 0) as jam_selesai, 
            IFNULL(k.sisa_jam, 120) as sisa_jam 
          FROM mahasiswa m
          LEFT JOIN kompensasi k ON m.id_mahasiswa = k.id_mahasiswa
          ORDER BY m.nama ASC";

$list = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kompensasi Mahasiswa</title>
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
            width: 29.7cm; /* A4 Landscape */
            min-height: 21cm;
            padding: 2cm;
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
            margin-bottom: 20px;
        }
        .judul-surat h3 {
            font-size: 16px;
            margin: 0 0 5px;
            text-transform: uppercase;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            font-size: 13px;
        }
        table, th, td {
            border: 1px solid #000;
        }
        th, td {
            padding: 8px 12px;
            text-align: left;
        }
        th {
            background-color: #f3f4f6;
            text-align: center;
            font-weight: bold;
        }
        .text-center { text-align: center; }
        .ttd-area {
            margin-top: 40px;
            float: right;
            text-align: left;
            width: 250px;
            font-size: 14px;
        }
        .ttd-area p {
            margin: 0 0 80px;
        }
        @media print {
            @page { size: landscape; }
            body { background: #fff; padding: 0; }
            .surat-container { box-shadow: none; width: 100%; height: 100%; padding: 0; }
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
            <h3>LAPORAN REKAPITULASI KOMPENSASI MAHASISWA</h3>
            <p>Per Tanggal: <?= date('d F Y') ?></p>
        </div>

        <!-- TABEL DATA -->
        <table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="15%">NIM</th>
                    <th width="25%">Nama Mahasiswa</th>
                    <th width="15%">Program Studi</th>
                    <th width="10%">Semester</th>
                    <th width="10%">Total Jam</th>
                    <th width="10%">Terselesaikan</th>
                    <th width="10%">Sisa Jam</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($list && $list->num_rows > 0): $no=1; while ($r = $list->fetch_assoc()): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td class="text-center"><?= $r['nim'] ?></td>
                    <td><?= htmlspecialchars($r['nama']) ?></td>
                    <td class="text-center"><?= htmlspecialchars($r['prodi']) ?></td>
                    <td class="text-center"><?= $r['semester'] ?></td>
                    <td class="text-center"><?= $r['total_jam'] ?></td>
                    <td class="text-center"><?= $r['jam_selesai'] ?></td>
                    <td class="text-center"><strong><?= $r['sisa_jam'] ?></strong></td>
                </tr>
                <?php endwhile; else: ?>
                <tr>
                    <td colspan="8" class="text-center">Tidak ada data mahasiswa</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- TANDA TANGAN -->
        <div class="ttd-area">
            <p>Kota Pelajar, <?= date('d F Y') ?><br>Kepala Bagian Administrasi Akademik,</p>
            <p><strong><?= htmlspecialchars($_SESSION['admin_nama']) ?></strong><br>Administrator SIKOMA</p>
        </div>
    </div>
</body>
</html>
