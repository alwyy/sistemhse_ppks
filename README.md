# HSE Monitor PPKS

Sistem Informasi Pelaporan dan Monitoring Health, Safety, and Environment (HSE) untuk PPKS.

## Fitur Utama
- **Multi-Role**: Admin HSE, Karyawan, Kepala Bagian, Manajemen.
- **Pelaporan**: 5 Jenis Laporan (Kecelakaan, Penyakit, Unsafe Condition, Unsafe Action, Near Miss).
- **Monitoring**: Dashboard status laporan dan filter.
- **Statistik**: Rekapitulasi data untuk manajemen.
- **Notifikasi**: Simulasi email ke Admin saat ada laporan baru.

## Cara Instalasi
1. Pastikan **XAMPP** terinstall.
2. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buat database baru di phpMyAdmin dengan nama `hse_monitor`.
4. Import file `database.sql` ke dalam database `hse_monitor` tersebut.
   - Atau buka terminal dan jalankan: `C:\xampp\mysql\bin\mysql.exe -u root < database.sql` (jika MySQL ada di path tersebut).
5. Buka browser dan akses: `http://localhost/hsemonitor/`

## Akun Demo (Password: password)
- **Admin HSE**: admin (Akses Penuh + Verifikasi)
- **Karyawan**: karyawan1 (Hanya Lapor & Lihat Histori Sendiri)
- **Kepala Bagian**: kabag_lab (Monitoring Unit Sendiri)
- **Manajemen**: manajemen (Lihat Dashboard & Statistik Lengkap)

## Catatan
- Upload foto tersimpan di folder `assets/uploads`.
- Fitur email saat ini hanya simulasi (log tercatat di `email_log.txt`).
