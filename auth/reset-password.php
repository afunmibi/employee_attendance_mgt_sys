<?php
/**
 * Reset Password Page
 */

require_once __DIR__ . '/../config/environment.php';
require_once __DIR__ . '/../includes/Security.php';
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/functions.php';

Security::startSession();

if (isLoggedIn()) {
    $user = getCurrentUser();
    Security::redirect(Auth::getRedirectUrl($user['role']));
}

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$error = '';
$success = '';

if (empty($token)) {
    $error = 'Reset token is missing.';
}

$tokenData = $token ? Auth::verifyResetToken($token) : null;
if ($token && !$tokenData && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = 'Invalid or expired reset token.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request. Please try again.';
    } elseif (empty($token)) {
        $error = 'Reset token is missing.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($password) || empty($confirmPassword)) {
            $error = 'Please fill in all password fields.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            $result = Auth::resetPassword($token, $password);
            if (!empty($result['success'])) {
                $success = $result['message'];
            } else {
                $error = $result['message'] ?? 'Failed to reset password.';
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
    <title>Reset Password - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
        <div class="text-center mb-6">
            <div class="mx-auto w-16 h-16 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center mb-4">
                <i class="fas fa-lock text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Reset Password</h1>
            <p class="text-slate-500 mt-1">Choose a new password for your account.</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm border border-red-200">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="mb-4 p-3 rounded-lg bg-green-50 text-green-700 text-sm border border-green-200">
                <?php echo $success; ?>
            </div>
            <div class="text-center">
                <a href="<?php echo APP_URL; ?>/auth/login.php" class="text-indigo-600 hover:text-indigo-800 text-sm">
                    Go to login
                </a>
            </div>
        <?php elseif (!$error || $tokenData): ?>
            <form method="POST" class="space-y-4">
                <?php echo Security::csrfField(); ?>
                <input type="hidden" name="token" value="<?php echo Security::sanitize($token); ?>">
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
                    <input id="password" name="password" type="password" required
                           class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-400"
                           placeholder="Enter new password">
                </div>
                <div>
                    <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
                    <input id="confirm_password" name="confirm_password" type="password" required
                           class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-emerald-400"
                           placeholder="Re-enter new password">
                </div>
                <button type="submit"
                        class="w-full py-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
                    Update Password
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
