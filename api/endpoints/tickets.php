<?php
/**
 * API Endpoint: Tickets
 */

require_once __DIR__ . '/../../../includes/api.php';
require_once __DIR__ . '/../../../includes/functions.php';

/**
 * Handle tickets requests
 */
function handleTicketsRequest($method, $params, $apiKeyData) {
    $db = db();
    
    switch ($method) {
        case 'GET':
            handleGetTickets($params, $apiKeyData);
            break;
        case 'POST':
            handleCreateTicket($params, $apiKeyData);
            break;
        case 'PUT':
        case 'PATCH':
            handleUpdateTicket($params, $apiKeyData);
            break;
        case 'DELETE':
            handleDeleteTicket($params, $apiKeyData);
            break;
        default:
            API::sendError('Method not allowed', API_ERROR_INVALID_REQUEST);
            break;
    }
}

/**
 * Get tickets list
 */
function handleGetTickets($params, $apiKeyData) {
    $ticketId = $params[0] ?? null;
    $ticketNumber = $_GET['number'] ?? null;
    $userId = $_GET['user_id'] ?? null;
    $categoryId = $_GET['category_id'] ?? null;
    $status = $_GET['status'] ?? null;
    $priorityId = $_GET['priority_id'] ?? null;
    $assignedTo = $_GET['assigned_to'] ?? null;
    $limit = $_GET['limit'] ?? 20;
    $offset = $_GET['offset'] ?? 0;
    
    $db = db();
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'tickets:read')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    if ($ticketId) {
        // Get single ticket
        $ticket = getTicketById($ticketId);
        if (!$ticket) {
            API::sendError('Ticket not found', API_ERROR_NOT_FOUND);
        }
        
        // Check if user can access this ticket
        if ($apiKeyData['user_id'] && !canUserAccessTicket($apiKeyData['user_id'], $ticket)) {
            API::sendError('Access denied', API_ERROR_FORBIDDEN);
        }
        
        // Get ticket details
        $ticketData = formatTicketForApi($ticket);
        
        // Log request
        API::logRequest($apiKeyData['id'], '/tickets/' . $ticketId, 'GET', [], $ticketData, API_SUCCESS);
        
        API::sendResponse($ticketData, API_SUCCESS);
    } elseif ($ticketNumber) {
        // Get ticket by number
        $ticket = getTicketByNumber($ticketNumber);
        if (!$ticket) {
            API::sendError('Ticket not found', API_ERROR_NOT_FOUND);
        }
        
        // Check if user can access this ticket
        if ($apiKeyData['user_id'] && !canUserAccessTicket($apiKeyData['user_id'], $ticket)) {
            API::sendError('Access denied', API_ERROR_FORBIDDEN);
        }
        
        // Get ticket details
        $ticketData = formatTicketForApi($ticket);
        
        // Log request
        API::logRequest($apiKeyData['id'], '/tickets?number=' . $ticketNumber, 'GET', [], $ticketData, API_SUCCESS);
        
        API::sendResponse($ticketData, API_SUCCESS);
    } else {
        // Get tickets list
        $where = [];
        $params = [];
        
        if ($userId) {
            $where[] = "t.user_id = ?";
            $params[] = $userId;
        }
        
        if ($categoryId) {
            $where[] = "t.category_id = ?";
            $params[] = $categoryId;
        }
        
        if ($status) {
            $where[] = "t.status = ?";
            $params[] = $status;
        }
        
        if ($priorityId) {
            $where[] = "t.priority_id = ?";
            $params[] = $priorityId;
        }
        
        if ($assignedTo) {
            $where[] = "t.assigned_to = ?";
            $params[] = $assignedTo;
        }
        
        // Check if API key is limited to specific user
        if ($apiKeyData['user_id']) {
            $where[] = "t.user_id = ?";
            $params[] = $apiKeyData['user_id'];
        }
        
        $whereClause = !empty($where) ? " WHERE " . implode(' AND ', $where) : '';
        
        $sql = "SELECT t.* FROM tickets t $whereClause ORDER BY t.updated_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $tickets = $db->fetchAll($sql, $params);
        
        // Format tickets
        $ticketsData = array_map('formatTicketForApi', $tickets);
        
        // Get total count
        $countSql = "SELECT COUNT(*) as count FROM tickets t $whereClause";
        $count = $db->fetch($countSql, array_slice($params, 0, -2))['count'];
        
        $response = [
            'tickets' => $ticketsData,
            'pagination' => [
                'total' => $count,
                'limit' => $limit,
                'offset' => $offset
            ]
        ];
        
        // Log request
        API::logRequest($apiKeyData['id'], '/tickets', 'GET', [], $response, API_SUCCESS);
        
        API::sendResponse($response, API_SUCCESS);
    }
}

