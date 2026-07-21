<?php
/**
 * API Endpoint: Authentication
 */

require_once __DIR__ . '/../../../includes/api.php';
require_once __DIR__ . '/../../../includes/functions.php';

/**
 * Handle auth requests
 */
function handleAuthRequest($method, $params, $apiKeyData) {
    switch ($method) {
        case 'POST':
            handleAuthenticate($params, $apiKeyData);
            break;
        case 'GET':
            handleGetApiKeys($params, $apiKeyData);
            break;
        default:
            API::sendError('Method not allowed', API_ERROR_INVALID_REQUEST);
            break;
    }
}

/**
 * Authenticate and get token
 */
function handleAuthenticate($params, $apiKeyData) {
    $requestData = getRequestData();
    
    // Check if this is a token request
    if (isset($requestData['grant_type']) && $requestData['grant_type'] === 'client_credentials') {
        // Validate API key
        $apiKey = $requestData['client_id'] ?? null;
        $apiSecret = $requestData['client_secret'] ?? null;
        
        if (!$apiKey || !$apiSecret) {
            API::sendError('Client ID and client secret are required', API_ERROR_INVALID_REQUEST);
        }
        
        $db = db();
        $keyHash = API::hashApiKey($apiKey);
        $secretHash = API::hashApiKey($apiSecret);
        
        $apiKeyRecord = $db->fetch(
            "SELECT * FROM api_keys WHERE key = ? AND secret = ? AND is_active = 1",
            [$keyHash, $secretHash]
        );
        
        if (!$apiKeyRecord) {
            API::sendError('Invalid client credentials', API_ERROR_INVALID_KEY);
        }
        
        // Generate token
        $token = API::generateJwtToken($apiKeyRecord['id'], 3600); // 1 hour expiry
        
        // Log request
        API::logRequest($apiKeyRecord['id'], '/auth', 'POST', $requestData, ['token' => '***'], API_SUCCESS);
        
        API::sendResponse([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'api_key_id' => $apiKeyRecord['id'],
            'permissions' => json_decode($apiKeyRecord['permissions'], true) ?? []
        ], API_SUCCESS);
    } else {
        // Basic authentication with email and password
        $email = $requestData['email'] ?? null;
        $password = $requestData['password'] ?? null;
        
        if (!$email || !$password) {
            API::sendError('Email and password are required', API_ERROR_INVALID_REQUEST);
        }
        
        // Authenticate user
        $db = db();
        $user = $db->fetch("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email]);
        
        if (!$user || !Security::verifyPassword($password, $user['password'])) {
            API::sendError('Invalid credentials', API_ERROR_INVALID_KEY);
        }
        
        // Check if user has API keys
        $apiKeys = $db->fetchAll("SELECT * FROM api_keys WHERE user_id = ? AND is_active = 1", [$user['id']]);
        
        if (empty($apiKeys)) {
            // Create a new API key for the user
            $apiKeyData = API::createApiKey([
                'user_id' => $user['id'],
                'name' => 'User API Key - ' . date('Y-m-d'),
                'permissions' => ['tickets:read', 'tickets:create', 'tickets:update']
            ]);
            
            $apiKeyId = $apiKeyData['id'];
        } else {
            $apiKeyId = $apiKeys[0]['id'];
        }
        
        // Generate token
        $token = API::generateJwtToken($apiKeyId, 3600);
        
        // Log request
        API::logRequest($apiKeyId, '/auth', 'POST', $requestData, ['token' => '***'], API_SUCCESS);
        
        API::sendResponse([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'role' => getRoleById($user['role_id'])['name']
            ]
        ], API_SUCCESS);
    }
}

/**
 * Get API keys (admin only)
 */
function handleGetApiKeys($params, $apiKeyData) {
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'api_keys:read')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    $db = db();
    
    if ($apiKeyData['user_id']) {
        // Get API keys for this user
        $apiKeys = API::getAllApiKeys($apiKeyData['user_id']);
    } else {
        // Get all API keys (admin)
        $apiKeys = API::getAllApiKeys();
    }
    
    // Format API keys for response
    $apiKeysData = [];
    foreach ($apiKeys as $key) {
        $apiKeysData[] = [
            'id' => $key['id'],
            'name' => $key['name'],
            'user_id' => $key['user_id'],
            'is_active' => (bool)$key['is_active'],
            'rate_limit' => $key['rate_limit'],
            'created_at' => $key['created_at'],
            'expires_at' => $key['expires_at'],
            'last_used' => $key['last_used']
        ];
    }
    
    // Log request
    API::logRequest($apiKeyData['id'], '/auth/keys', 'GET', [], $apiKeysData, API_SUCCESS);
    
    API::sendResponse(['api_keys' => $apiKeysData], API_SUCCESS);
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
        case 'PATCH':
        case 'DELETE':
            $data = json_decode(file_get_contents('php://input'), true);
            return $data ?: $_POST;
        default:
            return [];
    }
}
