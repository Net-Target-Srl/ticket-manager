<?php
/**
 * Settings Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Check authentication
if (!Auth::isLoggedIn() || !Auth::hasRole('admin')) {
    Security::redirect(SITE_URL . '/login');
    exit();
}

$user = Auth::getUser();
$siteName = getSetting('site_name', SITE_NAME);

// Get all settings
$db = db();
$settings = $db->fetchAll("SELECT * FROM settings ORDER BY `key`");

// Group settings by category
$generalSettings = [];
$emailSettings = [];
$securitySettings = [];
$recaptchaSettings = [];
$oauthSettings = [];
$ticketSettings = [];

foreach ($settings as $setting) {
    switch ($setting['key']) {
        case 'site_name':
        case 'site_email':
        case 'ticket_auto_assign':
        case 'email_notifications_enabled':
            $generalSettings[] = $setting;
            break;
        case 'smtp_host':
        case 'smtp_port':
        case 'smtp_user':
        case 'smtp_pass':
        case 'smtp_encryption':
        case 'imap_host':
        case 'imap_user':
        case 'imap_pass':
            $emailSettings[] = $setting;
            break;
        case 'recaptcha_enabled':
        case 'recaptcha_site_key':
        case 'recaptcha_secret_key':
        case 'recaptcha_version':
            $recaptchaSettings[] = $setting;
            break;
        case 'oauth_microsoft_enabled':
        case 'oauth_microsoft_client_id':
        case 'oauth_microsoft_client_secret':
        case 'oauth_microsoft_tenant_id':
            $oauthSettings[] = $setting;
            break;
        case 'max_attachment_size':
            $ticketSettings[] = $setting;
            break;
        default:
            $generalSettings[] = $setting;
    }
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $updatedSettings = [];
        
        foreach ($_POST as $key => $value) {
            if (strpos($key, 'setting_') === 0) {
                $settingKey = substr($key, 8); // Remove 'setting_' prefix
                $updatedSettings[$settingKey] = $value;
            }
        }
        
        // Update each setting
        foreach ($updatedSettings as $key => $value) {
            setSetting($key, $value);
        }
        
        $success = 'Impostazioni aggiornate con successo!';
        
        // Refresh settings
        $settings = $db->fetchAll("SELECT * FROM settings ORDER BY `key`");
    }
}

// Generate CSRF token
$csrfToken = Security::generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impostazioni | <?php echo Security::escape($siteName); ?></title>
    <link href="<?php echo SITE_URL; ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/layout/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../includes/layout/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Impostazioni</h1>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo Security::escape($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <?php echo Security::escape($success); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="update_settings" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Impostazioni Generali</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_site_name" class="form-label">Nome del sito</label>
                                        <input type="text" class="form-control" id="setting_site_name" 
                                               name="setting_site_name" 
                                               value="<?php echo Security::escape(getSetting('site_name', SITE_NAME)); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_site_email" class="form-label">Email del sito</label>
                                        <input type="email" class="form-control" id="setting_site_email" 
                                               name="setting_site_email" 
                                               value="<?php echo Security::escape(getSetting('site_email', SITE_EMAIL)); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="setting_email_notifications_enabled" 
                                               name="setting_email_notifications_enabled" 
                                               value="1" 
                                               <?php echo getSetting('email_notifications_enabled', '1') === '1' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting_email_notifications_enabled">
                                            Abilita notifiche email
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="setting_ticket_auto_assign" 
                                               name="setting_ticket_auto_assign" 
                                               value="1" 
                                               <?php echo getSetting('ticket_auto_assign', '0') === '1' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting_ticket_auto_assign">
                                            Assegna automaticamente i ticket allo staff
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Impostazioni Email (SMTP)</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_smtp_host" class="form-label">Host SMTP</label>
                                        <input type="text" class="form-control" id="setting_smtp_host" 
                                               name="setting_smtp_host" 
                                               value="<?php echo Security::escape(getSetting('smtp_host', SMTP_HOST)); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_smtp_port" class="form-label">Porta SMTP</label>
                                        <input type="number" class="form-control" id="setting_smtp_port" 
                                               name="setting_smtp_port" 
                                               value="<?php echo Security::escape(getSetting('smtp_port', SMTP_PORT)); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_smtp_user" class="form-label">Utente SMTP</label>
                                        <input type="text" class="form-control" id="setting_smtp_user" 
                                               name="setting_smtp_user" 
                                               value="<?php echo Security::escape(getSetting('smtp_user', SMTP_USER)); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_smtp_pass" class="form-label">Password SMTP</label>
                                        <input type="password" class="form-control" id="setting_smtp_pass" 
                                               name="setting_smtp_pass" 
                                               value="<?php echo Security::escape(getSetting('smtp_pass', SMTP_PASS)); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_smtp_encryption" class="form-label">Crittografia SMTP</label>
                                        <select class="form-select" id="setting_smtp_encryption" name="setting_smtp_encryption">
                                            <option value="" <?php echo getSetting('smtp_encryption', SMTP_ENCRYPTION) === '' ? 'selected' : ''; ?>>Nessuna</option>
                                            <option value="ssl" <?php echo getSetting('smtp_encryption', SMTP_ENCRYPTION) === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                            <option value="tls" <?php echo getSetting('smtp_encryption', SMTP_ENCRYPTION) === 'tls' ? 'selected' : ''; ?>>TLS</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Impostazioni Email (IMAP)</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="setting_imap_host" class="form-label">Host IMAP</label>
                                <input type="text" class="form-control" id="setting_imap_host" 
                                       name="setting_imap_host" 
                                       value="<?php echo Security::escape(getSetting('imap_host', IMAP_HOST)); ?>">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_imap_user" class="form-label">Utente IMAP</label>
                                        <input type="text" class="form-control" id="setting_imap_user" 
                                               name="setting_imap_user" 
                                               value="<?php echo Security::escape(getSetting('imap_user', IMAP_USER)); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_imap_pass" class="form-label">Password IMAP</label>
                                        <input type="password" class="form-control" id="setting_imap_pass" 
                                               name="setting_imap_pass" 
                                               value="<?php echo Security::escape(getSetting('imap_pass', IMAP_PASS)); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> 
                                Per monitorare le email, imposta un cronjob che chiama: <code><?php echo SITE_URL; ?>/email/fetch_emails.php?cron_key=<?php echo CRON_KEY; ?></code>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Impostazioni reCAPTCHA</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3 form-check">
                                        <input type="checkbox" class="form-check-input" id="setting_recaptcha_enabled" 
                                               name="setting_recaptcha_enabled" 
                                               value="1" 
                                               <?php echo getSetting('recaptcha_enabled', RECAPTCHA_ENABLED ? '1' : '0') === '1' ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="setting_recaptcha_enabled">
                                            Abilita reCAPTCHA
                                        </label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_recaptcha_version" class="form-label">Versione reCAPTCHA</label>
                                        <select class="form-select" id="setting_recaptcha_version" name="setting_recaptcha_version">
                                            <option value="v2" <?php echo getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v2' ? 'selected' : ''; ?>>v2 (Checkbox)</option>
                                            <option value="v3" <?php echo getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v3' ? 'selected' : ''; ?>>v3 (Invisibile)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_recaptcha_site_key" class="form-label">Chiave Sito reCAPTCHA</label>
                                        <input type="text" class="form-control" id="setting_recaptcha_site_key" 
                                               name="setting_recaptcha_site_key" 
                                               value="<?php echo Security::escape(getSetting('recaptcha_site_key', RECAPTCHA_SITE_KEY)); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_recaptcha_secret_key" class="form-label">Chiave Segreta reCAPTCHA</label>
                                        <input type="text" class="form-control" id="setting_recaptcha_secret_key" 
                                               name="setting_recaptcha_secret_key" 
                                               value="<?php echo Security::escape(getSetting('recaptcha_secret_key', RECAPTCHA_SECRET_KEY)); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> 
                                Ottieni le chiavi reCAPTCHA da <a href="https://www.google.com/recaptcha/admin" target="_blank">Google reCAPTCHA</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Impostazioni OAuth Microsoft</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="setting_oauth_microsoft_enabled" 
                                       name="setting_oauth_microsoft_enabled" 
                                       value="1" 
                                       <?php echo getSetting('oauth_microsoft_enabled', OAUTH_MICROSOFT_ENABLED ? '1' : '0') === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="setting_oauth_microsoft_enabled">
                                    Abilita OAuth Microsoft
                                </label>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_oauth_microsoft_client_id" class="form-label">Client ID</label>
                                        <input type="text" class="form-control" id="setting_oauth_microsoft_client_id" 
                                               name="setting_oauth_microsoft_client_id" 
                                               value="<?php echo Security::escape(getSetting('oauth_microsoft_client_id', OAUTH_MICROSOFT_CLIENT_ID)); ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_oauth_microsoft_client_secret" class="form-label">Client Secret</label>
                                        <input type="text" class="form-control" id="setting_oauth_microsoft_client_secret" 
                                               name="setting_oauth_microsoft_client_secret" 
                                               value="<?php echo Security::escape(getSetting('oauth_microsoft_client_secret', OAUTH_MICROSOFT_CLIENT_SECRET)); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="setting_oauth_microsoft_tenant_id" class="form-label">Tenant ID</label>
                                <input type="text" class="form-control" id="setting_oauth_microsoft_tenant_id" 
                                       name="setting_oauth_microsoft_tenant_id" 
                                       value="<?php echo Security::escape(getSetting('oauth_microsoft_tenant_id', OAUTH_MICROSOFT_TENANT_ID)); ?>">
                                <small class="form-text text-muted">Usa 'common' per account Microsoft personali</small>
                            </div>
                            
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> 
                                Ottieni le credenziali OAuth da <a href="https://portal.azure.com/" target="_blank">Azure Portal</a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Impostazioni Ticket</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="setting_max_attachment_size" class="form-label">Dimensione massima allegati (bytes)</label>
                                        <input type="number" class="form-control" id="setting_max_attachment_size" 
                                               name="setting_max_attachment_size" 
                                               value="<?php echo Security::escape(getSetting('max_attachment_size', MAX_ATTACHMENT_SIZE)); ?>">
                                        <small class="form-text text-muted">
                                            Attualmente: <?php echo MAX_ATTACHMENT_SIZE / 1024 / 1024; ?>MB
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Salva Impostazioni
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
</body>
</html>
