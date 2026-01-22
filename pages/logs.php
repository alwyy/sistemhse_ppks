<?php
session_start();
require_once '../config/database.php';
requireRole('admin_hse');

// 1. Auto-delete logs older than 14 days
$pdo->query("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 14 DAY)");

// 2. Setup Pagination and Filters
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20; // Items per page
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';

// 3. Build Query Conditions
$where_clauses = [];
$params = [];

// Search filter
if ($search) {
    $where_clauses[] = "(u.full_name LIKE ? OR l.action LIKE ? OR l.description LIKE ? OR l.ip_address LIKE ?)";
    $term = "%$search%";
    $params = array_merge($params, [$term, $term, $term, $term]);
}

// Category filter
if ($category) {
    $where_clauses[] = "l.action = ?";
    $params[] = $category;
}

// Combine WHERE clause
$where_sql = "";
if (!empty($where_clauses)) {
    $where_sql = " WHERE " . implode(" AND ", $where_clauses);
}

// 4. Get Unique Categories for Filter Dropdown
$stmt_cats = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");
$categories = $stmt_cats->fetchAll(PDO::FETCH_COLUMN);

// 5. Count Total Rows for Pagination
$count_sql = "SELECT COUNT(*) FROM activity_logs l LEFT JOIN users u ON l.user_id = u.id" . $where_sql;
$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($params);
$total_rows = $stmt_count->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// 6. Fetch Logs with Limit and Offset
$sql = "SELECT l.*, u.full_name 
        FROM activity_logs l 
        LEFT JOIN users u ON l.user_id = u.id" 
        . $where_sql . 
        " ORDER BY l.created_at DESC LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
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
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Audit Logs & Aktivitas</h1>
                    <p style="color: var(--text-muted);">Riwayat aktivitas disimpan selama 14 hari.</p>
                </div>
                <?php include '../includes/topbar.php'; ?>
            </header>

            <div class="card" style="padding: 1.5rem; margin-bottom: 2rem;">
                <form method="GET" style="display: grid; grid-template-columns: 1fr auto auto auto; gap: 1rem; align-items: center;">
                    
                    <!-- Search Input -->
                    <div style="position: relative;">
                         <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                         <input type="text" name="search" class="form-control" placeholder="Cari user, deskripsi, IP..." style="padding-left: 2.5rem; width: 100%;" value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <!-- Category Filter -->
                    <div>
                        <select name="category" class="form-control" style="min-width: 150px;">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                    <a href="logs.php" class="btn btn-outline">Reset</a>
                </form>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Kategori / Aksi</th>
                                <th>Detail Deskripsi</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($logs) > 0): ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td style="white-space: nowrap; font-size: 0.9rem; color: var(--text-muted);">
                                            <?= date('d M Y H:i', strtotime($log['created_at'])) ?>
                                        </td>
                                        <td>
                                            <div style="font-weight: 600;"><?= htmlspecialchars($log['full_name'] ?? 'System/Unknown') ?></div>
                                        </td>
                                        <td>
                                            <span class="badge" style="background: #F3F4F6; border: 1px solid #E5E7EB;">
                                                <?= htmlspecialchars($log['action']) ?>
                                            </span>
                                        </td>
                                        <td><?= htmlspecialchars($log['description'] ?? '-') ?></td>
                                        <td style="font-family: monospace; font-size: 0.85rem; color: var(--text-muted);">
                                            <?= htmlspecialchars($log['ip_address']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 2rem; color: var(--text-muted);">
                                        <i class="fas fa-search" style="font-size: 2rem; margin-bottom: 0.5rem; opacity: 0.5;"></i><br>
                                        Tidak ada data log yang ditemukan.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <!-- Previous -->
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>" class="page-link">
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
                         echo '<a href="?page=1&search=' . urlencode($search) . '&category=' . urlencode($category) . '" class="page-link">1</a>';
                         if ($start_page > 2) echo '<span class="page-link disabled">...</span>';
                    }

                    for ($i = $start_page; $i <= $end_page; $i++) {
                        $active = $i == $page ? 'active' : '';
                        echo '<a href="?page=' . $i . '&search=' . urlencode($search) . '&category=' . urlencode($category) . '" class="page-link ' . $active . '">' . $i . '</a>';
                    }

                    if ($end_page < $total_pages) {
                        if ($end_page < $total_pages - 1) echo '<span class="page-link disabled">...</span>';
                        echo '<a href="?page=' . $total_pages . '&search=' . urlencode($search) . '&category=' . urlencode($category) . '" class="page-link">' . $total_pages . '</a>';
                    }
                    ?>

                    <!-- Next -->
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>" class="page-link">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="page-link disabled"><i class="fas fa-chevron-right"></i></span>
                    <?php endif; ?>
                </div>
                <div style="text-align: center; margin-top: 1rem; color: var(--text-muted); font-size: 0.875rem;">
                    Menampilkan Halaman <?= $page ?> dari <?= $total_pages ?> (Total <?= $total_rows ?> Aktivitas)
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
