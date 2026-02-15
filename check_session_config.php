<?php
echo "<h2>PHP Session Configuration</h2>";
echo "<pre>";
echo "Session save path: " . ini_get('session.save_path') . "\n";
echo "Session name: " . ini_get('session.name') . "\n";
echo "Session cookie httponly: " . ini_get('session.cookie_httponly') . "\n";
echo "Session cookie samesite: " . ini_get('session.cookie_samesite') . "\n";
echo "Session cookie secure: " . ini_get('session.cookie_secure') . "\n";
echo "Session use_strict_mode: " . ini_get('session.use_strict_mode') . "\n";
echo "Session gc_maxlifetime: " . ini_get('session.gc_maxlifetime') . "\n";
echo "\nCurrent Session ID: " . session_id() . "\n";
echo "Session Status: " . (session_status() === PHP_SESSION_ACTIVE ? "ACTIVE" : "NOT ACTIVE") . "\n";

// Check if session file exists
$save_path = ini_get('session.save_path');
$session_name = ini_get('session.name');
$session_id = session_id();
if ($save_path) {
    $session_file = $save_path . '/sess_' . $session_id;
    echo "\nExpected session file: $session_file\n";
    echo "Session file exists: " . (file_exists($session_file) ? "YES" : "NO") . "\n";
    if (file_exists($session_file)) {
        echo "Session file size: " . filesize($session_file) . " bytes\n";
        echo "Session file content (first 500 chars):\n";
        echo substr(file_get_contents($session_file), 0, 500) . "\n";
    }
}
echo "</pre>";

echo "<h2>Cookie Information</h2>";
echo "<pre>";
echo "Cookies received:\n";
print_r($_COOKIE);
echo "\nHeaders sent:\n";
foreach (headers_list() as $header) {
    if (stripos($header, 'set-cookie') !== false) {
        echo $header . "\n";
    }
}
echo "</pre>";

session_start();
echo "<h2>Session Contents</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>
