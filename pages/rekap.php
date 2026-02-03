<?php
session_start();
require_once '../config/database.php';
requireRole(['admin_hse', 'manajemen']);

$view_type = $_GET['type'] ?? 'overview';

// ========== GENERAL STATISTICS ==========
// Stats: Overall
$stmt_overall = $pdo->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'Darurat' THEN 1 ELSE 0 END) as emergency,
    SUM(CASE WHEN is_emergency = 1 THEN 1 ELSE 0 END) as total_emergency,
    SUM(CASE WHEN risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk,
    AVG(CASE WHEN response_time IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, created_at, response_time) ELSE NULL END) as avg_response_minutes
    FROM reports");
$overall = $stmt_overall->fetch();

// Stats: By Type
$stmt_type = $pdo->query("SELECT report_type, COUNT(*) as count, 
    SUM(CASE WHEN risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk
    FROM reports GROUP BY report_type ORDER BY count DESC");
$by_type = $stmt_type->fetchAll();

// Stats: By Division (Unit)
$stmt_div = $pdo->query("SELECT d.name, COUNT(r.id) as count,
    SUM(CASE WHEN r.risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk,
    SUM(CASE WHEN r.status = 'Selesai' THEN 1 ELSE 0 END) as completed
    FROM divisions d 
    LEFT JOIN reports r ON d.id = r.division_id 
    GROUP BY d.id ORDER BY count DESC");
$by_div = $stmt_div->fetchAll();

// Stats: By Status
$stmt_status = $pdo->query("SELECT status, COUNT(*) as count FROM reports GROUP BY status");
$by_status = $stmt_status->fetchAll();

// Stats: By Risk Level
$stmt_risk = $pdo->query("SELECT risk_level, COUNT(*) as count FROM reports GROUP BY risk_level");
$by_risk = $stmt_risk->fetchAll();

// ========== PREVENTIVE STATISTICS ==========
// Near misses and potential hazards
$stmt_preventive = $pdo->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN report_type = 'Potensi Bahaya' THEN 1 ELSE 0 END) as near_miss,
    SUM(CASE WHEN report_type = 'Kondisi Tidak Aman' THEN 1 ELSE 0 END) as unsafe_condition,
    SUM(CASE WHEN report_type = 'Tindakan Tidak Aman' THEN 1 ELSE 0 END) as unsafe_action
    FROM reports 
    WHERE report_type IN ('Potensi Bahaya', 'Kondisi Tidak Aman', 'Tindakan Tidak Aman')");
$preventive = $stmt_preventive->fetch();

// Monthly Trend (last 6 months)
$stmt_trend = $pdo->query("SELECT 
    DATE_FORMAT(created_at, '%Y-%m') as month,
    COUNT(*) as total,
    SUM(CASE WHEN risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk
    FROM reports 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC");
$monthly_trend = $stmt_trend->fetchAll();

// High Risk Locations
$stmt_locations = $pdo->query("SELECT location, COUNT(*) as count, 
    MAX(risk_level) as max_risk,
    MAX(created_at) as last_incident
    FROM reports 
    WHERE risk_level = 'Tinggi'
    GROUP BY location 
    ORDER BY count DESC 
    LIMIT 10");
$high_risk_locations = $stmt_locations->fetchAll();

// ========== TREND ANALYSIS FOR MITIGATION ==========

// 1. Division Trend Analysis - Shows recurring issues per division
$stmt_div_trend = $pdo->query("SELECT 
    d.name as division_name,
    d.id as division_id,
    r.report_type,
    COUNT(*) as occurrence_count,
    MAX(r.created_at) as last_occurrence,
    MIN(r.created_at) as first_occurrence,
    GROUP_CONCAT(DISTINCT r.location SEPARATOR ', ') as locations,
    AVG(CASE 
        WHEN r.risk_level = 'Tinggi' THEN 3
        WHEN r.risk_level = 'Sedang' THEN 2
        ELSE 1
    END) as avg_risk_score
    FROM reports r
    JOIN divisions d ON r.division_id = d.id
    WHERE r.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY d.id, r.report_type
    HAVING occurrence_count >= 2
    ORDER BY occurrence_count DESC, avg_risk_score DESC
    LIMIT 15");
$division_trends = $stmt_div_trend->fetchAll();

// 2. Category/Type Trend Analysis - Recurring problems by category
$stmt_category_trend = $pdo->query("SELECT 
    r.report_type,
    COUNT(*) as total_count,
    SUM(CASE WHEN r.risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk_count,
    SUM(CASE WHEN r.status = 'Selesai' THEN 1 ELSE 0 END) as resolved_count,
    AVG(CASE 
        WHEN r.resolved_time IS NOT NULL AND r.created_at IS NOT NULL 
        THEN TIMESTAMPDIFF(DAY, r.created_at, r.resolved_time)
        ELSE NULL
    END) as avg_resolution_days,
    COUNT(DISTINCT r.division_id) as affected_divisions,
    COUNT(DISTINCT r.location) as affected_locations
    FROM reports r
    WHERE r.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY r.report_type
    ORDER BY total_count DESC");
$category_trends = $stmt_category_trend->fetchAll();

// 3. Recurring Location Analysis - Same location multiple incidents
$stmt_recurring_locations = $pdo->query("SELECT 
    r.location,
    d.name as division_name,
    COUNT(*) as incident_count,
    GROUP_CONCAT(DISTINCT r.report_type SEPARATOR ', ') as incident_types,
    MAX(r.created_at) as last_incident,
    SUM(CASE WHEN r.risk_level = 'Tinggi' THEN 1 ELSE 0 END) as high_risk_count,
    DATEDIFF(MAX(r.created_at), MIN(r.created_at)) as period_days
    FROM reports r
    LEFT JOIN divisions d ON r.division_id = d.id
    WHERE r.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY r.location
    HAVING incident_count >= 2
    ORDER BY incident_count DESC, high_risk_count DESC
    LIMIT 10");
$recurring_locations = $stmt_recurring_locations->fetchAll();

// 4. Monthly Pattern Analysis - Detect seasonal/monthly patterns
$stmt_monthly_pattern = $pdo->query("SELECT 
    MONTH(created_at) as month_num,
    MONTHNAME(created_at) as month_name,
    COUNT(*) as incident_count,
    SUM(CASE WHEN is_emergency = 1 THEN 1 ELSE 0 END) as emergency_count
    FROM reports
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 MONTH)
    GROUP BY MONTH(created_at)
    ORDER BY month_num");
$monthly_patterns = $stmt_monthly_pattern->fetchAll();

// 5. Root Cause Categories (based on keywords in description)
$stmt_root_cause = $pdo->query("SELECT 
    CASE 
        WHEN LOWER(r.description) LIKE '%bocor%' OR LOWER(r.description) LIKE '%rembes%' THEN 'Kebocoran/Rembesan'
        WHEN LOWER(r.description) LIKE '%listrik%' OR LOWER(r.description) LIKE '%kabel%' OR LOWER(r.description) LIKE '%korsleting%' THEN 'Kelistrikan'
        WHEN LOWER(r.description) LIKE '%licin%' OR LOWER(r.description) LIKE '%basah%' OR LOWER(r.description) LIKE '%terpeleset%' THEN 'Lantai Licin/Basah'
        WHEN LOWER(r.description) LIKE '%kimia%' OR LOWER(r.description) LIKE '%b3%' OR LOWER(r.description) LIKE '%reagen%' THEN 'Bahan Kimia/B3'
        WHEN LOWER(r.description) LIKE '%apd%' OR LOWER(r.description) LIKE '%masker%' OR LOWER(r.description) LIKE '%sarung tangan%' THEN 'APD Tidak Digunakan'
        WHEN LOWER(r.description) LIKE '%ergonomis%' OR LOWER(r.description) LIKE '%nyeri%' OR LOWER(r.description) LIKE '%punggung%' THEN 'Ergonomi'
        WHEN LOWER(r.description) LIKE '%tangga%' OR LOWER(r.description) LIKE '%jatuh%' THEN 'Risiko Jatuh'
        WHEN LOWER(r.description) LIKE '%api%' OR LOWER(r.description) LIKE '%kebakaran%' OR LOWER(r.description) LIKE '%merokok%' THEN 'Risiko Kebakaran'
        WHEN LOWER(r.description) LIKE '%pintu%' OR LOWER(r.description) LIKE '%darurat%' OR LOWER(r.description) LIKE '%evakuasi%' THEN 'Jalur Evakuasi'
        ELSE 'Lainnya'
    END as root_category,
    COUNT(*) as count,
    GROUP_CONCAT(DISTINCT d.name SEPARATOR ', ') as affected_divisions
    FROM reports r
    LEFT JOIN divisions d ON r.division_id = d.id
    WHERE r.created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY root_category
    HAVING count >= 1
    ORDER BY count DESC");
$root_causes = $stmt_root_cause->fetchAll();

// 6. Generate Improvement Suggestions based on data
function generateSuggestions($division_trends, $recurring_locations, $root_causes) {
    $suggestions = [];
    
    // Analyze division trends
    foreach ($division_trends as $trend) {
        $count = $trend['occurrence_count'];
        $division = $trend['division_name'];
        $type = $trend['report_type'];
        
        if ($count >= 3) {
            $priority = 'Tinggi';
            $icon = 'exclamation-triangle';
            $color = '#EF4444';
        } elseif ($count >= 2) {
            $priority = 'Sedang';
            $icon = 'exclamation-circle';
            $color = '#F59E0B';
        } else {
            continue;
        }
        
        // Generate specific suggestions based on report type
        switch ($type) {
            case 'Kondisi Tidak Aman':
                $suggestion = "Lakukan inspeksi keselamatan rutin di $division. Jadwalkan pemeriksaan fasilitas setiap 2 minggu.";
                break;
            case 'Potensi Bahaya':
                $suggestion = "Tingkatkan awareness karyawan tentang identifikasi bahaya di $division melalui safety briefing mingguan.";
                break;
            case 'Tindakan Tidak Aman':
                $suggestion = "Perlu pelatihan ulang SOP dan pengawasan lebih ketat terhadap kepatuhan APD di $division.";
                break;
            case 'Kecelakaan Kerja':
                $suggestion = "Review prosedur kerja dan lakukan Job Safety Analysis (JSA) untuk aktivitas berisiko di $division.";
                break;
            case 'Penyakit Akibat Kerja':
                $suggestion = "Evaluasi faktor ergonomi dan lingkungan kerja di $division. Pertimbangkan pemeriksaan kesehatan berkala.";
                break;
            default:
                $suggestion = "Lakukan evaluasi menyeluruh terhadap kondisi keselamatan di $division.";
        }
        
        $suggestions[] = [
            'division' => $division,
            'type' => $type,
            'count' => $count,
            'priority' => $priority,
            'icon' => $icon,
            'color' => $color,
            'suggestion' => $suggestion,
            'locations' => $trend['locations']
        ];
    }
    
    // Analyze root causes
    foreach ($root_causes as $cause) {
        if ($cause['count'] >= 2) {
            $category = $cause['root_category'];
            $divisions = $cause['affected_divisions'];
            
            switch ($category) {
                case 'Kebocoran/Rembesan':
                    $suggestions[] = [
                        'division' => $divisions,
                        'type' => 'Maintenance',
                        'count' => $cause['count'],
                        'priority' => 'Tinggi',
                        'icon' => 'tint',
                        'color' => '#3B82F6',
                        'suggestion' => "Jadwalkan maintenance AC dan pipa secara berkala. Periksa sistem drainase dan waterproofing.",
                        'locations' => ''
                    ];
                    break;
                case 'Kelistrikan':
                    $suggestions[] = [
                        'division' => $divisions,
                        'type' => 'Elektrikal',
                        'count' => $cause['count'],
                        'priority' => 'Tinggi',
                        'icon' => 'bolt',
                        'color' => '#FBBF24',
                        'suggestion' => "Segera inspeksi instalasi listrik. Ganti kabel tua dan pastikan grounding berfungsi baik.",
                        'locations' => ''
                    ];
                    break;
                case 'Lantai Licin/Basah':
                    $suggestions[] = [
                        'division' => $divisions,
                        'type' => 'Housekeeping',
                        'count' => $cause['count'],
                        'priority' => 'Sedang',
                        'icon' => 'broom',
                        'color' => '#10B981',
                        'suggestion' => "Tingkatkan frekuensi pembersihan. Pasang keset anti-slip dan rambu peringatan lantai basah.",
                        'locations' => ''
                    ];
                    break;
                case 'Bahan Kimia/B3':
                    $suggestions[] = [
                        'division' => $divisions,
                        'type' => 'B3 Safety',
                        'count' => $cause['count'],
                        'priority' => 'Tinggi',
                        'icon' => 'flask',
                        'color' => '#8B5CF6',
                        'suggestion' => "Review prosedur penanganan B3. Pastikan MSDS tersedia dan pelatihan B3 rutin dilakukan.",
                        'locations' => ''
                    ];
                    break;
                case 'APD Tidak Digunakan':
                    $suggestions[] = [
                        'division' => $divisions,
                        'type' => 'APD Compliance',
                        'count' => $cause['count'],
                        'priority' => 'Tinggi',
                        'icon' => 'hard-hat',
                        'color' => '#F97316',
                        'suggestion' => "Perketat pengawasan penggunaan APD. Buat sistem reward/punishment untuk kepatuhan APD.",
                        'locations' => ''
                    ];
                    break;
                case 'Ergonomi':
                    $suggestions[] = [
                        'division' => $divisions,
                        'type' => 'Ergonomi',
                        'count' => $cause['count'],
                        'priority' => 'Sedang',
                        'icon' => 'chair',
                        'color' => '#06B6D4',
                        'suggestion' => "Evaluasi furniture dan postur kerja. Sediakan kursi ergonomis dan lakukan stretching rutin.",
                        'locations' => ''
                    ];
                    break;
            }
        }
    }
    
    // Sort by count descending
    usort($suggestions, function($a, $b) {
        return $b['count'] - $a['count'];
    });
    
    return array_slice($suggestions, 0, 10); // Return top 10 suggestions
}

$improvement_suggestions = generateSuggestions($division_trends, $recurring_locations, $root_causes);

$total_reports = $overall['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap & Statistik - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .progress-bar-bg {
            background-color: #E5E7EB;
            border-radius: 9999px;
            height: 0.75rem;
            width: 100%;
            overflow: hidden;
        }
        .progress-bar-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.5s ease;
        }
        .view-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid #E5E7EB;
            padding-bottom: 0;
        }
        .view-tab {
            padding: 0.75rem 1.5rem;
            text-decoration: none;
            font-weight: 500;
            color: var(--text-muted);
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all 0.2s;
        }
        .view-tab:hover {
            color: var(--primary-color);
        }
        .view-tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        .metric-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            text-align: center;
        }
        .metric-card .value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        .metric-card .label {
            color: var(--text-muted);
            font-size: 0.875rem;
            margin-top: 0.5rem;
        }
        .metric-card.emergency .value { color: #DC2626; }
        .metric-card.warning .value { color: #D97706; }
        .metric-card.success .value { color: #059669; }
        .risk-indicator {
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            margin-right: 0.5rem;
        }
        .risk-indicator.high { background: #EF4444; }
        .risk-indicator.medium { background: #F59E0B; }
        .risk-indicator.low { background: #10B981; }
        .location-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #E5E7EB;
        }
        .location-item:last-child { border-bottom: none; }
        
        /* Analysis Grid & Chart Sizes */
        .analysis-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .analysis-card {
            display: flex;
            flex-direction: column;
            min-height: 400px; /* Equalize height */
        }
        
        .analysis-card h3 {
            margin-bottom: 1.5rem !important;
            flex-shrink: 0;
        }
        
        .chart-container-wrapper {
            flex-grow: 1;
            position: relative;
            min-height: 250px;
            width: 100%;
        }

        @media (max-width: 640px) {
            .analysis-grid {
                grid-template-columns: 1fr;
            }
            .analysis-card {
                min-height: auto;
            }
            .chart-container-wrapper {
                height: 300px;
            }
        }
        
        /* Custom Scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #F3F4F6;
            border-radius: 3px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #D1D5DB;
            border-radius: 3px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #9CA3AF;
        }
        
        /* Suggestion Cards Animation */
        .suggestion-card {
            animation: slideInRight 0.4s ease-out forwards;
            opacity: 0;
        }
        .suggestion-card:nth-child(1) { animation-delay: 0.1s; }
        .suggestion-card:nth-child(2) { animation-delay: 0.2s; }
        .suggestion-card:nth-child(3) { animation-delay: 0.3s; }
        .suggestion-card:nth-child(4) { animation-delay: 0.4s; }
        .suggestion-card:nth-child(5) { animation-delay: 0.5s; }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        /* Responsive fixes for preventive tab */
        @media (max-width: 900px) {
            .suggestion-card > div {
                flex-direction: column;
            }
            .suggestion-card > div > div:first-child {
                margin-bottom: 1rem;
            }
        }
        
        /* Modal Styles */
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1000; 
            left: 0; top: 0; 
            width: 100%; height: 100%; 
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
        }
        .modal-content {
            background: white;
            margin: 5rem auto;
            padding: 2rem;
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 500px;
            box-shadow: var(--shadow-lg);
            position: relative;
        }
        .close-modal {
            position: absolute;
            right: 1.5rem;
            top: 1.5rem;
            font-size: 1.5rem;
            color: var(--text-muted);
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Rekapitulasi & Statistik</h1>
                    <p style="color: var(--text-muted);">Analisis data pelaporan HSE PPKS untuk evaluasi dan pencegahan.</p>
                </div>
                <div>
                     <button onclick="openModal('printModal')" class="btn btn-primary">
                        <i class="fas fa-print"></i> Cetak Laporan
                    </button>
                    <!-- Topbar included separately -->
                </div>
                <?php include '../includes/topbar.php'; ?>
            </header>

            <!-- View Tabs -->
            <div class="view-tabs" style="overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch;">
                <a href="rekap.php?type=overview" class="view-tab <?= $view_type === 'overview' ? 'active' : '' ?>">
                    <i class="fas fa-chart-pie"></i> Overview
                </a>
                <a href="rekap.php?type=preventive" class="view-tab <?= $view_type === 'preventive' ? 'active' : '' ?>">
                    <i class="fas fa-shield-alt"></i> Mitigasi Resiko
                </a>
                <a href="rekap.php?type=suggestions" class="view-tab <?= $view_type === 'suggestions' ? 'active' : '' ?>">
                    <i class="fas fa-lightbulb"></i> Saran Perbaikan
                    <?php if (count($improvement_suggestions) > 0): ?>
                    <span style="background: #8B5CF6; color: white; font-size: 0.65rem; padding: 2px 6px; border-radius: 10px; margin-left: 4px;"><?= count($improvement_suggestions) ?></span>
                    <?php endif; ?>
                </a>
                <a href="rekap.php?type=response" class="view-tab <?= $view_type === 'response' ? 'active' : '' ?>">
                    <i class="fas fa-clock"></i> Waktu Respon
                </a>
            </div>

            <?php if ($view_type === 'overview'): ?>
            <!-- OVERVIEW TAB -->
            <!-- Summary Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="metric-card">
                    <div class="value"><?= $total_reports ?></div>
                    <div class="label">Total Laporan</div>
                </div>
                <div class="metric-card success">
                    <div class="value"><?= $overall['completed'] ?? 0 ?></div>
                    <div class="label">Selesai</div>
                </div>
                <div class="metric-card emergency">
                    <div class="value"><?= $overall['total_emergency'] ?? 0 ?></div>
                    <div class="label">Laporan Darurat</div>
                </div>
                <div class="metric-card warning">
                    <div class="value"><?= $overall['high_risk'] ?? 0 ?></div>
                    <div class="label">Risiko Tinggi</div>
                </div>
                <div class="metric-card">
                    <div class="value"><?= round(($total_reports > 0 ? ($overall['completed'] / $total_reports) * 100 : 0)) ?>%</div>
                    <div class="label">Tingkat Penyelesaian</div>
                </div>
            </div>

            <div class="analysis-grid">
                <!-- By Type -->
                <div class="card analysis-card">
                    <h3><i class="fas fa-layer-group"></i> Berdasarkan Jenis Kejadian</h3>
                    <div style="display: flex; flex-direction: column; gap: 1rem; overflow-y: auto; max-height: 300px; padding-right: 0.5rem;" class="custom-scrollbar">
                        <?php foreach ($by_type as $item): ?>
                            <?php $percent = ($total_reports > 0) ? ($item['count'] / $total_reports) * 100 : 0; ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                    <span style="font-weight: 500; font-size: 0.9rem;"><?= htmlspecialchars($item['report_type']) ?></span>
                                    <span>
                                        <strong><?= $item['count'] ?></strong>
                                        <?php if ($item['high_risk'] > 0): ?>
                                            <span style="color: #DC2626; font-size: 0.75rem;">(<?= $item['high_risk'] ?> tinggi)</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width: <?= $percent ?>%; background-color: var(--primary-color);"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($by_type)): ?>
                            <p style="text-align: center; color: var(--text-muted);">Data tidak tersedia.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- By Division -->
                <div class="card analysis-card">
                    <h3><i class="fas fa-building"></i> Berdasarkan Unit / Bagian</h3>
                     <div style="display: flex; flex-direction: column; gap: 1rem; overflow-y: auto; max-height: 300px; padding-right: 0.5rem;" class="custom-scrollbar">
                        <?php foreach ($by_div as $item): ?>
                            <?php $percent = ($total_reports > 0) ? ($item['count'] / $total_reports) * 100 : 0; ?>
                            <div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                    <span style="font-weight: 500; font-size: 0.9rem;"><?= htmlspecialchars($item['name']) ?></span>
                                    <span>
                                        <strong><?= $item['count'] ?></strong>
                                        <?php if ($item['high_risk'] > 0): ?>
                                            <span class="risk-indicator high"></span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill" style="width: <?= $percent ?>%; background-color: <?= $item['high_risk'] > 2 ? '#EF4444' : '#6B7280' ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($by_div)): ?>
                            <p style="text-align: center; color: var(--text-muted);">Data tidak tersedia.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Charts Row (4 Columns) -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <!-- By Status -->
                <div class="card analysis-card">
                    <h3 style="font-size: 1rem; margin-bottom: 1rem;"><i class="fas fa-tasks"></i> Status</h3>
                    <div class="chart-container-wrapper" style="min-height: 200px;">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>

                <!-- By Risk -->
                <div class="card analysis-card">
                    <h3 style="font-size: 1rem; margin-bottom: 1rem;"><i class="fas fa-exclamation-triangle"></i> Risiko</h3>
                    <div class="chart-container-wrapper" style="min-height: 200px;">
                        <canvas id="riskChart"></canvas>
                    </div>
                </div>



                <!-- New Chart: Emergency vs Normal -->
                <div class="card analysis-card">
                    <h3 style="font-size: 1rem; margin-bottom: 1rem;"><i class="fas fa-truck-medical"></i> Darurat</h3>
                    <div class="chart-container-wrapper" style="min-height: 200px;">
                        <canvas id="priorityChart"></canvas>
                    </div>
                </div>
            </div>

            <?php elseif ($view_type === 'preventive'): ?>
            <!-- PREVENTIVE TAB -->
            
            <!-- Summary Stats -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="metric-card" style="border-left: 4px solid #0EA5E9;">
                    <div class="value" style="color: #0EA5E9;"><?= $preventive['total'] ?? 0 ?></div>
                    <div class="label">Total Laporan Mitigasi</div>
                </div>
                <div class="metric-card">
                    <div class="value"><?= $preventive['near_miss'] ?? 0 ?></div>
                    <div class="label">Potensi Bahaya (Near Miss)</div>
                </div>
                <div class="metric-card">
                    <div class="value"><?= $preventive['unsafe_condition'] ?? 0 ?></div>
                    <div class="label">Kondisi Tidak Aman</div>
                </div>
                <div class="metric-card">
                    <div class="value"><?= $preventive['unsafe_action'] ?? 0 ?></div>
                    <div class="label">Tindakan Tidak Aman</div>
                </div>
                <div class="metric-card" style="border-left: 4px solid #F59E0B;">
                    <div class="value" style="color: #F59E0B;"><?= count($recurring_locations) ?></div>
                    <div class="label">Lokasi Berulang</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                <!-- Root Cause Analysis Chart -->
                <div class="card">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-search-plus" style="color: #6366F1;"></i> Analisis Akar Masalah</h3>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.5rem;">Kategorisasi masalah berdasarkan deskripsi laporan</p>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="rootCauseChart"></canvas>
                    </div>
                </div>

                <!-- Category Trend Analysis -->
                <div class="card">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-chart-bar" style="color: #0EA5E9;"></i> Tren per Kategori</h3>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.5rem;">Perbandingan jumlah laporan per jenis kejadian</p>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="categoryTrendChart"></canvas>
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                <!-- Monthly Trend -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-chart-line"></i> Tren Laporan 6 Bulan Terakhir</h3>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>

                <!-- Recurring Locations -->
                <div class="card" style="border-left: 4px solid #F59E0B;">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-redo-alt" style="color: #F59E0B;"></i> Lokasi dengan Insiden Berulang</h3>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1rem;">Lokasi yang mengalami insiden lebih dari satu kali</p>
                    <?php if (count($recurring_locations) > 0): ?>
                        <div style="max-height: 350px; overflow-y: auto;" class="custom-scrollbar">
                        <?php foreach ($recurring_locations as $loc): ?>
                        <div class="location-item" style="padding: 1rem 0;">
                            <div style="flex: 1;">
                                <div style="font-weight: 600; color: var(--text-color);"><?= htmlspecialchars($loc['location']) ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                                    <i class="fas fa-building" style="margin-right: 0.25rem;"></i> <?= htmlspecialchars($loc['division_name'] ?? 'N/A') ?>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">
                                    <i class="fas fa-tag" style="margin-right: 0.25rem;"></i> <?= htmlspecialchars(strlen($loc['incident_types']) > 50 ? substr($loc['incident_types'], 0, 50) . '...' : $loc['incident_types']) ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <span class="badge" style="background: <?= $loc['high_risk_count'] > 0 ? '#FEE2E2' : '#FEF3C7' ?>; color: <?= $loc['high_risk_count'] > 0 ? '#DC2626' : '#D97706' ?>; font-size: 1rem; padding: 0.5rem 0.75rem;">
                                    <?= $loc['incident_count'] ?>x
                                </span>
                                <?php if ($loc['high_risk_count'] > 0): ?>
                                <div style="font-size: 0.65rem; color: #DC2626; margin-top: 0.25rem;">
                                    <?= $loc['high_risk_count'] ?> risiko tinggi
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 2rem;">
                            <i class="fas fa-check-circle" style="font-size: 2.5rem; color: #10B981;"></i>
                            <p style="color: var(--text-muted); margin-top: 1rem;">Tidak ada lokasi dengan insiden berulang</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <!-- Division Trend Table -->
                <div class="card">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-building" style="color: #6366F1;"></i> Tren per Divisi</h3>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1rem;">Pola kejadian berulang per unit/bagian</p>
                    <?php if (count($division_trends) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr style="background: #F3F4F6;">
                                    <th style="padding: 0.75rem; text-align: left; font-weight: 600;">Divisi</th>
                                    <th style="padding: 0.75rem; text-align: left; font-weight: 600;">Jenis</th>
                                    <th style="padding: 0.75rem; text-align: center; font-weight: 600;">Jumlah</th>
                                    <th style="padding: 0.75rem; text-align: center; font-weight: 600;">Risiko</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($division_trends as $trend): ?>
                                <tr style="border-bottom: 1px solid #E5E7EB;">
                                    <td style="padding: 0.75rem; font-weight: 500;"><?= htmlspecialchars($trend['division_name']) ?></td>
                                    <td style="padding: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($trend['report_type']) ?></td>
                                    <td style="padding: 0.75rem; text-align: center;">
                                        <span class="badge" style="background: <?= $trend['occurrence_count'] >= 3 ? '#FEE2E2' : '#E0E7FF' ?>; color: <?= $trend['occurrence_count'] >= 3 ? '#DC2626' : '#4F46E5' ?>;">
                                            <?= $trend['occurrence_count'] ?>x
                                        </span>
                                    </td>
                                    <td style="padding: 0.75rem; text-align: center;">
                                        <?php 
                                        $riskScore = round($trend['avg_risk_score'], 1);
                                        $riskColor = $riskScore >= 2.5 ? '#EF4444' : ($riskScore >= 1.5 ? '#F59E0B' : '#10B981');
                                        $riskLabel = $riskScore >= 2.5 ? 'Tinggi' : ($riskScore >= 1.5 ? 'Sedang' : 'Rendah');
                                        ?>
                                        <span style="display: inline-flex; align-items: center; gap: 0.25rem;">
                                            <span style="width: 8px; height: 8px; border-radius: 50%; background: <?= $riskColor ?>;"></span>
                                            <span style="font-size: 0.75rem; color: <?= $riskColor ?>;"><?= $riskLabel ?></span>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 2rem;">
                        <i class="fas fa-clipboard-check" style="font-size: 2rem; color: #10B981;"></i>
                        <p style="color: var(--text-muted); margin-top: 1rem;">Belum ada pola kejadian berulang per divisi</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- High Risk Locations -->
                <div class="card" style="border-left: 4px solid #EF4444;">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-map-marker-alt"></i> Lokasi Rawan (Risiko Tinggi)</h3>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1rem;">Area dengan insiden risiko tinggi terbanyak</p>
                    <?php if (count($high_risk_locations) > 0): ?>
                        <?php foreach ($high_risk_locations as $loc): ?>
                        <div class="location-item">
                            <div>
                                <div style="font-weight: 500;"><?= htmlspecialchars($loc['location']) ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">Terakhir: <?= date('d/m/Y', strtotime($loc['last_incident'])) ?></div>
                            </div>
                            <span class="badge badge-risk-high"><?= $loc['count'] ?>x</span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="text-align: center; color: var(--text-muted); padding: 2rem;">
                            <i class="fas fa-check-circle" style="font-size: 2rem; color: #10B981;"></i><br>
                            Tidak ada lokasi rawan
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <?php elseif ($view_type === 'suggestions'): ?>
            <!-- SUGGESTIONS TAB -->
            
            <!-- Summary Stats -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="metric-card" style="border-left: 4px solid #8B5CF6;">
                    <div class="value" style="color: #8B5CF6;"><?= count($improvement_suggestions) ?></div>
                    <div class="label">Total Rekomendasi</div>
                </div>
                <div class="metric-card" style="border-left: 4px solid #EF4444;">
                    <div class="value" style="color: #EF4444;"><?= count(array_filter($improvement_suggestions, fn($s) => $s['priority'] === 'Tinggi')) ?></div>
                    <div class="label">Prioritas Tinggi</div>
                </div>
                <div class="metric-card" style="border-left: 4px solid #F59E0B;">
                    <div class="value" style="color: #F59E0B;"><?= count(array_filter($improvement_suggestions, fn($s) => $s['priority'] === 'Sedang')) ?></div>
                    <div class="label">Prioritas Sedang</div>
                </div>
                <div class="metric-card" style="border-left: 4px solid #6366F1;">
                    <div class="value" style="color: #6366F1;"><?= count($root_causes) ?></div>
                    <div class="label">Kategori Masalah</div>
                </div>
            </div>

            <?php if (count($improvement_suggestions) > 0): ?>
            <!-- Filter by Priority -->
            <div style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <button class="filter-btn active" onclick="filterSuggestions('all')" id="filter-all" style="padding: 0.5rem 1rem; border-radius: 20px; border: 1px solid #E5E7EB; background: #8B5CF6; color: white; cursor: pointer; transition: all 0.2s;">
                    <i class="fas fa-list"></i> Semua (<?= count($improvement_suggestions) ?>)
                </button>
                <button class="filter-btn" onclick="filterSuggestions('Tinggi')" id="filter-tinggi" style="padding: 0.5rem 1rem; border-radius: 20px; border: 1px solid #E5E7EB; background: white; color: #374151; cursor: pointer; transition: all 0.2s;">
                    <i class="fas fa-exclamation-triangle"></i> Prioritas Tinggi (<?= count(array_filter($improvement_suggestions, fn($s) => $s['priority'] === 'Tinggi')) ?>)
                </button>
                <button class="filter-btn" onclick="filterSuggestions('Sedang')" id="filter-sedang" style="padding: 0.5rem 1rem; border-radius: 20px; border: 1px solid #E5E7EB; background: white; color: #374151; cursor: pointer; transition: all 0.2s;">
                    <i class="fas fa-exclamation-circle"></i> Prioritas Sedang (<?= count(array_filter($improvement_suggestions, fn($s) => $s['priority'] === 'Sedang')) ?>)
                </button>
            </div>

            <!-- Suggestion Cards -->
            <div class="card" style="margin-bottom: 2rem; background: linear-gradient(135deg, #ffffff 0%, #f3e8ff 100%);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                    <div>
                        <h3 style="margin: 0;"><i class="fas fa-lightbulb" style="color: #8B5CF6;"></i> Saran Perbaikan & Rekomendasi</h3>
                        <p style="font-size: 0.875rem; color: var(--text-muted); margin: 0.5rem 0 0 0;">Rekomendasi tindakan pencegahan berdasarkan analisis data insiden</p>
                    </div>
                </div>
                
                <div id="suggestions-container" style="display: flex; flex-direction: column; gap: 1rem;">
                    <?php foreach ($improvement_suggestions as $index => $suggestion): ?>
                    <div class="suggestion-card" data-priority="<?= $suggestion['priority'] ?>" style="
                        background: white; 
                        border-radius: var(--radius-lg); 
                        padding: 1.25rem; 
                        border-left: 4px solid <?= $suggestion['color'] ?>; 
                        box-shadow: var(--shadow-sm);
                        transition: all 0.3s ease;
                    " onmouseover="this.style.transform='translateX(4px)'; this.style.boxShadow='var(--shadow-md)';" 
                       onmouseout="this.style.transform='translateX(0)'; this.style.boxShadow='var(--shadow-sm)';">
                        <div style="display: flex; gap: 1rem; align-items: flex-start;">
                            <div style="
                                width: 48px; 
                                height: 48px; 
                                border-radius: 12px; 
                                background: <?= $suggestion['color'] ?>15; 
                                display: flex; 
                                align-items: center; 
                                justify-content: center;
                                flex-shrink: 0;
                            ">
                                <i class="fas fa-<?= $suggestion['icon'] ?>" style="font-size: 1.25rem; color: <?= $suggestion['color'] ?>;"></i>
                            </div>
                            <div style="flex-grow: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                                    <div>
                                        <span class="badge" style="background: <?= $suggestion['color'] ?>20; color: <?= $suggestion['color'] ?>; font-size: 0.75rem; margin-right: 0.5rem;">
                                            <?= $suggestion['type'] ?>
                                        </span>
                                        <span class="badge" style="background: <?= $suggestion['priority'] === 'Tinggi' ? '#FEE2E2' : '#FEF3C7' ?>; color: <?= $suggestion['priority'] === 'Tinggi' ? '#DC2626' : '#D97706' ?>; font-size: 0.75rem;">
                                            <i class="fas fa-<?= $suggestion['priority'] === 'Tinggi' ? 'exclamation-triangle' : 'exclamation-circle' ?>" style="margin-right: 4px;"></i>
                                            Prioritas <?= $suggestion['priority'] ?>
                                        </span>
                                    </div>
                                    <span style="font-weight: 700; font-size: 1.25rem; color: <?= $suggestion['color'] ?>;"><?= $suggestion['count'] ?>x kejadian</span>
                                </div>
                                <div style="font-weight: 600; color: var(--text-color); margin-bottom: 0.5rem; font-size: 1.1rem;">
                                    <?= htmlspecialchars($suggestion['division']) ?>
                                </div>
                                <div style="background: #F0FDF4; border-radius: 8px; padding: 0.75rem; margin-bottom: 0.5rem;">
                                    <p style="color: #166534; margin: 0; font-size: 0.9rem; line-height: 1.6;">
                                        <i class="fas fa-check-circle" style="color: #10B981; margin-right: 0.5rem;"></i>
                                        <strong>Rekomendasi:</strong> <?= htmlspecialchars($suggestion['suggestion']) ?>
                                    </p>
                                </div>
                                <?php if (!empty($suggestion['locations'])): ?>
                                <div style="padding-top: 0.5rem;">
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">
                                        <i class="fas fa-map-marker-alt" style="margin-right: 0.25rem; color: #EF4444;"></i> 
                                        <strong>Lokasi terkait:</strong> <?= htmlspecialchars(strlen($suggestion['locations']) > 100 ? substr($suggestion['locations'], 0, 100) . '...' : $suggestion['locations']) ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="card" style="text-align: center; padding: 4rem 2rem;">
                <div style="width: 80px; height: 80px; margin: 0 auto 1.5rem; background: #D1FAE5; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-check-double" style="font-size: 2.5rem; color: #10B981;"></i>
                </div>
                <h3 style="color: var(--text-color); margin-bottom: 0.5rem;">Tidak Ada Saran Perbaikan</h3>
                <p style="color: var(--text-muted); max-width: 400px; margin: 0 auto;">Belum terdeteksi pola kejadian berulang yang memerlukan perhatian khusus. Sistem akan otomatis menganalisis data dan memberikan rekomendasi jika ditemukan pola.</p>
            </div>
            <?php endif; ?>

            <!-- Root Cause Analysis -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 1.5rem;">
                <div class="card">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-search-plus" style="color: #6366F1;"></i> Analisis Akar Masalah</h3>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.5rem;">Kategorisasi masalah berdasarkan analisis deskripsi laporan</p>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="suggestionsRootCauseChart"></canvas>
                    </div>
                </div>

                <div class="card">
                    <h3 style="margin-bottom: 1rem;"><i class="fas fa-list-ol" style="color: #0EA5E9;"></i> Ringkasan Akar Masalah</h3>
                    <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1rem;">Detail kategori masalah yang teridentifikasi</p>
                    <div style="max-height: 300px; overflow-y: auto;" class="custom-scrollbar">
                        <?php foreach ($root_causes as $cause): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem; border-bottom: 1px solid #E5E7EB; transition: background 0.2s;" 
                             onmouseover="this.style.background='#F9FAFB';" 
                             onmouseout="this.style.background='transparent';">
                            <div>
                                <div style="font-weight: 500; color: var(--text-color);"><?= htmlspecialchars($cause['root_category']) ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    <i class="fas fa-building" style="margin-right: 4px;"></i>
                                    <?= htmlspecialchars(strlen($cause['affected_divisions']) > 40 ? substr($cause['affected_divisions'], 0, 40) . '...' : $cause['affected_divisions']) ?>
                                </div>
                            </div>
                            <span class="badge" style="background: #E0E7FF; color: #4F46E5; font-weight: 600; padding: 0.5rem 0.75rem;">
                                <?= $cause['count'] ?> laporan
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <?php elseif ($view_type === 'response'): ?>
            <!-- RESPONSE TIME TAB -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div class="metric-card" style="border-left: 4px solid var(--primary-color);">
                    <div class="value">
                        <?php 
                        $avg_mins = $overall['avg_response_minutes'] ?? 0;
                        if ($avg_mins >= 60) {
                            echo round($avg_mins / 60, 1) . ' jam';
                        } else {
                            echo round($avg_mins) . ' menit';
                        }
                        ?>
                    </div>
                    <div class="label">Rata-rata Waktu Respon</div>
                </div>
                <div class="metric-card emergency">
                    <div class="value"><?= $overall['emergency'] ?? 0 ?></div>
                    <div class="label">Laporan Darurat Aktif</div>
                </div>
            </div>

            <div class="card">
                <h3 style="margin-bottom: 1rem;"><i class="fas fa-info-circle"></i> Tentang Metrik Waktu Respon</h3>
                <p style="color: var(--text-muted); line-height: 1.8;">
                    Waktu respon dihitung dari saat laporan dibuat hingga Admin HSE pertama kali mengubah status menjadi "Dalam Penanganan". 
                    Target waktu respon untuk laporan normal adalah <strong>24 jam</strong>, dan untuk laporan darurat adalah <strong>1 jam</strong>.
                </p>
            </div>
            <?php endif; ?>

        </main>
    </div>



    <!-- Print Filter Modal -->
    <div id="printModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('printModal')">&times;</span>
            <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-print"></i> Cetak Laporan Rekapitulasi</h3>
            
            <form action="print_rekap.php" method="GET" target="_blank">
                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Rentang Waktu</label>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div>
                            <small class="text-muted">Dari</small>
                            <input type="date" name="start_date" class="form-control" style="width: 100%; padding: 0.5rem; border: 1px solid #D1D5DB; border-radius: 0.375rem;">
                        </div>
                        <div>
                            <small class="text-muted">Sampai</small>
                            <input type="date" name="end_date" class="form-control" style="width: 100%; padding: 0.5rem; border: 1px solid #D1D5DB; border-radius: 0.375rem;" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Jenis Laporan</label>
                    <select name="type" class="form-control" style="width: 100%; padding: 0.5rem; border: 1px solid #D1D5DB; border-radius: 0.375rem;">
                        <option value="">Semua Jenis</option>
                        <option value="Kecelakaan Kerja">Kecelakaan Kerja</option>
                        <option value="Penyakit Akibat Kerja">Penyakit Akibat Kerja</option>
                        <option value="Potensi Bahaya">Potensi Bahaya (Near Miss)</option>
                        <option value="Kondisi Tidak Aman">Kondisi Tidak Aman</option>
                        <option value="Tindakan Tidak Aman">Tindakan Tidak Aman</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 1rem;">
                    <label class="form-label" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Status</label>
                    <select name="status" class="form-control" style="width: 100%; padding: 0.5rem; border: 1px solid #D1D5DB; border-radius: 0.375rem;">
                        <option value="">Semua Status</option>
                        <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                        <option value="Dalam Penanganan">Dalam Penanganan</option>
                        <option value="Selesai">Selesai</option>
                        <option value="Dibatalkan">Dibatalkan</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label class="form-label" style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Tingkat Risiko</label>
                    <select name="risk" class="form-control" style="width: 100%; padding: 0.5rem; border: 1px solid #D1D5DB; border-radius: 0.375rem;">
                        <option value="">Semua Risiko</option>
                        <option value="Rendah">Rendah</option>
                        <option value="Sedang">Sedang</option>
                        <option value="Tinggi">Tinggi</option>
                    </select>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 1rem;">
                    <button type="button" onclick="closeModal('printModal')" class="btn" style="background: #E5E7EB; padding: 0.5rem 1rem; border-radius: 0.375rem; border: none; cursor: pointer;">Batal</button>
                    <button type="submit" class="btn btn-primary" style="background: var(--primary-color); color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; border: none; cursor: pointer;">
                        <i class="fas fa-print"></i> Cetak
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openModal(id) {
        document.getElementById(id).style.display = 'block';
    }
    function closeModal(id) {
        document.getElementById(id).style.display = 'none';
    }
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = "none";
        }
    }

    // Status Chart
    <?php if ($view_type === 'overview'): ?>
    const statusCtx = document.getElementById('statusChart')?.getContext('2d');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach ($by_status as $s) echo "'" . $s['status'] . "',"; ?>],
                datasets: [{
                    data: [<?php foreach ($by_status as $s) echo $s['count'] . ","; ?>],
                    backgroundColor: ['#FEF3C7', '#E0E7FF', '#DC2626', '#D1FAE5', '#E5E7EB', '#FFEBEE'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    // Risk Chart
    const riskCtx = document.getElementById('riskChart')?.getContext('2d');
    if (riskCtx) {
        new Chart(riskCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach ($by_risk as $r) echo "'" . $r['risk_level'] . "',"; ?>],
                datasets: [{
                    data: [<?php foreach ($by_risk as $r) echo $r['count'] . ","; ?>],
                    backgroundColor: ['#10B981', '#F59E0B', '#EF4444'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    // Completion Rate by Division Chart


    // Priority Composition Chart
    const priorityCtx = document.getElementById('priorityChart')?.getContext('2d');
    if (priorityCtx) {
        new Chart(priorityCtx, {
            type: 'pie',
            data: {
                labels: ['Normal', 'Darurat'],
                datasets: [{
                    data: [<?= $total_reports - ($overall['total_emergency'] ?? 0) ?>, <?= $overall['total_emergency'] ?? 0 ?>],
                    backgroundColor: ['#3B82F6', '#EF4444'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
    <?php endif; ?>

    <?php if ($view_type === 'preventive'): ?>
    // Root Cause Analysis Chart
    const rootCauseCtx = document.getElementById('rootCauseChart')?.getContext('2d');
    if (rootCauseCtx) {
        new Chart(rootCauseCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach ($root_causes as $rc) echo "'" . $rc['root_category'] . "',"; ?>],
                datasets: [{
                    data: [<?php foreach ($root_causes as $rc) echo $rc['count'] . ","; ?>],
                    backgroundColor: [
                        '#6366F1', '#8B5CF6', '#A78BFA', '#C4B5FD', '#DDD6FE',
                        '#3B82F6', '#60A5FA', '#93C5FD', '#BFDBFE', '#DBEAFE'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { 
                        position: 'right',
                        labels: {
                            boxWidth: 12,
                            padding: 15,
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.raw / total) * 100).toFixed(1);
                                return `${context.label}: ${context.raw} (${percentage}%)`;
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: true,
                    animateScale: true
                }
            }
        });
    }

    // Category Trend Chart
    const categoryTrendCtx = document.getElementById('categoryTrendChart')?.getContext('2d');
    if (categoryTrendCtx) {
        new Chart(categoryTrendCtx, {
            type: 'bar',
            data: {
                labels: [<?php foreach ($category_trends as $ct) echo "'" . substr($ct['report_type'], 0, 20) . "',"; ?>],
                datasets: [{
                    label: 'Total Laporan',
                    data: [<?php foreach ($category_trends as $ct) echo $ct['total_count'] . ","; ?>],
                    backgroundColor: 'rgba(14, 165, 233, 0.7)',
                    borderColor: '#0EA5E9',
                    borderWidth: 1,
                    borderRadius: 6
                }, {
                    label: 'Risiko Tinggi',
                    data: [<?php foreach ($category_trends as $ct) echo $ct['high_risk_count'] . ","; ?>],
                    backgroundColor: 'rgba(239, 68, 68, 0.7)',
                    borderColor: '#EF4444',
                    borderWidth: 1,
                    borderRadius: 6
                }, {
                    label: 'Selesai',
                    data: [<?php foreach ($category_trends as $ct) echo $ct['resolved_count'] . ","; ?>],
                    backgroundColor: 'rgba(16, 185, 129, 0.7)',
                    borderColor: '#10B981',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: { 
                    legend: { 
                        position: 'top',
                        labels: {
                            boxWidth: 12,
                            padding: 10
                        }
                    }
                },
                scales: { 
                    x: { 
                        beginAtZero: true,
                        grid: { color: '#E5E7EB' }
                    },
                    y: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 10 }
                        }
                    }
                }
            }
        });
    }

    // Monthly Trend Chart
    const trendCtx = document.getElementById('trendChart')?.getContext('2d');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'bar',
            data: {
                labels: [<?php foreach ($monthly_trend as $m) echo "'" . date('M Y', strtotime($m['month'] . '-01')) . "',"; ?>],
                datasets: [{
                    label: 'Total Laporan',
                    data: [<?php foreach ($monthly_trend as $m) echo $m['total'] . ","; ?>],
                    backgroundColor: 'rgba(14, 165, 233, 0.5)',
                    borderColor: '#0EA5E9',
                    borderWidth: 1,
                    borderRadius: 4
                }, {
                    label: 'Risiko Tinggi',
                    data: [<?php foreach ($monthly_trend as $m) echo $m['high_risk'] . ","; ?>],
                    backgroundColor: 'rgba(239, 68, 68, 0.5)',
                    borderColor: '#EF4444',
                    borderWidth: 1,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { 
                    y: { beginAtZero: true },
                    x: { grid: { display: false } }
                }
            }
        });
    }
    <?php endif; ?>

    <?php if ($view_type === 'suggestions'): ?>
    // Filter Suggestions Function
    function filterSuggestions(priority) {
        const cards = document.querySelectorAll('.suggestion-card');
        const buttons = document.querySelectorAll('.filter-btn');
        
        // Update button styles
        buttons.forEach(btn => {
            btn.style.background = 'white';
            btn.style.color = '#374151';
        });
        
        if (priority === 'all') {
            document.getElementById('filter-all').style.background = '#8B5CF6';
            document.getElementById('filter-all').style.color = 'white';
        } else if (priority === 'Tinggi') {
            document.getElementById('filter-tinggi').style.background = '#EF4444';
            document.getElementById('filter-tinggi').style.color = 'white';
        } else if (priority === 'Sedang') {
            document.getElementById('filter-sedang').style.background = '#F59E0B';
            document.getElementById('filter-sedang').style.color = 'white';
        }
        
        // Filter cards
        cards.forEach(card => {
            if (priority === 'all' || card.dataset.priority === priority) {
                card.style.display = 'block';
                card.style.animation = 'slideInRight 0.3s ease-out forwards';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // Root Cause Chart for Suggestions Tab
    const suggestionsRootCauseCtx = document.getElementById('suggestionsRootCauseChart')?.getContext('2d');
    if (suggestionsRootCauseCtx) {
        new Chart(suggestionsRootCauseCtx, {
            type: 'doughnut',
            data: {
                labels: [<?php foreach ($root_causes as $rc) echo "'" . $rc['root_category'] . "',"; ?>],
                datasets: [{
                    data: [<?php foreach ($root_causes as $rc) echo $rc['count'] . ","; ?>],
                    backgroundColor: [
                        '#6366F1', '#8B5CF6', '#A78BFA', '#C4B5FD', '#DDD6FE',
                        '#3B82F6', '#60A5FA', '#93C5FD', '#BFDBFE', '#DBEAFE'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { 
                    legend: { 
                        position: 'right',
                        labels: {
                            boxWidth: 12,
                            padding: 12,
                            font: { size: 11 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.raw / total) * 100).toFixed(1);
                                return `${context.label}: ${context.raw} (${percentage}%)`;
                            }
                        }
                    }
                },
                animation: {
                    animateRotate: true,
                    animateScale: true
                }
            }
        });
    }
    <?php endif; ?>
    </script>
</body>
</html>
