<?php
/**
 * Debug Script
 */

// Enable all error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set error log
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

echo "<h1>Debug Ticket Manager</h1>";
echo "<h2>PHP Info</h2>";
phpinfo();

echo "<h2>Error Log</h2>";
if (file_exists(__DIR__ . '/error.log')) {
    echo "<pre>";
    echo file_get_contents(__DIR__ . '/error.log');
    echo "</pre>";
} else {
    echo "<p>No error log found</p>";
}

echo "<h2>Config Check</h2>";
require_once __DIR__ . '/config.php';
echo "<p><strong>DB_HOST:</strong> " . DB_HOST . "</p>";
echo "<p><strong>DB_NAME:</strong> " . DB_NAME . "</p>";
echo "<p><strong>DB_USER:</strong> " . DB_USER . "</p>";
echo "<p><strong>DB_CHARSET:</strong> " . DB_CHARSET . "</p>";
echo "<p><strong>SITE_URL:</strong> " . SITE_URL . "</p>";

echo "<h2>Database Connection Test</h2>";
try {
    require_once __DIR__ . '/includes/database.php';
    $db = db();
    $connection = $db->getConnection();
    echo "<p style='color: green;'><strong>✓ Database connection successful</strong></p>";
    
    // Test query
    $result = $db->fetch("SELECT COUNT(*) as count FROM users");
    echo "<p><strong>Users in database:</strong> " . ($result ? $result['count'] : '0') . "</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>✗ Database connection failed:</strong> " . $e->getMessage() . "</p>";
}

echo "<h2>File Check</h2>";
$files = [
    'config.php',
    'index.php',
    'includes/database.php',
    'includes/security.php',
    'includes/functions.php',
    'includes/auth.php',
    'includes/layout/header.php',
    'includes/layout/sidebar.php',
    'includes/layout/footer.php',
];

foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "<p style='color: green;'>✓ $file exists</p>";
    } else {
        echo "<p style='color: red;'>✗ $file MISSING</p>";
    }
}

echo "<h2>Session Test</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "<p>Session started</p>";
} else {
    echo "<p>Session already started</p>";
}
$_SESSION['test'] = 'debug';
echo "<p>Session test value set</p>";

echo "<h2>Autoload Test</h2>";
require_once __DIR__ . '/includes/api.php';
echo "<p>API class loaded: " . (class_exists('API') ? '✓' : '✗') . "</p>";
