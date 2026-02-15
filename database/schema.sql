-- Employee Attendance Management System Database Schema
-- Version: 1.0
-- Created: 2026-02-13

-- Create database
CREATE DATABASE IF NOT EXISTS attendance_system 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE attendance_system;

-- 1. Departments Table
CREATE TABLE departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_dept_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Employees Table
CREATE TABLE employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_code VARCHAR(20) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20),
    department_id INT,
    position VARCHAR(100),
    join_date DATE NOT NULL,
    status ENUM('active', 'inactive', 'terminated') DEFAULT 'active',
    profile_picture VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_emp_code (employee_code),
    INDEX idx_emp_email (email),
    INDEX idx_emp_status (status),
    INDEX idx_emp_dept (department_id),
    INDEX idx_emp_join_date (join_date),
    FULLTEXT INDEX idx_emp_name (first_name, last_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Users Table (Authentication)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'employee') DEFAULT 'employee',
    remember_token VARCHAR(255),
    last_login DATETIME,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_user_username (username),
    INDEX idx_user_role (role),
    INDEX idx_user_active (is_active),
    INDEX idx_user_employee (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Attendance Table
CREATE TABLE attendance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    date DATE NOT NULL,
    check_in TIME,
    check_out TIME,
    status ENUM('present', 'absent', 'late', 'half-day', 'on-leave') DEFAULT 'present',
    work_hours DECIMAL(4,2),
    notes TEXT,
    marked_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE KEY unique_attendance (employee_id, date),
    INDEX idx_attendance_date (date),
    INDEX idx_attendance_status (status),
    INDEX idx_attendance_emp_date (employee_id, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Leave Types Table
CREATE TABLE leave_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    max_days INT DEFAULT 0,
    is_paid BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_leave_type_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Leave Requests Table
CREATE TABLE leave_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_id INT NOT NULL,
    leave_type_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_days INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    approved_by INT,
    approved_at DATETIME,
    rejection_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (leave_type_id) REFERENCES leave_types(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_leave_emp (employee_id),
    INDEX idx_leave_dates (start_date, end_date),
    INDEX idx_leave_status (status),
    INDEX idx_leave_type (leave_type_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Password Reset Tokens Table
CREATE TABLE password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_reset_token (token),
    INDEX idx_reset_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Login Attempts Table (Rate Limiting)
CREATE TABLE login_attempts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    success BOOLEAN DEFAULT FALSE,
    INDEX idx_login_username (username),
    INDEX idx_login_ip (ip_address),
    INDEX idx_login_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Activity Log Table (Audit Trail)
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    old_values JSON,
    new_values JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_activity_user (user_id),
    INDEX idx_activity_action (action),
    INDEX idx_activity_entity (entity_type, entity_id),
    INDEX idx_activity_time (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Settings Table
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Sample Data

-- Sample Departments
INSERT INTO departments (name, description) VALUES
('Human Resources', 'HR department managing employee relations and recruitment'),
('Information Technology', 'IT department handling technology and systems'),
('Finance', 'Finance department managing accounts and budgeting'),
('Marketing', 'Marketing department handling promotions and branding'),
('Operations', 'Operations department managing day-to-day business activities');

-- Sample Employees
INSERT INTO employees (employee_code, first_name, last_name, email, phone, department_id, position, join_date, status) VALUES
('EMP001', 'John', 'Smith', 'john.smith@company.com', '555-0101', 2, 'Senior Developer', '2023-01-15', 'active'),
('EMP002', 'Sarah', 'Johnson', 'sarah.johnson@company.com', '555-0102', 1, 'HR Manager', '2023-02-01', 'active'),
('EMP003', 'Michael', 'Brown', 'michael.brown@company.com', '555-0103', 3, 'Accountant', '2023-03-10', 'active'),
('EMP004', 'Emily', 'Davis', 'emily.davis@company.com', '555-0104', 4, 'Marketing Specialist', '2023-04-05', 'active'),
('EMP005', 'David', 'Wilson', 'david.wilson@company.com', '555-0105', 5, 'Operations Manager', '2023-05-20', 'active'),
('EMP006', 'Lisa', 'Anderson', 'lisa.anderson@company.com', '555-0106', 2, 'Junior Developer', '2023-06-15', 'active'),
('EMP007', 'Robert', 'Taylor', 'robert.taylor@company.com', '555-0107', 1, 'HR Assistant', '2023-07-01', 'active'),
('EMP008', 'Jennifer', 'Martinez', 'jennifer.martinez@company.com', '555-0108', 3, 'Financial Analyst', '2023-08-10', 'active');

-- Sample Users (Password: Admin@123 for admin, Employee@123 for others)
-- password_hash for 'Admin@123': $2y$10$YourHashHere
-- password_hash for 'Employee@123': $2y$10$YourHashHere
INSERT INTO users (employee_id, username, password_hash, role, is_active) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', TRUE),
(2, 'sarah.johnson', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', TRUE),
(3, 'michael.brown', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', TRUE),
(4, 'emily.davis', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', TRUE),
(5, 'david.wilson', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', TRUE),
(6, 'lisa.anderson', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', TRUE),
(7, 'robert.taylor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', TRUE),
(8, 'jennifer.martinez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', TRUE);

-- Sample Leave Types
INSERT INTO leave_types (name, description, max_days, is_paid) VALUES
('Annual Leave', 'Regular paid vacation leave', 20, TRUE),
('Sick Leave', 'Leave for health reasons', 10, TRUE),
('Personal Leave', 'Personal emergency leave', 5, TRUE),
('Maternity Leave', 'Leave for new mothers', 90, TRUE),
('Paternity Leave', 'Leave for new fathers', 14, TRUE),
('Unpaid Leave', 'Leave without pay', 0, FALSE);

-- Sample Attendance Records (for current month)
INSERT INTO attendance (employee_id, date, check_in, check_out, status, work_hours, notes) VALUES
(1, CURDATE(), '09:00:00', '17:00:00', 'present', 8.00, 'Regular work day'),
(2, CURDATE(), '08:45:00', '17:15:00', 'present', 8.50, 'Came early'),
(3, CURDATE(), '09:30:00', '17:00:00', 'late', 7.50, 'Traffic delay'),
(4, CURDATE(), NULL, NULL, 'absent', NULL, 'Not reported'),
(5, CURDATE(), '09:00:00', '13:00:00', 'half-day', 4.00, 'Half day leave'),
(6, CURDATE(), '09:15:00', '17:30:00', 'present', 8.25, 'Regular work day'),
(7, CURDATE(), NULL, NULL, 'on-leave', NULL, 'Approved leave'),
(8, CURDATE(), '08:30:00', '16:30:00', 'present', 8.00, 'Early departure approved');

-- Sample Leave Requests
INSERT INTO leave_requests (employee_id, leave_type_id, start_date, end_date, total_days, reason, status, approved_by, approved_at) VALUES
(3, 1, DATE_ADD(CURDATE(), INTERVAL 7 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 4, 'Family vacation', 'approved', 2, NOW()),
(4, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 1, 'Medical appointment', 'pending', NULL, NULL),
(6, 3, DATE_ADD(CURDATE(), INTERVAL 14 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 1, 'Personal work', 'pending', NULL, NULL),
(8, 1, DATE_ADD(CURDATE(), INTERVAL -5 DAY), DATE_ADD(CURDATE(), INTERVAL -2 DAY), 4, 'Rest and relaxation', 'approved', 2, DATE_ADD(NOW(), INTERVAL -5 DAY));

-- Sample Settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('company_name', 'Your Company Name', 'Name of the organization'),
('office_start_time', '09:00', 'Standard office start time'),
('office_end_time', '17:00', 'Standard office end time'),
('grace_period_minutes', '15', 'Grace period for late arrivals'),
('work_hours_per_day', '8', 'Standard working hours per day'),
('max_login_attempts', '5', 'Maximum failed login attempts before lockout'),
('lockout_duration', '30', 'Account lockout duration in minutes'),
('session_timeout', '120', 'Session timeout in minutes'),
('enable_email_notifications', '1', 'Enable/disable email notifications'),
('timezone', 'UTC', 'System timezone');

-- Create Views for Common Queries

-- View: Employee with Department Info
CREATE VIEW vw_employees AS
SELECT 
    e.*,
    d.name as department_name,
    CONCAT(e.first_name, ' ', e.last_name) as full_name
FROM employees e
LEFT JOIN departments d ON e.department_id = d.id;

-- View: Today's Attendance Summary
CREATE VIEW vw_today_attendance AS
SELECT 
    a.*,
    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
    e.employee_code,
    d.name as department_name
FROM attendance a
JOIN employees e ON a.employee_id = e.id
LEFT JOIN departments d ON e.department_id = d.id
WHERE a.date = CURDATE();

-- View: Leave Request Details
CREATE VIEW vw_leave_requests AS
SELECT 
    lr.*,
    CONCAT(e.first_name, ' ', e.last_name) as employee_name,
    e.employee_code,
    lt.name as leave_type_name,
    CONCAT(u.first_name, ' ', u.last_name) as approved_by_name
FROM leave_requests lr
JOIN employees e ON lr.employee_id = e.id
JOIN leave_types lt ON lr.leave_type_id = lt.id
LEFT JOIN users ub ON lr.approved_by = ub.id
LEFT JOIN employees u ON ub.employee_id = u.id;

-- Stored Procedure: Get Monthly Attendance Report
DELIMITER //
CREATE PROCEDURE sp_get_monthly_attendance(
    IN p_month INT,
    IN p_year INT,
    IN p_employee_id INT
)
BEGIN
    SELECT 
        e.employee_code,
        CONCAT(e.first_name, ' ', e.last_name) as employee_name,
        d.name as department_name,
        COUNT(CASE WHEN a.status = 'present' THEN 1 END) as days_present,
        COUNT(CASE WHEN a.status = 'absent' THEN 1 END) as days_absent,
        COUNT(CASE WHEN a.status = 'late' THEN 1 END) as days_late,
        COUNT(CASE WHEN a.status = 'half-day' THEN 1 END) as half_days,
        COUNT(CASE WHEN a.status = 'on-leave' THEN 1 END) as days_on_leave,
        SUM(a.work_hours) as total_hours
    FROM employees e
    LEFT JOIN departments d ON e.department_id = d.id
    LEFT JOIN attendance a ON e.id = a.employee_id 
        AND MONTH(a.date) = p_month 
        AND YEAR(a.date) = p_year
    WHERE e.status = 'active'
        AND (p_employee_id IS NULL OR e.id = p_employee_id)
    GROUP BY e.id, e.employee_code, e.first_name, e.last_name, d.name;
END //
DELIMITER ;

-- Stored Procedure: Calculate Work Hours
DELIMITER //
CREATE PROCEDURE sp_calculate_work_hours(
    IN p_check_in TIME,
    IN p_check_out TIME,
    OUT p_work_hours DECIMAL(4,2)
)
BEGIN
    IF p_check_in IS NOT NULL AND p_check_out IS NOT NULL THEN
        SET p_work_hours = ROUND(TIME_TO_SEC(TIMEDIFF(p_check_out, p_check_in)) / 3600, 2);
    ELSE
        SET p_work_hours = 0;
    END IF;
END //
DELIMITER ;

-- Trigger: Update work hours when attendance is inserted/updated
DELIMITER //
CREATE TRIGGER trg_calculate_work_hours_insert
BEFORE INSERT ON attendance
FOR EACH ROW
BEGIN
    IF NEW.check_in IS NOT NULL AND NEW.check_out IS NOT NULL THEN
        SET NEW.work_hours = ROUND(TIME_TO_SEC(TIMEDIFF(NEW.check_out, NEW.check_in)) / 3600, 2);
    END IF;
END //
DELIMITER ;

DELIMITER //
CREATE TRIGGER trg_calculate_work_hours_update
BEFORE UPDATE ON attendance
FOR EACH ROW
BEGIN
    IF NEW.check_in IS NOT NULL AND NEW.check_out IS NOT NULL THEN
        SET NEW.work_hours = ROUND(TIME_TO_SEC(TIMEDIFF(NEW.check_out, NEW.check_in)) / 3600, 2);
    END IF;
END //
DELIMITER ;

-- Trigger: Log attendance changes
DELIMITER //
CREATE TRIGGER trg_log_attendance_insert
AFTER INSERT ON attendance
FOR EACH ROW
BEGIN
    INSERT INTO activity_logs (user_id, action, entity_type, entity_id, new_values)
    VALUES (@current_user_id, 'CREATE', 'attendance', NEW.id, 
            JSON_OBJECT('employee_id', NEW.employee_id, 'date', NEW.date, 'status', NEW.status));
END //
DELIMITER ;

DELIMITER //
CREATE TRIGGER trg_log_attendance_update
AFTER UPDATE ON attendance
FOR EACH ROW
BEGIN
    INSERT INTO activity_logs (user_id, action, entity_type, entity_id, old_values, new_values)
    VALUES (@current_user_id, 'UPDATE', 'attendance', NEW.id,
            JSON_OBJECT('status', OLD.status, 'check_in', OLD.check_in, 'check_out', OLD.check_out),
            JSON_OBJECT('status', NEW.status, 'check_in', NEW.check_in, 'check_out', NEW.check_out));
END //
DELIMITER ;

-- Comments for documentation
ALTER TABLE employees COMMENT = 'Stores all employee information and details';
ALTER TABLE departments COMMENT = 'Department master data';
ALTER TABLE attendance COMMENT = 'Daily attendance records for employees';
ALTER TABLE leave_requests COMMENT = 'Leave applications and approval workflow';
ALTER TABLE users COMMENT = 'User accounts for system authentication';
ALTER TABLE activity_logs COMMENT = 'Audit trail for all important actions';
ALTER TABLE login_attempts COMMENT = 'Tracks failed login attempts for security';
