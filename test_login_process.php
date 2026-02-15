<?php
require_once __DIR__ . '/config/environment.php';
require_once __DIR__ . '/includes/Security.php';
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/functions.php';

Security::startSession();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    echo "<h2>Login Test</h2>";
    echo "Username: $username<br>";
    echo "Password: " . str_repeat('*', strlen($password)) . "<br>";
    
    $result = Auth::attempt($username, $password, false);
    
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
    if ($result['success']) {
        echo "<h3 style='color: green;'>✓ Login Successful!</h3>";
        echo "Session data:<br>";
        echo "<pre>";
        print_r($_SESSION);
        echo "</pre>";
        echo "<a href='admin/dashboard.php'>Go to Admin Dashboard</a>";
    } else {
        echo "<h3 style='color: red;'>✗ Login Failed: " . $result['message'] . "</h3>";
    }
}
?>
