<?php
/**
 * Login Page
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();

// Redirect if already logged in
if (isLoggedIn()) {
    $user = getCurrentUser();
    Security::redirect(Auth::getRedirectUrl($user['role']));
}

// Check remember token
if (Auth::checkRememberToken()) {
    $user = getCurrentUser();
    Security::redirect(Auth::getRedirectUrl($user['role']));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = Security::clean($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);
        
        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            $result = Auth::attempt($username, $password, $remember);
            
            if ($result['success']) {
                Security::redirect($result['redirect']);
            } else {
                $error = $result['message'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    
    <!-- TailwindCSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Styles -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        
        body {
            font-family: 'Inter', sans-serif;
        }
        
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        
        .input-group:focus-within label {
            color: #667eea;
        }
        
        .input-group:focus-within input {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .login-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        
        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .login-btn:active {
            transform: translateY(0);
        }
        
        .floating-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }
        
        .shape {
            position: absolute;
            opacity: 0.1;
            animation: float 20s infinite ease-in-out;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }
        
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .loading-overlay.active {
            display: flex;
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4">
    
    <!-- Floating Shapes Background -->
    <div class="floating-shapes">
        <div class="shape bg-white rounded-full w-32 h-32" style="top: 10%; left: 10%; animation-delay: 0s;"></div>
        <div class="shape bg-white rounded-full w-24 h-24" style="top: 70%; left: 80%; animation-delay: 2s;"></div>
        <div class="shape bg-white rounded-full w-40 h-40" style="top: 40%; left: 70%; animation-delay: 4s;"></div>
        <div class="shape bg-white rounded-full w-20 h-20" style="top: 80%; left: 20%; animation-delay: 6s;"></div>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="flex flex-col items-center">
            <div class="animate-spin rounded-full h-16 w-16 border-4 border-indigo-500 border-t-transparent"></div>
            <p class="mt-4 text-gray-600 font-medium">Logging in...</p>
        </div>
    </div>
    
    <!-- Login Container -->
    <div class="glass-effect w-full max-w-md rounded-2xl shadow-2xl p-8 relative z-10">
        
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gradient-to-r from-indigo-500 to-purple-600 mb-4">
                <i class="fas fa-clock text-white text-3xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo APP_NAME; ?></h1>
            <p class="text-gray-500 mt-2">Sign in to your account</p>
        </div>
        
        <!-- Error Message -->
        <?php if ($error): ?>
        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-r-lg animate-pulse">
            <div class="flex">
                <i class="fas fa-exclamation-circle text-red-500 mt-0.5 mr-3"></i>
                <p class="text-red-700 text-sm"><?php echo $error; ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Login Form -->
        <form method="POST" action="" class="space-y-6" id="loginForm">
            <?php echo Security::csrfField(); ?>
            
            <!-- Username Field -->
            <div class="input-group">
                <label for="username" class="block text-sm font-medium text-gray-700 mb-2 transition-colors">
                    <i class="fas fa-user mr-2 text-gray-400"></i>Username
                </label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       required
                       autocomplete="username"
                       class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none transition-all"
                       placeholder="Enter your username">
            </div>
            
            <!-- Password Field -->
            <div class="input-group">
                <label for="password" class="block text-sm font-medium text-gray-700 mb-2 transition-colors">
                    <i class="fas fa-lock mr-2 text-gray-400"></i>Password
                </label>
                <div class="relative">
                    <input type="password" 
                           id="password" 
                           name="password" 
                           required
                           autocomplete="current-password"
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:outline-none transition-all pr-12"
                           placeholder="Enter your password">
                    <button type="button" 
                            class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600"
                            onclick="togglePassword()">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>
            
            <!-- Remember Me -->
            <div class="flex items-center justify-between">
                <label class="flex items-center cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-600">Remember me</span>
                </label>
                <a href="forgot-password.php" class="text-sm text-indigo-600 hover:text-indigo-800 transition-colors">
                    Forgot password?
                </a>
            </div>
            
            <!-- Submit Button -->
            <button type="submit" 
                    class="login-btn w-full py-3 px-4 rounded-lg text-white font-semibold text-lg focus:outline-none focus:ring-4 focus:ring-indigo-300">
                <i class="fas fa-sign-in-alt mr-2"></i>Sign In
            </button>
        </form>
        
        <!-- Help Text -->
        <div class="mt-8 text-center">
            <p class="text-gray-500 text-sm">
                Need help? Contact <a href="#" class="text-indigo-600 hover:text-indigo-800">IT Support</a>
            </p>
        </div>

        <!-- Demo Credentials -->
        <div class="mt-6 bg-amber-50 border border-amber-200 rounded-lg p-4">
            <p class="text-sm font-semibold text-amber-800 mb-2">
                Demo Login Credentials
            </p>
            <ul class="text-xs text-amber-900 space-y-1">
                <li><strong>Admin:</strong> admin / password</li>
                <li><strong>Manager:</strong> sarah.johnson / password</li>
                <li><strong>Employee:</strong> michael.brown / password</li>
            </ul>
        </div>
    </div>
    
    <script>
        // Toggle password visibility
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        // Show loading on form submit
        document.getElementById('loginForm').addEventListener('submit', function() {
            document.getElementById('loadingOverlay').classList.add('active');
        });
        
        // Client-side validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                alert('Please fill in all fields');
                return false;
            }
        });
        
        // Auto-hide error message after 5 seconds
        const errorDiv = document.querySelector('.bg-red-50');
        if (errorDiv) {
            setTimeout(() => {
                errorDiv.style.opacity = '0';
                errorDiv.style.transition = 'opacity 0.5s ease';
                setTimeout(() => errorDiv.remove(), 500);
            }, 5000);
        }
    </script>
</body>
</html>
