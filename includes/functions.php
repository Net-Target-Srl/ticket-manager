<?php
/**
 * General Helper Functions
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/companies.php';

/**
 * Get setting value from database
 */
function getSetting($key, $default = null) {
    $db = db();
    $setting = $db->fetch("SELECT value FROM settings WHERE `key` = ?", [$key]);
    return $setting ? $setting['value'] : $default;
}

/**
 * Set setting value in database
 */
function setSetting($key, $value) {
    $db = db();
    $existing = $db->fetch("SELECT id FROM settings WHERE `key` = ?", [$key]);
    
    if ($existing) {
        $db->update('settings', ['value' => $value], ['key' => $key]);
    } else {
        $db->insert('settings', ['key' => $key, 'value' => $value]);
    }
    return true;
}

/**
 * Generate ticket number
 */
function generateTicketNumber() {
    $prefix = TICKET_PREFIX;
    $year = date('Y');
    
    $db = db();
    $count = $db->fetch("SELECT COUNT(*) as count FROM tickets WHERE YEAR(created_at) = ?", [$year]);
    $nextNumber = $count['count'] + 1;
    
    return sprintf('%s-%s-%04d', $prefix, $year, $nextNumber);
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    $db = db();
    return $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
}

/**
 * Get user by email
 */
function getUserByEmail($email) {
    $db = db();
    return $db->fetch("SELECT * FROM users WHERE email = ?", [$email]);
}

/**
 * Get all categories
 */
function getCategories() {
    $db = db();
    return $db->fetchAll("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
}

/**
 * Get category by ID
 */
function getCategoryById($categoryId) {
    $db = db();
    return $db->fetch("SELECT * FROM categories WHERE id = ?", [$categoryId]);
}

/**
 * Get all priorities
 */
function getPriorities() {
    $db = db();
    return $db->fetchAll("SELECT * FROM priorities ORDER BY level");
}

/**
 * Get priority by ID
 */
function getPriorityById($priorityId) {
    $db = db();
    return $db->fetch("SELECT * FROM priorities WHERE id = ?", [$priorityId]);
}

/**
 * Get all roles
 */
function getRoles() {
    $db = db();
    return $db->fetchAll("SELECT * FROM roles ORDER BY id");
}

/**
 * Get role by ID
 */
function getRoleById($roleId) {
    $db = db();
    return $db->fetch("SELECT * FROM roles WHERE id = ?", [$roleId]);
}

/**
 * Get staff categories for a user
 */
function getStaffCategories($userId) {
    $db = db();
    return $db->fetchAll(
        "SELECT c.* FROM staff_categories sc JOIN categories c ON sc.category_id = c.id WHERE sc.user_id = ?",
        [$userId]
    );
}

/**
 * Check if staff can access a category
 */
function canStaffAccessCategory($userId, $categoryId) {
    $db = db();
    $count = $db->fetch(
        "SELECT COUNT(*) as count FROM staff_categories WHERE user_id = ? AND category_id = ?",
        [$userId, $categoryId]
    );
    return $count['count'] > 0;
}

/**
 * Get tickets for client
 */
function getClientTickets($userId, $limit = null, $offset = 0) {
    $db = db();
    $sql = "SELECT t.* FROM tickets t WHERE t.user_id = ? ORDER BY t.updated_at DESC";
    $params = [$userId];
    
    if ($limit !== null) {
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
    }
    
    return $db->fetchAll($sql, $params);
}

/**
 * Get tickets for staff (filtered by category if needed)
 */
function getStaffTickets($userId, $categoryId = null, $status = null, $priority = null, $limit = null, $offset = 0) {
    $db = db();
    $sql = "SELECT t.* FROM tickets t ";
    $params = [];
    $where = [];
    
    // Check if staff has category restrictions
    $isAdmin = Security::hasRole('admin');
    if (!$isAdmin) {
        $staffCategories = getStaffCategories($userId);
        if (!empty($staffCategories)) {
            $categoryIds = array_column($staffCategories, 'id');
            $where[] = "t.category_id IN (" . implode(',', array_fill(0, count($categoryIds), '?')) . ")";
            $params = array_merge($params, $categoryIds);
        }
    }
    
    // Filter by category
    if ($categoryId !== null) {
        $where[] = "t.category_id = ?";
        $params[] = $categoryId;
    }
    
    // Filter by status
    if ($status !== null) {
        $where[] = "t.status = ?";
        $params[] = $status;
    }
    
    // Filter by priority
    if ($priority !== null) {
        $where[] = "t.priority_id = ?";
        $params[] = $priority;
    }
    
    if (!empty($where)) {
        $sql .= " WHERE " . implode(' AND ', $where);
    }
    
    $sql .= " ORDER BY 
        CASE t.priority_id 
            WHEN 1 THEN 1 
            WHEN 2 THEN 2 
            WHEN 3 THEN 3 
        END, 
        t.updated_at DESC";
    
    if ($limit !== null) {
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
    }
    
    return $db->fetchAll($sql, $params);
}

/**
 * Get ticket by ID
 */
function getTicketById($ticketId) {
    $db = db();
    return $db->fetch("SELECT * FROM tickets WHERE id = ?", [$ticketId]);
}

/**
 * Get ticket by number
 */
function getTicketByNumber($ticketNumber) {
    $db = db();
    return $db->fetch("SELECT * FROM tickets WHERE ticket_number = ?", [$ticketNumber]);
}

/**
 * Get messages for a ticket
 */
function getTicketMessages($ticketId) {
    $db = db();
    return $db->fetchAll(
        "SELECT tm.*, u.first_name, u.last_name, u.email as user_email 
         FROM ticket_messages tm 
         LEFT JOIN users u ON tm.user_id = u.id 
         WHERE tm.ticket_id = ? 
         ORDER BY tm.created_at ASC",
        [$ticketId]
    );
}

/**
 * Get attachments for a message
 */
function getMessageAttachments($messageId) {
    $db = db();
    return $db->fetchAll("SELECT * FROM attachments WHERE ticket_message_id = ?", [$messageId]);
}

/**
 * Get ticket logs
 */
function getTicketLogs($ticketId) {
    $db = db();
    return $db->fetchAll(
        "SELECT tl.*, u.first_name, u.last_name, u.email as user_email 
         FROM ticket_logs tl 
         LEFT JOIN users u ON tl.user_id = u.id 
         WHERE tl.ticket_id = ? 
         ORDER BY tl.created_at DESC",
        [$ticketId]
    );
}

/**
 * Add ticket log
 */
function addTicketLog($ticketId, $action, $oldValue = null, $newValue = null, $userId = null) {
    $db = db();
    
    if ($userId === null && Security::isLoggedIn()) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'];
    }
    
    // Prepare data for insert
    $data = [
        'user_id' => $userId,
        'action' => $action,
        'old_value' => $oldValue,
        'new_value' => $newValue,
        'ip_address' => Security::getClientIP()
    ];
    
    // Only add ticket_id if it's not null
    if ($ticketId !== null) {
        $data['ticket_id'] = $ticketId;
    }
    
    $db->insert('ticket_logs', $data);
}

