<?php
session_start();
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT u.*, d.name as division_name FROM users u LEFT JOIN divisions d ON u.division_id = d.id WHERE u.username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['division_id'] = $user['division_id'];
        $_SESSION['division_name'] = $user['division_name'] ?: 'Umum';
        
        header('Location: dashboard.php');
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="auth-wrapper">
        <div class="card auth-card fade-in">
            <div style="text-align: center; margin-bottom: 2rem;">
                <div style="margin-bottom: 1.5rem;">
                    <img src="../assets/img/logo.png" alt="HSE Logo" style="width: 80px; height: auto;">
                </div>
                <h2 style="color: var(--primary-color);">Sistem HSE PPKS</h2>
                <p style="color: var(--text-muted); margin-top: 0.5rem;">Masuk untuk melaporkan & monitoring</p>
            </div>

            <?php if ($error): ?>
                <div style="background: #FEE2E2; color: #B91C1C; padding: 0.75rem; border-radius: var(--radius-md); margin-bottom: 1rem; text-align: center;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required placeholder="Masukkan username">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div style="position: relative;">
                        <input type="password" name="password" class="form-control" required placeholder="Masukkan password">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Masuk <i class="fas fa-arrow-right" style="margin-left: 0.5rem;"></i>
                </button>
            </form>

            <div style="margin-top: 1.5rem; text-align: center; font-size: 0.875rem; color: var(--text-muted);">
                <p>Pusat Penelitian Kelapa Sawit (PPKS)</p>
            </div>
            
             <!-- Debug Info (Optional - Remove in Production) -->
            <div style="margin-top: 1rem; font-size: 0.75rem; text-align: center; color: #999;">
                Demo: admin / password
            </div>
        </div>
    </div>
</body>
</html>
