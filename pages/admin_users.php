<?php
session_start();
require_once '../config/database.php';
requireRole('admin_hse');

$msg = '';
$error = '';

// Handle Actions (Add, Update, Delete/Reset)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $username = $_POST['username'];
            $email = $_POST['email'];
            $full_name = $_POST['full_name'];
            $role = $_POST['role'];
            $division_id = !empty($_POST['division_id']) ? $_POST['division_id'] : null;
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, email, full_name, role, division_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$username, $password, $email, $full_name, $role, $division_id]);
                logActivity('create_user', "Created user $username");
                $msg = "User berhasil ditambahkan.";
            } catch (PDOException $e) {
                $error = "Error: " . $e->getMessage();
            }
        } elseif ($_POST['action'] === 'reset_password') {
            $id = $_POST['user_id'];
            $new_pass = $_POST['new_password'];
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $id]);
            logActivity('reset_password', "Reset password for user ID $id");
            $msg = "Password berhasil direset.";
        }
    }
}

// Fetch Users
$search = $_GET['search'] ?? '';
$sql = "SELECT u.*, d.name as division_name FROM users u LEFT JOIN divisions d ON u.division_id = d.id";
$params = [];

if ($search) {
    $sql .= " WHERE u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR d.name LIKE ?";
    $param = "%$search%";
    $params = [$param, $param, $param, $param];
}

$sql .= " ORDER BY u.full_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Fetch Divisions for dropdown
$divisions = $pdo->query("SELECT * FROM divisions ORDER BY name")->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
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
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Manajemen User</h1>
                    <p style="color: var(--text-muted);">Kelola akun pengguna sistem.</p>
                </div>
                <div style="display: flex; gap: 1rem; align-items: center; margin-left: auto;">
                    <button onclick="openModal('addModal')" class="btn btn-primary" style="white-space: nowrap;">
                        <i class="fas fa-plus"></i> Tambah User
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
                         <input type="text" name="search" class="form-control" placeholder="Cari user (nama, username, email, divisi)..." style="padding-left: 2.5rem;" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Cari</button>
                    <a href="admin_users.php" class="btn btn-outline">Reset</a>
                </form>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama Lengkap</th>
                                <th>Username / Email</th>
                                <th>Role</th>
                                <th>Divisi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 600;"><?= htmlspecialchars($u['full_name']) ?></div>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.9rem;"><?= htmlspecialchars($u['username']) ?></div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);"><?= htmlspecialchars($u['email']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge" style="background: #E5E7EB; color: #374151;">
                                            <?= str_replace('_', ' ', $u['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($u['division_name'] ?? '-') ?></td>
                                    <td>
                                        <span class="badge" style="<?= $u['is_active'] ? 'background:#D1FAE5;color:#047857' : 'background:#FEE2E2;color:#B91C1C' ?>">
                                            <?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button onclick="openResetModal(<?= $u['id'] ?>, '<?= $u['username'] ?>')" class="btn btn-outline" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                            <i class="fas fa-key"></i> Reset
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Add User Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 1.5rem;">Tambah User Baru</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control" required>
                        <option value="karyawan">Karyawan</option>
                        <option value="admin_hse">Admin HSE</option>
                        <option value="kepala_bagian">Kepala Bagian</option>
                        <option value="manajemen">Manajemen</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Divisi (Opsional)</label>
                    <select name="division_id" class="form-control">
                        <option value="">- Pilih Divisi -</option>
                        <?php foreach($divisions as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                    <button type="button" onclick="closeModal('addModal')" class="btn" style="background: #E5E7EB; color: var(--text-color);">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 1.5rem;">Reset Password</h3>
            <p style="margin-bottom: 1rem;">Reset password untuk user: <strong id="resetUsername"></strong></p>
            <form method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="resetUserId">
                
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                    <button type="button" onclick="closeModal('resetModal')" class="btn" style="background: #E5E7EB; color: var(--text-color);">Batal</button>
                    <button type="submit" class="btn btn-primary">Reset Password</button>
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
        function openResetModal(id, username) {
            document.getElementById('resetUserId').value = id;
            document.getElementById('resetUsername').textContent = username;
            openModal('resetModal');
        }
        
        // Close modal if clicked outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = "none";
            }
        }
    </script>
</body>
</html>
