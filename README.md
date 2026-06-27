# SIKOMA - Sistem Informasi Kompensasi Mahasiswa

## Cara Install di XAMPP

### 1. Salin Folder Project
Ekstrak zip dan salin folder `kompensasi_mahasiswa` ke:
```
C:\xampp\htdocs\kompensasi_mahasiswa
```

### 2. Import Database
- Buka **phpMyAdmin** → http://localhost/phpmyadmin
- Klik **Import** → pilih file `database.sql`
- Klik **Go**

### 3. Jalankan Aplikasi
- Pastikan **Apache** & **MySQL** sudah running di XAMPP
- Buka browser → http://localhost/kompensasi_mahasiswa

---

## Akun Default

### Admin
| Username | Password  |
|----------|-----------|
| admin    | admin123  |

### Mahasiswa Contoh
| NIM     | Nama              | Password      |
|---------|-------------------|---------------|
| 2021001 | Ahmad Fauzi       | mahasiswa123  |
| 2021002 | Siti Rahayu       | mahasiswa123  |
| 2021003 | Budi Santoso      | mahasiswa123  |
| 2021004 | Dewi Kusuma       | mahasiswa123  |
| 2022001 | Rizky Pratama     | mahasiswa123  |
| 2022002 | Anisa Putri       | mahasiswa123  |

---

## Struktur File

```
kompensasi_mahasiswa/
├── index.php              ← Halaman utama / landing page
├── config.php             ← Konfigurasi database
├── database.sql           ← File database (import ke phpMyAdmin)
├── admin/
│   ├── login.php          ← Login admin
│   ├── dashboard.php      ← Dashboard admin
│   ├── pengajuan.php      ← Kelola & verifikasi pengajuan
│   ├── mahasiswa.php      ← Daftar mahasiswa + tambah
│   ├── edit_mahasiswa.php ← Edit data & kompensasi mahasiswa
│   ├── matkul.php         ← Kelola mata kuliah
│   ├── verifikasi.php     ← Riwayat verifikasi
│   ├── verif_action.php   ← Proses setujui/tolak
│   └── logout.php
├── mahasiswa/
│   ├── login.php          ← Login mahasiswa
│   ├── register.php       ← Daftar akun baru
│   ├── dashboard.php      ← Dashboard mahasiswa
│   ├── pengajuan.php      ← Form ajukan kegiatan
│   ├── riwayat.php        ← Riwayat semua pengajuan
│   ├── profil.php         ← Edit profil & ganti password
│   └── logout.php
└── uploads/
    └── bukti/             ← File bukti kegiatan tersimpan di sini
```

---

## Fitur Lengkap

### Portal Admin
- ✅ Login / Logout
- ✅ Dashboard dengan statistik real-time
- ✅ Lihat & verifikasi pengajuan (Setujui / Tolak + catatan)
- ✅ Tambah mahasiswa baru
- ✅ Edit data mahasiswa
- ✅ Edit jam kompensasi mahasiswa
- ✅ Reset password mahasiswa
- ✅ Kelola mata kuliah (tambah, edit, hapus)
- ✅ Riwayat semua verifikasi

### Portal Mahasiswa
- ✅ Login / Logout
- ✅ Register akun baru
- ✅ Dashboard progress kompensasi (donut chart)
- ✅ Ajukan kegiatan kompensasi + upload bukti
- ✅ Riwayat semua pengajuan + status
- ✅ Edit profil & ganti password

---

## Konfigurasi Database
Edit file `config.php` jika berbeda:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // isi jika ada password MySQL
define('DB_NAME', 'kompensasi_mahasiswa');
```
