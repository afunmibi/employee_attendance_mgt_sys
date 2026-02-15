<?php
/**
 * Authentication Handler
 * Login, logout, and password management
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../includes/Security.php';

class Auth {
    /**
     * Get cookie path from APP_URL
     */
    private static function getCookiePath(): string {
        $path = parse_url(APP_URL, PHP_URL_PATH);
        if (!$path) {
            return '/';
        }
        $path = rtrim($path, '/');
        return $path === '' ? '/' : $path . '/';
    }
    
    /**
     * Attempt login
     */
    public static function attempt(string $username, string $password, bool $remember = false): array {
        $db = Database::getInstance();
        
        // Check rate limiting
        $ip = Security::getClientIp();
        if (!Security::checkRateLimit("login_$ip", MAX_LOGIN_ATTEMPTS, LOCKOUT_DURATION * 60)) {
            return [
                'success' => false,
                'message' => 'Too many login attempts. Please try again later.'
            ];
        }
        
        // Find user
        $user = $db->fetchOne(
            "SELECT u.*, e.first_name, e.last_name, e.email as employee_email, e.profile_picture
             FROM users u
             JOIN employees e ON u.employee_id = e.id
             WHERE u.username = ? AND u.is_active = 1",
            [$username],
            's'
        );
        
        if (!$user) {
            self::logAttempt($username, false);
            return [
                'success' => false,
                'message' => 'Invalid username or password'
            ];
        }
        
        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            self::logAttempt($username, false);
            return [
                'success' => false,
                'message' => 'Invalid username or password'
            ];
        }
        
        // Check if password needs rehash
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $db->update(
                "UPDATE users SET password_hash = ? WHERE id = ?",
                [$newHash, $user['id']],
                'si'
            );
        }
        
        // Update last login
        $db->update(
            "UPDATE users SET last_login = NOW() WHERE id = ?",
            [$user['id']],
            'i'
        );
        
        // Set session
        self::setSession($user);
        
        // Handle remember me
        if ($remember) {
            self::setRememberToken($user['id']);
        }
        
        self::logAttempt($username, true);
        
        return [
            'success' => true,
            'user' => $user,
            'redirect' => self::getRedirectUrl($user['role'])
        ];
    }
    
    /**
     * Set user session
     */
    private static function setSession(array $user): void {
        Security::startSession();
        Security::regenerateSession();
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['employee_id'] = $user['employee_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['email'] = $user['employee_email'];
        $_SESSION['profile_picture'] = $user['profile_picture'];
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Set remember token
     */
    private static function setRememberToken(int $userId): void {
        $db = Database::getInstance();
        $token = Security::generateSecureToken(32);
        $hash = hash('sha256', $token);
        $cookiePath = self::getCookiePath();
        
        $db->update(
            "UPDATE users SET remember_token = ? WHERE id = ?",
            [$hash, $userId],
            'si'
        );
        
        // Set cookie for 30 days
        setcookie('remember_token', $token, [
            'expires' => time() + 30 * 24 * 60 * 60,
            'path' => $cookiePath,
            'secure' => SESSION_SECURE,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        setcookie('remember_user', $userId, [
            'expires' => time() + 30 * 24 * 60 * 60,
            'path' => $cookiePath,
            'secure' => SESSION_SECURE,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    
    /**
     * Check remember token
     */
    public static function checkRememberToken(): bool {
        if (isset($_COOKIE['remember_token']) && isset($_COOKIE['remember_user'])) {
            $db = Database::getInstance();
            $token = $_COOKIE['remember_token'];
            $userId = (int)$_COOKIE['remember_user'];
            $hash = hash('sha256', $token);
            
            $user = $db->fetchOne(
                "SELECT u.*, e.first_name, e.last_name, e.email as employee_email, e.profile_picture
                 FROM users u
                 JOIN employees e ON u.employee_id = e.id
                 WHERE u.id = ? AND u.remember_token = ? AND u.is_active = 1",
                [$userId, $hash],
                'is'
            );
            
            if ($user) {
                self::setSession($user);
                // Rotate remember token on every auto-login
                self::setRememberToken((int) $user['id']);
                return true;
            }
            
            // Clear invalid cookies
            self::clearRememberCookies();
        }
        
        return false;
    }
    
    /**
     * Clear remember cookies
     */
    private static function clearRememberCookies(): void {
        $cookiePath = self::getCookiePath();
        setcookie('remember_token', '', ['expires' => 1, 'path' => $cookiePath]);
        setcookie('remember_user', '', ['expires' => 1, 'path' => $cookiePath]);
        unset($_COOKIE['remember_token']);
        unset($_COOKIE['remember_user']);
    }
    
    /**
     * Logout user
     */
    public static function logout(): void {
        $db = Database::getInstance();
        $userId = $_SESSION['user_id'] ?? null;
        
        if ($userId) {
            // Clear remember token
            $db->update(
                "UPDATE users SET remember_token = NULL WHERE id = ?",
                [$userId],
                'i'
            );
        }
        
        // Clear cookies
        self::clearRememberCookies();
        
        // Destroy session
        Security::startSession();
        session_destroy();
        $_SESSION = [];
    }
    
    /**
     * Log login attempt
     */
    private static function logAttempt(string $username, bool $success): void {
        $db = Database::getInstance();
        $db->insert(
            "INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)",
            [$username, Security::getClientIp(), $success ? 1 : 0],
            'ssi'
        );
    }
    
    /**
     * Get redirect URL based on role
     */
    public static function getRedirectUrl(string $role): string {
        switch ($role) {
            case 'admin':
                return '/admin/dashboard.php';
            case 'manager':
                return '/admin/dashboard.php';
            default:
                return '/employee/dashboard.php';
        }
    }
    
    /**
     * Request password reset
     */
    public static function requestPasswordReset(string $email): array {
        $db = Database::getInstance();
        
        $user = $db->fetchOne(
            "SELECT u.id, e.first_name, e.email
             FROM users u
             JOIN employees e ON u.employee_id = e.id
             WHERE e.email = ? AND u.is_active = 1",
            [$email],
            's'
        );
        
        if (!$user) {
            // Don't reveal if email exists
            return [
                'success' => true,
                'message' => 'If an account exists with this email, you will receive password reset instructions.'
            ];
        }
        
        // Generate token
        $token = Security::generateSecureToken(32);
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Invalidate previous unused tokens for this user
        $db->update(
            "UPDATE password_resets SET used = 1 WHERE user_id = ? AND used = 0",
            [$user['id']],
            'i'
        );
        
        // Store token
        $db->insert(
            "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)",
            [$user['id'], hash('sha256', $token), $expires],
            'iss'
        );
        
        // Send email (simplified - implement with PHPMailer in production)
        $resetUrl = APP_URL . '/auth/reset-password.php?token=' . $token;
        $subject = 'Password Reset Request';
        $body = "
            <h2>Password Reset Request</h2>
            <p>Hello {$user['first_name']},</p>
            <p>You recently requested to reset your password. Click the link below to reset it:</p>
            <p><a href='$resetUrl'>Reset Password</a></p>
            <p>This link will expire in 1 hour.</p>
            <p>If you didn't request this, please ignore this email.</p>
        ";
        
        sendEmail($user['email'], $subject, $body);

        // Development helper: log reset URL for local environments
        if (APP_ENV === 'development') {
            $logFile = __DIR__ . '/../logs/password_resets.log';
            $timestamp = date('Y-m-d H:i:s');
            $line = "[$timestamp] {$user['email']} => $resetUrl\n";
            $logDir = dirname($logFile);
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }
            error_log($line, 3, $logFile);
        }
        
        $response = [
            'success' => true,
            'message' => 'Password reset instructions have been sent to your email.'
        ];

        if (APP_ENV === 'development') {
            $response['debug_reset_url'] = $resetUrl;
        }

        return $response;
    }
    
    /**
     * Verify reset token
     */
    public static function verifyResetToken(string $token): ?array {
        $db = Database::getInstance();
        $hash = hash('sha256', $token);
        
        $reset = $db->fetchOne(
            "SELECT pr.*, u.employee_id
             FROM password_resets pr
             JOIN users u ON pr.user_id = u.id
             WHERE pr.token = ? 
             AND pr.expires_at > NOW()
             AND pr.used = 0",
            [$hash],
            's'
        );
        
        return $reset ?: null;
    }
    
    /**
     * Reset password
     */
    public static function resetPassword(string $token, string $password): array {
        $reset = self::verifyResetToken($token);
        
        if (!$reset) {
            return [
                'success' => false,
                'message' => 'Invalid or expired reset token.'
            ];
        }
        
        // Validate password strength
        $strength = Security::checkPasswordStrength($password);
        if (!$strength['strong']) {
            return [
                'success' => false,
                'message' => implode(' ', $strength['errors'])
            ];
        }
        
        $db = Database::getInstance();
        
        // Update password
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $db->update(
            "UPDATE users SET password_hash = ? WHERE id = ?",
            [$hash, $reset['user_id']],
            'si'
        );
        
        // Mark token as used
        $db->update(
            "UPDATE password_resets SET used = 1 WHERE id = ?",
            [$reset['id']],
            'i'
        );
        
        return [
            'success' => true,
            'message' => 'Password has been reset successfully. Please login with your new password.'
        ];
    }
    
    /**
     * Change password
     */
    public static function changePassword(int $userId, string $currentPassword, string $newPassword): array {
        $db = Database::getInstance();
        
        // Get current password
        $user = $db->fetchOne(
            "SELECT password_hash FROM users WHERE id = ?",
            [$userId],
            'i'
        );
        
        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found'
            ];
        }
        
        // Verify current password
        if (!password_verify($currentPassword, $user['password_hash'])) {
            return [
                'success' => false,
                'message' => 'Current password is incorrect'
            ];
        }
        
        // Validate new password
        $strength = Security::checkPasswordStrength($newPassword);
        if (!$strength['strong']) {
            return [
                'success' => false,
                'message' => implode(' ', $strength['errors'])
            ];
        }
        
        // Update password
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $db->update(
            "UPDATE users SET password_hash = ? WHERE id = ?",
            [$hash, $userId],
            'si'
        );
        
        return [
            'success' => true,
            'message' => 'Password changed successfully'
        ];
    }
    
    /**
     * Check session timeout
     */
    public static function checkSessionTimeout(): bool {
        if (isset($_SESSION['last_activity'])) {
            $inactive = time() - $_SESSION['last_activity'];
            if ($inactive > SESSION_LIFETIME) {
                self::logout();
                return false;
            }
        }
        
        $_SESSION['last_activity'] = time();
        return true;
    }
}
