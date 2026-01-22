-- =============================================
-- Database: hse_monitor
-- HSE Reporting, Monitoring & Prevention System
-- PPKS (Pusat Penelitian Kelapa Sawit)
-- =============================================

-- Drop tables if exist (for fresh install)
DROP TABLE IF EXISTS report_logs;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS divisions;

-- =============================================
-- 1. DIVISIONS TABLE (Unit Kerja)
-- =============================================
CREATE TABLE divisions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO divisions (name, description) VALUES 
('Bagian Keuangan', 'Unit kerja yang mengelola keuangan dan administrasi'),
('Bagian Galeri & Media Digital', 'Unit kerja yang mengelola galeri dan media digital'),
('Bagian HSE', 'Unit kerja Health, Safety, and Environment'),
('Bagian Penelitian (Laboratorium)', 'Unit kerja penelitian dan laboratorium'),
('Bagian Perpustakaan', 'Unit kerja yang mengelola perpustakaan dan dokumentasi');

-- =============================================
-- 2. USERS TABLE (Pengguna Sistem)
-- =============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    role ENUM('karyawan', 'admin_hse', 'kepala_bagian', 'manajemen') NOT NULL DEFAULT 'karyawan',
    division_id INT,
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (division_id) REFERENCES divisions(id) ON DELETE SET NULL
);

-- Default Users (Password: password - bcrypt hash)
INSERT INTO users (username, password, email, full_name, phone, role, division_id) VALUES 
('admin_hse', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'hse.admin@ppks.id', 'Administrator HSE', '08123456789', 'admin_hse', 3),
('budi_keuangan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'budi@ppks.id', 'Budi Santoso', '08123456780', 'karyawan', 1),
('siti_lab', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'siti@ppks.id', 'Siti Rahayu', '08123456781', 'karyawan', 4),
('dr_ratna', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kabag.lab@ppks.id', 'Dr. Ratna Dewi', '08123456782', 'kepala_bagian', 4),
('kabag_keuangan', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kabag.keuangan@ppks.id', 'Ahmad Fauzi', '08123456783', 'kepala_bagian', 1),
('direktur', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'direktur@ppks.id', 'Dr. Ir. Hendra Wijaya', '08123456784', 'manajemen', NULL);

-- =============================================
-- 3. REPORTS TABLE (Laporan HSE)
-- Updated with Emergency & Preventive features
-- =============================================
CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    division_id INT COMMENT 'Unit where incident happened',
    
    -- Report Classification
    report_type ENUM(
        'Kecelakaan Kerja', 
        'Penyakit Akibat Kerja', 
        'Kondisi Tidak Aman', 
        'Tindakan Tidak Aman', 
        'Potensi Bahaya'
    ) NOT NULL,
    
    -- Incident Details
    title VARCHAR(255) NOT NULL,
    location VARCHAR(255) NOT NULL,
    incident_date DATE NOT NULL,
    incident_time TIME,
    description TEXT NOT NULL,
    
    -- Risk Assessment
    risk_level ENUM('Rendah', 'Sedang', 'Tinggi') NOT NULL DEFAULT 'Sedang',
    
    -- Emergency Flag
    is_emergency TINYINT(1) DEFAULT 0 COMMENT 'Flag for emergency reports',
    
    -- Evidence
    photo_path VARCHAR(255),
    
    -- Workflow Status
    status ENUM(
        'Draft',
        'Diajukan',
        'Diverifikasi', 
        'Darurat',
        'Dalam Penanganan', 
        'Selesai',
        'Ditolak'
    ) DEFAULT 'Draft',
    
    -- Response Tracking
    response_time DATETIME COMMENT 'When HSE Admin first responded',
    resolved_time DATETIME COMMENT 'When report was marked as Selesai',
    
    -- Preventive Action (filled by Admin HSE)
    preventive_action TEXT COMMENT 'Recommended preventive measures',
    root_cause TEXT COMMENT 'Root cause analysis',
    
    -- Timestamps
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign Keys
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (division_id) REFERENCES divisions(id) ON DELETE SET NULL,
    
    -- Indexes for Performance
    INDEX idx_status (status),
    INDEX idx_risk_level (risk_level),
    INDEX idx_is_emergency (is_emergency),
    INDEX idx_division (division_id),
    INDEX idx_created_at (created_at)
);

-- =============================================
-- 4. REPORT_LOGS TABLE (Activity History)
-- Tracks all actions on reports
-- =============================================
CREATE TABLE report_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    user_id INT,
    action ENUM(
        'Created',
        'Submitted',
        'Verified',
        'Emergency Flagged',
        'In Progress',
        'Resolved',
        'Rejected',
        'Updated',
        'Comment Added'
    ) NOT NULL,
    note TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_report_id (report_id)
);

-- =============================================
-- 5. EMAIL_NOTIFICATIONS TABLE (Email Log)
-- Tracks email notifications sent
-- =============================================
CREATE TABLE email_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT,
    recipient_email VARCHAR(100) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body TEXT,
    status ENUM('Pending', 'Sent', 'Failed') DEFAULT 'Pending',
    sent_at DATETIME,
    error_message TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE SET NULL
);