/**
 * Create new ticket
 */
function handleCreateTicket($params, $apiKeyData) {
    $requestData = getRequestData();
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'tickets:create')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    // Validate required fields
    $validation = API::validateRequired($requestData, ['subject', 'message']);
    if (!$validation['valid']) {
        API::sendError('Validation failed', API_ERROR_INVALID_REQUEST, $validation['errors']);
    }
    
    $db = db();
    
    // Get user ID (if API key is user-specific)
    $userId = $apiKeyData['user_id'];
    
    // If no user ID, check if email is provided
    if (!$userId && !empty($requestData['email'])) {
        $user = getUserByEmail($requestData['email']);
        $userId = $user ? $user['id'] : null;
    }
    
    if (!$userId) {
        API::sendError('User not found', API_ERROR_INVALID_REQUEST);
    }
    
    // Get category
    $categoryId = $requestData['category_id'] ?? 1;
    $category = getCategoryById($categoryId);
    if (!$category) {
        $category = getCategories()[0];
        $categoryId = $category['id'];
    }
    
    // Get priority
    $priorityId = $requestData['priority_id'] ?? 3;
    $priority = getPriorityById($priorityId);
    if (!$priority) {
        $priority = getPriorities()[2]; // Default to low
        $priorityId = $priority['id'];
    }
    
    // Generate ticket number
    $ticketNumber = generateTicketNumber();
    
    // Insert ticket
    $ticketId = $db->insert('tickets', [
        'ticket_number' => $ticketNumber,
        'user_id' => $userId,
        'category_id' => $categoryId,
        'priority_id' => $priorityId,
        'subject' => Security::sanitize($requestData['subject']),
        'status' => 'open',
        'source' => 'api'
    ]);
    
    if (!$ticketId) {
        API::sendError('Failed to create ticket', API_ERROR_SERVER);
    }
    
    // Insert message
    $messageId = $db->insert('ticket_messages', [
        'ticket_id' => $ticketId,
        'user_id' => $userId,
        'message' => Security::sanitize($requestData['message'])
    ]);
    
    // Handle attachments
    if (!empty($requestData['attachments']) && is_array($requestData['attachments'])) {
        foreach ($requestData['attachments'] as $attachment) {
            // In a real implementation, you would save the file
            // For now, we'll just store the metadata
            if (isset($attachment['url']) && isset($attachment['name'])) {
                $db->insert('attachments', [
                    'ticket_message_id' => $messageId,
                    'file_name' => Security::sanitize($attachment['name']),
                    'file_path' => Security::sanitize($attachment['url']),
                    'file_size' => $attachment['size'] ?? 0,
                    'mime_type' => $attachment['mime_type'] ?? 'application/octet-stream'
                ]);
            }
        }
    }
    
    // Get created ticket
    $ticket = getTicketById($ticketId);
    $ticketData = formatTicketForApi($ticket);
    
    // Add log
    addTicketLog($ticketId, 'open', null, 'Ticket created via API');
    
    // Log request
    API::logRequest($apiKeyData['id'], '/tickets', 'POST', $requestData, $ticketData, API_CREATED);
    
    API::sendResponse($ticketData, API_CREATED, 'Ticket created successfully');
}

/**
 * Update ticket
 */
