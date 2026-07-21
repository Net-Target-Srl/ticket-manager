<?php
/**
 * API Endpoint: Categories
 */

require_once __DIR__ . '/../../../includes/api.php';
require_once __DIR__ . '/../../../includes/functions.php';

/**
 * Handle categories requests
 */
function handleCategoriesRequest($method, $params, $apiKeyData) {
    $categoryId = $params[0] ?? null;
    
    switch ($method) {
        case 'GET':
            handleGetCategories($categoryId, $apiKeyData);
            break;
        case 'POST':
            handleCreateCategory($params, $apiKeyData);
            break;
        case 'PUT':
        case 'PATCH':
            handleUpdateCategory($categoryId, $params, $apiKeyData);
            break;
        case 'DELETE':
            handleDeleteCategory($categoryId, $apiKeyData);
            break;
        default:
            API::sendError('Method not allowed', API_ERROR_INVALID_REQUEST);
            break;
    }
}

/**
 * Get categories
 */
function handleGetCategories($categoryId, $apiKeyData) {
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'categories:read')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    if ($categoryId) {
        // Get single category
        $category = getCategoryById($categoryId);
        if (!$category) {
            API::sendError('Category not found', API_ERROR_NOT_FOUND);
        }
        
        $categoryData = [
            'id' => $category['id'],
            'name' => $category['name'],
            'description' => $category['description'],
            'is_active' => (bool)$category['is_active'],
            'created_at' => $category['created_at']
        ];
        
        // Log request
        API::logRequest($apiKeyData['id'], '/categories/' . $categoryId, 'GET', [], $categoryData, API_SUCCESS);
        
        API::sendResponse($categoryData, API_SUCCESS);
    } else {
        // Get all categories
        $categories = getCategories();
        
        $categoriesData = [];
        foreach ($categories as $category) {
            $categoriesData[] = [
                'id' => $category['id'],
                'name' => $category['name'],
                'description' => $category['description'],
                'is_active' => (bool)$category['is_active'],
                'created_at' => $category['created_at']
            ];
        }
        
        // Log request
        API::logRequest($apiKeyData['id'], '/categories', 'GET', [], $categoriesData, API_SUCCESS);
        
        API::sendResponse(['categories' => $categoriesData], API_SUCCESS);
    }
}

/**
 * Create category
 */
function handleCreateCategory($params, $apiKeyData) {
    $requestData = getRequestData();
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'categories:create')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    // Validate required fields
    $validation = API::validateRequired($requestData, ['name']);
    if (!$validation['valid']) {
        API::sendError('Validation failed', API_ERROR_INVALID_REQUEST, $validation['errors']);
    }
    
    $db = db();
    
    // Check if category already exists
    $existing = $db->fetch("SELECT id FROM categories WHERE name = ?", [$requestData['name']]);
    if ($existing) {
        API::sendError('Category already exists', API_ERROR_INVALID_REQUEST);
    }
    
    // Create category
    $categoryId = $db->insert('categories', [
        'name' => Security::sanitize($requestData['name']),
        'description' => Security::sanitize($requestData['description'] ?? ''),
        'is_active' => $requestData['is_active'] ?? 1
    ]);
    
    if (!$categoryId) {
        API::sendError('Failed to create category', API_ERROR_SERVER);
    }
    
    // Get created category
    $category = getCategoryById($categoryId);
    $categoryData = [
        'id' => $category['id'],
        'name' => $category['name'],
        'description' => $category['description'],
        'is_active' => (bool)$category['is_active'],
        'created_at' => $category['created_at']
    ];
    
    // Log request
    API::logRequest($apiKeyData['id'], '/categories', 'POST', $requestData, $categoryData, API_CREATED);
    
    API::sendResponse($categoryData, API_CREATED, 'Category created successfully');
}

/**
 * Update category
 */
function handleUpdateCategory($categoryId, $params, $apiKeyData) {
    if (!$categoryId) {
        API::sendError('Category ID is required', API_ERROR_INVALID_REQUEST);
    }
    
    $requestData = getRequestData();
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'categories:update')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    $category = getCategoryById($categoryId);
    if (!$category) {
        API::sendError('Category not found', API_ERROR_NOT_FOUND);
    }
    
    $db = db();
    $updateData = [];
    
    if (isset($requestData['name'])) {
        $updateData['name'] = Security::sanitize($requestData['name']);
    }
    
    if (isset($requestData['description'])) {
        $updateData['description'] = Security::sanitize($requestData['description']);
    }
    
    if (isset($requestData['is_active'])) {
        $updateData['is_active'] = $requestData['is_active'];
    }
    
    if (!empty($updateData)) {
        $db->update('categories', $updateData, ['id' => $categoryId]);
    }
    
    // Get updated category
    $updatedCategory = getCategoryById($categoryId);
    $categoryData = [
        'id' => $updatedCategory['id'],
        'name' => $updatedCategory['name'],
        'description' => $updatedCategory['description'],
        'is_active' => (bool)$updatedCategory['is_active'],
        'created_at' => $updatedCategory['created_at']
    ];
    
    // Log request
    API::logRequest($apiKeyData['id'], '/categories/' . $categoryId, 'PUT', $requestData, $categoryData, API_SUCCESS);
    
    API::sendResponse($categoryData, API_SUCCESS, 'Category updated successfully');
}

/**
 * Delete category
 */
function handleDeleteCategory($categoryId, $apiKeyData) {
    if (!$categoryId) {
        API::sendError('Category ID is required', API_ERROR_INVALID_REQUEST);
    }
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'categories:delete')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    $category = getCategoryById($categoryId);
    if (!$category) {
        API::sendError('Category not found', API_ERROR_NOT_FOUND);
    }
    
    $db = db();
    
    // Check if category is used in tickets
    $ticketsCount = $db->fetch(
        "SELECT COUNT(*) as count FROM tickets WHERE category_id = ?",
        [$categoryId]
    )['count'];
    
    if ($ticketsCount > 0) {
        API::sendError('Cannot delete category with tickets', API_ERROR_INVALID_REQUEST);
    }
    
    // Delete category
    $db->delete('categories', ['id' => $categoryId]);
    
    // Log request
    API::logRequest($apiKeyData['id'], '/categories/' . $categoryId, 'DELETE', [], ['id' => $categoryId], API_SUCCESS);
    
    API::sendResponse(['id' => $categoryId], API_SUCCESS, 'Category deleted successfully');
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
