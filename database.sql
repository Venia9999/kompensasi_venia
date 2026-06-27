-- ============================================================
--  SIKOMA - Sistem Informasi Kompensasi Mahasiswa
--  File   : database.sql
--  Jalankan file ini di phpMyAdmin atau MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS kompensasi_mahasiswa;
USE kompensasi_mahasiswa;

-- ── TABEL MAHASISWA ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS mahasiswa (
    id_mahasiswa INT AUTO_INCREMENT PRIMARY KEY,
    nim          VARCHAR(20)  NOT NULL UNIQUE,
    nama         VARCHAR(100) NOT NULL,
    prodi        VARCHAR(100) NOT NULL,
    semester     INT          NOT NULL,
    email        VARCHAR(100),
    password     VARCHAR(255) NOT NULL,
    created_at   TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ── TABEL ADMIN ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS admin (
    id_admin   INT AUTO_INCREMENT PRIMARY KEY,
    nama_admin VARCHAR(100) NOT NULL,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- ── TABEL MATA KULIAH ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS mata_kuliah (
    id_matkul   INT AUTO_INCREMENT PRIMARY KEY,
    kode_matkul VARCHAR(20)  NOT NULL UNIQUE,
    nama_matkul VARCHAR(100) NOT NULL,
    sks         INT          NOT NULL
);

-- ── TABEL KOMPENSASI ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS kompensasi (
    id_kompensasi INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa  INT NOT NULL,
    total_jam     INT DEFAULT 120,
    jam_selesai   INT DEFAULT 0,
    sisa_jam      INT DEFAULT 120,
    FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id_mahasiswa) ON DELETE CASCADE
);

-- ── TABEL PENGAJUAN ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pengajuan (
    id_pengajuan    INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa    INT NOT NULL,
    kegiatan        VARCHAR(255) NOT NULL,
    deskripsi       TEXT,
    jumlah_jam      INT NOT NULL,
    bukti           VARCHAR(255),
    tanggal_pengajuan DATE,
    status          ENUM('Menunggu','Disetujui','Ditolak') DEFAULT 'Menunggu',
    FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id_mahasiswa) ON DELETE CASCADE
);

-- ── TABEL VERIFIKASI ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS verifikasi (
    id_verifikasi      INT AUTO_INCREMENT PRIMARY KEY,
    id_pengajuan       INT NOT NULL,
    id_admin           INT NOT NULL,
    catatan            TEXT,
    tanggal_verifikasi DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengajuan) REFERENCES pengajuan(id_pengajuan) ON DELETE CASCADE,
    FOREIGN KEY (id_admin)     REFERENCES admin(id_admin) ON DELETE CASCADE
);

-- ============================================================
--  DATA DEFAULT
-- ============================================================

-- Admin (password: admin123)
INSERT INTO admin (nama_admin, username, password) VALUES
('Administrator', 'admin', 'admin123')
ON DUPLICATE KEY UPDATE nama_admin = nama_admin;

-- Mata Kuliah
INSERT INTO mata_kuliah (kode_matkul, nama_matkul, sks) VALUES
('IF101', 'Algoritma dan Pemrograman',   3),
('IF102', 'Matematika Diskrit',          3),
('IF201', 'Struktur Data',               3),
('IF202', 'Basis Data',                  3),
('IF301', 'Rekayasa Perangkat Lunak',    3),
('IF302', 'Pemrograman Web',             3),
('IF401', 'Kecerdasan Buatan',           3),
('IF402', 'Keamanan Informasi',          3),
('MK101', 'Bahasa Indonesia',            2),
('MK102', 'Pendidikan Pancasila',        2)
ON DUPLICATE KEY UPDATE nama_matkul = nama_matkul;

-- Mahasiswa (password: mahasiswa123 - plain text, bisa login langsung)
INSERT INTO mahasiswa (nim, nama, prodi, semester, email, password) VALUES
('2021001', 'Ahmad Fauzi',        'Teknik Informatika', 5, 'ahmad.fauzi@mahasiswa.ac.id',    'mahasiswa123'),
('2021002', 'Siti Rahayu',        'Teknik Informatika', 5, 'siti.rahayu@mahasiswa.ac.id',    'mahasiswa123'),
('2021003', 'Budi Santoso',       'Sistem Informasi',   5, 'budi.santoso@mahasiswa.ac.id',   'mahasiswa123'),
('2021004', 'Dewi Kusuma',        'Sistem Informasi',   5, 'dewi.kusuma@mahasiswa.ac.id',    'mahasiswa123'),
('2022001', 'Rizky Pratama',      'Teknik Informatika', 3, 'rizky.pratama@mahasiswa.ac.id',  'mahasiswa123'),
('2022002', 'Anisa Putri',        'Teknik Komputer',    3, 'anisa.putri@mahasiswa.ac.id',    'mahasiswa123'),
('2022003', 'Fajar Nugroho',      'Sistem Informasi',   3, 'fajar.nugroho@mahasiswa.ac.id',  'mahasiswa123'),
('2023001', 'Lestari Wulandari',  'Teknik Informatika', 1, 'lestari.w@mahasiswa.ac.id',      'mahasiswa123')
ON DUPLICATE KEY UPDATE nama = nama;