/**
 * Get unread ticket count for staff
 */
function getUnreadTicketCount($userId) {
    $db = db();
    
    // Check if staff has category restrictions
    $isAdmin = Security::hasRole('admin');
    $where = [];
    $params = [];
    
    if (!$isAdmin) {
        $staffCategories = getStaffCategories($userId);
        if (!empty($staffCategories)) {
            $categoryIds = array_column($staffCategories, 'id');
            $where[] = "t.category_id IN (" . implode(',', array_fill(0, count($categoryIds), '?')) . ")";
            $params = array_merge($params, $categoryIds);
        }
    }
    
    $where[] = "t.status IN ('open', 'pending')";
    $where[] = "(t.assigned_to = ? OR t.assigned_to IS NULL)";
    $params[] = $userId;
    
    $sql = "SELECT COUNT(*) as count FROM tickets t WHERE " . implode(' AND ', $where);
    $result = $db->fetch($sql, $params);
    
    return $result ? $result['count'] : 0;
}

/**
 * Format date for display
 */
function formatDate($dateString, $format = 'd/m/Y H:i') {
    if (empty($dateString)) {
        return '';
    }
    
    $date = new DateTime($dateString);
    return $date->format($format);
}

/**
 * Format file size
 */
function formatFileSize($bytes) {
    if ($bytes >= 1073741824) {
        return round($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return round($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

/**
 * Truncate text
 */
function truncate($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

/**
 * Get status badge class for Bootstrap
 */
function getStatusBadgeClass($status) {
    switch ($status) {
        case 'open':
            return 'bg-danger';
        case 'pending':
            return 'bg-warning';
        case 'resolved':
            return 'bg-info';
        case 'closed':
            return 'bg-secondary';
        default:
            return 'bg-primary';
    }
}

/**
 * Get priority badge class for Bootstrap
 */
function getPriorityBadgeClass($priorityId) {
    switch ($priorityId) {
        case 1: // Alta
            return 'bg-danger';
        case 2: // Media
            return 'bg-warning';
        case 3: // Bassa
            return 'bg-success';
        default:
            return 'bg-primary';
    }
}

/**
 * Send email notification
 */
function sendEmailNotification($to, $subject, $message, $attachments = []) {
    require_once __DIR__ . '/mail.php';
    
    $mail = new Mailer();
    $siteName = getSetting('site_name', SITE_NAME);
    $siteEmail = getSetting('site_email', SITE_EMAIL);
    
    return $mail->send($to, $subject, $message, $siteName, $siteEmail, $attachments);
}

/**
 * Get gravatar URL for user
 */
function getGravatarUrl($email, $size = 40) {
    $email = md5(strtolower(trim($email)));
    return "https://www.gravatar.com/avatar/$email?s=$size&d=mp";
}

/**
 * Check if reCAPTCHA is enabled and verify
 */
function verifyRecaptcha($response) {
    if (!RECAPTCHA_ENABLED) {
        return true;
    }
    
    $recaptchaVersion = getSetting('recaptcha_version', RECAPTCHA_VERSION);
    $secretKey = getSetting('recaptcha_secret_key', RECAPTCHA_SECRET_KEY);
    
    if (empty($secretKey)) {
        return true; // Skip if not configured
    }
    
    if ($recaptchaVersion === 'v2') {
        $url = 'https://www.google.com/recaptcha/api/siteverify';
        $data = [
            'secret' => $secretKey,
            'response' => $response
        ];
    } else { // v3
        $url = 'https://www.google.com/recaptcha/api/siteverify';
        $data = [
            'secret' => $secretKey,
            'response' => $response
        ];
    }
    
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    $json = json_decode($result, true);
    
    if ($recaptchaVersion === 'v3') {
        return isset($json['success']) && $json['success'] && ($json['score'] ?? 0) >= 0.5;
    }
    
    return isset($json['success']) && $json['success'];
}
