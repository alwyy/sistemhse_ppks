<?php
/**
 * Log Emergency Contact Action
 * Records when users use the emergency phone or WhatsApp buttons
 */
session_start();
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $action_type = $_POST['action_type'] ?? 'unknown';
    $user_id = $_SESSION['user_id'];
    
    $action_labels = [
        'phone_call' => 'Emergency Phone Call',
        'whatsapp' => 'Emergency WhatsApp Contact',
        'emergency_dashboard_call' => 'Emergency Call from Dashboard',
        'emergency_dashboard_whatsapp' => 'Emergency WhatsApp from Dashboard'
    ];
    
    $action = $action_labels[$action_type] ?? 'Emergency Contact Action';
    $description = "User initiated emergency contact: $action_type to Admin HSE (62895414553396)";
    
    try {
        // Log to activity_logs
        logActivity($action, $description);
        
        // Also create a record in a dedicated emergency log if needed
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id,
            'EMERGENCY_CONTACT',
            $description,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
            $_SERVER['HTTP_USER_AGENT'] ?? ''
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Emergency action logged']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>