-- Kompensasi mahasiswa
INSERT INTO kompensasi (id_mahasiswa, total_jam, jam_selesai, sisa_jam)
SELECT id_mahasiswa,
       120,
       CASE
           WHEN nim = '2021001' THEN 80
           WHEN nim = '2021002' THEN 60
           WHEN nim = '2021003' THEN 100
           WHEN nim = '2021004' THEN 45
           WHEN nim = '2022001' THEN 30
           WHEN nim = '2022002' THEN 20
           WHEN nim = '2022003' THEN 50
           ELSE 0
       END,
       CASE
           WHEN nim = '2021001' THEN 40
           WHEN nim = '2021002' THEN 60
           WHEN nim = '2021003' THEN 20
           WHEN nim = '2021004' THEN 75
           WHEN nim = '2022001' THEN 90
           WHEN nim = '2022002' THEN 100
           WHEN nim = '2022003' THEN 70
           ELSE 120
       END
FROM mahasiswa
ON DUPLICATE KEY UPDATE total_jam = total_jam;

-- Pengajuan contoh
INSERT INTO pengajuan (id_mahasiswa, kegiatan, deskripsi, jumlah_jam, tanggal_pengajuan, status)
SELECT m.id_mahasiswa,
       k.kegiatan, k.deskripsi, k.jam, k.tgl, k.status
FROM mahasiswa m
JOIN (
    SELECT '2021001' AS nim, 'Kerja Bakti Lingkungan Kampus' AS kegiatan, 'Membersihkan area sekitar gedung kuliah bersama mahasiswa lain.' AS deskripsi, 8 AS jam, '2024-09-15' AS tgl, 'Disetujui' AS status UNION ALL
    SELECT '2021001', 'Mengajar Les Anak Yatim', 'Mengajar matematika dasar di Panti Asuhan Al-Ikhlas selama 4 minggu.', 16, '2024-10-02', 'Disetujui' UNION ALL
    SELECT '2021001', 'Seminar Nasional Teknologi', 'Mengikuti seminar bertema AI untuk masa depan Indonesia.', 8, '2024-10-20', 'Menunggu' UNION ALL
    SELECT '2021002', 'Donor Darah PMI', 'Mengikuti kegiatan donor darah yang diselenggarakan BEM Fakultas.', 4, '2024-09-10', 'Disetujui' UNION ALL
    SELECT '2021002', 'Penanaman Pohon', 'Kegiatan penanaman 100 pohon di area kampus belakang.', 6, '2024-11-05', 'Disetujui' UNION ALL
    SELECT '2021002', 'Mengajar Koding Anak SD', 'Workshop koding dasar untuk siswa SD kelas 4-6.', 10, '2024-11-18', 'Menunggu' UNION ALL
    SELECT '2021003', 'Panitia Ospek Fakultas', 'Bertugas sebagai panitia divisi acara orientasi mahasiswa baru.', 24, '2024-08-20', 'Disetujui' UNION ALL
    SELECT '2021003', 'Bakti Sosial Desa Binaan', 'Membantu kegiatan posyandu dan penyuluhan kesehatan di desa.', 16, '2024-10-12', 'Disetujui' UNION ALL
    SELECT '2021003', 'Lomba Desain Web Antar Kampus', 'Berpartisipasi dalam lomba dan membantu kesiapan tim.', 12, '2024-11-22', 'Disetujui' UNION ALL
    SELECT '2021004', 'Perpustakaan Kampus - Shelving', 'Membantu menata dan mengkatalogkan buku di perpustakaan.', 12, '2024-09-25', 'Disetujui' UNION ALL
    SELECT '2021004', 'Workshop Kewirausahaan', 'Mengikuti workshop dan membantu sebagai MC acara.', 8, '2024-10-30', 'Ditolak' UNION ALL
    SELECT '2021004', 'Pendampingan UMKM Digital', 'Membantu UMKM sekitar kampus dalam pembuatan toko online.', 20, '2024-11-10', 'Menunggu' UNION ALL
    SELECT '2022001', 'Relawan Bencana Banjir', 'Membantu distribusi logistik korban banjir di kecamatan setempat.', 16, '2024-10-05', 'Disetujui' UNION ALL
    SELECT '2022001', 'Lomba Debat Bahasa Inggris', 'Berpartisipasi sebagai peserta lomba debat antar universitas.', 8, '2024-11-14', 'Menunggu' UNION ALL
    SELECT '2022002', 'Pendampingan Belajar Daring', 'Membantu siswa SMP belajar online selama 2 bulan.', 20, '2024-10-01', 'Disetujui'
) AS k ON m.nim = k.nim;

-- Verifikasi untuk pengajuan yang sudah Disetujui/Ditolak
INSERT INTO verifikasi (id_pengajuan, id_admin, catatan)
SELECT p.id_pengajuan, 1,
    CASE p.status
        WHEN 'Disetujui' THEN 'Bukti kegiatan valid dan lengkap. Jam kompensasi telah dikreditkan.'
        WHEN 'Ditolak'   THEN 'Kegiatan tidak termasuk dalam kategori kompensasi yang diakui. Silakan ajukan ulang dengan kegiatan yang sesuai.'
    END
FROM pengajuan p
WHERE p.status IN ('Disetujui', 'Ditolak');

-- ── TABEL PESAN (CHAT) ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS pesan (
    id_pesan INT AUTO_INCREMENT PRIMARY KEY,
    id_pengirim INT NOT NULL,
    tipe_pengirim ENUM('admin', 'mahasiswa') NOT NULL,
    id_penerima INT NOT NULL,
    tipe_penerima ENUM('admin', 'mahasiswa') NOT NULL,
    pesan TEXT NOT NULL,
    waktu_kirim DATETIME DEFAULT CURRENT_TIMESTAMP,
    status_baca TINYINT(1) DEFAULT 0
);
