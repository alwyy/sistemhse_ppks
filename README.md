# HSE Monitor PPKS - Sistem Informasi Pelaporan & Monitoring HSE

[![PHP Version](https://img.shields.io/badge/php-%3E%3D%207.4-blue.svg)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/mysql-%234479A1.svg?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

**HSE Monitor PPKS** adalah platform berbasis web yang dirancang untuk mendigitalisasi proses pelaporan dan monitoring *Health, Safety, and Environment* (HSE) di lingkungan Pusat Penelitian Kelapa Sawit (PPKS). Sistem ini memungkinkan pelaporan insiden secara real-time, monitoring tindak lanjut, serta analisis data keselamatan kerja yang komprehensif.

---

## 🚀 Fitur Utama

### 1. Pelaporan Insiden & Bahaya
Sistem mendukung 5 kategori pelaporan sesuai standar K3:
- **Kecelakaan Kerja**: Laporan insiden yang mengakibatkan cedera atau kerusakan asset.
- **Penyakit Akibat Kerja**: Pelaporan gangguan kesehatan terkait aktivitas pekerjaan.
- **Unsafe Condition (Kondisi Tidak Aman)**: Temuan kondisi fisik lingkungan yang berisiko.
- **Unsafe Action (Tindakan Tidak Aman)**: Perilaku pekerja yang tidak sesuai standar keselamatan.
- **Near Miss (Hampir Celaka)**: Insiden yang hampir menimbulkan kecelakaan.

### 2. Multi-Role Access Control
Hak akses yang disesuaikan dengan tanggung jawab:
- **Karyawan**: Melaporkan temuan dan memantau status laporan pribadi.
- **Admin HSE**: Verifikasi laporan, tindak lanjut, manajemen master data, dan logging.
- **Kepala Bagian**: Monitoring laporan di unit kerja masing-masing.
- **Manajemen**: Dashboard analytics dan rekapitulasi data tingkat korporat.

### 3. Monitoring & Analytics
- **Dashboard Interaktif**: Visualisasi data menggunakan chart untuk tren jenis kejadian, risiko, dan status.
- **Rekapitulasi Data**: Laporan periodik yang dapat difilter berdasarkan tanggal, unit, dan jenis laporan.
- **Export PDF**: Fitur cetak laporan detail dan rekapitulasi ke format PDF.

### 4. Emergency Response & Notifikasi
- **Emergency Flag**: Laporan dapat ditandai sebagai darurat untuk penanganan prioritas.
- **Email Simulated Log**: Sistem mencatat pengiriman email notifikasi ke Admin saat ada laporan masuk.

---

## 🛠️ Tech Stack

- **Core**: PHP (Native)
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Libraries**:
  - [Chart.js](https://www.chartjs.org/) (Data Visualization)
  - [Lucide Icons](https://lucide.dev/) (Modern Icons)
  - [SweetAlert2](https://sweetalert2.github.io/) (Enhanced Dialogs)
  - [Google Fonts](https://fonts.google.com/) (Inter & Outfit)

---

## 📦 Struktur Proyek

```bash
hsemonitor/
├── actions/        # Logika backend (Add, Edit, Delete)
├── assets/         # Resource statis (CSS, JS, Images, Uploads)
├── config/         # Konfigurasi Database & Helper
├── includes/       # Komponen reusable (Navbar, Sidebar, Header)
├── pages/          # Halaman antarmuka pengguna
├── database.sql    # Skema Database
└── index.php       # Entry point (Redirect to login)
```

---

## ⚙️ Instalasi

1. **Clone Repo**
   ```bash
   git clone https://github.com/alwyy/sistemhse_ppks.git
   ```

2. **Persiapan Database**
   - Jalankan XAMPP (Apache & MySQL).
   - Buka `phpMyAdmin` dan buat database bernama `hse_monitor`.
   - Import file `database.sql`.

3. **Konfigurasi**
   - Sesuaikan konfigurasi database di `config/database.php` jika diperlukan.

4. **Akses Aplikasi**
   - Pindahkan folder ke `C:\xampp\htdocs\`.
   - Buka browser: `http://localhost/hsemonitor/`

---

## 🔐 Akun Demo

| Role | Username | Password |
| :--- | :--- | :--- |
| **Admin HSE** | `admin` | `password` |
| **Karyawan** | `karyawan1` | `password` |
| **Kabag Lab** | `kabag_lab` | `password` |
| **Manajemen** | `manajemen` | `password` |

---

## 📄 Lisensi
Proyek ini dilisensikan di bawah [MIT License](LICENSE).

---
*Dikembangkan untuk efisiensi keselamatan kerja di lingkungan PPKS.*
