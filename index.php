<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIKOMA - Sistem Informasi Kompensasi Mahasiswa</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --navy:   #1A2B4A;
            --blue:   #2E5BA8;
            --blue-light: #4A7FD4;
            --gold:   #E8A020;
            --gold-light: #F5C460;
            --bg:     #F0F4FA;
            --white:  #FFFFFF;
            --text:   #1A2B4A;
            --muted:  #6B7A99;
            --border: #D8E2F0;
            --success:#16A34A;
            --danger: #DC2626;
            --warn:   #D97706;
        }

        html { scroll-behavior: smooth; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
        }

        /* ── NAVBAR ─────────────────────────────────── */
        nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            background: rgba(26,43,74,0.97);
            backdrop-filter: blur(12px);
            display: flex; align-items: center; justify-content: space-between;
            padding: 0 5%;
            height: 68px;
            border-bottom: 2px solid var(--gold);
        }
        .nav-brand {
            display: flex; align-items: center; gap: 12px;
            text-decoration: none;
        }
        .nav-logo {
            width: 42px; height: 42px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; color: var(--navy); font-weight: 800;
        }
        .nav-title { color: var(--white); }
        .nav-title span { display: block; }
        .nav-title .main { font-size: 17px; font-weight: 700; letter-spacing: 0.5px; }
        .nav-title .sub  { font-size: 11px; font-weight: 400; color: #94A9C9; }
        .nav-links { display: flex; gap: 8px; align-items: center; }
        .nav-links a {
            color: #94A9C9; text-decoration: none;
            padding: 8px 16px; border-radius: 8px;
            font-size: 14px; font-weight: 500;
            transition: all .2s;
        }
        .nav-links a:hover { color: var(--white); background: rgba(255,255,255,.08); }
        .btn-nav-login {
            background: var(--gold) !important;
            color: var(--navy) !important;
            font-weight: 700 !important;
            padding: 9px 20px !important;
        }
        .btn-nav-login:hover { background: var(--gold-light) !important; }

        /* ── HERO ────────────────────────────────────── */
        .hero {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--navy) 0%, #0F1E38 50%, #1B3464 100%);
            display: flex; flex-direction: column; justify-content: center;
            padding: 100px 5% 60px;
            position: relative; overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute; inset: 0;
            background: radial-gradient(ellipse at 70% 50%, rgba(46,91,168,0.3) 0%, transparent 60%);
        }
        .hero-grid {
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 60px; align-items: center;
            max-width: 1200px; margin: 0 auto; width: 100%;
            position: relative; z-index: 1;
        }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(232,160,32,0.15);
            border: 1px solid rgba(232,160,32,0.4);
            color: var(--gold); padding: 6px 16px; border-radius: 100px;
            font-size: 13px; font-weight: 600; margin-bottom: 24px;
        }
        .hero h1 {
            font-size: clamp(32px, 4vw, 52px);
            font-weight: 800; line-height: 1.2;
            color: var(--white); margin-bottom: 20px;
        }
        .hero h1 .highlight {
            background: linear-gradient(90deg, var(--gold), var(--gold-light));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .hero p {
            color: #94A9C9; font-size: 16px; line-height: 1.75;
            margin-bottom: 36px; max-width: 500px;
        }
        .hero-btns { display: flex; gap: 14px; flex-wrap: wrap; }
        .btn-primary {
            background: var(--gold);
            color: var(--navy);
            padding: 14px 28px; border-radius: 10px;
            font-weight: 700; font-size: 15px;
            text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
            transition: all .2s; box-shadow: 0 4px 20px rgba(232,160,32,.4);
        }
        .btn-primary:hover { background: var(--gold-light); transform: translateY(-2px); }
        .btn-outline {
            border: 2px solid rgba(255,255,255,.25);
            color: var(--white);
            padding: 14px 28px; border-radius: 10px;
            font-weight: 600; font-size: 15px;
            text-decoration: none; display: inline-flex; align-items: center; gap: 8px;
            transition: all .2s;
        }
        .btn-outline:hover { border-color: var(--white); background: rgba(255,255,255,.08); }

        /* Hero Stats Card */
        .hero-card {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 20px; padding: 32px;
            backdrop-filter: blur(10px);
        }
        .hero-card-title {
            color: var(--gold); font-size: 13px; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 24px;
            display: flex; align-items: center; gap: 8px;
        }
        .stat-rows { display: flex; flex-direction: column; gap: 16px; }
        .stat-row {
            display: flex; align-items: center; gap: 16px;
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 12px; padding: 16px;
        }
        .stat-icon {
            width: 44px; height: 44px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; flex-shrink: 0;
        }
        .stat-icon.gold  { background: rgba(232,160,32,.2); color: var(--gold); }
        .stat-icon.blue  { background: rgba(46,91,168,.3);  color: #7EB3FF; }
        .stat-icon.green { background: rgba(22,163,74,.2);  color: #4ADE80; }
        .stat-icon.red   { background: rgba(220,38,38,.2);  color: #F87171; }
        .stat-info { flex: 1; }
        .stat-label { color: #94A9C9; font-size: 12px; font-weight: 500; }
        .stat-val   { color: var(--white); font-size: 18px; font-weight: 700; }
        .stat-badge {
            font-size: 11px; padding: 3px 10px; border-radius: 100px; font-weight: 600;
        }
        .badge-green { background: rgba(22,163,74,.2); color: #4ADE80; }
        .badge-warn  { background: rgba(217,119,6,.2);  color: #FCD34D; }

        /* ── MARQUEE INFO ────────────────────────────── */
        .info-ticker {
            background: var(--gold);
            padding: 10px 0; overflow: hidden;
        }
        .ticker-inner {
            display: flex; gap: 60px;
            animation: ticker 25s linear infinite;
            white-space: nowrap;
        }
        .ticker-item {
            color: var(--navy); font-weight: 700; font-size: 13px;
            display: inline-flex; align-items: center; gap: 8px;
        }
        @keyframes ticker { from { transform: translateX(0); } to { transform: translateX(-50%); } }

        /* ── SECTION STYLES ─────────────────────────── */
        section { padding: 80px 5%; }
        .section-header { text-align: center; margin-bottom: 56px; }
        .section-eye {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--blue); font-size: 13px; font-weight: 700;
            letter-spacing: 1.5px; text-transform: uppercase; margin-bottom: 14px;
        }
        .section-eye::before, .section-eye::after {
            content: ''; display: block;
            width: 24px; height: 2px; background: var(--blue);
        }
        .section-title {
            font-size: clamp(26px, 3vw, 38px);
            font-weight: 800; color: var(--navy); line-height: 1.25;
        }
        .section-sub { color: var(--muted); font-size: 15px; margin-top: 12px; max-width: 560px; margin-left: auto; margin-right: auto; }

        /* ── HOW IT WORKS ────────────────────────────── */
        #cara-kerja { background: var(--white); }
        .steps-grid {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 24px; max-width: 1100px; margin: 0 auto;
            position: relative;
        }
        .steps-grid::before {
            content: '';
            position: absolute; top: 32px; left: 15%; right: 15%;
            height: 2px; background: linear-gradient(90deg, var(--blue), var(--gold));
            z-index: 0;
        }
        .step-card {
            text-align: center; position: relative; z-index: 1;
        }
        .step-num {
            width: 64px; height: 64px; border-radius: 50%;
            background: linear-gradient(135deg, var(--blue), var(--navy));
            color: var(--white); font-size: 22px; font-weight: 800;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 8px 24px rgba(46,91,168,.3);
            border: 3px solid var(--white);
        }
        .step-icon { font-size: 22px; color: var(--gold); display: block; margin-bottom: 10px; }
        .step-title { font-size: 16px; font-weight: 700; color: var(--navy); margin-bottom: 8px; }
        .step-desc  { font-size: 13px; color: var(--muted); line-height: 1.6; }

        /* ── FITUR ───────────────────────────────────── */
        #fitur { background: var(--bg); }
        .fitur-grid {
            display: grid; grid-template-columns: repeat(3, 1fr);
            gap: 24px; max-width: 1100px; margin: 0 auto;
        }
        .fitur-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px; padding: 28px;
            transition: all .25s;
        }
        .fitur-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 36px rgba(26,43,74,.1);
            border-color: var(--blue-light);
        }
        .fitur-icon {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; margin-bottom: 18px;
        }
        .fi-blue  { background: rgba(46,91,168,.1);  color: var(--blue); }
        .fi-gold  { background: rgba(232,160,32,.1); color: var(--gold); }
        .fi-green { background: rgba(22,163,74,.1);  color: var(--success); }
        .fi-navy  { background: rgba(26,43,74,.1);   color: var(--navy); }
        .fi-red   { background: rgba(220,38,38,.1);  color: var(--danger); }
        .fi-teal  { background: rgba(20,184,166,.1); color: #0D9488; }
        .fitur-title { font-size: 17px; font-weight: 700; color: var(--navy); margin-bottom: 10px; }
        .fitur-desc  { font-size: 14px; color: var(--muted); line-height: 1.6; }
        .fitur-tags  { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 14px; }
        .tag {
            font-size: 11px; font-weight: 600;
            padding: 3px 10px; border-radius: 100px;
            background: var(--bg); color: var(--blue);
            border: 1px solid var(--border);
        }

        /* ── STATISTIK ───────────────────────────────── */
        #statistik {
            background: linear-gradient(135deg, var(--navy) 0%, #1B3464 100%);
        }
        #statistik .section-title { color: var(--white); }
        #statistik .section-sub   { color: #94A9C9; }
        #statistik .section-eye   { color: var(--gold); }
        #statistik .section-eye::before, #statistik .section-eye::after { background: var(--gold); }
        .stats-row {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: 24px; max-width: 1100px; margin: 0 auto;
        }
        .stat-box {
            text-align: center;
            background: rgba(255,255,255,.06);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 16px; padding: 32px 20px;
        }
        .stat-box-val {
            font-size: 42px; font-weight: 800;
            background: linear-gradient(90deg, var(--gold), var(--gold-light));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .stat-box-label { color: #94A9C9; font-size: 14px; margin-top: 8px; }
        .stat-box-icon  { font-size: 28px; color: var(--gold); margin-bottom: 14px; }

        /* ── AKSES PANEL ─────────────────────────────── */
        #akses { background: var(--white); }
        .akses-grid {
            display: grid; grid-template-columns: 1fr 1fr;
            gap: 32px; max-width: 900px; margin: 0 auto;
        }
        .akses-card {
            border-radius: 20px; overflow: hidden;
            box-shadow: 0 8px 32px rgba(26,43,74,.1);
            transition: transform .25s;
        }
        .akses-card:hover { transform: translateY(-6px); }
        .akses-header {
            padding: 36px 32px 24px;
        }
        .akses-header.blue  { background: linear-gradient(135deg, var(--blue), var(--navy)); }
        .akses-header.gold  { background: linear-gradient(135deg, var(--gold), #C47A10); }
        .akses-header-icon { font-size: 40px; margin-bottom: 14px; }
        .akses-header h3 { font-size: 24px; font-weight: 800; color: var(--white); }
        .akses-header p  { color: rgba(255,255,255,.7); font-size: 14px; margin-top: 6px; }
        .akses-body { background: var(--white); padding: 24px 32px 32px; }
        .akses-list { list-style: none; margin-bottom: 24px; }
        .akses-list li {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 0; border-bottom: 1px solid var(--border);
            font-size: 14px; color: var(--text);
        }
        .akses-list li:last-child { border-bottom: none; }
        .akses-list li i { color: var(--success); font-size: 13px; }
        .btn-akses {
            display: block; text-align: center;
            padding: 14px; border-radius: 10px;
            font-weight: 700; font-size: 15px;
            text-decoration: none; transition: all .2s;
        }
        .btn-akses.blue { background: var(--blue); color: var(--white); }
        .btn-akses.blue:hover { background: var(--navy); }
        .btn-akses.gold { background: var(--gold); color: var(--navy); }
        .btn-akses.gold:hover { background: var(--gold-light); }

        /* ── FOOTER ──────────────────────────────────── */
        footer {
            background: var(--navy);
            color: #94A9C9; padding: 40px 5%;
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 16px;
        }
        .footer-brand { display: flex; align-items: center; gap: 12px; }
        .footer-brand .logo {
            width: 36px; height: 36px; border-radius: 8px;
            background: linear-gradient(135deg, var(--gold), var(--gold-light));
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; font-weight: 800; color: var(--navy);
        }
        .footer-brand p { font-size: 14px; color: var(--white); font-weight: 600; }
        .footer-brand span { font-size: 12px; color: #94A9C9; }
        .footer-copy { font-size: 13px; }
        .footer-links { display: flex; gap: 20px; }
        .footer-links a { color: #94A9C9; text-decoration: none; font-size: 13px; }
        .footer-links a:hover { color: var(--gold); }

        /* ── RESPONSIVE ──────────────────────────────── */
        @media (max-width: 900px) {
            .hero-grid    { grid-template-columns: 1fr; }
            .fitur-grid   { grid-template-columns: 1fr 1fr; }
            .steps-grid   { grid-template-columns: 1fr 1fr; }
            .steps-grid::before { display: none; }
            .stats-row    { grid-template-columns: 1fr 1fr; }
            .akses-grid   { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .fitur-grid { grid-template-columns: 1fr; }
            .stats-row  { grid-template-columns: 1fr 1fr; }
            .nav-links a:not(.btn-nav-login) { display: none; }
        }

        /* Floating scroll button */
        .scroll-top {
            position: fixed; bottom: 28px; right: 28px; z-index: 99;
            width: 44px; height: 44px; border-radius: 50%;
            background: var(--blue); color: var(--white);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 4px 16px rgba(46,91,168,.4);
            text-decoration: none; opacity: 0; transition: opacity .3s;
            font-size: 16px;
        }
        .scroll-top.show { opacity: 1; }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav>
    <a href="index.php" class="nav-brand">
        <div class="nav-logo">S</div>
        <div class="nav-title">
            <span class="main">SIKOMA</span>
            <span class="sub">Sistem Kompensasi Mahasiswa</span>
        </div>
    </a>
    <div class="nav-links">
        <a href="#cara-kerja">Cara Kerja</a>
        <a href="#fitur">Fitur</a>
        <a href="#akses">Login</a>
        <a href="mahasiswa/login.php" class="btn-nav-login"><i class="fa fa-sign-in-alt"></i> Masuk</a>
    </div>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-grid">
        <div class="hero-content">
            <div class="hero-badge"><i class="fa fa-graduation-cap"></i> Platform Akademik Digital</div>
            <h1>Kelola <span class="highlight">Kompensasi<br>Mahasiswa</span> Lebih Mudah</h1>
            <p>SIKOMA hadir sebagai solusi digital terpadu untuk mengelola, memantau, dan memverifikasi kegiatan kompensasi mahasiswa secara transparan dan efisien.</p>
            <div class="hero-btns">
                <a href="mahasiswa/login.php" class="btn-primary"><i class="fa fa-user-graduate"></i> Portal Mahasiswa</a>
            </div>
        </div>
        <div class="hero-card">
            <div class="hero-card-title"><i class="fa fa-chart-line"></i> Status Kompensasi Realtime</div>
            <div class="stat-rows">
                <div class="stat-row">
                    <div class="stat-icon gold"><i class="fa fa-clock"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Total Jam Kompensasi</div>
                        <div class="stat-val">120 Jam</div>
                    </div>
                    <span class="stat-badge badge-warn">Target</span>
                </div>
                <div class="stat-row">
                    <div class="stat-icon green"><i class="fa fa-check-circle"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Jam Terselesaikan</div>
                        <div class="stat-val">75 Jam</div>
                    </div>
                    <span class="stat-badge badge-green">62.5%</span>
                </div>
                <div class="stat-row">
                    <div class="stat-icon blue"><i class="fa fa-hourglass-half"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Sisa Jam Tersisa</div>
                        <div class="stat-val">45 Jam</div>
                    </div>
                    <span class="stat-badge badge-warn">Proses</span>
                </div>
                <div class="stat-row">
                    <div class="stat-icon gold"><i class="fa fa-file-alt"></i></div>
                    <div class="stat-info">
                        <div class="stat-label">Pengajuan Menunggu</div>
                        <div class="stat-val">3 Pengajuan</div>
                    </div>
                    <span class="stat-badge badge-warn">Review</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TICKER -->
<div class="info-ticker">
    <div class="ticker-inner" id="ticker">
        <span class="ticker-item"><i class="fa fa-bell"></i> Batas pengajuan kompensasi semester ini: 31 Januari 2025</span>
        <span class="ticker-item"><i class="fa fa-info-circle"></i> Pastikan bukti kegiatan diunggah sebelum pengajuan</span>
        <span class="ticker-item"><i class="fa fa-check"></i> Setiap pengajuan akan diverifikasi dalam 3x24 jam kerja</span>
        <span class="ticker-item"><i class="fa fa-calendar"></i> Jam kompensasi minimal 120 jam per semester</span>
        <span class="ticker-item"><i class="fa fa-star"></i> SIKOMA membantu proses administrasi lebih cepat dan transparan</span>
        <!-- duplikat untuk infinite scroll -->
        <span class="ticker-item"><i class="fa fa-bell"></i> Batas pengajuan kompensasi semester ini: 31 Januari 2025</span>
        <span class="ticker-item"><i class="fa fa-info-circle"></i> Pastikan bukti kegiatan diunggah sebelum pengajuan</span>
        <span class="ticker-item"><i class="fa fa-check"></i> Setiap pengajuan akan diverifikasi dalam 3x24 jam kerja</span>
        <span class="ticker-item"><i class="fa fa-calendar"></i> Jam kompensasi minimal 120 jam per semester</span>
        <span class="ticker-item"><i class="fa fa-star"></i> SIKOMA membantu proses administrasi lebih cepat dan transparan</span>
    </div>
</div>

<!-- CARA KERJA -->
<section id="cara-kerja">
    <div class="section-header">
        <div class="section-eye">Cara Kerja</div>
        <h2 class="section-title">Proses Kompensasi Mahasiswa<br>dalam 4 Langkah Mudah</h2>
        <p class="section-sub">Dari pendaftaran hingga verifikasi, semua dilakukan secara digital melalui SIKOMA.</p>
    </div>
    <div class="steps-grid">
        <div class="step-card">
            <div class="step-num">1</div>
            <i class="fa fa-user-plus step-icon"></i>
            <div class="step-title">Daftar & Login</div>
            <div class="step-desc">Mahasiswa mendaftar akun menggunakan NIM dan data akademik yang valid untuk masuk ke sistem.</div>
        </div>
        <div class="step-card">
            <div class="step-num">2</div>
            <i class="fa fa-tasks step-icon"></i>
            <div class="step-title">Ajukan Kegiatan</div>
            <div class="step-desc">Isi formulir pengajuan kegiatan kompensasi beserta jumlah jam dan unggah bukti pendukung.</div>
        </div>
        <div class="step-card">
            <div class="step-num">3</div>
            <i class="fa fa-search step-icon"></i>
            <div class="step-title">Verifikasi Admin</div>
            <div class="step-desc">Admin memeriksa dan memverifikasi setiap pengajuan. Mahasiswa mendapat notifikasi status terbaru.</div>
        </div>
        <div class="step-card">
            <div class="step-num">4</div>
            <i class="fa fa-chart-bar step-icon"></i>
            <div class="step-title">Pantau Progress</div>
            <div class="step-desc">Lihat rekap total jam kompensasi, riwayat kegiatan, dan status penyelesaian di dashboard.</div>
        </div>
    </div>
</section>

<!-- FITUR -->
<section id="fitur">
    <div class="section-header">
        <div class="section-eye">Fitur Unggulan</div>
        <h2 class="section-title">Semua yang Dibutuhkan<br>dalam Satu Platform</h2>
        <p class="section-sub">SIKOMA dirancang untuk memudahkan mahasiswa dan administrator dalam pengelolaan kompensasi.</p>
    </div>
    <div class="fitur-grid">
        <div class="fitur-card">
            <div class="fitur-icon fi-blue"><i class="fa fa-tachometer-alt"></i></div>
            <div class="fitur-title">Dashboard Informatif</div>
            <div class="fitur-desc">Tampilan ringkasan lengkap menampilkan total jam, jam terselesaikan, sisa jam, dan status pengajuan secara real-time.</div>
            <div class="fitur-tags"><span class="tag">Mahasiswa</span><span class="tag">Admin</span></div>
        </div>
        <div class="fitur-card">
            <div class="fitur-icon fi-gold"><i class="fa fa-paper-plane"></i></div>
            <div class="fitur-title">Pengajuan Digital</div>
            <div class="fitur-desc">Ajukan kegiatan kompensasi kapan saja dan di mana saja. Isi detail kegiatan, jumlah jam, dan unggah bukti dokumentasi.</div>
            <div class="fitur-tags"><span class="tag">Formulir Online</span><span class="tag">Upload Bukti</span></div>
        </div>
        <div class="fitur-card">
            <div class="fitur-icon fi-green"><i class="fa fa-check-double"></i></div>
            <div class="fitur-title">Verifikasi Transparan</div>
            <div class="fitur-desc">Admin dapat menyetujui atau menolak pengajuan disertai catatan. Setiap keputusan tercatat dalam riwayat verifikasi.</div>
            <div class="fitur-tags"><span class="tag">Audit Trail</span><span class="tag">Catatan Admin</span></div>
        </div>
        <div class="fitur-card">
            <div class="fitur-icon fi-navy"><i class="fa fa-history"></i></div>
            <div class="fitur-title">Riwayat Lengkap</div>
            <div class="fitur-desc">Seluruh riwayat pengajuan tersimpan dan dapat diakses kapan saja. Filter berdasarkan status, tanggal, atau kegiatan.</div>
            <div class="fitur-tags"><span class="tag">Filter</span><span class="tag">Pencarian</span></div>
        </div>
        <div class="fitur-card">
            <div class="fitur-icon fi-teal"><i class="fa fa-users-cog"></i></div>
            <div class="fitur-title">Manajemen Mahasiswa</div>
            <div class="fitur-desc">Admin dapat memantau seluruh data mahasiswa, status kompensasi masing-masing, dan rekap per program studi.</div>
            <div class="fitur-tags"><span class="tag">Admin Panel</span><span class="tag">Rekap Data</span></div>
        </div>
        <div class="fitur-card">
            <div class="fitur-icon fi-red"><i class="fa fa-lock"></i></div>
            <div class="fitur-title">Keamanan Akses</div>
            <div class="fitur-desc">Sistem autentikasi terpisah untuk mahasiswa dan admin. Setiap sesi diproteksi dan hak akses dibatasi sesuai peran.</div>
            <div class="fitur-tags"><span class="tag">Multi-Role</span><span class="tag">Session</span></div>
        </div>
    </div>
</section>

<!-- STATISTIK -->
<section id="statistik">
    <div class="section-header">
        <div class="section-eye">Statistik Sistem</div>
        <h2 class="section-title">SIKOMA dalam Angka</h2>
        <p class="section-sub">Platform yang dipercaya untuk mengelola kompensasi mahasiswa secara digital.</p>
    </div>
    <div class="stats-row">
        <div class="stat-box">
            <div class="stat-box-icon"><i class="fa fa-user-graduate"></i></div>
            <div class="stat-box-val">500+</div>
            <div class="stat-box-label">Mahasiswa Terdaftar</div>
        </div>
        <div class="stat-box">
            <div class="stat-box-icon"><i class="fa fa-file-check"></i></div>
            <div class="stat-box-val">1.200+</div>
            <div class="stat-box-label">Pengajuan Diproses</div>
        </div>
        <div class="stat-box">
            <div class="stat-box-icon"><i class="fa fa-clock"></i></div>
            <div class="stat-box-val">48K+</div>
            <div class="stat-box-label">Jam Terverifikasi</div>
        </div>
        <div class="stat-box">
            <div class="stat-box-icon"><i class="fa fa-percentage"></i></div>
            <div class="stat-box-val">98%</div>
            <div class="stat-box-label">Tingkat Kepuasan</div>
        </div>
    </div>
</section>

<!-- AKSES PANEL -->
<section id="akses">
    <div class="section-header">
        <div class="section-eye">Akses Platform</div>
        <h2 class="section-title">Pilih Portal yang Sesuai<br>Peran Anda</h2>
        <p class="section-sub">SIKOMA memiliki dua portal terpisah yang disesuaikan dengan kebutuhan pengguna.</p>
    </div>
    <div class="akses-grid">
        <div class="akses-card">
            <div class="akses-header blue">
                <div class="akses-header-icon">🎓</div>
                <h3>Portal Mahasiswa</h3>
                <p>Akses khusus untuk mahasiswa yang ingin mengelola kegiatan kompensasi mereka.</p>
            </div>
            <div class="akses-body">
                <ul class="akses-list">
                    <li><i class="fa fa-check"></i> Dashboard status kompensasi pribadi</li>
                    <li><i class="fa fa-check"></i> Ajukan kegiatan kompensasi baru</li>
                    <li><i class="fa fa-check"></i> Unggah bukti kegiatan</li>
                    <li><i class="fa fa-check"></i> Pantau status pengajuan real-time</li>
                    <li><i class="fa fa-check"></i> Lihat riwayat seluruh pengajuan</li>
                    <li><i class="fa fa-check"></i> Edit profil & ganti password</li>
                </ul>
                <a href="mahasiswa/login.php" class="btn-akses blue"><i class="fa fa-sign-in-alt"></i> Masuk sebagai Mahasiswa</a>
            </div>
        </div>
        <div class="akses-card">
            <div class="akses-header gold">
                <div class="akses-header-icon">🛡️</div>
                <h3>Portal Administrator</h3>
                <p>Akses khusus admin untuk verifikasi dan manajemen data kompensasi mahasiswa.</p>
            </div>
            <div class="akses-body">
                <ul class="akses-list">
                    <li><i class="fa fa-check"></i> Dashboard rekap semua mahasiswa</li>
                    <li><i class="fa fa-check"></i> Verifikasi & tolak pengajuan</li>
                    <li><i class="fa fa-check"></i> Manajemen data mahasiswa</li>
                    <li><i class="fa fa-check"></i> Kelola mata kuliah & data master</li>
                    <li><i class="fa fa-check"></i> Riwayat lengkap semua verifikasi</li>
                    <li><i class="fa fa-check"></i> Laporan & rekap kompensasi</li>
                </ul>
                <a href="admin/login.php" class="btn-akses gold"><i class="fa fa-shield-alt"></i> Masuk sebagai Admin</a>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer>
    <div class="footer-brand">
        <div class="logo">S</div>
        <div>
            <p>SIKOMA</p>
            <span>Sistem Informasi Kompensasi Mahasiswa</span>
        </div>
    </div>
    <div class="footer-copy">© <?= date('Y') ?> SIKOMA. All rights reserved.</div>
    <div class="footer-links">
        <a href="#">Bantuan</a>
        <a href="#">Panduan</a>
        <a href="#">Kontak</a>
    </div>
</footer>

<a href="#" class="scroll-top" id="scrollTop"><i class="fa fa-chevron-up"></i></a>

<script>
    // Scroll to top
    const scrollBtn = document.getElementById('scrollTop');
    window.addEventListener('scroll', () => {
        scrollBtn.classList.toggle('show', window.scrollY > 400);
    });

    // Animated counters
    const counters = document.querySelectorAll('.stat-box-val');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const el = entry.target;
                const raw = el.textContent.replace(/[^0-9]/g, '');
                const suffix = el.textContent.replace(/[0-9]/g, '').trim();
                const target = parseInt(raw);
                let count = 0;
                const step = Math.ceil(target / 60);
                const timer = setInterval(() => {
                    count = Math.min(count + step, target);
                    el.textContent = count.toLocaleString('id') + suffix;
                    if (count >= target) clearInterval(timer);
                }, 25);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });
    counters.forEach(c => observer.observe(c));
</script>
</body>
</html>