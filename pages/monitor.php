<?php
session_start();
require_once '../config/database.php';
requireAuth();

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];
$division_id = $_SESSION['division_id'];

// Handling Filters
$status_filter = $_GET['status'] ?? '';
$type_filter = $_GET['type'] ?? '';
$risk_filter = $_GET['risk'] ?? '';
$search = $_GET['search'] ?? '';
$emergency_filter = isset($_GET['emergency']) ? $_GET['emergency'] : '';
$my_reports = isset($_GET['mode']) && $_GET['mode'] === 'my';

$where_clauses = ["1=1"];
$params = [];

if ($my_reports || $role === 'karyawan') {
    $where_clauses[] = "r.user_id = ?";
    $params[] = $user_id;
} elseif ($role === 'kepala_bagian') {
    $where_clauses[] = "r.division_id = ?";
    $params[] = $division_id;
}

if ($status_filter) {
    $where_clauses[] = "status = ?";
    $params[] = $status_filter;
}
if ($type_filter) {
    $where_clauses[] = "report_type = ?";
    $params[] = $type_filter;
}
if ($risk_filter) {
    $where_clauses[] = "risk_level = ?";
    $params[] = $risk_filter;
}
if ($emergency_filter === '1') {
    $where_clauses[] = "(is_emergency = 1 OR status = 'Darurat')";
}

