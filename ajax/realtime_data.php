<?php
/**
 * Real-time Data AJAX Endpoint
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

Security::startSession();

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$db = Database::getInstance();
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'dashboard_stats':
        // Get dashboard statistics
        $stats = [
            'total_employees' => $db->fetchValue("SELECT COUNT(*) FROM employees WHERE status = 'active'"),
            'present_today' => $db->fetchValue("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status IN ('present', 'late')"),
            'absent_today' => $db->fetchValue("SELECT COUNT(*) FROM attendance WHERE date = CURDATE() AND status = 'absent'"),
            'leave_pending' => $db->fetchValue("SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'")
        ];
        echo json_encode($stats);
        break;
        
    case 'notifications':
        // Get recent notifications for current user
        $userId = getCurrentUserId();
        $notifications = $db->select(
            "SELECT * FROM notifications 
             WHERE user_id = ? AND is_read = 0 
             ORDER BY created_at DESC 
             LIMIT 10",
            [$userId],
            'i'
        );
        echo json_encode(['notifications' => $notifications, 'count' => count($notifications)]);
        break;
        
    case 'check_session':
        // Check remaining session time
        $remaining = 0;
        if (isset($_SESSION['last_activity'])) {
            $remaining = SESSION_LIFETIME - (time() - $_SESSION['last_activity']);
        }
        echo json_encode(['remaining' => $remaining]);
        break;
        
    case 'extend_session':
        // Extend session
        $_SESSION['last_activity'] = time();
        echo json_encode(['success' => true]);
        break;
        
    case 'today_attendance':
        // Get today's attendance count
        $count = $db->fetchValue(
            "SELECT COUNT(*) FROM attendance WHERE date = CURDATE()"
        );
        echo json_encode(['count' => $count]);
        break;
        
    default:
        echo json_encode(['error' => 'Invalid action']);
}
