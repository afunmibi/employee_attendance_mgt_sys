<?php
/**
 * Environment Configuration
 * Copy this file to .env and update with your actual values
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'attendance_system');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// Application Settings
define('APP_NAME', 'Employee Attendance Management System');
define('APP_URL', 'http://localhost/dashboard/employee_attendance_mgt_sys');
define('APP_ENV', 'development'); // development, production
define('APP_DEBUG', true);
define('APP_TIMEZONE', 'UTC');

// Session Settings
define('SESSION_NAME', 'PHPSESSID'); // Use default PHP session name
define('SESSION_LIFETIME', 7200); // 2 hours
define('SESSION_SECURE', false); // Set to true in production with HTTPS
define('SESSION_HTTPONLY', true);

// Security Settings
define('CSRF_TOKEN_NAME', 'csrf_token');
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 30); // minutes
define('PASSWORD_MIN_LENGTH', 8);

// Email Configuration (for notifications)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_USERNAME', 'your-email@gmail.com');
define('MAIL_PASSWORD', 'your-app-password');
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_FROM_ADDRESS', 'noreply@company.com');
define('MAIL_FROM_NAME', 'Attendance System');

// File Upload Settings
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// Business Rules
define('OFFICE_START_TIME', '09:00');
define('OFFICE_END_TIME', '17:00');
define('GRACE_PERIOD_MINUTES', 15);
define('WORK_HOURS_PER_DAY', 8);
define('MAX_LEAVE_DAYS_ANNUAL', 20);

// Error Reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/../logs/error.log');
}

// Set timezone
date_default_timezone_set(APP_TIMEZONE);
