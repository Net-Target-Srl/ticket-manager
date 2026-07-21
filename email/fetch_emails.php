<?php
/**
 * Fetch Emails from IMAP
 * This script is called by cronjob
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mail.php';

// Check if this is a cronjob request
$cronKey = $_GET['cron_key'] ?? '';

if ($cronKey !== CRON_KEY) {
    header("HTTP/1.0 403 Forbidden");
    die('Accesso negato');
}

// Set execution time limit
set_time_limit(300);

// Initialize mailer
$mailer = new Mailer();

// Fetch emails
$emails = $mailer->fetchEmails();

// Process each email
$processedCount = 0;
$errorCount = 0;

foreach ($emails as $email) {
    try {
        $result = $mailer->processIncomingEmail($email);
        if ($result) {
            $processedCount++;
        } else {
            $errorCount++;
        }
    } catch (Exception $e) {
        if (DEBUG) {
            error_log("Error processing email: " . $e->getMessage());
        }
        $errorCount++;
    }
}

// Return result
echo json_encode([
    'success' => true,
    'processed' => $processedCount,
    'errors' => $errorCount,
    'total' => count($emails)
]);
