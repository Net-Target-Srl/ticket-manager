<?php
/**
 * OAuth Callback Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$provider = $_GET['provider'] ?? '';
$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';
$error = $_GET['error'] ?? '';

if ($error) {
    $errorDescription = $_GET['error_description'] ?? 'Errore sconosciuto';
    Security::redirect(SITE_URL . '/login?error=' . urlencode($errorDescription));
    exit();
}

if (empty($provider) || empty($code)) {
    Security::redirect(SITE_URL . '/login?error=' . urlencode('Parametri mancanti'));
    exit();
}

// Handle OAuth callback based on provider
switch ($provider) {
    case 'microsoft':
        $result = Auth::oauthMicrosoftCallback($code, $state);
        break;
    default:
        Security::redirect(SITE_URL . '/login?error=' . urlencode('Provider OAuth non supportato'));
        exit();
}

if ($result['success']) {
    $role = $result['user']['role_id'];
    switch ($role) {
        case 1: // admin
            Security::redirect(SITE_URL . '/admin/dashboard');
            break;
        case 2: // staff
            Security::redirect(SITE_URL . '/staff/dashboard');
            break;
        case 3: // client
            Security::redirect(SITE_URL . '/client/dashboard');
            break;
    }
    exit();
} else {
    Security::redirect(SITE_URL . '/login?error=' . urlencode($result['error']));
    exit();
}
