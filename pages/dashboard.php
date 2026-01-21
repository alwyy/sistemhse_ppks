<?php
session_start();
require_once '../config/database.php';
requireAuth();

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$division_id = $_SESSION['division_id'];

// Handle success messages
$msg = $_GET['msg'] ?? '';

// Query Builder based on role
$where_clause = "1=1";
$params = [];

if ($role === 'karyawan') {
    $where_clause .= " AND r.user_id = ?";
    $params[] = $user_id;
} elseif ($role === 'kepala_bagian') {
    $where_clause .= " AND r.division_id = ?";
    $params[] = $division_id;
}
// Admin & Manajemen see all

// ========== STATISTICS ==========
// General Stats
$stmt = $pdo->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Diajukan' THEN 1 ELSE 0 END) as waiting,
    SUM(CASE WHEN status = 'Diverifikasi' THEN 1 ELSE 0 END) as verified,
    SUM(CASE WHEN status = 'Darurat' THEN 1 ELSE 0 END) as emergency,
    SUM(CASE WHEN status = 'Dalam Penanganan' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) as completed
    FROM reports r WHERE $where_clause");
$stmt->execute($params);
$stats = $stmt->fetch();

// Preventive Stats (Near Misses and Potential Hazards this month)
$stmt_prev = $pdo->prepare("SELECT 
    COUNT(*) as total_preventive,
    SUM(CASE WHEN risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk,
    SUM(CASE WHEN risk_level = 'Sedang' THEN 1 ELSE 0 END) as medium_risk,
    SUM(CASE WHEN risk_level = 'Rendah' THEN 1 ELSE 0 END) as low_risk
    FROM reports r 
    WHERE report_type IN ('Potensi Bahaya', 'Kondisi Tidak Aman') 
    AND MONTH(created_at) = MONTH(CURRENT_DATE()) 
    AND YEAR(created_at) = YEAR(CURRENT_DATE())
    AND $where_clause");
$stmt_prev->execute($params);
$preventive = $stmt_prev->fetch();

// Risk by Division (for Admin/Management)
$risk_by_division = [];
if ($role === 'admin_hse' || $role === 'manajemen') {
    $stmt_risk = $pdo->query("SELECT d.name as division, 
        COUNT(r.id) as total,
        SUM(CASE WHEN r.risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk
        FROM divisions d
        LEFT JOIN reports r ON d.id = r.division_id
        GROUP BY d.id, d.name
        ORDER BY high_risk DESC");
    $risk_by_division = $stmt_risk->fetchAll();
}

// ========== EMERGENCY REPORTS ==========
$emergency_reports = [];
if ($role === 'admin_hse' || $role === 'manajemen' || $role === 'kepala_bagian') {
    $emergency_where = $where_clause;
    $stmt_emg = $pdo->prepare("SELECT r.*, u.full_name, d.name as division_name 
                              FROM reports r 
                              JOIN users u ON r.user_id = u.id 
                              LEFT JOIN divisions d ON r.division_id = d.id 
                              WHERE r.status = 'Darurat' AND $emergency_where 
                              ORDER BY r.created_at DESC LIMIT 5");
    $stmt_emg->execute($params);
    $emergency_reports = $stmt_emg->fetchAll();
}

// Get Recent Reports
$limit = 5;
$stmt_recent = $pdo->prepare("SELECT r.*, u.full_name, d.name as division_name 
                              FROM reports r 
                              JOIN users u ON r.user_id = u.id 
                              LEFT JOIN divisions d ON r.division_id = d.id 
                              WHERE $where_clause 
                              ORDER BY r.created_at DESC LIMIT $limit");
$stmt_recent->execute($params);
$recent_reports = $stmt_recent->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        /* Custom Dashboard Styles */
        .emergency-alert-box {
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            animation: pulse-emergency 2s infinite;
        }
        @keyframes pulse-emergency {
            0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
            50% { box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
        }
        .emergency-alert-box .alert-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .emergency-alert-box .alert-header i {
            font-size: 1.5rem;
            animation: shake 0.5s infinite;
        }
        @keyframes shake {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-5deg); }
            75% { transform: rotate(5deg); }
        }
        .emergency-item {
            background: rgba(255,255,255,0.15);
            padding: 0.75rem 1rem;
            border-radius: var(--radius-md);
            margin-bottom: 0.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .emergency-item:last-child { margin-bottom: 0; }
        .preventive-section {
            background: linear-gradient(135deg, #0EA5E9 0%, #0284C7 100%);
            color: white;
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
        }
        .preventive-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .preventive-stat {
            background: rgba(255,255,255,0.2);
            padding: 1rem;
            border-radius: var(--radius-md);
            text-align: center;
        }
        .preventive-stat .value {
            font-size: 1.75rem;
            font-weight: 700;
        }
        .preventive-stat .label {
            font-size: 0.75rem;
            opacity: 0.9;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .quick-action-btn {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.25rem;
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            text-decoration: none;
            color: var(--text-color);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }
        .quick-action-btn.emergency {
            border-color: #FECACA;
            background: linear-gradient(135deg, #FEF2F2 0%, #FEE2E2 100%);
        }
        .quick-action-btn.emergency:hover {
            border-color: #DC2626;
        }
        .quick-action-btn .icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .success-toast {
            position: fixed;
            top: 1rem;
            right: 1rem;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-md);
            color: white;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            z-index: 1000;
            animation: slideIn 0.3s ease;
        }
        .success-toast.success { background: #059669; }
        .success-toast.emergency { background: #DC2626; }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .risk-chart {
            display: flex;
            gap: 0.5rem;
            align-items: flex-end;
            height: 100px;
            padding: 1rem 0;
        }
        .risk-bar {
            flex: 1;
            border-radius: var(--radius-sm) var(--radius-sm) 0 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            padding-bottom: 0.5rem;
            min-height: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            color: white;
        }
        
        /* Specific Fix for Stats Alignment */
        .stats-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)) !important; /* Allow smaller width to fit more */
        }
        
        <?php if ($role === 'admin_hse' || $role === 'manajemen'): ?>
        @media (min-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(5, 1fr) !important;
            }
        }
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)) !important;
            }
        }
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr !important;
            }
        }
        <?php else: ?>
        @media (min-width: 900px) {
            .stats-grid {
                grid-template-columns: repeat(4, 1fr) !important;
            }
        }
        <?php endif; ?>
        
        .stat-card {
            min-height: 140px; /* Ensure uniform height */
            justify-content: center;
            border: none !important; /* Remove borders for cleaner look */
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        /* Specific styling for emergency card to replace inline style */
        .stat-card-emergency {
            border-left: 4px solid #DC2626 !important;
            background: linear-gradient(to right, #FFF5F5, #FFFFFF);
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Success Toast -->
            <?php if ($msg === 'success'): ?>
                <div class="success-toast success" onclick="this.remove()">
                    <i class="fas fa-check-circle"></i> Laporan berhasil dikirim!
                </div>
            <?php elseif ($msg === 'emergency_success'): ?>
                <div class="success-toast emergency" onclick="this.remove()">
                    <i class="fas fa-exclamation-triangle"></i> Laporan DARURAT berhasil dikirim! Admin HSE telah dinotifikasi.
                </div>
            <?php endif; ?>

            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Dashboard Overview</h1>
                    <p style="color: var(--text-muted);">Selamat datang kembali, <?= htmlspecialchars($_SESSION['full_name']) ?></p>
                </div>
                <?php include '../includes/topbar.php'; ?>
            </header>

            <!-- Emergency Alerts (for Admin/Management) -->
            <?php if (count($emergency_reports) > 0): ?>
            <div class="emergency-alert-box">
                <div class="alert-header">
                    <i class="fas fa-bell"></i>
                    <div>
                        <strong style="font-size: 1.1rem;">🚨 LAPORAN DARURAT MEMERLUKAN PERHATIAN</strong>
                        <p style="margin: 0; font-size: 0.875rem; opacity: 0.9;"><?= count($emergency_reports) ?> laporan darurat aktif</p>
                    </div>
                </div>
                <?php foreach ($emergency_reports as $emg): ?>
                <div class="emergency-item">
                    <div>
                        <strong><?= htmlspecialchars($emg['title'] ?? $emg['report_type']) ?></strong>
                        <div style="font-size: 0.8rem; opacity: 0.9;"><?= htmlspecialchars($emg['location']) ?> • <?= date('d/m H:i', strtotime($emg['created_at'])) ?></div>
                    </div>
                    <a href="detail_report.php?id=<?= $emg['id'] ?>" class="btn" style="background: white; color: #DC2626; padding: 0.5rem 1rem; font-size: 0.8rem;">
                        <i class="fas fa-eye"></i> Tangani
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="report.php" class="quick-action-btn">
                    <div class="icon" style="background: linear-gradient(135deg, #10B981 0%, #059669 100%); color: white;">
                        <i class="fas fa-plus"></i>
                    </div>
                    <div>
                        <strong>Buat Laporan</strong>
                        <p style="margin: 0; font-size: 0.8rem; color: var(--text-muted);">Laporan standar HSE</p>
                    </div>
                </a>
                <a href="report.php?emergency=1" class="quick-action-btn emergency">
                    <div class="icon" style="background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%); color: white;">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div>
                        <strong style="color: #DC2626;">Laporan Darurat</strong>
                        <p style="margin: 0; font-size: 0.8rem; color: #991B1B;">Keadaan darurat / mendesak</p>
                    </div>
                </a>
                <?php if ($role === 'admin_hse' || $role === 'manajemen'): ?>
                <a href="monitor.php" class="quick-action-btn">
                    <div class="icon" style="background: linear-gradient(135deg, #6366F1 0%, #4F46E5 100%); color: white;">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <strong>Monitoring</strong>
                        <p style="margin: 0; font-size: 0.8rem; color: var(--text-muted);">Pantau semua laporan</p>
                    </div>
                </a>
                <?php endif; ?>
            </div>

            <!-- Emergency Services Card -->
            <?php 
            $emergency_phone = '62895414553396';
            $emergency_whatsapp = '6282267423152';
            $user_division = $_SESSION['division_name'] ?? 'Unit Kerja';
            $whatsapp_message = urlencode("DARURAT HSE \n\nTelah terjadi kejadian darurat di unit *$user_division*.\n\nPelapor: " . ($_SESSION['full_name'] ?? 'User') . "\nWaktu: " . date('d/m/Y H:i') . "\n\nMohon segera ditindaklanjuti.");
            ?>
            <div class="card emergency-services-card" style="background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%); color: white; margin-bottom: 1.5rem; animation: pulse-emergency 2s infinite;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                    <div style="display: flex; align-items: center; gap: 1rem;">
                        <div style="width: 60px; height: 60px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-phone-alt" style="font-size: 1.5rem;"></i>
                        </div>
                        <div>
                            <h3 style="margin: 0; font-size: 1.25rem;">🚨 Layanan Darurat HSE</h3>
                            <p style="margin: 0.25rem 0 0 0; font-size: 0.875rem; opacity: 0.9;">Hubungi Admin HSE untuk keadaan darurat</p>
                        </div>
                    </div>
                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <a href="tel:<?= $emergency_phone ?>" 
                           onclick="logEmergencyAction('emergency_dashboard_call')"
                           class="btn" style="background: white; color: #DC2626; font-weight: 600; padding: 0.75rem 1.5rem;">
                            <i class="fas fa-phone-alt"></i> Telepon Darurat HSE
                        </a>
                        <a href="https://wa.me/<?= $emergency_whatsapp ?>?text=<?= $whatsapp_message ?>" 
                           target="_blank"
                           onclick="logEmergencyAction('emergency_dashboard_whatsapp')"
                           class="btn" style="background: #25D366; color: white; font-weight: 600; padding: 0.75rem 1.5rem;">
                            <i class="fab fa-whatsapp"></i> WhatsApp Admin HSE
                        </a>
                    </div>
                </div>
                <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid rgba(255,255,255,0.2); font-size: 0.8rem; opacity: 0.9;">
                    <i class="fas fa-info-circle"></i> Gunakan untuk: Kecelakaan serius, Insiden laboratorium, Kondisi berbahaya yang memerlukan tindakan segera
                </div>
            </div>

            <script>
            function logEmergencyAction(type) {
                fetch('../actions/log_emergency.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action_type=' + type
                }).catch(err => console.log('Log error:', err));
            }
            </script>

            <!-- Preventive Section (for Admin/Management) -->
            <?php if ($role === 'admin_hse' || $role === 'manajemen'): ?>
            <div class="preventive-section">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 style="margin: 0; font-size: 1.25rem;"><i class="fas fa-shield-alt"></i> Analisis Preventif</h3>
                        <p style="margin: 0.25rem 0 0 0; font-size: 0.875rem; opacity: 0.9;">Potensi bahaya & kondisi tidak aman bulan ini</p>
                    </div>
                    <a href="rekap.php?type=preventive" class="btn" style="background: rgba(255,255,255,0.2); color: white; font-size: 0.8rem;">
                        <i class="fas fa-chart-bar"></i> Lihat Detail
                    </a>
                </div>
                <div class="preventive-grid">
                    <div class="preventive-stat">
                        <div class="value"><?= $preventive['total_preventive'] ?? 0 ?></div>
                        <div class="label">Total Laporan Preventif</div>
                    </div>
                    <div class="preventive-stat" style="background: rgba(239, 68, 68, 0.3);">
                        <div class="value"><?= $preventive['high_risk'] ?? 0 ?></div>
                        <div class="label">Risiko Tinggi</div>
                    </div>
                    <div class="preventive-stat" style="background: rgba(245, 158, 11, 0.3);">
                        <div class="value"><?= $preventive['medium_risk'] ?? 0 ?></div>
                        <div class="label">Risiko Sedang</div>
                    </div>
                    <div class="preventive-stat" style="background: rgba(34, 197, 94, 0.3);">
                        <div class="value"><?= $preventive['low_risk'] ?? 0 ?></div>
                        <div class="label">Risiko Rendah</div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="color: var(--primary-color);">
                        <i class="fas fa-file-alt fa-lg"></i>
                    </div>
                    <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
                    <div class="stat-label">Total Laporan</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: #D97706;">
                        <i class="fas fa-clock fa-lg"></i>
                    </div>
                    <div class="stat-value"><?= $stats['waiting'] ?? 0 ?></div>
                    <div class="stat-label">Menunggu Verifikasi</div>
                </div>
                <?php if ($role === 'admin_hse' || $role === 'manajemen'): ?>
                <div class="stat-card stat-card-emergency">
                    <div class="stat-icon" style="color: #DC2626;">
                        <i class="fas fa-exclamation-triangle fa-lg"></i>
                    </div>
                    <div class="stat-value"><?= $stats['emergency'] ?? 0 ?></div>
                    <div class="stat-label">Darurat Aktif</div>
                </div>
                <?php endif; ?>
                <div class="stat-card">
                    <div class="stat-icon" style="color: #4F46E5;">
                        <i class="fas fa-check-circle fa-lg"></i>
                    </div>
                    <div class="stat-value"><?= $stats['verified'] ?? 0 ?></div>
                    <div class="stat-label">Diverifikasi</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="color: #047857;">
                        <i class="fas fa-flag-checkered fa-lg"></i>
                    </div>
                    <div class="stat-value"><?= $stats['completed'] ?? 0 ?></div>
                    <div class="stat-label">Selesai</div>
                </div>
            </div>

            <!-- Risk by Division (Admin/Management only) -->
            <?php if (($role === 'admin_hse' || $role === 'manajemen') && count($risk_by_division) > 0): ?>
            <div class="card" style="margin-bottom: 1.5rem;">
                <h3 style="font-size: 1.25rem; margin-bottom: 1rem;"><i class="fas fa-building"></i> Risiko per Unit Kerja</h3>
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Unit Kerja</th>
                                <th>Total Laporan</th>
                                <th>Risiko Tinggi</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($risk_by_division as $div): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($div['division']) ?></strong></td>
                                <td><?= $div['total'] ?></td>
                                <td>
                                    <?php if ($div['high_risk'] > 0): ?>
                                        <span class="badge badge-risk-high"><?= $div['high_risk'] ?> Tinggi</span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($div['high_risk'] > 2): ?>
                                        <span style="color: #DC2626;"><i class="fas fa-exclamation-circle"></i> Perlu Perhatian</span>
                                    <?php elseif ($div['high_risk'] > 0): ?>
                                        <span style="color: #D97706;"><i class="fas fa-exclamation-triangle"></i> Waspada</span>
                                    <?php else: ?>
                                        <span style="color: #059669;"><i class="fas fa-check-circle"></i> Aman</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Recent Reports -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <h3 style="font-size: 1.25rem;">Laporan Terbaru</h3>
                    <a href="monitor.php" class="btn btn-outline" style="font-size: 0.875rem; padding: 0.5rem 1rem;">Lihat Semua</a>
                </div>
                
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Pelapor</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Risiko</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recent_reports) > 0): ?>
                                <?php foreach ($recent_reports as $report): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($report['created_at'])) ?></td>
                                        <td>
                                            <div style="font-weight: 500;"><?= htmlspecialchars($report['full_name']) ?></div>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($report['division_name']) ?></div>
                                        </td>
                                        <td>
                                            <?php if ($report['is_emergency']): ?>
                                                <span style="color: #DC2626;"><i class="fas fa-exclamation-triangle"></i></span>
                                            <?php endif; ?>
                                            <?= htmlspecialchars($report['report_type']) ?>
                                        </td>
                                        <td><?= htmlspecialchars($report['location']) ?></td>
                                        <td>
                                            <span class="badge <?= getRiskBadgeClass($report['risk_level']) ?>">
                                                <?= htmlspecialchars($report['risk_level']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge <?= getStatusBadgeClass($report['status']) ?>">
                                                <?= htmlspecialchars($report['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div style="display: flex; gap: 0.5rem;">
                                                <a href="detail_report.php?id=<?= $report['id'] ?>" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button onclick="window.open('print_report.php?id=<?= $report['id'] ?>', '_blank')" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.8rem; border-color: #6B7280; color: #6B7280;">
                                                    <i class="fas fa-print"></i>
                                                </button>
                                                <?php if (($role === 'admin_hse') || ($report['user_id'] == $user_id && $report['status'] === 'Draft')): ?>
                                                    <button onclick="confirmDelete(<?= $report['id'] ?>)" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <form id="delete-form-<?= $report['id'] ?>" action="../actions/delete_report.php" method="POST" style="display: none;">
                                                        <input type="hidden" name="id" value="<?= $report['id'] ?>">
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2rem;">
                                        Belum ada laporan data.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script>
    function confirmDelete(id) {
        if (confirm('Apakah Anda yakin ingin menghapus laporan ini? Data yang dihapus tidak dapat dikembalikan.')) {
            document.getElementById('delete-form-' + id).submit();
        }
    }
    
    // Auto-hide toast after 5 seconds
    setTimeout(() => {
        document.querySelector('.success-toast')?.remove();
    }, 5000);
    </script>
</body>
</html>
