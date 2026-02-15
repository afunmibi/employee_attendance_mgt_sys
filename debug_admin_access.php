<?php
// Debug page to understand session flow

require_once __DIR__ . '/config/environment.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/includes/functions.php';

echo "<h2>Session Debug</h2>";
echo "<p>Session Status BEFORE startSession(): " . session_status() . " (0=disabled, 1=none, 2=active)</p>";

Security::startSession();

echo "<p>Session Status AFTER startSession(): " . session_status() . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Session Name: " . session_name() . "</p>";

echo "<h3>Session Contents:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h3>Cookies:</h3>";
echo "<pre>";
print_r($_COOKIE);
echo "</pre>";

echo "<h3>Check Auth Status:</h3>";
echo "isLoggedIn(): " . (isLoggedIn() ? "TRUE" : "FALSE") . "<br>";
if (isLoggedIn()) {
    echo "User ID: " . $_SESSION['user_id'] . "<br>";
    echo "Role: " . ($_SESSION['role'] ?? 'NOT SET') . "<br>";
}
?>
