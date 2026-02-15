<?php
/**
 * Functions Library
 * Common utility functions for the attendance system
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Security.php';

/**
 * Format date
 */
function formatDate(string $date, string $format = 'M d, Y'): string {
    return date($format, strtotime($date));
}

/**
 * Format time
 */
function formatTime(string $time, string $format = 'h:i A'): string {
    return date($format, strtotime($time));
}

/**
 * Format datetime
 */
function formatDateTime(string $datetime, string $format = 'M d, Y h:i A'): string {
    return date($format, strtotime($datetime));
}

/**
 * Get time ago
 */
function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return formatDate($datetime);
    }
}

/**
 * Get status badge HTML
 */
function getStatusBadge(string $status): string {
    $badges = [
        'active' => '<span class="badge badge-success">Active</span>',
        'inactive' => '<span class="badge badge-secondary">Inactive</span>',
        'terminated' => '<span class="badge badge-danger">Terminated</span>',
        'present' => '<span class="badge badge-success">Present</span>',
        'absent' => '<span class="badge badge-danger">Absent</span>',
        'late' => '<span class="badge badge-warning">Late</span>',
        'half-day' => '<span class="badge badge-info">Half Day</span>',
        'on-leave' => '<span class="badge badge-primary">On Leave</span>',
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'approved' => '<span class="badge badge-success">Approved</span>',
        'rejected' => '<span class="badge badge-danger">Rejected</span>',
        'cancelled' => '<span class="badge badge-secondary">Cancelled</span>',
        'admin' => '<span class="badge badge-danger">Admin</span>',
        'manager' => '<span class="badge badge-primary">Manager</span>',
        'employee' => '<span class="badge badge-info">Employee</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge badge-secondary">' . ucfirst($status) . '</span>';
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user has specific role
 */
function hasRole(string $role): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

/**
 * Check if user has any of the specified roles
 */
function hasAnyRole(array $roles): bool {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles);
}

/**
 * Require authentication middleware
 */
function requireAuth(): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        Security::redirect(APP_URL . '/auth/login.php');
    }
}

/**
 * Require specific role middleware
 */
function requireRole(string $role): void {
    requireAuth();
    if (!hasRole($role)) {
        $_SESSION['error'] = 'You do not have permission to access this page.';
        http_response_code(403);
        die('<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>');
    }
}

/**
 * Require any of multiple roles middleware
 */
function requireAnyRole(array $roles): void {
    requireAuth();
    if (!hasAnyRole($roles)) {
        $_SESSION['error'] = 'You do not have permission to access this page.';
        http_response_code(403);
        die('<h1>403 Forbidden</h1><p>You do not have permission to access this page.</p>');
    }
}

/**
 * Get current user ID
 */
function getCurrentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    
    $db = Database::getInstance();
    return $db->fetchOne("
        SELECT u.*, e.*, d.name as department_name
        FROM users u
        JOIN employees e ON u.employee_id = e.id
        LEFT JOIN departments d ON e.department_id = d.id
        WHERE u.id = ?
    ", [getCurrentUserId()], 'i');
}

/**
 * Set flash message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'][$type] = $message;
}

/**
 * Get and clear flash message
 */
function getFlash(string $type): ?string {
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}

/**
 * Display all flash messages
 */
function displayFlashMessages(): string {
    $html = '';
    $types = ['success', 'error', 'warning', 'info'];
    
    foreach ($types as $type) {
        $message = getFlash($type);
        if ($message) {
            $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">';
            $html .= Security::sanitize($message);
            $html .= '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>';
            $html .= '</div>';
        }
    }
    
    return $html;
}

/**
 * Calculate working hours between two times
 */
function calculateWorkHours(string $checkIn, string $checkOut): float {
    $start = strtotime($checkIn);
    $end = strtotime($checkOut);
    
    if ($end < $start) {
        $end += 86400; // Add 24 hours if checkout is next day
    }
    
    $diff = $end - $start;
    return round($diff / 3600, 2);
}

/**
 * Check if time is late
 */
function isLate(string $checkIn, string $officeStart = OFFICE_START_TIME, int $gracePeriod = GRACE_PERIOD_MINUTES): bool {
    $officeTime = strtotime($officeStart);
    $checkInTime = strtotime($checkIn);
    $graceTime = $officeTime + ($gracePeriod * 60);
    
    return $checkInTime > $graceTime;
}

/**
 * Generate pagination
 */
function paginate(int $total, int $page = 1, int $perPage = 20): array {
    $totalPages = ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    $offset = ($page - 1) * $perPage;
    
    return [
        'total' => $total,
        'per_page' => $perPage,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'offset' => $offset,
        'has_more' => $page < $totalPages
    ];
}

/**
 * Generate pagination HTML
 */
