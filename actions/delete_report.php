<?php
session_start();
require_once '../config/database.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/monitor.php');
    exit;
}

$report_id = $_POST['id'] ?? null;
if (!$report_id) {
    header('Location: monitor.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Fetch Report to check permissions and get photo path
$stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    // Report not found
    header('Location: monitor.php?error=not_found');
    exit;
}

// Check Permissions
// Admin HSE can delete anything.
// Users can delete their own only if status is 'Menunggu'.
$can_delete = false;

if ($role === 'admin_hse') {
    $can_delete = true;
} elseif ($report['user_id'] == $user_id && $report['status'] === 'Menunggu') {
    $can_delete = true;
}

if (!$can_delete) {
    die("Akses ditolak. Anda tidak memiliki izin untuk menghapus laporan ini.");
}

// Perform Deletion
try {
    // 1. Delete Photo File if exists
    if ($report['photo_path'] && file_exists($report['photo_path'])) {
        unlink($report['photo_path']);
    }

    // 2. Delete Record
    $stmt_del = $pdo->prepare("DELETE FROM reports WHERE id = ?");
    $stmt_del->execute([$report_id]);
    
    logActivity('delete_report', "Deleted report #$report_id");

    header('Location: monitor.php?msg=report_deleted');
    exit;

} catch (PDOException $e) {
    die("Terjadi kesalahan sistem: " . $e->getMessage());
}
