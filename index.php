<?php
/**
 * Ticket Manager - Main Entry Point
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Check if this is an API request
if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
    require_once __DIR__ . '/api/index.php';
    exit();
}

// Check session timeout
Auth::checkSessionTimeout();

// Define routes
$routes = [
    // Public routes
    '' => 'auth/login.php',
    'login' => 'auth/login.php',
    'register' => 'auth/register.php',
    'logout' => 'auth/logout.php',
    'oauth/callback' => 'auth/oauth_callback.php',
    
    // Client routes
    'client' => 'client/dashboard.php',
    'client/dashboard' => 'client/dashboard.php',
    'client/ticket/open' => 'client/ticket_open.php',
    'client/ticket/view' => 'client/ticket_view.php',
    
    // Staff routes
    'staff' => 'staff/dashboard.php',
    'staff/dashboard' => 'staff/dashboard.php',
    'staff/tickets' => 'staff/tickets.php',
    'staff/ticket/view' => 'staff/ticket_view.php',
    'staff/ticket/reply' => 'staff/ticket_reply.php',
    
    // Admin routes
    'admin' => 'admin/dashboard.php',
    'admin/dashboard' => 'admin/dashboard.php',
    'admin/users' => 'admin/users.php',
    'admin/categories' => 'admin/categories.php',
    'admin/api_keys' => 'admin/api_keys.php',
    'admin/settings' => 'admin/settings.php',
    
    // Email routes (for cronjob)
    'email/fetch' => 'email/fetch_emails.php',
];

// Get requested URL
$request = $_GET['url'] ?? '';
$request = trim($request, '/');

// Check if route exists
if (isset($routes[$request])) {
    $file = $routes[$request];
} else {
    // Check for dynamic routes (e.g., with parameters)
    $found = false;
    foreach ($routes as $route => $file) {
        $routeParts = explode('/', $route);
        $requestParts = explode('/', $request);
        
        if (count($routeParts) === count($requestParts)) {
            $match = true;
            foreach ($routeParts as $i => $part) {
                if ($part !== $requestParts[$i] && !str_starts_with($part, ':')) {
                    $match = false;
                    break;
                }
            }
            
            if ($match) {
                $found = true;
                break;
            }
        }
    }
    
    if (!$found) {
        // 404 Not Found
        header("HTTP/1.0 404 Not Found");
        include __DIR__ . '/includes/errors/404.php';
        exit();
    }
}

// Check authentication
if (!Auth::isLoggedIn()) {
    // Allow public routes
    $publicRoutes = ['', 'login', 'register', 'logout', 'oauth/callback'];
    if (in_array($request, $publicRoutes) || str_starts_with($request, 'email/')) {
        include __DIR__ . '/' . $file;
        exit();
    }
    
    // Redirect to login
    Security::redirect(SITE_URL . '/login');
    exit();
}

// Check role-based access
$userRole = $_SESSION['role'];

if (str_starts_with($request, 'admin/') && !$userRole === 'admin') {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/includes/errors/403.php';
    exit();
}

if (str_starts_with($request, 'staff/') && !in_array($userRole, ['admin', 'staff'])) {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/includes/errors/403.php';
    exit();
}

if (str_starts_with($request, 'client/') && !in_array($userRole, ['admin', 'staff', 'client'])) {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/includes/errors/403.php';
    exit();
}

// Include the requested file
include __DIR__ . '/' . $file;
