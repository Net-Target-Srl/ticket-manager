<?php
/**
 * Ticket Manager - Configuration File
 * Copy this file to config.php and update the values
 */

// ======================
// DATABASE CONFIGURATION
// ======================
define('DB_HOST', 'localhost');
define('DB_NAME', 'ticket_manager');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ======================
// SITE CONFIGURATION
// ======================
define('SITE_NAME', 'Ticket Manager');
define('SITE_URL', 'http://localhost/ticket-manager'); // No trailing slash
define('SITE_EMAIL', 'supporto@tuaazienda.it');

// ======================
// PATH CONFIGURATION
// ======================
define('BASE_PATH', __DIR__);
define('ASSETS_PATH', BASE_PATH . '/assets');
define('UPLOADS_PATH', BASE_PATH . '/uploads');
define('ATTACHMENTS_PATH', UPLOADS_PATH . '/attachments');

// ======================
// EMAIL CONFIGURATION (SMTP)
// ======================
define('SMTP_HOST', 'smtp.tuaazienda.it');
define('SMTP_PORT', 587);
define('SMTP_USER', 'supporto@tuaazienda.it');
define('SMTP_PASS', 'tua_password');
define('SMTP_ENCRYPTION', 'tls'); // ssl, tls, or null

// ======================
// IMAP CONFIGURATION
// ======================
define('IMAP_HOST', '{imap.tuaazienda.it:993/imap/ssl}INBOX');
define('IMAP_USER', 'supporto@tuaazienda.it');
define('IMAP_PASS', 'tua_password');
define('IMAP_EMAIL', 'supporto@tuaazienda.it'); // Email to monitor

// ======================
// CRONJOB CONFIGURATION
// ======================
define('CRON_KEY', 'your_very_secure_cron_key_here'); // Change this!

// ======================
// SECURITY CONFIGURATION
// ======================
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes in seconds

// ======================
// reCAPTCHA CONFIGURATION
// ======================
define('RECAPTCHA_ENABLED', false);
define('RECAPTCHA_SITE_KEY', 'your_recaptcha_site_key');
define('RECAPTCHA_SECRET_KEY', 'your_recaptcha_secret_key');
define('RECAPTCHA_VERSION', 'v3'); // v2 or v3

// ======================
// OAUTH CONFIGURATION (Microsoft)
// ======================
define('OAUTH_MICROSOFT_ENABLED', false);
define('OAUTH_MICROSOFT_CLIENT_ID', 'your_client_id');
define('OAUTH_MICROSOFT_CLIENT_SECRET', 'your_client_secret');
define('OAUTH_MICROSOFT_TENANT_ID', 'your_tenant_id'); // e.g., 'common' or your tenant ID

// ======================
// TICKET CONFIGURATION
// ======================
define('TICKET_PREFIX', 'TKT');
define('MAX_ATTACHMENT_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_ATTACHMENT_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'rar']);

// ======================
// DEBUG CONFIGURATION
// ======================
define('DEBUG', true);

// ======================
// ERROR REPORTING
// ======================
if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', BASE_PATH . '/error.log');
}

// ======================
// AUToload Classes
// ======================
spl_autoload_register(function ($class) {
    $file = BASE_PATH . '/includes/classes/' . $class . '.php';
    if (file_exists($file)) {
        require $file;
    }
});