if ($search) {
    $where_clauses[] = "(r.title LIKE ? OR r.location LIKE ? OR u.full_name LIKE ? OR r.report_type LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$where_sql = implode(' AND ', $where_clauses);

// Pagination Setup
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Count Total for Pagination
$count_query = "SELECT COUNT(*) 
          FROM reports r 
          JOIN users u ON r.user_id = u.id 
          LEFT JOIN divisions d ON r.division_id = d.id 
          WHERE $where_sql";
$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Count emergency reports for badge
$emergency_count = 0;
if ($role === 'admin_hse' || $role === 'manajemen') {
    $stmt_emg = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'Darurat'");
    $emergency_count = $stmt_emg->fetchColumn();
}

$query = "SELECT r.*, u.full_name, d.name as division_name 
          FROM reports r 
          JOIN users u ON r.user_id = u.id 
          LEFT JOIN divisions d ON r.division_id = d.id 
          WHERE $where_sql 
          ORDER BY r.id DESC LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reports = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .filter-tab {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        .filter-tab.default {
            background: #F3F4F6;
            color: var(--text-color);
        }
        .filter-tab.default:hover, .filter-tab.default.active {
            background: var(--primary-color);
            color: white;
        }
        .filter-tab.emergency {
            background: #FEE2E2;
            color: #DC2626;
        }
        .filter-tab.emergency:hover, .filter-tab.emergency.active {
            background: #DC2626;
            color: white;
        }
        .filter-badge {
            background: rgba(255,255,255,0.3);
            padding: 0.125rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
        }
        .emergency-row {
            background: linear-gradient(90deg, #FEF2F2 0%, transparent 30%) !important;
            border-left: 3px solid #DC2626;
        }
        .emergency-row td:first-child::before {
            content: '🚨';
            margin-right: 0.25rem;
        }
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1.5rem;
        }
        .page-link {
            padding: 0.5rem 1rem;
            border: 1px solid #E5E7EB;
            border-radius: 0.375rem;
            color: var(--text-color);
            text-decoration: none;
            transition: all 0.2s;
        }
        .page-link:hover {
            background-color: #F3F4F6;
        }
        .page-link.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        .page-link.disabled {
            opacity: 0.5;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Monitoring Laporan</h1>
                    <p style="color: var(--text-muted);">Pantau status dan perkembangan laporan HSE.</p>
                </div>
                <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                    <a href="report.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Buat Laporan
                    </a>
                    <a href="report.php?emergency=1" class="btn" style="background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%); color: white;">
                        <i class="fas fa-exclamation-triangle"></i> Laporan Darurat
                    </a>
                    <?php include '../includes/topbar.php'; ?>
                </div>
            </header>

            <!-- Quick Filter Tabs -->
            <div class="filter-tabs">
                <a href="monitor.php<?= $my_reports ? '?mode=my' : '' ?>" class="filter-tab default <?= empty($status_filter) && empty($emergency_filter) ? 'active' : '' ?>">
                    <i class="fas fa-list"></i> Semua
                </a>
                <?php if ($role === 'admin_hse' || $role === 'manajemen'): ?>
                <a href="monitor.php?emergency=1" class="filter-tab emergency <?= $emergency_filter === '1' ? 'active' : '' ?>">
                    <i class="fas fa-exclamation-triangle"></i> Darurat
                    <?php if ($emergency_count > 0): ?>
                    <span class="filter-badge"><?= $emergency_count ?></span>
                    <?php endif; ?>
                </a>
                <?php endif; ?>
                <a href="monitor.php?status=Diajukan<?= $my_reports ? '&mode=my' : '' ?>" class="filter-tab default <?= $status_filter === 'Diajukan' ? 'active' : '' ?>">
                    <i class="fas fa-paper-plane"></i> Diajukan
                </a>
                <a href="monitor.php?status=Diverifikasi<?= $my_reports ? '&mode=my' : '' ?>" class="filter-tab default <?= $status_filter === 'Diverifikasi' ? 'active' : '' ?>">
                    <i class="fas fa-check"></i> Diverifikasi
                </a>
                <a href="monitor.php?status=Dalam Penanganan<?= $my_reports ? '&mode=my' : '' ?>" class="filter-tab default <?= $status_filter === 'Dalam Penanganan' ? 'active' : '' ?>">
                    <i class="fas fa-spinner"></i> Dalam Penanganan
                </a>
                <a href="monitor.php?status=Selesai<?= $my_reports ? '&mode=my' : '' ?>" class="filter-tab default <?= $status_filter === 'Selesai' ? 'active' : '' ?>">
                    <i class="fas fa-flag-checkered"></i> Selesai
                </a>
            </div>

            <!-- Advanced Filters -->
            <div class="card" style="padding: 1.5rem;">
                <form method="GET" style="display: flex; gap: 1rem; flex-wrap: wrap; align-items: flex-end;">
                    <?php if ($my_reports): ?>
                        <input type="hidden" name="mode" value="my">
                    <?php endif; ?>
                    
                    <div style="flex: 1; min-width: 200px;">
                        <label class="form-label" style="font-size: 0.8rem;">Cari Laporan</label>
                        <div style="position: relative;">
                            <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                            <input type="text" name="search" class="form-control" placeholder="Judul, Lokasi, Pelapor..." style="padding-left: 2.5rem;" value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>

                    <div style="flex: 1; min-width: 180px;">
                        <label class="form-label" style="font-size: 0.8rem;">Status</label>
                        <select name="status" class="form-control" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <option value="Diajukan" <?= $status_filter == 'Diajukan' ? 'selected' : '' ?>>Diajukan</option>
                            <option value="Diverifikasi" <?= $status_filter == 'Diverifikasi' ? 'selected' : '' ?>>Diverifikasi</option>
                            <option value="Darurat" <?= $status_filter == 'Darurat' ? 'selected' : '' ?>>Darurat</option>
                            <option value="Dalam Penanganan" <?= $status_filter == 'Dalam Penanganan' ? 'selected' : '' ?>>Dalam Penanganan</option>
                            <option value="Selesai" <?= $status_filter == 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="Ditolak" <?= $status_filter == 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                        </select>
                    </div>

                    <div style="flex: 1; min-width: 180px;">
                        <label class="form-label" style="font-size: 0.8rem;">Jenis Laporan</label>
                        <select name="type" class="form-control" onchange="this.form.submit()">
                            <option value="">Semua Jenis</option>
                            <option value="Kecelakaan Kerja" <?= $type_filter == 'Kecelakaan Kerja' ? 'selected' : '' ?>>Kecelakaan Kerja</option>
                            <option value="Penyakit Akibat Kerja" <?= $type_filter == 'Penyakit Akibat Kerja' ? 'selected' : '' ?>>Penyakit Akibat Kerja</option>
                            <option value="Kondisi Tidak Aman" <?= $type_filter == 'Kondisi Tidak Aman' ? 'selected' : '' ?>>Kondisi Tidak Aman</option>
                            <option value="Tindakan Tidak Aman" <?= $type_filter == 'Tindakan Tidak Aman' ? 'selected' : '' ?>>Tindakan Tidak Aman</option>
                            <option value="Potensi Bahaya" <?= $type_filter == 'Potensi Bahaya' ? 'selected' : '' ?>>Potensi Bahaya</option>
                        </select>
                    </div>

                    <div style="flex: 1; min-width: 150px;">
                        <label class="form-label" style="font-size: 0.8rem;">Tingkat Risiko</label>
                        <select name="risk" class="form-control" onchange="this.form.submit()">
                            <option value="">Semua Risiko</option>
                            <option value="Rendah" <?= $risk_filter == 'Rendah' ? 'selected' : '' ?>>Rendah</option>
                            <option value="Sedang" <?= $risk_filter == 'Sedang' ? 'selected' : '' ?>>Sedang</option>
                            <option value="Tinggi" <?= $risk_filter == 'Tinggi' ? 'selected' : '' ?>>Tinggi</option>
                        </select>
                    </div>

                    <div>
                        <a href="monitor.php<?= $my_reports ? '?mode=my' : '' ?>" class="btn btn-outline" style="height: 48px;">
                            <i class="fas fa-undo"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Results Summary -->
            <div style="margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center;">
                <span style="color: var(--text-muted); font-size: 0.875rem;">
                    Menampilkan <strong><?= count($reports) ?></strong> dari <strong><?= $total_rows ?></strong> laporan (Halaman <?= $page ?>/<?= $total_pages ?>)
                </span>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#ID</th>
                                <th>Tanggal</th>
                                <th>Pelapor & Unit</th>
                                <th>Judul / Jenis</th>
                                <th>Lokasi</th>
                                <th>Risiko</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($reports) > 0): ?>
                                <?php foreach ($reports as $report): ?>
                                    <tr class="<?= ($report['is_emergency'] || $report['status'] === 'Darurat') ? 'emergency-row' : '' ?>">
                                        <td>#<?= $report['id'] ?></td>
                                        <td>
                                            <?= date('d/m/Y', strtotime($report['created_at'])) ?>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                                <?= date('H:i', strtotime($report['created_at'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="font-weight: 500;"><?= htmlspecialchars($report['full_name']) ?></div>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);"><?= htmlspecialchars($report['division_name']) ?></div>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($report['title'] ?? $report['report_type']) ?></strong>
                                            <div style="font-size: 0.75rem; color: var(--text-muted);">
                                                <?= htmlspecialchars($report['report_type']) ?>
                                            </div>
                                        </td>
                                        <td style="max-width: 180px;"><?= htmlspecialchars($report['location']) ?></td>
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
                                    <td colspan="8" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                                        <i class="fas fa-folder-open" style="font-size: 2rem; margin-bottom: 1rem; display: block;"></i>
                                        Tidak ada laporan yang ditemukan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <!-- Build query string for pagination links -->
                <?php 
                    $queryParams = $_GET;
                    unset($queryParams['page']);
                    $queryString = http_build_query($queryParams);
                    $baseUrl = "?" . ($queryString ? $queryString . "&" : "");
                ?>

                <!-- Previous -->
                <?php if ($page > 1): ?>
                    <a href="<?= $baseUrl ?>page=<?= $page - 1 ?>" class="page-link">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php else: ?>
                    <span class="page-link disabled"><i class="fas fa-chevron-left"></i></span>
                <?php endif; ?>

                <!-- Page Numbers -->
                <?php
                $range = 2;
                $start_page = max(1, $page - $range);
                $end_page = min($total_pages, $page + $range);

                if ($start_page > 1) {
                        echo '<a href="' . $baseUrl . 'page=1" class="page-link">1</a>';
                        if ($start_page > 2) echo '<span class="page-link disabled">...</span>';
                }

                for ($i = $start_page; $i <= $end_page; $i++) {
                    $active = $i == $page ? 'active' : '';
                    echo '<a href="' . $baseUrl . 'page=' . $i . '" class="page-link ' . $active . '">' . $i . '</a>';
                }

                if ($end_page < $total_pages) {
                    if ($end_page < $total_pages - 1) echo '<span class="page-link disabled">...</span>';
                    echo '<a href="' . $baseUrl . 'page=' . $total_pages . '" class="page-link">' . $total_pages . '</a>';
                }
                ?>

                <!-- Next -->
                <?php if ($page < $total_pages): ?>
                    <a href="<?= $baseUrl ?>page=<?= $page + 1 ?>" class="page-link">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php else: ?>
                    <span class="page-link disabled"><i class="fas fa-chevron-right"></i></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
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