function handleUpdateTicket($params, $apiKeyData) {
    $ticketId = $params[0] ?? null;
    $requestData = getRequestData();
    
    if (!$ticketId) {
        API::sendError('Ticket ID is required', API_ERROR_INVALID_REQUEST);
    }
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'tickets:update')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    $ticket = getTicketById($ticketId);
    if (!$ticket) {
        API::sendError('Ticket not found', API_ERROR_NOT_FOUND);
    }
    
    // Check if user can access this ticket
    if ($apiKeyData['user_id'] && !canUserAccessTicket($apiKeyData['user_id'], $ticket)) {
        API::sendError('Access denied', API_ERROR_FORBIDDEN);
    }
    
    $db = db();
    $updateData = [];
    
    // Check which fields can be updated
    $allowedFields = ['category_id', 'priority_id', 'status', 'assigned_to'];
    
    foreach ($allowedFields as $field) {
        if (isset($requestData[$field])) {
            $updateData[$field] = $requestData[$field];
        }
    }
    
    // Add message if provided
    if (!empty($requestData['message'])) {
        $messageId = $db->insert('ticket_messages', [
            'ticket_id' => $ticketId,
            'user_id' => $apiKeyData['user_id'],
            'message' => Security::sanitize($requestData['message'])
        ]);
        
        // Handle attachments
        if (!empty($requestData['attachments']) && is_array($requestData['attachments'])) {
            foreach ($requestData['attachments'] as $attachment) {
                if (isset($attachment['url']) && isset($attachment['name'])) {
                    $db->insert('attachments', [
                        'ticket_message_id' => $messageId,
                        'file_name' => Security::sanitize($attachment['name']),
                        'file_path' => Security::sanitize($attachment['url']),
                        'file_size' => $attachment['size'] ?? 0,
                        'mime_type' => $attachment['mime_type'] ?? 'application/octet-stream'
                    ]);
                }
            }
        }
        
        // Add log
        addTicketLog($ticketId, 'reply', null, 'Message added via API');
    }
    
    if (!empty($updateData)) {
        $updateData['updated_at'] = date('Y-m-d H:i:s');
        $db->update('tickets', $updateData, ['id' => $ticketId]);
        
        // Add log for status change
        if (isset($updateData['status'])) {
            addTicketLog($ticketId, 'status_change', $ticket['status'], $updateData['status']);
        }
        
        // Add log for assignment change
        if (isset($updateData['assigned_to'])) {
            $oldAssigned = $ticket['assigned_to'] ? getUserById($ticket['assigned_to']) : null;
            $newAssigned = $updateData['assigned_to'] ? getUserById($updateData['assigned_to']) : null;
            addTicketLog($ticketId, 'assign', 
                $oldAssigned ? $oldAssigned['first_name'] . ' ' . $oldAssigned['last_name'] : 'Unassigned',
                $newAssigned ? $newAssigned['first_name'] . ' ' . $newAssigned['last_name'] : 'Unassigned'
            );
        }
    }
    
    // Get updated ticket
    $updatedTicket = getTicketById($ticketId);
    $ticketData = formatTicketForApi($updatedTicket);
    
    // Log request
    API::logRequest($apiKeyData['id'], '/tickets/' . $ticketId, 'PUT', $requestData, $ticketData, API_SUCCESS);
    
    API::sendResponse($ticketData, API_SUCCESS, 'Ticket updated successfully');
}

/**
 * Delete ticket
 */
function handleDeleteTicket($params, $apiKeyData) {
    $ticketId = $params[0] ?? null;
    
    if (!$ticketId) {
        API::sendError('Ticket ID is required', API_ERROR_INVALID_REQUEST);
    }
    
    // Check permissions
    if (!API::checkPermission($apiKeyData, 'tickets:delete')) {
        API::sendError('Permission denied', API_ERROR_FORBIDDEN);
    }
    
    $ticket = getTicketById($ticketId);
    if (!$ticket) {
        API::sendError('Ticket not found', API_ERROR_NOT_FOUND);
    }
    
    // Check if user can access this ticket
    if ($apiKeyData['user_id'] && !canUserAccessTicket($apiKeyData['user_id'], $ticket)) {
        API::sendError('Access denied', API_ERROR_FORBIDDEN);
    }
    
    $db = db();
    
    // Soft delete (mark as closed)
    $db->update('tickets', ['status' => 'closed'], ['id' => $ticketId]);
    
    // Add log
    addTicketLog($ticketId, 'close', null, 'Ticket closed via API');
    
    // Log request
    API::logRequest($apiKeyData['id'], '/tickets/' . $ticketId, 'DELETE', [], ['id' => $ticketId], API_SUCCESS);
    
    API::sendResponse(['id' => $ticketId], API_SUCCESS, 'Ticket closed successfully');
}

