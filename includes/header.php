<?php
/**
 * Header Include
 * Common header for all pages
 */

// Start output buffering to allow headers to be sent even after content output
ob_start();

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/functions.php';

Security::startSession();
Security::setSecureHeaders();

// Check if user is logged in
if (!isLoggedIn()) {
    Security::redirect(APP_URL . '/auth/login.php');
}

// Check session timeout
if (!Auth::checkSessionTimeout()) {
    Security::redirect(APP_URL . '/auth/login.php?timeout=1');
}

// Get current user
$currentUser = getCurrentUser();
$pageTitle = $pageTitle ?? APP_NAME;

// Update last activity
$_SESSION['last_activity'] = time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- TailwindCSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.5/dist/sweetalert2.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- FullCalendar -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.7/main.min.css">
    
    <!-- Flatpickr -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>/assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #7c3aed;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #3b82f6;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f3f4f6;
        }
        
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, #1e1b4b 0%, #312e81 100%);
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 20px;
            border-radius: 8px;
            margin: 4px 12px;
            transition: all 0.3s ease;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        
        .navbar-custom {
            background: linear-gradient(90deg, #1e1b4b 0%, #312e81 100%);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar-custom .navbar-brand {
            font-weight: 700;
            font-size: 1.3rem;
            color: white;
        }
        
        .navbar-custom .navbar-brand i {
            margin-right: 8px;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 70px;
            height: calc(100vh - 70px);
            width: 250px;
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 999;
        }
        
        .sidebar.hide {
            transform: translateX(-100%);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
        }
        
        @media (min-width: 769px) {
            .main-content {
                margin-left: 250px;
            }
            
            .sidebar.hide {
                transform: translateX(0);
            }
        }
        
        .main-content {
            padding: 30px 20px;
            background-color: #f3f4f6;
            min-height: calc(100vh - 70px);
            transition: margin-left 0.3s ease;
        }
        
        .breadcrumb-custom {
            background-color: transparent;
            padding: 0.5rem 0;
            margin-bottom: 1.5rem;
        }
        
        .breadcrumb-custom .breadcrumb-item {
            color: #6b7280;
        }
        
        .breadcrumb-custom .breadcrumb-item.active {
            color: #4f46e5;
            font-weight: 600;
        }
        
        .card-stat {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            overflow: hidden;
        }
        
        .card-stat:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        
        .card-stat .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        
        .stat-label {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .navbar-custom .dropdown-menu {
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            margin-top: 0.5rem;
        }
        
        .navbar-custom .dropdown-menu .dropdown-item {
            padding: 0.75rem 1rem;
            color: #374151;
            transition: all 0.2s ease;
        }
        
        .navbar-custom .dropdown-menu .dropdown-item:hover {
            background-color: #f3f4f6;
            color: #4f46e5;
        }
        
        .sidebar-section-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            color: rgba(255,255,255,0.5);
            padding: 16px 20px 8px;
            letter-spacing: 0.5px;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            margin-right: 12px;
            text-align: center;
        }
        
        .sidebar .nav-link i {
            width: 24px;
        }
        
        .main-content {
            margin-left: 260px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .top-navbar {
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 15px 30px;
        }
        
        .card-stats {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .card-stats:hover {
            transform: translateY(-5px);
        }
        
        .card-stats .icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .badge-present { background-color: #10b981; }
        .badge-absent { background-color: #ef4444; }
        .badge-late { background-color: #f59e0b; }
        .badge-halfday { background-color: #3b82f6; }
        .badge-leave { background-color: #8b5cf6; }
        
        .loading-skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }
        
        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        .session-timeout-warning {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                left: -260px;
                transition: left 0.3s ease;
                z-index: 1000;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Session Timeout Warning -->
    <div class="session-timeout-warning alert alert-warning shadow-lg" id="sessionWarning">
        <div class="d-flex align-items-center">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <div>
                <strong>Session Expiring!</strong>
                <p class="mb-0">Your session will expire in <span id="timeoutCounter">5</span> minutes.</p>
            </div>
            <button class="btn btn-sm btn-warning ms-3" onclick="extendSession()">Extend Session</button>
        </div>
    </div>
    
    <!-- Sidebar -->
    <nav class="sidebar fixed-top" id="sidebar">
        <div class="p-4">
            <div class="d-flex align-items-center mb-4">
                <div class="bg-white rounded-circle p-2 me-3">
                    <i class="fas fa-clock text-indigo-800 fa-lg"></i>
                </div>
                <h5 class="text-white mb-0">Attendance</h5>
            </div>
            
            <ul class="nav flex-column">
                <?php if (hasAnyRole(['admin', 'manager'])): ?>
                    <div class="sidebar-section-title">Admin Menu</div>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' && strpos($_SERVER['PHP_SELF'], 'admin') !== false ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'employees.php' ? 'active' : ''; ?>" href="employees.php">
                            <i class="fas fa-users"></i> Employees
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'mark_attendance.php' ? 'active' : ''; ?>" href="mark_attendance.php">
                            <i class="fas fa-clipboard-check"></i> Mark Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'leave_management.php' ? 'active' : ''; ?>" href="leave_management.php">
                            <i class="fas fa-calendar-alt"></i> Leave Requests
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'reports.php' ? 'active' : ''; ?>" href="reports.php">
                            <i class="fas fa-chart-bar"></i> Reports
                        </a>
                    </li>
                <?php else: ?>
                    <div class="sidebar-section-title">My Menu</div>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' && strpos($_SERVER['PHP_SELF'], 'employee') !== false ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'checkin.php' ? 'active' : ''; ?>" href="checkin.php">
                            <i class="fas fa-clock"></i> Check In/Out
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'attendance_history.php' ? 'active' : ''; ?>" href="attendance_history.php">
                            <i class="fas fa-history"></i> Attendance History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'leave_request.php' ? 'active' : ''; ?>" href="leave_request.php">
                            <i class="fas fa-calendar-plus"></i> Request Leave
                        </a>
                    </li>
                <?php endif; ?>
                
                <div class="sidebar-section-title mt-4">Account</div>
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo APP_URL; ?>/auth/logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </nav>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand navbar-light navbar-custom mb-4">
            <div class="container-fluid">
                <button class="btn btn-light d-md-none me-3" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                
                <span class="navbar-text text-white flex-grow-1">
                    <nav aria-label="breadcrumb" class="d-inline-block">
                        <ol class="breadcrumb breadcrumb-custom mb-0">
                            <li class="breadcrumb-item"><a href="dashboard.php" class="text-white text-decoration-none"><i class="fas fa-home"></i> Home</a></li>
                            <li class="breadcrumb-item active text-white-50"><?php echo $pageTitle; ?></li>
                        </ol>
                    </nav>
                </span>
                
                <div class="d-flex align-items-center gap-2">
                    <!-- Notifications -->
                    <div class="dropdown">
                        <button class="btn btn-light position-relative" data-bs-toggle="dropdown" aria-label="Notifications">
                            <i class="fas fa-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount" style="display: none;">
                                0
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" id="notificationDropdown">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-center text-muted small" href="#">No new notifications</a></li>
                        </ul>
                    </div>
                    
                    <!-- User Menu -->
                    <div class="dropdown">
                        <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-label="User menu">
                            <img src="<?php echo $currentUser['profile_picture'] ? APP_URL . '/assets/uploads/' . $currentUser['profile_picture'] : APP_URL . '/assets/images/default-avatar.png'; ?>" 
                                 alt="Profile" 
                                 class="rounded-circle" 
                                 style="width: 32px; height: 32px; object-fit: cover;">
                            <span class="d-none d-md-inline small" style="max-width: 150px; overflow: hidden; text-overflow: ellipsis;"><?php echo $currentUser['first_name']; ?></span>
                            <i class="fas fa-chevron-down small"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header"><?php echo $currentUser['first_name'] . ' ' . $currentUser['last_name']; ?></h6></li>
                            <li><small class="dropdown-header text-muted">Role: <?php echo ucfirst($currentUser['role']); ?></small></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="alert('Profile page coming soon')"><i class="fas fa-user me-2"></i>Profile</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="alert('Settings page coming soon')"><i class="fas fa-cog me-2"></i>Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>
        
        <!-- Flash Messages -->
        <?php echo displayFlashMessages(); ?>
        
        <!-- Page Content Starts -->
        <div class="content-wrapper">
