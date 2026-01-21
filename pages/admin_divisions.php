<?php
session_start();
require_once '../config/database.php';
requireRole('admin_hse');

$msg = '';
$error = '';

// Handle Actions (Add, Update, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = htmlspecialchars($_POST['name'] ?? '');
    
    if ($action === 'add' && !empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO divisions (name) VALUES (?)");
            $stmt->execute([$name]);
            logActivity('add_division', "Added division: $name");
            $msg = "Divisi berhasil ditambahkan.";
        } catch (PDOException $e) {
            $error = "Gagal menambahkan: " . $e->getMessage();
        }
    } elseif ($action === 'edit') {
        $id = $_POST['id'];
        if (!empty($name)) {
            $stmt = $pdo->prepare("UPDATE divisions SET name = ? WHERE id = ?");
            $stmt->execute([$name, $id]);
            logActivity('edit_division', "Updated division ID $id to $name");
            $msg = "Divisi berhasil diperbarui.";
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        // Check if used
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE division_id = ?");
        $stmt_check->execute([$id]);
        if ($stmt_check->fetchColumn() > 0) {
            $error = "Divisi tidak dapat dihapus karena masih terhubung dengan laporan.";
        } else {
            // Check connected users
            $stmt_u = $pdo->prepare("UPDATE users SET division_id = NULL WHERE division_id = ?");
            $stmt_u->execute([$id]);
            
            $stmt = $pdo->prepare("DELETE FROM divisions WHERE id = ?");
            $stmt->execute([$id]);
            logActivity('delete_division', "Deleted division ID $id");
            $msg = "Divisi berhasil dihapus.";
        }
    }
}

// Fetch Divisions
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM divisions";
$params = [];

if ($search) {
    $sql .= " WHERE name LIKE ?";
    $params = ["%$search%"];
}

$sql .= " ORDER BY name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$divisions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Divisi - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .modal {
            display: none; position: fixed; z-index: 1000; left: 0; top: 0; 
            width: 100%; height: 100%; background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
        }
        .modal-content {
            background: white; margin: 5rem auto; padding: 2rem; border-radius: var(--radius-lg);
            width: 90%; max-width: 400px; box-shadow: var(--shadow-lg);
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Data Divisi / Unit</h1>
                    <p style="color: var(--text-muted);">Kelola daftar bagian atau unit kerja.</p>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center; margin-left: auto;">
                    <button onclick="openAddModal()" class="btn btn-primary" style="white-space: nowrap;">
                        <i class="fas fa-plus"></i> Tambah Divisi
                    </button>
                    <?php include '../includes/topbar.php'; ?>
                </div>
            </header>

            <?php if ($msg): ?>
                <div style="background: #D1FAE5; color: #047857; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem;">
                    <i class="fas fa-check-circle"></i> <?= $msg ?>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div style="background: #FEE2E2; color: #B91C1C; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <div class="card" style="padding: 1rem; margin-bottom: 2rem;">
                <form method="GET" style="display: flex; gap: 1rem; align-items: center;">
                    <div style="flex: 1; position: relative;">
                         <i class="fas fa-search" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                         <input type="text" name="search" class="form-control" placeholder="Cari divisi..." style="padding-left: 2.5rem;" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <a href="admin_divisions.php" class="btn btn-outline">Reset</a>
                </form>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Nama Divisi / Bagian</th>
                                <th style="width: 150px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($divisions as $d): ?>
                                <tr>
                                    <td>#<?= $d['id'] ?></td>
                                    <td style="font-weight: 500; font-size: 1rem;"><?= htmlspecialchars($d['name']) ?></td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <button onclick="openEditModal(<?= $d['id'] ?>, '<?= htmlspecialchars($d['name']) ?>')" class="btn btn-outline" style="padding: 0.25rem 0.5rem;">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" onsubmit="return confirm('Hapus divisi ini? User terkait akan di-unset divisinya.')" style="display: inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 0.25rem 0.5rem;">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Form -->
    <div id="formModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle" style="margin-bottom: 1.5rem;">Tambah Divisi</h3>
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="divisionId">
                
                <div class="form-group">
                    <label class="form-label">Nama Divisi</label>
                    <input type="text" name="name" id="divisionName" class="form-control" required>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                    <button type="button" onclick="document.getElementById('formModal').style.display='none'" class="btn" style="background: #E5E7EB;">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Tambah Divisi';
            document.getElementById('formAction').value = 'add';
            document.getElementById('divisionId').value = '';
            document.getElementById('divisionName').value = '';
            document.getElementById('formModal').style.display = 'block';
        }

        function openEditModal(id, name) {
            document.getElementById('modalTitle').textContent = 'Edit Divisi';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('divisionId').value = id;
            document.getElementById('divisionName').value = name;
            document.getElementById('formModal').style.display = 'block';
        }

        window.onclick = function(e) {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
