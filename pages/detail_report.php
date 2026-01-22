<?php
session_start();
require_once '../config/database.php';
requireAuth();

if (!isset($_GET['id'])) {
    header('Location: monitor.php');
    exit;
}

$report_id = $_GET['id'];
$role = $_SESSION['role'];
$success_msg = '';
$error_msg = '';

// Handle Status Update (Admin Only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($role === 'admin_hse')) {
    $action = $_POST['action'] ?? 'update_status';
    
    if ($action === 'update_status') {
        $new_status = $_POST['status'];
        $preventive_action = $_POST['preventive_action'] ?? null;
        $root_cause = $_POST['root_cause'] ?? null;
        
        // Build update query
        $update_fields = ['status = ?'];
        $update_params = [$new_status];
        
        if ($preventive_action) {
            $update_fields[] = 'preventive_action = ?';
            $update_params[] = $preventive_action;
        }
        if ($root_cause) {
            $update_fields[] = 'root_cause = ?';
            $update_params[] = $root_cause;
        }
        
        // Record response time for emergency reports
        if ($new_status === 'Dalam Penanganan') {
            $update_fields[] = 'response_time = IFNULL(response_time, NOW())';
        }
        
        // Record resolved time
        if ($new_status === 'Selesai') {
            $update_fields[] = 'resolved_time = NOW()';
        }
        
        $update_params[] = $report_id;
        $stmt_update = $pdo->prepare("UPDATE reports SET " . implode(', ', $update_fields) . " WHERE id = ?");
        $stmt_update->execute($update_params);
        
        // Log to report_logs
        $action_name = match($new_status) {
            'Diverifikasi' => 'Verified',
            'Dalam Penanganan' => 'In Progress',
            'Selesai' => 'Resolved',
            'Ditolak' => 'Rejected',
            default => 'Updated'
        };
        logReportAction($report_id, $action_name, "Status diubah menjadi $new_status");
        logActivity('update_status', "Updated report #$report_id status to $new_status");
        
        $success_msg = "Status laporan berhasil diperbarui.";
    }
    
    // Handle respond & flag as handled for emergency
    if ($action === 'respond_emergency') {
        recordEmergencyResponse($report_id);
        $pdo->prepare("UPDATE reports SET status = 'Dalam Penanganan' WHERE id = ?")->execute([$report_id]);
        $success_msg = "Respon darurat dicatat. Waktu respon tercatat.";
    }
}

// Fetch Report Details
$stmt = $pdo->prepare("SELECT r.*, u.full_name, u.email, u.phone, d.name as division_name 
                      FROM reports r 
                      JOIN users u ON r.user_id = u.id 
                      LEFT JOIN divisions d ON r.division_id = d.id 
                      WHERE r.id = ?");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    die("Laporan tidak ditemukan.");
}

