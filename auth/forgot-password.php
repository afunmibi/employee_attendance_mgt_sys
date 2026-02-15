<?php
/**
 * Forgot Password Page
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

$error = '';
$success = '';
$debugResetUrl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf()) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = Security::clean($_POST['email'] ?? '');
        if (empty($email) || !Security::validateEmail($email)) {
            $error = 'Please enter a valid email address.';
        } else {
            $result = Auth::requestPasswordReset($email);
            if (!empty($result['success'])) {
                $success = $result['message'];
                $debugResetUrl = $result['debug_reset_url'] ?? '';
            } else {
                $error = $result['message'] ?? 'Unable to process your request.';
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
    <title>Forgot Password - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
        <div class="text-center mb-6">
            <div class="mx-auto w-16 h-16 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center mb-4">
                <i class="fas fa-key text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-slate-800">Forgot Password</h1>
            <p class="text-slate-500 mt-1">Enter your email to receive a reset link.</p>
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
        <?php endif; ?>

        <?php if ($debugResetUrl): ?>
            <div class="mb-4 p-3 rounded-lg bg-amber-50 text-amber-800 text-xs border border-amber-200 break-words">
                <strong>Development Reset Link:</strong><br>
                <a class="underline" href="<?php echo Security::sanitize($debugResetUrl); ?>">
                    <?php echo Security::sanitize($debugResetUrl); ?>
                </a>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <?php echo Security::csrfField(); ?>
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input id="email" name="email" type="email" required
                       class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                       placeholder="you@company.com">
            </div>
            <button type="submit"
                    class="w-full py-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                Send Reset Link
            </button>
        </form>

        <div class="text-center mt-5">
            <a href="<?php echo APP_URL; ?>/auth/login.php" class="text-sm text-indigo-600 hover:text-indigo-800">
                Back to login
            </a>
        </div>
    </div>
</body>
</html>
