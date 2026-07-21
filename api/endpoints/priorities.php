<?php
/**
 * API Endpoint: Priorities
 */

require_once __DIR__ . '/../../../includes/api.php';
require_once __DIR__ . '/../../../includes/functions.php';

/**
 * Handle priorities requests
 */
function handlePrioritiesRequest($method, $params, $apiKeyData) {
    $priorityId = $params[0] ?? null;
    
    switch ($method) {
        case 'GET':
            handleGetPriorities($priorityId, $apiKeyData);
            break;
        default:
            API::sendError('Method not allowed', API_ERROR_INVALID_REQUEST);
            break;
    }
}

/**
 * Get priorities
 */
function handleGetPriorities($priorityId, $apiKeyData) {
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'priorities:read')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    if ($priorityId) {
        // Get single priority
        $priority = getPriorityById($priorityId);
        if (!$priority) {
            API::sendError('Priority not found', API_ERROR_NOT_FOUND);
        }
        
        $priorityData = [
            'id' => $priority['id'],
            'name' => $priority['name'],
            'level' => $priority['level'],
            'color' => $priority['color']
        ];
        
        // Log request
        API::logRequest($apiKeyData['id'], '/priorities/' . $priorityId, 'GET', [], $priorityData, API_SUCCESS);
        
        API::sendResponse($priorityData, API_SUCCESS);
    } else {
        // Get all priorities
        $priorities = getPriorities();
        
        $prioritiesData = [];
        foreach ($priorities as $priority) {
            $prioritiesData[] = [
                'id' => $priority['id'],
                'name' => $priority['name'],
                'level' => $priority['level'],
                'color' => $priority['color']
            ];
        }
        
        // Log request
        API::logRequest($apiKeyData['id'], '/priorities', 'GET', [], $prioritiesData, API_SUCCESS);
        
        API::sendResponse(['priorities' => $prioritiesData], API_SUCCESS);
    }
}
