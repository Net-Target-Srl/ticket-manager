<?php
/**
 * Download Attachment
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/database.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

// Check authentication
if (!Auth::isLoggedIn()) {
    Security::redirect(SITE_URL . '/login');
    exit();
}

$filePath = $_GET['file'] ?? '';

if (empty($filePath)) {
    header("HTTP/1.0 400 Bad Request");
    die('File non specificato');
}

// Security check: ensure file is within uploads directory
$filePath = Security::sanitize($filePath);
$fullPath = realpath(BASE_PATH . '/' . $filePath);

if (strpos($fullPath, realpath(UPLOADS_PATH)) !== 0) {
    header("HTTP/1.0 403 Forbidden");
    die('Accesso negato');
}

// Check if file exists
if (!file_exists($fullPath)) {
    header("HTTP/1.0 404 Not Found");
    die('File non trovato');
}

// Get file info
$fileInfo = pathinfo($fullPath);
$fileName = $fileInfo['basename'];
$fileSize = filesize($fullPath);

// Check if user has permission to download this file
$db = db();
$attachment = $db->fetch("SELECT * FROM attachments WHERE file_path = ?", [$filePath]);

if (!$attachment) {
    header("HTTP/1.0 403 Forbidden");
    die('Accesso negato');
}

// Get message and ticket info
$message = $db->fetch("SELECT * FROM ticket_messages WHERE id = ?", [$attachment['ticket_message_id']]);

if (!$message) {
    header("HTTP/1.0 403 Forbidden");
    die('Accesso negato');
}

$ticket = $db->fetch("SELECT * FROM tickets WHERE id = ?", [$message['ticket_id']]);

if (!$ticket) {
    header("HTTP/1.0 403 Forbidden");
    die('Accesso negato');
}

// Check if user can access this ticket
$user = Auth::getUser();
$userId = $user['id'];
$userRole = $user['role'];

$hasAccess = false;

if ($userRole === 'admin') {
    $hasAccess = true;
} elseif ($userRole === 'staff') {
    // Check if staff can access the category
    $hasAccess = Auth::canAccessCategory($userId, $ticket['category_id']);
} elseif ($userRole === 'client') {
    // Check if client is the ticket owner
    $hasAccess = ($ticket['user_id'] === $userId);
}

if (!$hasAccess) {
    header("HTTP/1.0 403 Forbidden");
    die('Accesso negato');
}

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: ' . $attachment['mime_type']);
header('Content-Disposition: attachment; filename="' . $attachment['file_name'] . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . $fileSize);

// Clear output buffer
ob_clean();
flush();

// Read file and output
readfile($fullPath);
exit();
