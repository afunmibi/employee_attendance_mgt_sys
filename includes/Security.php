<?php
/**
 * Security Helper Class
 * Provides security functions for CSRF protection, XSS prevention, and input sanitization
 */

class Security {
    
    /**
     * Generate CSRF token
     */
    public static function generateToken(): string {
        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Validate CSRF token
     */
    public static function validateToken(string $token): bool {
        return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
    
    /**
     * Get CSRF token field for forms
     */
    public static function csrfField(): string {
        $token = self::generateToken();
        return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $token . '">';
    }
    
    /**
     * Verify CSRF token from request
     */
    public static function verifyCsrf(): bool {
        $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return self::validateToken($token);
    }
    
    /**
     * Sanitize input string (XSS prevention)
     */
    public static function sanitize(string $input): string {
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Sanitize array recursively
     */
    public static function sanitizeArray(array $data): array {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = self::sanitizeArray($value);
            } else {
                $sanitized[$key] = self::sanitize($value);
            }
        }
        return $sanitized;
    }
    
    /**
     * Clean input (trim, stripslashes, htmlspecialchars)
     */
    public static function clean(string $input): string {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
        return $input;
    }
    
    /**
     * Validate email
     */
    public static function validateEmail(string $email): bool {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate URL
     */
    public static function validateUrl(string $url): bool {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Generate secure random token
     */
    public static function generateSecureToken(int $length = 32): string {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Hash password
     */
    public static function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool {
        return password_verify($password, $hash);
    }
    
    /**
     * Check password strength
     */
    public static function checkPasswordStrength(string $password): array {
        $strength = 0;
        $errors = [];
        
        if (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
        } else {
            $strength++;
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter';
        } else {
            $strength++;
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter';
        } else {
            $strength++;
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number';
        } else {
            $strength++;
        }
        
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Password must contain at least one special character';
        } else {
            $strength++;
        }
        
        return [
            'strong' => $strength >= 4,
            'strength' => $strength,
            'errors' => $errors
        ];
    }
    
    /**
     * Rate limiting check
     */
    public static function checkRateLimit(string $key, int $maxAttempts = MAX_LOGIN_ATTEMPTS, int $window = 3600): bool {
        $attempts = $_SESSION['rate_limit'][$key] ?? [];
        $now = time();
        
        // Remove old attempts
        $attempts = array_filter($attempts, function($time) use ($now, $window) {
            return $now - $time < $window;
        });
        
        if (count($attempts) >= $maxAttempts) {
            return false;
        }
        
        $attempts[] = $now;
        $_SESSION['rate_limit'][$key] = $attempts;
        
        return true;
    }
    
    /**
     * Get client IP address
     */
    public static function getClientIp(): string {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ips = explode(',', $_SERVER[$key]);
                $ip = trim($ips[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }
    
    /**
     * Regenerate session ID (prevent session fixation)
     */
    public static function regenerateSession(): void {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
    
    /**
     * Secure session start
     */
    public static function startSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            // Configure session settings BEFORE starting
            ini_set('session.cookie_httponly', SESSION_HTTPONLY ? '1' : '0');
            ini_set('session.cookie_secure', SESSION_SECURE ? '1' : '0');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Strict');
            ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
            
            // Start session with default PHP session name
            session_start();
            
            // Regenerate ID periodically
            if (!isset($_SESSION['created'])) {
                $_SESSION['created'] = time();
            } else if (time() - $_SESSION['created'] > 1800) {
                self::regenerateSession();
                $_SESSION['created'] = time();
            }
        }
    }
    
    /**
     * Secure headers
     */
    public static function setSecureHeaders(): void {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' cdn.jsdelivr.net cdnjs.cloudflare.com; img-src 'self' data:; font-src 'self' cdnjs.cloudflare.com;");
    }
    
    /**
     * Log security event
     */
    public static function logEvent(string $event, string $details = ''): void {
        $logFile = __DIR__ . '/../logs/security.log';
        $timestamp = date('Y-m-d H:i:s');
        $ip = self::getClientIp();
        $user = $_SESSION['user_id'] ?? 'guest';
        
        $logMessage = "[$timestamp] [IP: $ip] [User: $user] $event: $details\n";
        
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        error_log($logMessage, 3, $logFile);
    }
    
    /**
     * Validate file upload
     */
    public static function validateFileUpload(array $file, array $allowedTypes = ALLOWED_IMAGE_TYPES, int $maxSize = MAX_UPLOAD_SIZE): array {
        $result = [
            'valid' => false,
            'error' => ''
        ];
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $result['error'] = 'File upload failed with error code: ' . $file['error'];
            return $result;
        }
        
        if ($file['size'] > $maxSize) {
            $result['error'] = 'File size exceeds maximum allowed size';
            return $result;
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            $result['error'] = 'Invalid file type';
            return $result;
        }
        
        // Verify file extension matches MIME type
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $validExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array($ext, $validExtensions)) {
            $result['error'] = 'Invalid file extension';
            return $result;
        }
        
        $result['valid'] = true;
        return $result;
    }
    
    /**
     * Secure redirect
     */
    public static function redirect(string $url): void {
        // Prevent header injection
        $url = str_replace(["\r", "\n"], '', $url);
        
        // If URL is already absolute (starts with http:// or https://), use it as-is
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            header("Location: $url");
            exit();
        }
        
        // Convert relative paths to full APP_URL
        if (!str_starts_with($url, APP_URL)) {
            if (!str_starts_with($url, '/')) {
                $url = '/' . $url;
            }
            $url = APP_URL . $url;
        }
        
        header("Location: $url");
        exit();
    }
    
    /**
     * Encrypt data
     */
    public static function encrypt(string $data, string $key): string {
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt data
     */
    public static function decrypt(string $data, string $key): ?string {
        $data = base64_decode($data);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return $decrypted !== false ? $decrypted : null;
    }
}