-- =============================================
-- 6. RISK_LOCATIONS TABLE (Location Risk Mapping)
-- For preventive risk heatmap feature
-- =============================================
CREATE TABLE risk_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_name VARCHAR(255) NOT NULL,
    division_id INT,
    risk_count INT DEFAULT 0 COMMENT 'Number of incidents at this location',
    avg_risk_level ENUM('Rendah', 'Sedang', 'Tinggi') DEFAULT 'Rendah',
    last_incident_date DATE,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (division_id) REFERENCES divisions(id) ON DELETE SET NULL
);

-- =============================================
-- 7. ACTIVITY_LOGS TABLE (System Audit)
-- General system activity logging
-- =============================================
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_created_at (created_at)
);

-- =============================================
-- Sample Data: Reports for Testing
-- =============================================
INSERT INTO reports (user_id, division_id, report_type, title, location, incident_date, incident_time, description, risk_level, is_emergency, status) VALUES
(3, 4, 'Kondisi Tidak Aman', 'Kabel listrik terkelupas di Lab Kimia', 'Laboratorium Kimia, Lantai 2', '2026-01-15', '09:30:00', 'Ditemukan kabel listrik yang terkelupas di dekat mesin centrifuge. Berpotensi menyebabkan korsleting atau sengatan listrik.', 'Tinggi', 0, 'Diajukan'),
(2, 1, 'Potensi Bahaya', 'Lantai licin di area lobby keuangan', 'Lobby Gedung Keuangan', '2026-01-16', '14:00:00', 'Area lobby sering basah akibat AC bocor, berpotensi menyebabkan terpeleset.', 'Sedang', 0, 'Diverifikasi'),
(3, 4, 'Kecelakaan Kerja', 'Terkena percikan bahan kimia', 'Lab Analisis, Ruang A3', '2026-01-17', '11:15:00', 'Karyawan terkena percikan bahan kimia di tangan saat menuang larutan. Sudah diberikan pertolongan pertama.', 'Tinggi', 1, 'Darurat'),
-- Backdated Historical Data (Sept-Oct 2025)
(3, 4, 'Kondisi Tidak Aman', 'Pencahayaan Redup di Area Lab', 'Laboratorium Terpadu', '2025-10-05', '08:00:00', 'Beberapa lampu di lorong lab mati, menyebabkan visibilitas rendah saat bekerja lembur.', 'Rendah', 0, 'Selesai'),
(2, 1, 'Tindakan Tidak Aman', 'Bekerja Tanpa APD Masker', 'Gudang Arsip Keuangan', '2025-10-12', '10:15:00', 'Petugas arsip tidak menggunakan masker saat menangani dokumen lama yang berdebu tebal.', 'Sedang', 0, 'Diverifikasi'),
(5, 1, 'Kecelakaan Kerja', 'Terpeleset di Tangga Darurat', 'Tangga Barat Lt. 2', '2025-09-20', '16:45:00', 'Karyawan terpeleset saat menuruni tangga karena ada tumpahan air yang tidak segera dibersihkan.', 'Tinggi', 1, 'Selesai'),
(3, 4, 'Potensi Bahaya', 'Penyimpanan Bahan Kimia Tidak Rapi', 'Ruang Penyimpanan B3', '2025-09-28', '09:00:00', 'Botol-botol reagen diletakkan di pinggir meja tanpa pengaman, berisiko jatuh jika tersenggol.', 'Sedang', 0, 'Selesai'),
(4, 4, 'Penyakit Akibat Kerja', 'Keluhan Nyeri Punggung Kronis', 'Area Administrasi Lab', '2025-10-18', '13:00:00', 'Beberapa staf administrasi mengeluh nyeri punggung akibat kursi kerja yang tidak ergonomis.', 'Sedang', 0, 'Dalam Penanganan'),
(2, 1, 'Kondisi Tidak Aman', 'Soket Listrik Longgar', 'Ruang Server Keuangan', '2025-09-15', '11:30:00', 'Ditemukan soket listrik utama server longgar dan sering mengeluarkan bunga api kecil.', 'Tinggi', 0, 'Selesai'),
(3, 4, 'Tindakan Tidak Aman', 'Merokok di Dekat Area Terbuka Lab', 'Balkon Samping Lab', '2025-10-22', '15:20:00', 'Seorang tamu terlihat merokok di area terbuka dekat pembuangan limbah gas lab.', 'Tinggi', 0, 'Diverifikasi'),
(4, 4, 'Potensi Bahaya', 'Pintu Darurat Macet', 'Gedung Lab Sayap Timur', '2025-09-05', '07:45:00', 'Pintu darurat di lantai 1 sulit dibuka dari dalam, membahayakan saat evakuasi.', 'Tinggi', 0, 'Selesai'),
(5, 1, 'Kondisi Tidak Aman', 'Langit-langit Bocor', 'Ruang Rapat Utama', '2025-10-30', '09:10:00', 'Plafon ruang rapat rembes air saat hujan deras, berisiko plafon rubuh.', 'Sedang', 0, 'Diajukan'),
(3, 4, 'Kecelakaan Kerja', 'Tangan Tergores Alat Gelas Pecah', 'Wash Room Lab', '2025-09-12', '14:30:00', 'Saat mencuci peralatan lab, sebuah breaker pecah dan melukai telapak tangan praktikan.', 'Sedang', 0, 'Selesai');
