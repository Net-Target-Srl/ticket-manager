<?php
/**
 * Ticket Manager - Main Entry Point
 */

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if this is an API request
if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
    require_once __DIR__ . '/api/index.php';
    exit();
}

// Check session timeout (only if logged in)
if (Auth::isLoggedIn()) {
    Auth::checkSessionTimeout();
}

// Define routes
$routes = [
    // Public routes
    '' => 'auth/login.php',
    'login' => 'auth/login.php',
    'register' => 'auth/register.php',
    'logout' => 'auth/logout.php',
    'oauth/callback' => 'auth/oauth_callback.php',
    'debug' => 'debug.php',
    
    // Client routes
    'client' => 'client/dashboard.php',
    'client/' => 'client/dashboard.php',
    'client/dashboard' => 'client/dashboard.php',
    'client/ticket/open' => 'client/ticket_open.php',
    'client/ticket/view' => 'client/ticket_view.php',
    
    // Staff routes
    'staff' => 'staff/dashboard.php',
    'staff/' => 'staff/dashboard.php',
    'staff/dashboard' => 'staff/dashboard.php',
    'staff/tickets' => 'staff/tickets.php',
    'staff/ticket/view' => 'staff/ticket_view.php',
    'staff/ticket/reply' => 'staff/ticket_reply.php',
    
    // Admin routes
    'admin' => 'admin/dashboard',
    'admin/' => 'admin/dashboard',
    'admin/dashboard' => 'admin/dashboard.php',
    'admin/users' => 'admin/users.php',
    'admin/companies' => 'admin/companies.php',
    'admin/categories' => 'admin/categories.php',
    'admin/api_keys' => 'admin/api_keys.php',
    'admin/settings' => 'admin/settings.php',
    'admin/get_company_domains' => 'admin/get_company_domains.php',
    
    // Email routes (for cronjob)
    'email/fetch' => 'email/fetch_emails.php',
    
    // Download route
    'download' => 'download.php',
];

// Get requested URL
$request = $_GET['url'] ?? '';
$request = trim($request, '/');

// Handle redirect for base admin/staff/client routes to their dashboards
// This prevents ERR_TOO_MANY_REDIRECTS by ensuring consistent URL structure
if (in_array($request, ['admin', 'staff', 'client'])) {
    Security::redirect(SITE_URL . '/' . $request . '/dashboard');
    exit();
}

// Check if route exists
$file = null;
if (isset($routes[$request])) {
    $file = $routes[$request];
} else {
    // Check for dynamic routes with parameters
    foreach ($routes as $route => $target) {
        if (strpos($request, $route) === 0) {
            $file = $target;
            break;
        }
    }
    
    // If still not found, check if it's a direct file access
    if (!$file) {
        $possibleFiles = [
            $request . '.php',
            str_replace('/', '_', $request) . '.php'
        ];
        
        foreach ($possibleFiles as $possibleFile) {
            if (file_exists(__DIR__ . '/' . $possibleFile)) {
                $file = $possibleFile;
                break;
            }
        }
    }
    
    if (!$file) {
        // 404 Not Found
        header("HTTP/1.0 404 Not Found");
        include __DIR__ . '/includes/errors/404.php';
        exit();
    }
}

// Check authentication
if (!Auth::isLoggedIn()) {
    // Allow public routes
    $publicRoutes = ['', 'login', 'register', 'logout', 'oauth/callback', 'debug'];
    if (in_array($request, $publicRoutes) || strpos($request, 'email/') === 0 || strpos($request, 'download') === 0) {
        $filePath = __DIR__ . '/' . $file;
        if (file_exists($filePath)) {
            include $filePath;
        } else {
            header("HTTP/1.0 404 Not Found");
            include __DIR__ . '/includes/errors/404.php';
        }
        exit();
    }
    
    // Redirect to login
    Security::redirect(SITE_URL . '/login');
    exit();
}

// Get user role
$userRole = $_SESSION['role'];

// Check role-based access
if (strpos($request, 'admin/') === 0 && $userRole !== 'admin') {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/includes/errors/403.php';
    exit();
}

if (strpos($request, 'staff/') === 0 && !in_array($userRole, ['admin', 'staff'])) {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/includes/errors/403.php';
    exit();
}

if (strpos($request, 'client/') === 0 && !in_array($userRole, ['admin', 'staff', 'client'])) {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/includes/errors/403.php';
    exit();
}

// Include the requested file
$filePath = __DIR__ . '/' . $file;
if (file_exists($filePath)) {
    include $filePath;
} else {
    // Debug: show what we're trying to include
    header("HTTP/1.0 500 Internal Server Error");
    echo "<h1>500 Internal Server Error</h1>";
    echo "<p>Trying to include: <strong>$filePath</strong></p>";
    echo "<p>File exists: " . (file_exists($filePath) ? 'YES' : 'NO') . "</p>";
    echo "<p>Request: <strong>$request</strong></p>";
    echo "<p>File: <strong>$file</strong></p>";
    exit();
}
