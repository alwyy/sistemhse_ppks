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
                    <i class="fas fa-shield-alt"></i> Mitigasi & Pencegahan Risiko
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
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                <!-- Monthly Trend -->
                <div class="card">
                    <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-chart-line"></i> Tren Laporan 6 Bulan Terakhir</h3>
                    <div style="position: relative; height: 300px; width: 100%;">
                        <canvas id="trendChart"></canvas>
                    </div>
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
    // Trend Chart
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
                    borderWidth: 1
                }, {
                    label: 'Risiko Tinggi',
                    data: [<?php foreach ($monthly_trend as $m) echo $m['high_risk'] . ","; ?>],
                    backgroundColor: 'rgba(239, 68, 68, 0.5)',
                    borderColor: '#EF4444',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }
    <?php endif; ?>
    </script>
</body>
</html>