// Fetch Report Logs
$stmt_logs = $pdo->prepare("SELECT rl.*, u.full_name 
                           FROM report_logs rl 
                           LEFT JOIN users u ON rl.user_id = u.id 
                           WHERE rl.report_id = ? 
                           ORDER BY rl.created_at DESC");
$stmt_logs->execute([$report_id]);
$report_logs = $stmt_logs->fetchAll();

// Check access rights
$can_verify = ($role === 'admin_hse');
$is_owner = ($report['user_id'] == $_SESSION['user_id']);
$can_delete = ($role === 'admin_hse') || ($is_owner && $report['status'] === 'Draft');
$is_emergency = $report['is_emergency'] || $report['status'] === 'Darurat';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan #<?= $report_id ?> - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .emergency-header {
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .emergency-header i { font-size: 1.5rem; }
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 0.5rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #E5E7EB;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -1.5rem;
            top: 0.25rem;
            width: 12px;
            height: 12px;
            background: var(--primary-color);
            border-radius: 50%;
            border: 2px solid white;
            box-shadow: 0 0 0 2px var(--primary-color);
        }
        .timeline-item.emergency::before { background: #DC2626; box-shadow: 0 0 0 2px #DC2626; }
        .timeline-item.success::before { background: #059669; box-shadow: 0 0 0 2px #059669; }
        .response-metrics {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .metric-box {
            background: #F3F4F6;
            padding: 1rem;
            border-radius: var(--radius-md);
            text-align: center;
        }
        .metric-box .value {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-color);
        }
        .metric-box .label {
            font-size: 0.75rem;
            color: var(--text-muted);
        }
        .detail-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }
        @media (max-width: 992px) {
            .detail-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Back Link -->
            <div style="margin-bottom: 1rem;">
                <a href="monitor.php" style="color: var(--text-muted); text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-arrow-left"></i> Kembali ke Monitoring
                </a>
            </div>

            <!-- Success/Error Messages -->
            <?php if ($success_msg): ?>
            <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-check-circle"></i> <?= $success_msg ?>
            </div>
            <?php endif; ?>

            <!-- Emergency Header -->
            <?php if ($is_emergency): ?>
            <div class="emergency-header">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <strong style="font-size: 1.1rem;">🚨 LAPORAN DARURAT</strong>
                    <p style="margin: 0; font-size: 0.875rem; opacity: 0.9;">Laporan ini ditandai sebagai keadaan darurat dan memerlukan penanganan segera.</p>
                </div>
                <?php if ($can_verify && $report['status'] === 'Darurat'): ?>
                <form method="POST" style="margin-left: auto;">
                    <input type="hidden" name="action" value="respond_emergency">
                    <button type="submit" class="btn" style="background: white; color: #DC2626;">
                        <i class="fas fa-bolt"></i> Respon Sekarang
                    </button>
                </form>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Header -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color); margin-bottom: 0.25rem;">
                        <?= htmlspecialchars($report['title'] ?? 'Laporan #' . $report['id']) ?>
                    </h1>
                    <p style="color: var(--text-muted); margin: 0;">
                        ID: #<?= $report['id'] ?> • Dibuat: <?= date('d/m/Y, H:i', strtotime($report['created_at'])) ?>
                    </p>
                </div>
                <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    <span class="badge <?= getRiskBadgeClass($report['risk_level']) ?>" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                        <?= htmlspecialchars($report['risk_level']) ?>
                    </span>
                    <span class="badge <?= getStatusBadgeClass($report['status']) ?>" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                        <?= htmlspecialchars($report['status']) ?>
                    </span>
                </div>
            </div>

            <div class="detail-grid">
                <!-- Main Details -->
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <div class="card">
                        <h3 style="margin-bottom: 1.5rem; color: var(--primary-color);"><i class="fas fa-info-circle"></i> Informasi Kejadian</h3>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <label style="color: var(--text-muted); font-size: 0.875rem;">Jenis Laporan</label>
                            <div style="font-size: 1.125rem; font-weight: 600;"><?= htmlspecialchars($report['report_type']) ?></div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
                            <div>
                                <label style="color: var(--text-muted); font-size: 0.875rem;">Lokasi</label>
                                <div style="font-weight: 500;"><i class="fas fa-map-marker-alt" style="color: var(--primary-color);"></i> <?= htmlspecialchars($report['location']) ?></div>
                            </div>
                            <div>
                                <label style="color: var(--text-muted); font-size: 0.875rem;">Unit / Bagian</label>
                                <div style="font-weight: 500;"><i class="fas fa-building" style="color: var(--primary-color);"></i> <?= htmlspecialchars($report['division_name']) ?></div>
                            </div>
                            <?php if ($report['incident_date']): ?>
                            <div>
                                <label style="color: var(--text-muted); font-size: 0.875rem;">Tanggal Kejadian</label>
                                <div style="font-weight: 500;"><i class="fas fa-calendar" style="color: var(--primary-color);"></i> <?= date('d F Y', strtotime($report['incident_date'])) ?></div>
                            </div>
                            <?php endif; ?>
                            <?php if ($report['incident_time']): ?>
                            <div>
                                <label style="color: var(--text-muted); font-size: 0.875rem;">Waktu Kejadian</label>
                                <div style="font-weight: 500;"><i class="fas fa-clock" style="color: var(--primary-color);"></i> <?= date('H:i', strtotime($report['incident_time'])) ?></div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div style="margin-bottom: 1.5rem;">
                            <label style="color: var(--text-muted); font-size: 0.875rem;">Deskripsi Kejadian</label>
                            <div style="background: rgba(243, 244, 246, 0.5); padding: 1rem; border-radius: var(--radius-md); line-height: 1.6; margin-top: 0.5rem;">
                                <?= nl2br(htmlspecialchars($report['description'])) ?>
                            </div>
                        </div>

                        <?php if ($report['photo_path']): ?>
                            <div>
                                <label style="color: var(--text-muted); font-size: 0.875rem;">Dokumentasi</label>
                                <div style="margin-top: 0.5rem;">
                                    <?php if (strpos($report['photo_path'], '.pdf') !== false): ?>
                                        <a href="../<?= $report['photo_path'] ?>" target="_blank" class="btn btn-outline">
                                            <i class="fas fa-file-pdf"></i> Lihat PDF
                                        </a>
                                    <?php else: ?>
                                        <img src="../<?= $report['photo_path'] ?>" alt="Bukti Foto" style="max-width: 100%; border-radius: var(--radius-md); box-shadow: var(--shadow-sm); border: 1px solid #E5E7EB;">
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Response Metrics (if responded) -->
                    <?php if ($report['response_time'] || $report['resolved_time']): ?>
                    <div class="card" style="border-left: 4px solid #059669;">
                        <h3 style="margin-bottom: 1rem; color: #059669;"><i class="fas fa-chart-line"></i> Metrik Respon</h3>
                        <div class="response-metrics">
                            <?php if ($report['response_time']): ?>
                            <div class="metric-box">
                                <div class="value"><?= getTimeDifference($report['created_at'], $report['response_time']) ?></div>
                                <div class="label">Waktu Respon</div>
                            </div>
                            <?php endif; ?>
                            <?php if ($report['resolved_time']): ?>
                            <div class="metric-box" style="background: #D1FAE5;">
                                <div class="value"><?= getTimeDifference($report['created_at'], $report['resolved_time']) ?></div>
                                <div class="label">Total Penyelesaian</div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Preventive Action (if filled) -->
                    <?php if ($report['preventive_action'] || $report['root_cause']): ?>
                    <div class="card" style="border-left: 4px solid #0EA5E9;">
                        <h3 style="margin-bottom: 1rem; color: #0EA5E9;"><i class="fas fa-shield-alt"></i> Mitigasi & Pencegahan Risiko</h3>
                        <?php if ($report['root_cause']): ?>
                        <div style="margin-bottom: 1rem;">
                            <label style="color: var(--text-muted); font-size: 0.875rem;">Akar Masalah (Root Cause)</label>
                            <div style="background: #F0F9FF; padding: 1rem; border-radius: var(--radius-md); margin-top: 0.5rem;">
                                <?= nl2br(htmlspecialchars($report['root_cause'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($report['preventive_action']): ?>
                        <div>
                            <label style="color: var(--text-muted); font-size: 0.875rem;">Rekomendasi Tindakan Pencegahan</label>
                            <div style="background: #F0F9FF; padding: 1rem; border-radius: var(--radius-md); margin-top: 0.5rem;">
                                <?= nl2br(htmlspecialchars($report['preventive_action'])) ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Activity Log -->
                    <?php if (count($report_logs) > 0): ?>
                    <div class="card">
                        <h3 style="margin-bottom: 1.5rem;"><i class="fas fa-history"></i> Riwayat Aktivitas</h3>
                        <div class="timeline">
                            <?php foreach ($report_logs as $log): ?>
                            <div class="timeline-item <?= $log['action'] === 'Emergency Flagged' ? 'emergency' : ($log['action'] === 'Resolved' ? 'success' : '') ?>">
                                <div style="font-weight: 600; color: var(--text-color);">
                                    <?= htmlspecialchars($log['action']) ?>
                                </div>
                                <div style="font-size: 0.875rem; color: var(--text-muted);">
                                    <?= htmlspecialchars($log['full_name'] ?? 'System') ?> • <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                                </div>
                                <?php if ($log['note']): ?>
                                <div style="font-size: 0.875rem; margin-top: 0.25rem;"><?= htmlspecialchars($log['note']) ?></div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar Actions -->
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    <!-- Reporter Info -->
                    <div class="card">
                        <h3 style="margin-bottom: 1rem; font-size: 1.125rem;"><i class="fas fa-user"></i> Pelapor</h3>
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <div style="width: 48px; height: 48px; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%); border-radius: 50%; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.25rem;">
                                <?= strtoupper(substr($report['full_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <div style="font-weight: 600;"><?= htmlspecialchars($report['full_name']) ?></div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($report['email']) ?></div>
                                <?php if ($report['phone']): ?>
                                <div style="font-size: 0.8rem; color: var(--text-muted);"><i class="fas fa-phone"></i> <?= htmlspecialchars($report['phone']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Admin Actions -->
                    <?php if ($can_verify): ?>
                    <div class="card" style="border-top: 4px solid var(--primary-color);">
                        <h3 style="margin-bottom: 1rem; font-size: 1.125rem;"><i class="fas fa-cog"></i> Update Status</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_status">
                            <div class="form-group">
                                <label class="form-label">Status Laporan</label>
                                <select name="status" class="form-control">
                                    <option value="Diajukan" <?= $report['status'] == 'Diajukan' ? 'selected' : '' ?>>Diajukan</option>
                                    <option value="Diverifikasi" <?= $report['status'] == 'Diverifikasi' ? 'selected' : '' ?>>Diverifikasi</option>
                                    <option value="Darurat" <?= $report['status'] == 'Darurat' ? 'selected' : '' ?>>Darurat</option>
                                    <option value="Dalam Penanganan" <?= $report['status'] == 'Dalam Penanganan' ? 'selected' : '' ?>>Dalam Penanganan</option>
                                    <option value="Selesai" <?= $report['status'] == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                                    <option value="Ditolak" <?= $report['status'] == 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Akar Masalah (Root Cause)</label>
                                <textarea name="root_cause" class="form-control" rows="2" placeholder="Analisis penyebab utama..."><?= htmlspecialchars($report['root_cause'] ?? '') ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Rekomendasi Pencegahan</label>
                                <textarea name="preventive_action" class="form-control" rows="3" placeholder="Tindakan pencegahan yang direkomendasikan..."><?= htmlspecialchars($report['preventive_action'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width: 100%;">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Other Actions -->
                    <div class="card">
                        <h3 style="margin-bottom: 1rem; font-size: 1.125rem;">Aksi Lainnya</h3>
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <?php 
                            $wa_msg = urlencode("DARURAT HSE (Forwarded)\n\nID: #{$report['id']}\nJudul: {$report['title']}\nJenis: {$report['report_type']}\nUnit: {$report['division_name']}\nLokasi: {$report['location']}\nPelapor: {$report['full_name']}\nWaktu: " . date('d/m/Y H:i', strtotime($report['created_at'])) . "\n\nKeterangan:\n{$report['description']}\n\nStatus: {$report['status']}");
                            ?>
                            <a href="https://wa.me/62895414553396?text=<?= $wa_msg ?>" target="_blank" class="btn" style="background: #25D366; color: white; width: 100%; justify-content: center;">
                                <i class="fab fa-whatsapp"></i> Teruskan ke WhatsApp
                            </a>

                            <button onclick="window.open('print_report.php?id=<?= $report['id'] ?>', '_blank')" class="btn btn-outline" style="width: 100%; justify-content: center;">
                                <i class="fas fa-print"></i> Cetak Laporan
                            </button>
                            
                            <?php if ($can_delete): ?>
                                <button onclick="confirmDelete(<?= $report['id'] ?>)" class="btn btn-danger" style="width: 100%; justify-content: center;">
                                    <i class="fas fa-trash"></i> Hapus Laporan
                                </button>
                                <form id="delete-form-<?= $report['id'] ?>" action="../actions/delete_report.php" method="POST" style="display: none;">
                                    <input type="hidden" name="id" value="<?= $report['id'] ?>">
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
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
    </script>
</body>
</html>
