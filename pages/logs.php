<?php
session_start();
require_once '../config/database.php';
requireRole('admin_hse');

// Fetch Logs
// Fetch Logs
$search = $_GET['search'] ?? '';
$sql = "SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON l.user_id = u.id";
$params = [];

if ($search) {
    $sql .= " WHERE u.full_name LIKE ? OR l.action LIKE ? OR l.description LIKE ? OR l.ip_address LIKE ?";
    $param = "%$search%";
    $params = [$param, $param, $param, $param];
}

$sql .= " ORDER BY l.created_at DESC LIMIT 100";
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
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Audit Logs & Aktivitas</h1>
                    <p style="color: var(--text-muted);">Riwayat aktivitas pengguna sistem (100 Terakhir).</p>
                </div>
                <?php include '../includes/topbar.php'; ?>
            </header>

            <div class="card" style="padding: 1rem; margin-bottom: 2rem;">
                <form method="GET" style="display: flex; gap: 1rem; align-items: center;">
                    <div style="flex: 1; position: relative;">
                         <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                         <input type="text" name="search" class="form-control" placeholder="Cari aktivitas..." style="padding-left: 2.5rem;" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Cari</button>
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
                                <th>Aksi</th>
                                <th>Detail</th>
                                <th>IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td style="white-space: nowrap; font-size: 0.9rem;">
                                        <?= date('d M Y H:i:s', strtotime($log['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div style="font-weight: 600;"><?= htmlspecialchars($log['full_name'] ?? 'System/Unknown') ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #F3F4F6;">
                                            <?= htmlspecialchars($log['action']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($log['description'] ?? '-') ?></td>
                                    <td style="font-family: monospace; font-size: 0.85rem;">
                                        <?= htmlspecialchars($log['ip_address']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
