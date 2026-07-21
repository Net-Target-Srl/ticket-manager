<?php
/**
 * API Entry Point
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/api.php';
require_once __DIR__ . '/config.php';

// Check if API is enabled
if (!API_ENABLED) {
    API::sendError('API is disabled', API_ERROR_SERVER);
}

// Set CORS headers
header('Access-Control-Allow-Origin: ' . API_CORS_ORIGIN);
header('Access-Control-Allow-Methods: ' . API_CORS_METHODS);
header('Access-Control-Allow-Headers: ' . API_CORS_HEADERS);

// Handle OPTIONS request (preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get request data
$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$version = array_shift($request);
$endpoint = array_shift($request);

// Validate API version
if ($version !== API_VERSION) {
    API::sendError('API version not supported', API_ERROR_INVALID_REQUEST);
}

// Get API key from header
$apiKey = $_SERVER[API_KEY_HEADER] ?? null;
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

// Parse Authorization header (Bearer token)
$token = null;
if ($authHeader && strpos($authHeader, 'Bearer ') === 0) {
    $token = substr($authHeader, 7);
}

// Validate authentication
$apiKeyData = null;
if ($apiKey) {
    $apiKeyData = API::validateApiKey($apiKey);
    if (!$apiKeyData) {
        API::sendError('Invalid API key', API_ERROR_INVALID_KEY);
    }
} elseif ($token) {
    $apiKeyData = API::validateApiToken($token);
    if (!$apiKeyData) {
        API::sendError('Invalid API token', API_ERROR_INVALID_TOKEN);
    }
} else {
    API::sendError('API key or token required', API_ERROR_INVALID_KEY);
}

// Check IP whitelist
if (!API::checkIpWhitelist($apiKeyData, Security::getClientIP())) {
    API::sendError('IP address not allowed', API_ERROR_FORBIDDEN);
}

// Check rate limiting
if (!API::checkRateLimit($apiKeyData['id'])) {
    API::sendError('Rate limit exceeded', API_ERROR_RATE_LIMIT);
}

// Route the request
switch ($endpoint) {
    case 'tickets':
        require_once __DIR__ . '/endpoints/tickets.php';
        handleTicketsRequest($method, $request, $apiKeyData);
        break;
    
    case 'users':
        require_once __DIR__ . '/endpoints/users.php';
        handleUsersRequest($method, $request, $apiKeyData);
        break;
    
    case 'categories':
        require_once __DIR__ . '/endpoints/categories.php';
        handleCategoriesRequest($method, $request, $apiKeyData);
        break;
    
    case 'priorities':
        require_once __DIR__ . '/endpoints/priorities.php';
        handlePrioritiesRequest($method, $request, $apiKeyData);
        break;
    
    case 'auth':
        require_once __DIR__ . '/endpoints/auth.php';
        handleAuthRequest($method, $request, $apiKeyData);
        break;
    
    default:
        API::sendError('Endpoint not found', API_ERROR_NOT_FOUND);
        break;
}

/**
 * Get request data based on method
 */
function getRequestData() {
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            return $_GET;
        case 'POST':
        case 'PUT':
        case 'DELETE':
            $data = json_decode(file_get_contents('php://input'), true);
            return $data ?: $_POST;
        default:
            return [];
    }
}
