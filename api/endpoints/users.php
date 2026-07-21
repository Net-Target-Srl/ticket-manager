<?php
/**
 * API Endpoint: Users
 */

require_once __DIR__ . '/../../../includes/api.php';
require_once __DIR__ . '/../../../includes/functions.php';

/**
 * Handle users requests
 */
function handleUsersRequest($method, $params, $apiKeyData) {
    $userId = $params[0] ?? null;
    
    switch ($method) {
        case 'GET':
            handleGetUsers($userId, $apiKeyData);
            break;
        case 'POST':
            handleCreateUser($params, $apiKeyData);
            break;
        case 'PUT':
        case 'PATCH':
            handleUpdateUser($userId, $params, $apiKeyData);
            break;
        default:
            API::sendError('Method not allowed', API_ERROR_INVALID_REQUEST);
            break;
    }
}

/**
 * Get users
 */
function handleGetUsers($userId, $apiKeyData) {
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'users:read')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    if ($userId) {
        // Get single user
        $user = getUserById($userId);
        if (!$user) {
            API::sendError('User not found', API_ERROR_NOT_FOUND);
        }
        
        // Check if user can access this user's data
        if ($apiKeyData['user_id'] && $apiKeyData['user_id'] != $user['id']) {
            // Only admin can access other users' data
            $currentUser = getUserById($apiKeyData['user_id']);
            if (!$currentUser || $currentUser['role_id'] != 1) {
                API::sendError('Access denied', API_ERROR_FORBIDDEN);
            }
        }
        
        $userData = formatUserForApi($user);
        
        // Log request
        API::logRequest($apiKeyData['id'], '/users/' . $userId, 'GET', [], $userData, API_SUCCESS);
        
        API::sendResponse($userData, API_SUCCESS);
    } else {
        // Get users list
        $db = db();
        
        // Check if API key is limited to specific user
        if ($apiKeyData['user_id']) {
            $currentUser = getUserById($apiKeyData['user_id']);
            
            // Only admin can get all users
            if (!$currentUser || $currentUser['role_id'] != 1) {
                // Non-admin users can only get their own data
                $users = [$currentUser];
            } else {
                $users = Auth::getAllUsers();
            }
        } else {
            $users = Auth::getAllUsers();
        }
        
        $usersData = [];
        foreach ($users as $user) {
            $usersData[] = formatUserForApi($user);
        }
        
        $response = ['users' => $usersData];
        
        // Log request
        API::logRequest($apiKeyData['id'], '/users', 'GET', [], $response, API_SUCCESS);
        
        API::sendResponse($response, API_SUCCESS);
    }
}

/**
 * Create user
 */
function handleCreateUser($params, $apiKeyData) {
    $requestData = getRequestData();
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'users:create')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    // Validate required fields
    $validation = API::validateRequired($requestData, ['first_name', 'last_name', 'email']);
    if (!$validation['valid']) {
        API::sendError('Validation failed', API_ERROR_INVALID_REQUEST, $validation['errors']);
    }
    
    // Check if email already exists
    $existingUser = getUserByEmail($requestData['email']);
    if ($existingUser) {
        API::sendError('Email already exists', API_ERROR_INVALID_REQUEST);
    }
    
    // Set default role (client)
    $requestData['role_id'] = $requestData['role_id'] ?? 3;
    
    // Create user
    $result = Auth::createUser($requestData);
    
    if (!$result['success']) {
        API::sendError($result['error'], API_ERROR_INVALID_REQUEST);
    }
    
    // Get created user
    $user = getUserById($result['user_id']);
    $userData = formatUserForApi($user);
    
    // Log request
    API::logRequest($apiKeyData['id'], '/users', 'POST', $requestData, $userData, API_CREATED);
    
    API::sendResponse($userData, API_CREATED, 'User created successfully');
}

/**
 * Update user
 */
function handleUpdateUser($userId, $params, $apiKeyData) {
    if (!$userId) {
        API::sendError('User ID is required', API_ERROR_INVALID_REQUEST);
    }
    
    $requestData = getRequestData();
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'users:update')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    $user = getUserById($userId);
    if (!$user) {
        API::sendError('User not found', API_ERROR_NOT_FOUND);
    }
    
    // Check if user can update this user
    if ($apiKeyData['user_id'] && $apiKeyData['user_id'] != $user['id']) {
        // Only admin can update other users
        $currentUser = getUserById($apiKeyData['user_id']);
        if (!$currentUser || $currentUser['role_id'] != 1) {
            API::sendError('Access denied', API_ERROR_FORBIDDEN);
        }
    }
    
    // Update user
    $result = Auth::updateUser($userId, $requestData);
    
    if (!$result['success']) {
        API::sendError($result['error'], API_ERROR_INVALID_REQUEST);
    }
    
    // Get updated user
    $updatedUser = getUserById($userId);
    $userData = formatUserForApi($updatedUser);
    
    // Log request
    API::logRequest($apiKeyData['id'], '/users/' . $userId, 'PUT', $requestData, $userData, API_SUCCESS);
    
    API::sendResponse($userData, API_SUCCESS, 'User updated successfully');
}

/**
 * Format user for API response
 */
function formatUserForApi($user) {
    $role = getRoleById($user['role_id']);
    
    $userData = [
        'id' => $user['id'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'email' => $user['email'],
        'role' => $role ? [
            'id' => $role['id'],
            'name' => $role['name'],
            'description' => $role['description']
        ] : null,
        'is_active' => (bool)$user['is_active'],
        'oauth_provider' => $user['oauth_provider'],
        'last_login' => $user['last_login'],
        'created_at' => $user['created_at'],
        'updated_at' => $user['updated_at']
    ];
    
    // Add categories for staff
    if ($user['role_id'] == 2) {
        $categories = getStaffCategories($user['id']);
        $userData['categories'] = array_map(function($category) {
            return [
                'id' => $category['id'],
                'name' => $category['name'],
                'description' => $category['description']
            ];
        }, $categories);
    }
    
    return $userData;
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