function paginationLinks(array $pagination, string $baseUrl): string {
    if ($pagination['total_pages'] <= 1) {
        return '';
    }
    
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous
    if ($pagination['current_page'] > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($pagination['current_page'] - 1) . '">Previous</a></li>';
    }
    
    // Page numbers
    $start = max(1, $pagination['current_page'] - 2);
    $end = min($pagination['total_pages'], $pagination['current_page'] + 2);
    
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pagination['current_page'] ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
    }
    
    if ($end < $pagination['total_pages']) {
        if ($end < $pagination['total_pages'] - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $pagination['total_pages'] . '">' . $pagination['total_pages'] . '</a></li>';
    }
    
    // Next
    if ($pagination['current_page'] < $pagination['total_pages']) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($pagination['current_page'] + 1) . '">Next</a></li>';
    }
    
    $html .= '</ul></nav>';
    
    return $html;
}

/**
 * Log activity
 */
function logActivity(string $action, string $entityType = null, int $entityId = null, array $oldValues = null, array $newValues = null): void {
    $db = Database::getInstance();
    
    $db->insert(
        "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        [
            getCurrentUserId(),
            $action,
            $entityType,
            $entityId,
            $oldValues ? json_encode($oldValues) : null,
            $newValues ? json_encode($newValues) : null,
            Security::getClientIp(),
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ],
        'ississss'
    );
}

/**
 * Upload file
 */
function uploadFile(array $file, string $directory, string $prefix = ''): array {
    $result = [
        'success' => false,
        'filename' => '',
        'error' => ''
    ];
    
    // Validate file
    $validation = Security::validateFileUpload($file);
    if (!$validation['valid']) {
        $result['error'] = $validation['error'];
        return $result;
    }
    
    // Create directory if not exists
    $uploadDir = UPLOAD_PATH . $directory;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $filepath = $uploadDir . '/' . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        $result['success'] = true;
        $result['filename'] = $directory . '/' . $filename;
    } else {
        $result['error'] = 'Failed to move uploaded file';
    }
    
    return $result;
}

/**
 * Delete file
 */
function deleteFile(string $filepath): bool {
    $fullPath = UPLOAD_PATH . $filepath;
    if (file_exists($fullPath) && is_file($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

/**
 * Send email
 */
function sendEmail(string $to, string $subject, string $body, array $attachments = []): bool {
    // Check if email configuration is set
    if (!defined('MAIL_FROM_ADDRESS') || strpos(MAIL_FROM_ADDRESS, '@') === false) {
        // Email not configured, log but don't fail
        error_log("Email not configured - message to $to would have been: $subject");
        return true; // Return true to not block operations
    }
    
    // Attempt to send email, but don't fail if mail server is unavailable
    $headers = 'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM_ADDRESS . '>' . "\r\n";
    $headers .= 'Reply-To: ' . MAIL_FROM_ADDRESS . "\r\n";
    $headers .= 'Content-Type: text/html; charset=UTF-8' . "\r\n";
    
    // Suppress mail warnings and log errors
    $result = @mail($to, $subject, $body, $headers);
    
    if (!$result) {
        // Log the failed email attempt
        error_log("Failed to send email to $to with subject: $subject");
        // Still return true to not block user operations
        return true;
    }
    
    return $result;
}

/**
 * Generate random password
 */
function generatePassword(int $length = 12): string {
    $lowercase = 'abcdefghijklmnopqrstuvwxyz';
    $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $numbers = '0123456789';
    $special = '!@#$%^&*';
    
    $password = '';
    $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
    $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
    $password .= $numbers[random_int(0, strlen($numbers) - 1)];
    $password .= $special[random_int(0, strlen($special) - 1)];
    
    $all = $lowercase . $uppercase . $numbers . $special;
    for ($i = 4; $i < $length; $i++) {
        $password .= $all[random_int(0, strlen($all) - 1)];
    }
    
    return str_shuffle($password);
}

/**
 * Get working days between two dates
 */
function getWorkingDays(string $startDate, string $endDate): int {
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $days = 0;
    
    while ($start <= $end) {
        $dayOfWeek = $start->format('N');
        if ($dayOfWeek < 6) { // Monday = 1, Friday = 5
            $days++;
        }
        $start->modify('+1 day');
    }
    
    return $days;
}

/**
 * Truncate text
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Format number
 */
function formatNumber(float $number, int $decimals = 2): string {
    return number_format($number, $decimals);
}

/**
 * Format currency
 */
function formatCurrency(float $amount, string $symbol = '$'): string {
    return $symbol . number_format($amount, 2);
}

/**
 * Debug helper
 */
function dd($data): void {
    echo '<pre>';
    var_dump($data);
    echo '</pre>';
    exit();
}

/**
 * Debug log
 */
function debugLog($data, string $label = ''): void {
    $logFile = __DIR__ . '/../logs/debug.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp]";
    if ($label) {
        $logMessage .= " [$label]";
    }
    $logMessage .= " " . print_r($data, true) . "\n";
    
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    error_log($logMessage, 3, $logFile);
}
