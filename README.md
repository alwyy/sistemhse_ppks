# HSE Monitor PPKS

[![PHP Version](https://img.shields.io/badge/php-%3E%3D%207.4-blue.svg)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/mysql-%234479A1.svg?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

**HSE Monitor PPKS** adalah platform berbasis web yang dirancang untuk mendigitalisasi proses pelaporan dan monitoring *Health, Safety, and Environment* (HSE) di lingkungan Pusat Penelitian Kelapa Sawit (PPKS). Sistem ini memungkinkan pelaporan insiden secara real-time, monitoring tindak lanjut, respon darurat terintegrasi, serta analisis data keselamatan kerja yang komprehensif.

---

## 🚀 Fitur Utama

### 1. Pelaporan Insiden & Bahaya
Sistem mendukung **5 kategori pelaporan** sesuai standar K3:
| Kategori | Deskripsi |
| :--- | :--- |
| **Kecelakaan Kerja** | Insiden yang mengakibatkan cedera atau kerusakan aset. |
| **Penyakit Akibat Kerja** | Gangguan kesehatan terkait aktivitas pekerjaan. |
| **Kondisi Tidak Aman (Unsafe Condition)** | Temuan kondisi fisik lingkungan yang berisiko. |
| **Tindakan Tidak Aman (Unsafe Action)** | Perilaku pekerja yang tidak sesuai standar keselamatan. |
| **Potensi Bahaya (Near Miss / Hazard)** | Insiden yang hampir menimbulkan kecelakaan. |

### 2. Multi-Role Access Control
Hak akses disesuaikan dengan tanggung jawab setiap role:
| Role | Akses |
| :--- | :--- |
| **Admin HSE** | Verifikasi laporan, tindak lanjut, manajemen master data (user & divisi), activity log, dan analisis. |
| **Karyawan** | Melaporkan temuan/kejadian dan memantau status laporan pribadi. |
| **Kepala Bagian** | Monitoring laporan di unit kerja masing-masing. |
| **Manajemen** | Dashboard analytics tingkat korporat dan rekapitulasi statistik. |

### 3. Emergency Response System 🚨
Fitur respon darurat untuk penanganan cepat:
- **Emergency Mode**: Laporan dapat ditandai sebagai `Darurat` dengan prioritas tinggi dan notifikasi langsung ke Admin HSE.
- **Quick Call**: Tombol panggilan telepon langsung ke Admin HSE dari halaman laporan dan dashboard.
- **WhatsApp Integration**: Integrasi dengan WhatsApp untuk mengirim pesan darurat otomatis dengan informasi pelapor, unit, waktu, dan deskripsi kejadian.
- **Emergency Alerts**: Dashboard Admin & Manajemen menampilkan alert real-time untuk laporan berstatus darurat.

### 4. Monitoring & Analytics
- **Dashboard Interaktif**: Visualisasi data tren jenis kejadian, status laporan, dan tingkat risiko menggunakan Chart.js.
- **Filter Multi-Kriteria**: Filter berdasarkan status, jenis laporan, tingkat risiko, dan pencarian teks.
- **Rekapitulasi Data**: Laporan periodik yang dapat difilter berdasarkan tanggal, unit, dan jenis laporan.
- **Export & Cetak PDF**: Fitur cetak laporan detail dan rekapitulasi ke format yang dapat dicetak/PDF.

### 5. Workflow & Status Tracking
Sistem mendukung alur kerja laporan dengan status:
`Draft` → `Diajukan` → `Diverifikasi` → `Dalam Penanganan` → `Selesai` / `Ditolak` / `Darurat`

### 6. Master Data Management (Admin)
- **Manajemen User**: CRUD user dengan validasi, reset password, dan aktivasi/deaktivasi akun.
- **Manajemen Divisi**: Kelola unit kerja/bagian yang terdaftar dalam sistem.
- **Activity Logs**: Audit trail untuk setiap aktivitas penting dalam sistem (login, submit report, verifikasi, dll).

### 7. Notifikasi & Log
- **Email Notification (Simulated)**: Sistem mencatat notifikasi email ke Admin HSE saat ada laporan baru (log tercatat di `email_log.txt` dan tabel `email_notifications`).
- **Report Logs**: Riwayat aksi pada setiap laporan (Created, Submitted, Verified, Emergency Flagged, Resolved, dll).

---

## 🛠️ Tech Stack

| Kategori | Teknologi |
| :--- | :--- |
| **Backend** | PHP 7.4+ (Native) |
| **Database** | MySQL 5.7+ / MariaDB 10+ |
| **Frontend** | HTML5, CSS3, JavaScript |
| **Data Visualization** | [Chart.js](https://www.chartjs.org/) |
| **Icons** | [Font Awesome 6](https://fontawesome.com/) |
| **Alerts/Dialogs** | [SweetAlert2](https://sweetalert2.github.io/) |
| **Typography** | [Google Fonts](https://fonts.google.com/) (Inter, Outfit) |

---

## 📦 Struktur Proyek

```
hsemonitor/
├── actions/            # Logika backend (submit, update, delete, log_emergency)
├── assets/
│   ├── css/            # Stylesheet utama
│   └── uploads/        # Folder upload foto bukti
├── config/
│   └── database.php    # Konfigurasi database & helper functions
├── docs/               # Dokumentasi (flowchart, walkthrough)
├── includes/
│   ├── sidebar.php     # Navigasi sidebar dengan emergency contact
│   └── topbar.php      # Header user profile
├── pages/
│   ├── dashboard.php   # Dashboard utama per-role
│   ├── report.php      # Form buat laporan (+ emergency mode)
│   ├── monitor.php     # Monitoring semua laporan
│   ├── rekap.php       # Rekapitulasi & analytics
│   ├── detail_report.php  # Detail laporan & follow-up
│   ├── admin_users.php    # Manajemen user (Admin HSE)
│   ├── admin_divisions.php # Manajemen divisi (Admin HSE)
│   ├── logs.php        # Activity logs (Admin HSE)
│   ├── profile.php     # Profil user
│   ├── login.php       # Halaman login
│   ├── print_report.php   # Cetak laporan individual
│   └── print_rekap.php    # Cetak rekapitulasi
├── database.sql        # Skema Database & Data Awal
├── email_log.txt       # Log email notifikasi (simulasi)
├── index.php           # Entry point (redirect ke login)
└── README.md
```

---

## ⚙️ Instalasi

### Prasyarat
- [XAMPP](https://www.apachefriends.org/) atau server lokal dengan PHP 7.4+ dan MySQL
- Web Browser modern (Chrome, Firefox, Edge)

### Langkah Instalasi

1.  **Clone Repository**
    ```bash
    git clone https://github.com/alwyy/sistemhse_ppks.git
    ```

2.  **Pindahkan ke Folder Web Server**
    Pindahkan folder hasil clone ke direktori `htdocs` (XAMPP):
    ```
    C:\xampp\htdocs\hsemonitor\
    ```

3.  **Setup Database**
    - Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
    - Buka **phpMyAdmin**: `http://localhost/phpmyadmin`
    - Buat database baru dengan nama: `hse_monitor`
    - Import file `database.sql` ke database tersebut.
    
    *Atau via terminal:*
    ```bash
    C:\xampp\mysql\bin\mysql.exe -u root < database.sql
    ```

4.  **Konfigurasi (Jika Perlu)**
    Sesuaikan kredensial database di `config/database.php` jika berbeda dari default:
    ```php
    $host = 'localhost';
    $dbname = 'hse_monitor';
    $username = 'root';
    $password = '';
    ```

5.  **Akses Aplikasi**
    ```
    http://localhost/hsemonitor/
    ```

---

## 🔐 Akun Demo

Semua akun menggunakan password: **`password`**

| Role | Username | Nama Lengkap | Email | Divisi |
| :--- | :--- | :--- | :--- | :--- |
| **Admin HSE** | `admin_hse` | Administrator HSE | hse.admin@ppks.id | Bagian HSE |
| **Karyawan** | `budi_keuangan` | Budi Santoso | budi@ppks.id | Bagian Keuangan |
| **Karyawan** | `siti_lab` | Siti Rahayu | siti@ppks.id | Bagian Penelitian (Lab) |
| **Kepala Bagian** | `dr_ratna` | Dr. Ratna Dewi | kabag.lab@ppks.id | Bagian Penelitian (Lab) |
| **Kepala Bagian** | `kabag_keuangan` | Ahmad Fauzi | kabag.keuangan@ppks.id | Bagian Keuangan |
| **Manajemen** | `direktur` | Dr. Ir. Hendra Wijaya | direktur@ppks.id | - (Korporat) |

---

## 📞 Kontak Darurat Admin HSE

Kontak yang terintegrasi di dalam sistem untuk keperluan darurat:
- **Telepon**: +62 895-4145-53396
- **WhatsApp**: [wa.me/62895414553396](https://wa.me/62895414553396)

---

## 📸 Screenshot

*Tambahkan screenshot halaman utama di sini jika diperlukan.*

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE).

---

## 👥 Kontributor

- **Pengembang**: [alwyy](https://github.com/alwyy)

---

*Dikembangkan untuk meningkatkan efisiensi dan respons keselamatan kerja di lingkungan PPKS.*
