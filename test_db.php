<?php
require_once __DIR__ . '/config/environment.php';
require_once __DIR__ . '/config/Database.php';

try {
    $db = Database::getInstance();
    
    // Test user query
    $user = $db->fetchOne("SELECT * FROM users WHERE username = 'admin'", [], '');
    
    if ($user) {
        echo "✓ Database connection OK<br>";
        echo "✓ Admin user found<br>";
        echo "Admin user role: " . $user['role'] . "<br>";
    } else {
        echo "✗ Admin user not found<br>";
        echo "Users in database:<br>";
        $users = $db->select("SELECT id, username, role FROM users");
        print_r($users);
    }
} catch (Exception $e) {
    echo "✗ Database error: " . $e->getMessage();
}
?>
