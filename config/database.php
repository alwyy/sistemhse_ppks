<?php
$host = 'localhost';
$dbname = 'hse_monitor';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// ========================================
// AUTHENTICATION HELPERS
// ========================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit;
    }
}

function hasRole($roles) {
    if (!isLoggedIn()) return false;
    if (is_array($roles)) {
        return in_array($_SESSION['role'], $roles);
    }
    return $_SESSION['role'] === $roles;
}

function requireRole($roles) {
    requireAuth();
    if (!hasRole($roles)) {
        die("Unauthorized Access");
    }
}

// ========================================
// ACTIVITY LOGGING
// ========================================

function logActivity($action, $description = null) {
    global $pdo;
    if (!isset($_SESSION['user_id'])) return;
    
    $user_id = $_SESSION['user_id'];
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $description, $ip, $user_agent]);
    } catch (Exception $e) {
        // Silent fail for logs
    }
}

// ========================================
// REPORT LOG HELPER
// ========================================

function logReportAction($report_id, $action, $note = null) {
    global $pdo;
    $user_id = $_SESSION['user_id'] ?? null;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO report_logs (report_id, user_id, action, note) VALUES (?, ?, ?, ?)");
        $stmt->execute([$report_id, $user_id, $action, $note]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// ========================================
// STATUS BADGE HELPERS
// ========================================

function getStatusBadgeClass($status) {
    switch($status) {
        case 'Draft': return 'badge-secondary';
        case 'Diajukan': return 'badge-waiting';
        case 'Diverifikasi': return 'badge-verified';
        case 'Darurat': return 'badge-emergency';
        case 'Dalam Penanganan': return 'badge-followed';
        case 'Selesai': return 'badge-completed';
        case 'Ditolak': return 'badge-risk-high';
        default: return '';
    }
}

function getRiskBadgeClass($risk) {
    switch($risk) {
        case 'Rendah': return 'badge-risk-low';
        case 'Sedang': return 'badge-risk-medium';
        case 'Tinggi': return 'badge-risk-high';
        default: return '';
    }
}

// ========================================
// EMAIL NOTIFICATION HELPER
// ========================================

function sendEmailNotification($report_id, $recipient_email, $subject, $body, $is_urgent = false) {
    global $pdo;
    
    try {
        // Log to database
        $stmt = $pdo->prepare("INSERT INTO email_notifications (report_id, recipient_email, subject, body, status, sent_at) VALUES (?, ?, ?, ?, 'Sent', NOW())");
        $stmt->execute([$report_id, $recipient_email, $subject, $body]);
        
        // Log to file for demo purposes
        $log_entry = "[" . date('Y-m-d H:i:s') . "] ";
        if ($is_urgent) {
            $log_entry .= "[URGENT] ";
        }
        $log_entry .= "To: $recipient_email | Subject: $subject\n";
        file_put_contents(__DIR__ . '/../email_log.txt', $log_entry, FILE_APPEND);
        
        // In production, use PHPMailer here:
        // $mail = new PHPMailer(true);
        // $mail->isSMTP();
        // $mail->Host = 'smtp.gmail.com';
        // $mail->SMTPAuth = true;
        // $mail->Username = 'your-email@gmail.com';
        // $mail->Password = 'your-app-password';
        // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        // $mail->Port = 587;
        // $mail->setFrom('hse@ppks.id', 'HSE Monitor PPKS');
        // $mail->addAddress($recipient_email);
        // if ($is_urgent) {
        //     $mail->Priority = 1;
        //     $mail->addCustomHeader('X-Priority', '1');
        // }
        // $mail->Subject = $subject;
        // $mail->Body = $body;
        // $mail->send();
        
        return true;
    } catch (Exception $e) {
        // Log error
        try {
            $stmt = $pdo->prepare("UPDATE email_notifications SET status = 'Failed', error_message = ? WHERE report_id = ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$e->getMessage(), $report_id]);
        } catch (Exception $e2) {}
        return false;
    }
}

// ========================================
// EMERGENCY RESPONSE HELPER
// ========================================

function recordEmergencyResponse($report_id) {
    global $pdo;
    
    try {
        // Update response time
        $stmt = $pdo->prepare("UPDATE reports SET response_time = NOW() WHERE id = ? AND response_time IS NULL");
        $stmt->execute([$report_id]);
        
        // Log action
        logReportAction($report_id, 'In Progress', 'Emergency response initiated');
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function resolveReport($report_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("UPDATE reports SET status = 'Selesai', resolved_time = NOW() WHERE id = ?");
        $result = $stmt->execute([$report_id]);
        
        logReportAction($report_id, 'Resolved', 'Report marked as completed');
        
        return $result;
    } catch (Exception $e) {
        return false;
    }
}

// ========================================
// UTILITY HELPERS
// ========================================

function formatDate($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

function formatDateTime($datetime) {
    return date('d/m/Y H:i', strtotime($datetime));
}

function getTimeDifference($start, $end = null) {
    $startTime = new DateTime($start);
    $endTime = $end ? new DateTime($end) : new DateTime();
    $diff = $startTime->diff($endTime);
    
    if ($diff->days > 0) {
        return $diff->days . ' hari ' . $diff->h . ' jam';
    } elseif ($diff->h > 0) {
        return $diff->h . ' jam ' . $diff->i . ' menit';
    } else {
        return $diff->i . ' menit';
    }
}

function getAdminHSEEmail() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT email FROM users WHERE role = 'admin_hse' LIMIT 1");
        $admin = $stmt->fetch();
        return $admin ? $admin['email'] : 'hse.admin@ppks.id';
    } catch (Exception $e) {
        return 'hse.admin@ppks.id';
    }
}
?>
