<?php
session_start();
echo "<h2>Session Debug Info</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? "ACTIVE" : "INACTIVE") . "\n";
echo "\nSession Contents:\n";
print_r($_SESSION);
echo "\n\nCookies:\n";
print_r($_COOKIE);
echo "</pre>";

echo "<h2>Test Login Form</h2>";
echo '<form method="POST" action="test_login_process.php">
    <input type="text" name="username" placeholder="Username" value="admin">
    <input type="password" name="password" placeholder="Password" value="password">
    <button type="submit">Test Login</button>
</form>';
?>