/**
 * Check if user can access ticket
 */
function canUserAccessTicket($userId, $ticket) {
    // Admin can access all tickets
    $user = getUserById($userId);
    if ($user && $user['role_id'] == 1) {
        return true;
    }
    
    // Staff can access tickets in their categories
    if ($user && $user['role_id'] == 2) {
        return canStaffAccessCategory($userId, $ticket['category_id']);
    }
    
    // Client can only access their own tickets
    if ($user && $user['role_id'] == 3) {
        return $ticket['user_id'] == $userId;
    }
    
    return false;
}

/**
 * Format ticket for API response
 */
function formatTicketForApi($ticket) {
    $db = db();
    
    // Get user
    $user = getUserById($ticket['user_id']);
    
    // Get category
    $category = getCategoryById($ticket['category_id']);
    
    // Get priority
    $priority = getPriorityById($ticket['priority_id']);
    
    // Get assigned user
    $assignedUser = null;
    if ($ticket['assigned_to']) {
        $assignedUser = getUserById($ticket['assigned_to']);
    }
    
    // Get messages
    $messages = getTicketMessages($ticket['id']);
    $messagesData = [];
    foreach ($messages as $message) {
        $messagesData[] = [
            'id' => $message['id'],
            'message' => $message['message'],
            'user_id' => $message['user_id'],
            'email_from' => $message['email_from'],
            'is_internal' => (bool)$message['is_internal'],
            'created_at' => $message['created_at'],
            'attachments' => formatAttachmentsForApi($message['id'])
        ];
    }
    
    // Get logs
    $logs = getTicketLogs($ticket['id']);
    $logsData = [];
    foreach ($logs as $log) {
        $logsData[] = [
            'id' => $log['id'],
            'user_id' => $log['user_id'],
            'action' => $log['action'],
            'old_value' => $log['old_value'],
            'new_value' => $log['new_value'],
            'ip_address' => $log['ip_address'],
            'created_at' => $log['created_at']
        ];
    }
    
    return [
        'id' => $ticket['id'],
        'ticket_number' => $ticket['ticket_number'],
        'subject' => $ticket['subject'],
        'status' => $ticket['status'],
        'source' => $ticket['source'],
        'user' => $user ? [
            'id' => $user['id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email']
        ] : null,
        'category' => $category ? [
            'id' => $category['id'],
            'name' => $category['name'],
            'description' => $category['description']
        ] : null,
        'priority' => $priority ? [
            'id' => $priority['id'],
            'name' => $priority['name'],
            'level' => $priority['level'],
            'color' => $priority['color']
        ] : null,
        'assigned_to' => $assignedUser ? [
            'id' => $assignedUser['id'],
            'first_name' => $assignedUser['first_name'],
            'last_name' => $assignedUser['last_name'],
            'email' => $assignedUser['email']
        ] : null,
        'messages' => $messagesData,
        'logs' => $logsData,
        'created_at' => $ticket['created_at'],
        'updated_at' => $ticket['updated_at']
    ];
}

/**
 * Format attachments for API response
 */
function formatAttachmentsForApi($messageId) {
    $attachments = getMessageAttachments($messageId);
    $attachmentsData = [];
    
    foreach ($attachments as $attachment) {
        $attachmentsData[] = [
            'id' => $attachment['id'],
            'file_name' => $attachment['file_name'],
            'file_path' => $attachment['file_path'],
            'file_size' => $attachment['file_size'],
            'mime_type' => $attachment['mime_type'],
            'download_url' => SITE_URL . '/download.php?file=' . urlencode($attachment['file_path'])
        ];
    }
    
    return $attachmentsData;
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
