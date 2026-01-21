<?php
session_start();
require_once '../config/database.php';
requireAuth();

$user_id = $_SESSION['user_id'];
$msg = '';
$error = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = htmlspecialchars($_POST['full_name']);
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($full_name) || empty($email)) {
        $error = 'Nama Lengkap dan Email wajib diisi.';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password baru harus minimal 6 karakter.';
    } elseif (!empty($password) && $password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Handle Profile Photo Upload
        $profile_photo = $user['profile_photo'] ?? null;
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../assets/uploads/profiles/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            
            $fileExt = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png'];
            
            if (in_array($fileExt, $allowed)) {
                $fileName = 'profile_' . $user_id . '_' . time() . '.' . $fileExt;
                $destPath = 'assets/uploads/profiles/' . $fileName;
                
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], '../' . $destPath)) {
                    // Delete old photo if exists
                    if ($user['profile_photo'] && file_exists('../' . $user['profile_photo'])) {
                        unlink('../' . $user['profile_photo']);
                    }
                    $profile_photo = $destPath;
                }
            } else {
                $error = "Format foto tidak didukung. Gunakan JPG atau PNG.";
            }
        }

        if (!$error) {
            try {
                // Check if email is taken by another user
                $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt_check->execute([$email, $user_id]);
                if ($stmt_check->rowCount() > 0) {
                    $error = 'Email sudah digunakan oleh pengguna lain.';
                } else {
                    // Update User
                    if (!empty($password)) {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, password = ?, profile_photo = ? WHERE id = ?");
                        $stmt->execute([$full_name, $email, $hashed_password, $profile_photo, $user_id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, profile_photo = ? WHERE id = ?");
                        $stmt->execute([$full_name, $email, $profile_photo, $user_id]);
                    }

                    // Update Session
                    $_SESSION['full_name'] = $full_name;
                    $_SESSION['profile_photo'] = $profile_photo;
                    
                    $msg = 'Profil berhasil diperbarui.';
                    // Refresh user data is handled by the fetch below
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan sistem: ' . $e->getMessage();
            }
        }
    }
}

// Fetch Current User Data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Profil - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">Pengaturan Profil</h1>
                    <p style="color: var(--text-muted);">Kelola informasi akun Anda.</p>
                </div>
                <?php include '../includes/topbar.php'; ?>
            </header>

            <div class="card" style="max-width: 100%; width: 100%;">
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

                <form method="POST" enctype="multipart/form-data">
                    <div style="margin-bottom: 2rem; display: flex; align-items: center; gap: 2rem; flex-wrap: wrap;">
                        <div style="position: relative;">
                            <?php if ($user['profile_photo']): ?>
                                <img src="../<?= htmlspecialchars($user['profile_photo']) ?>" id="preview-photo" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid white; box-shadow: var(--shadow-md);">
                            <?php else: ?>
                                <div id="preview-photo" style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-light) 100%); color: white; display: flex; align-items: center; justify-content: center; font-size: 3rem; font-weight: bold; border: 4px solid white; box-shadow: var(--shadow-md);">
                                    <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <label for="profile_photo" style="position: absolute; bottom: 0; right: 0; background: var(--primary-color); color: white; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; border: 3px solid white; transition: transform 0.2s;">
                                <i class="fas fa-camera"></i>
                            </label>
                            <input type="file" name="profile_photo" id="profile_photo" style="display: none;" onchange="previewImage(this)">
                        </div>
                        <div>
                            <h2 style="margin: 0; font-size: 1.5rem; color: var(--text-color);"><?= htmlspecialchars($user['full_name']) ?></h2>
                            <p style="color: var(--text-muted); margin: 0.25rem 0 0 0;"><?= str_replace('_', ' ', $_SESSION['role']) ?></p>
                        </div>
                    </div>

                    <script>
                    function previewImage(input) {
                        if (input.files && input.files[0]) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                const preview = document.getElementById('preview-photo');
                                if (preview.tagName === 'IMG') {
                                    preview.src = e.target.result;
                                } else {
                                    const img = document.createElement('img');
                                    img.src = e.target.result;
                                    img.id = 'preview-photo';
                                    img.style = "width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid white; box-shadow: var(--shadow-md);";
                                    preview.parentNode.replaceChild(img, preview);
                                }
                            }
                            reader.readAsDataURL(input.files[0]);
                        }
                    }
                    </script>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
                        <!-- Left Column: Personal Info -->
                        <div>
                            <h3 style="margin-bottom: 1rem; font-size: 1.125rem; color: var(--primary-color);">Informasi Pribadi</h3>
                            
                            <div class="form-group">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled style="background: #F3F4F6;">
                                <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.25rem;">Username tidak dapat diubah.</div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Divisi / Bagian</label>
                                <?php
                                    // Fetch division name
                                    $stmt_div = $pdo->prepare("SELECT name FROM divisions WHERE id = ?");
                                    $stmt_div->execute([$user['division_id']]);
                                    $division_name = $stmt_div->fetchColumn() ?: '-';
                                ?>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($division_name) ?>" disabled style="background: #F3F4F6;">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                        </div>

                        <!-- Right Column: Security -->
                        <div>
                            <h3 style="margin-bottom: 1rem; font-size: 1.125rem; color: var(--primary-color);">Keamanan</h3>
                            <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1rem;">
                                Kosongkan jika tidak ingin mengubah password.
                            </p>

                            <div class="form-group">
                                <label class="form-label">Password Baru</label>
                                <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Konfirmasi Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password baru">
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #E5E7EB; text-align: right;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
