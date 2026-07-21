<?php
/**
 * Ticket Manager - Installation Script
 * 
 * Questo script:
 * 1. Crea il database (se non esiste)
 * 2. Importa lo schema SQL
 * 3. Inserisce i dati di base
 * 4. Crea il file config.php
 * 5. Crea l'utente admin
 */

// Imposta il timeout a 5 minuti
set_time_limit(300);

// Mostra gli errori
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session for storing config between steps
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Header HTML
function showHeader($title = 'Installazione Ticket Manager') {
    echo "<html lang='it'>";
    echo "<head>";
    echo "    <meta charset='UTF-8'>";
    echo "    <meta name='viewport' content='width=device-width, initial-scale=1.0'>";
    echo "    <title>$title</title>";
    echo "    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
    echo "    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css'>";
    echo "    <style>";
    echo "        body { padding-top: 2rem; }";
    echo "        .install-step { margin-bottom: 2rem; }";
    echo "        .step-success { color: #28a745; }";
    echo "        .step-error { color: #dc3545; }";
    echo "        .step-warning { color: #ffc107; }";
    echo "        pre { background: #f8f9fa; padding: 1rem; border-radius: 0.25rem; overflow-x: auto; }";
    echo "    </style>";
    echo "</head>";
    echo "<body>";
    echo "    <div class='container'>";
    echo "        <div class='row justify-content-center'>";
    echo "            <div class='col-md-8'>";
    echo "                <div class='card'>";
    echo "                    <div class='card-header text-center'>";
    echo "                        <h2><i class='bi bi-ticket-perforated me-2'></i>Ticket Manager</h2>";
    echo "                        <p class='text-muted mb-0'>Installazione</p>";
    echo "                    </div>";
    echo "                    <div class='card-body'>";
}

// Footer HTML
function showFooter() {
    echo "                    </div>";
    echo "                </div>";
    echo "            </div>";
    echo "        </div>";
    echo "    </div>";
    echo "    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>";
    echo "</body>";
    echo "</html>";
}

// Mostra un passo
function showStep($title, $status, $message = '', $details = '') {
    $icon = '';
    $class = '';
    
    switch ($status) {
        case 'success':
            $icon = '<i class="bi bi-check-circle-fill step-success"></i>';
            $class = 'text-success';
            break;
        case 'error':
            $icon = '<i class="bi bi-x-circle-fill step-error"></i>';
            $class = 'text-danger';
            break;
        case 'warning':
            $icon = '<i class="bi bi-exclamation-triangle-fill step-warning"></i>';
            $class = 'text-warning';
            break;
        default:
            $icon = '<i class="bi bi-hourglass-split"></i>';
            $class = 'text-secondary';
    }
    
    echo "<div class='install-step'>";
    echo "    <h5 class='d-flex align-items-center $class'>";
    echo "        $icon $title";
    echo "    </h5>";
    
    if ($message) {
        echo "    <p>$message</p>";
    }
    
    if ($details) {
        echo "    <pre class='text-muted small'>$details</pre>";
    }
    
    echo "</div>";
}

// Mostra il form di configurazione
function showConfigForm($error = null, $dbConfig = []) {
    showHeader('Configurazione Database');
    
    if ($error) {
        echo "<div class='alert alert-danger'>$error</div>";
    }
    
    echo "<p>Inserisci le credenziali del database MySQL per procedere con l'installazione.</p>";
    echo "<form method='post' action='install.php'>";
    echo "    <input type='hidden' name='step' value='1'>";
    echo "    <div class='mb-3'>";
    echo "        <label for='db_host' class='form-label'>Host Database</label>";
    echo "        <input type='text' class='form-control' id='db_host' name='db_host' value='" . htmlspecialchars($dbConfig['db_host'] ?? 'localhost') . "' required>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='db_name' class='form-label'>Nome Database</label>";
    echo "        <input type='text' class='form-control' id='db_name' name='db_name' value='" . htmlspecialchars($dbConfig['db_name'] ?? 'ticket_manager') . "' required>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='db_user' class='form-label'>Utente Database</label>";
    echo "        <input type='text' class='form-control' id='db_user' name='db_user' value='" . htmlspecialchars($dbConfig['db_user'] ?? 'root') . "' required>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='db_pass' class='form-label'>Password Database</label>";
    echo "        <input type='password' class='form-control' id='db_pass' name='db_pass' value='" . htmlspecialchars($dbConfig['db_pass'] ?? '') . "'>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='db_charset' class='form-label'>Charset</label>";
    echo "        <input type='text' class='form-control' id='db_charset' name='db_charset' value='" . htmlspecialchars($dbConfig['db_charset'] ?? 'utf8mb4') . "' required>";
    echo "    </div>";
    echo "    <div class='d-grid gap-2'>";
    echo "        <button type='submit' class='btn btn-primary btn-lg'>";
    echo "            <i class='bi bi-arrow-right me-2'></i> Continua";
    echo "        </button>";
    echo "    </div>";
    echo "</form>";
    
    showFooter();
    exit();
}

// Mostra il form di configurazione sito
function showSiteConfigForm($dbConfig, $error = null, $siteConfig = []) {
    showHeader('Configurazione Sito');
    
    if ($error) {
        echo "<div class='alert alert-danger'>$error</div>";
    }
    
    echo "<p>Configura le impostazioni base del sito.</p>";
    echo "<form method='post' action='install.php'>";
    
    // Pass database config and step
    echo "<input type='hidden' name='step' value='2'>";
    foreach ($dbConfig as $key => $value) {
        echo "<input type='hidden' name='$key' value='" . htmlspecialchars($value) . "'>";
    }
    
    echo "    <div class='mb-3'>";
    echo "        <label for='site_name' class='form-label'>Nome Sito</label>";
    echo "        <input type='text' class='form-control' id='site_name' name='site_name' value='" . htmlspecialchars($siteConfig['site_name'] ?? 'Ticket Manager') . "' required>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='site_url' class='form-label'>URL Sito</label>";
    echo "        <input type='url' class='form-control' id='site_url' name='site_url' value='" . htmlspecialchars($siteConfig['site_url'] ?? 'http://localhost/ticket-manager') . "' required>";
    echo "        <small class='form-text text-muted'>URL completo senza slash finale (es: https://tuaazienda.it/ticket-manager)</small>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='site_email' class='form-label'>Email Sito</label>";
    echo "        <input type='email' class='form-control' id='site_email' name='site_email' value='" . htmlspecialchars($siteConfig['site_email'] ?? 'supporto@tuaazienda.it') . "' required>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='admin_email' class='form-label'>Email Admin</label>";
    echo "        <input type='email' class='form-control' id='admin_email' name='admin_email' value='" . htmlspecialchars($siteConfig['admin_email'] ?? 'admin@tuaazienda.it') . "' required>";
    echo "    </div>";
    echo "    <div class='mb-3'>";
    echo "        <label for='admin_password' class='form-label'>Password Admin</label>";
    echo "        <input type='password' class='form-control' id='admin_password' name='admin_password' value='" . htmlspecialchars($siteConfig['admin_password'] ?? '') . "' required>";
    echo "        <small class='form-text text-muted'>Password per l'utente amministratore</small>";
    echo "    </div>";
    echo "    <div class='d-grid gap-2'>";
    echo "        <button type='submit' class='btn btn-primary btn-lg'>";
    echo "            <i class='bi bi-arrow-right me-2'></i> Installa";
    echo "        </button>";
    echo "    </div>";
    echo "</form>";
    
    showFooter();
    exit();
}

// Mostra la pagina di completamento
function showCompletionPage($dbConfig, $siteConfig) {
    showHeader('Installazione Completata');
    
    echo "<div class='alert alert-success'>";
    echo "    <h4 class='alert-heading'><i class='bi bi-check-circle-fill me-2'></i> Installazione completata con successo!</h4>";
    echo "    <p>Il Ticket Manager è pronto per essere utilizzato.</p>";
    echo "</div>";
    
    echo "<div class='mb-4'>";
    echo "    <h5>Prossimi passi:</h5>";
    echo "    <ol>";
    echo "        <li>Accedi con le credenziali admin:</li>";
    echo "        <ul>";
    echo "            <li><strong>Email:</strong> " . htmlspecialchars($siteConfig['admin_email']);
    echo "            <li><strong>Password:</strong> ******** (quella che hai inserito)</li>";
    echo "        </ul>";
    echo "        <li>Configura le impostazioni email (SMTP/IMAP) in <strong>Impostazioni</strong></li>";
    echo "        <li>Crea utenti staff e clienti</li>";
    echo "        <li>Configura le aziende e i domini in <strong>Aziende</strong></li>";
    echo "        <li>Imposta il cronjob per il monitoraggio email:</li>";
    echo "        <pre>*/5 * * * * curl -s \"" . htmlspecialchars($siteConfig['site_url']) . "/email/fetch_emails.php?cron_key=YOUR_CRON_KEY\" >/dev/null 2>&1</pre>";
    echo "    </ol>";
    echo "</div>";
    
    echo "<div class='d-grid gap-2'>";
    echo "    <a href='" . htmlspecialchars($siteConfig['site_url']) . "/login' class='btn btn-primary btn-lg'>";
    echo "        <i class='bi bi-box-arrow-in-right me-2'></i> Vai al Login";
    echo "    </a>";
    echo "</div>";
    
    showFooter();
    exit();
}

// Esegui una query su un database specifico
function executeQuery($host, $user, $pass, $dbname, $sql) {
    try {
        $connection = new mysqli($host, $user, $pass, $dbname);
        
        if ($connection->connect_error) {
            return ['success' => false, 'error' => 'Connessione fallita: ' . $connection->connect_error];
        }
        
        $result = $connection->query($sql);
        $error = $connection->error;
        $connection->close();
        
        if ($result === false) {
            return ['success' => false, 'error' => $error];
        }
        return ['success' => true, 'result' => $result];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Crea il database
function createDatabase($host, $user, $pass, $name, $charset) {
    try {
        $connection = new mysqli($host, $user, $pass);
        
        if ($connection->connect_error) {
            return ['success' => false, 'error' => 'Connessione fallita: ' . $connection->connect_error];
        }
        
        // Crea il database
        $sql = "CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET $charset COLLATE utf8mb4_unicode_ci";
        $result = $connection->query($sql);
        
        if ($result === false) {
            $error = $connection->error;
            $connection->close();
            return ['success' => false, 'error' => "Errore nella creazione del database: $error"];
        }
        
        $connection->close();
        return ['success' => true, 'message' => "Database '$name' creato con successo."];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Importa lo schema SQL
function importSchema($host, $user, $pass, $name, $charset) {
    try {
        $connection = new mysqli($host, $user, $pass, $name);
        
        if ($connection->connect_error) {
            return ['success' => false, 'error' => 'Connessione fallita: ' . $connection->connect_error];
        }
        
        // Leggi il file SQL
        $sqlFile = __DIR__ . '/database/ticket_manager.sql';
        if (!file_exists($sqlFile)) {
            $connection->close();
            return ['success' => false, 'error' => "File SQL non trovato: $sqlFile"];
        }
        
        $sqlContent = file_get_contents($sqlFile);
        
        // Pulisci il contenuto: rimuovi commenti e USE database
        $sqlContent = preg_replace('/--.*\n/', '', $sqlContent);
        $sqlContent = preg_replace('/USE.*;/', '', $sqlContent);
        
        // Dividi le query (considerando i punti e virgola dentro gli apici)
        $queries = [];
        $currentQuery = '';
        $inString = false;
        $stringChar = '';
        
        for ($i = 0; $i < strlen($sqlContent); $i++) {
            $char = $sqlContent[$i];
            
            if ($char === "'" || $char === '"') {
                if ($inString) {
                    if ($char === $stringChar) {
                        $inString = false;
                    }
                } else {
                    $inString = true;
                    $stringChar = $char;
                }
            }
            
            if (!$inString && $char === ';') {
                $currentQuery = trim($currentQuery);
                if (!empty($currentQuery)) {
                    $queries[] = $currentQuery;
                }
                $currentQuery = '';
            } else {
                $currentQuery .= $char;
            }
        }
        
        // Esegui le query una per una
        $errors = [];
        $successCount = 0;
        
        foreach ($queries as $query) {
            if (empty($query)) {
                continue;
            }
            
            $result = $connection->query($query);
            if ($result === false) {
                $errors[] = ['query' => substr($query, 0, 100) . '...', 'error' => $connection->error];
            } else {
                $successCount++;
            }
        }
        
        $connection->close();
        
        if (!empty($errors)) {
            $errorMessages = [];
            foreach ($errors as $error) {
                $errorMessages[] = "Errore in: " . $error['query'] . " - " . $error['error'];
            }
            return [
                'success' => false,
                'error' => 'Errori durante l\'importazione:',
                'errors' => $errorMessages,
                'completed' => $successCount
            ];
        }
        
        return ['success' => true, 'message' => "Schema importato con successo ($successCount query eseguite)."];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Inserisce i dati di base
function insertDefaultData($host, $user, $pass, $name) {
    try {
        $connection = new mysqli($host, $user, $pass, $name);
        
        if ($connection->connect_error) {
            return ['success' => false, 'error' => 'Connessione fallita: ' . $connection->connect_error];
        }
        
        $errors = [];
        $inserted = [];
        
        // Check and insert roles
        $result = $connection->query("SELECT COUNT(*) as count FROM roles");
        $row = $result->fetch_assoc();
        if ($row['count'] == 0) {
            $sql = "INSERT INTO roles (id, name, description) VALUES 
                    (1, 'admin', 'Amministratore del sistema'),
                    (2, 'staff', 'Operatore del supporto'),
                    (3, 'client', 'Cliente')";
            if (!$connection->query($sql)) {
                $errors[] = "Errore inserimento ruoli: " . $connection->error;
            } else {
                $inserted[] = "Ruoli inseriti";
            }
        } else {
            $inserted[] = "Ruoli già presenti";
        }
        
        // Check and insert categories
        $result = $connection->query("SELECT COUNT(*) as count FROM categories");
        $row = $result->fetch_assoc();
        if ($row['count'] == 0) {
            $sql = "INSERT INTO categories (id, name, description) VALUES 
                    (1, 'Problema Tecnico', 'Problemi tecnici generici'),
                    (2, 'Richesta Supporto', 'Richieste di assistenza'),
                    (3, 'Bug', 'Segnalazione bug'),
                    (4, 'Nuova Funzionalità', 'Richieste di nuove funzionalità'),
                    (5, 'Altro', 'Altre richieste')";
            if (!$connection->query($sql)) {
                $errors[] = "Errore inserimento categorie: " . $connection->error;
            } else {
                $inserted[] = "Categorie inserite";
            }
        } else {
            $inserted[] = "Categorie già presenti";
        }
        
        // Check and insert priorities
        $result = $connection->query("SELECT COUNT(*) as count FROM priorities");
        $row = $result->fetch_assoc();
        if ($row['count'] == 0) {
            $sql = "INSERT INTO priorities (id, name, level, color) VALUES 
                    (1, 'Alta', 1, '#dc3545'),
                    (2, 'Media', 2, '#ffc107'),
                    (3, 'Bassa', 3, '#28a745')";
            if (!$connection->query($sql)) {
                $errors[] = "Errore inserimento priorità: " . $connection->error;
            } else {
                $inserted[] = "Priorità inserite";
            }
        } else {
            $inserted[] = "Priorità già presenti";
        }
        
        // Check and insert generic company
        $result = $connection->query("SELECT COUNT(*) as count FROM companies WHERE name = 'Generico'");
        $row = $result->fetch_assoc();
        if ($row['count'] == 0) {
            $sql = "INSERT INTO companies (id, name, description) VALUES 
                    (1, 'Generico', 'Azienda generica per clienti non associati')";
            if (!$connection->query($sql)) {
                $errors[] = "Errore inserimento azienda generica: " . $connection->error;
            } else {
                $inserted[] = "Azienda generica inserita";
            }
        } else {
            $inserted[] = "Azienda generica già presente";
        }
        
        // Check and insert settings
        $result = $connection->query("SELECT COUNT(*) as count FROM settings");
        $row = $result->fetch_assoc();
        if ($row['count'] == 0) {
            $sql = "INSERT INTO settings (key, value, description) VALUES 
                    ('site_name', 'Ticket Manager', 'Nome del sito'),
                    ('site_email', 'supporto@tuaazienda.it', 'Email di supporto'),
                    ('recaptcha_enabled', '0', 'Abilita reCAPTCHA'),
                    ('recaptcha_site_key', '', 'Chiave sito reCAPTCHA'),
                    ('recaptcha_secret_key', '', 'Chiave segreta reCAPTCHA'),
                    ('recaptcha_version', 'v3', 'Versione reCAPTCHA (v2 o v3)'),
                    ('oauth_microsoft_enabled', '0', 'Abilita OAuth Microsoft'),
                    ('oauth_microsoft_client_id', '', 'Client ID OAuth Microsoft'),
                    ('oauth_microsoft_client_secret', '', 'Client Secret OAuth Microsoft'),
                    ('oauth_microsoft_tenant_id', 'common', 'Tenant ID OAuth Microsoft'),
                    ('ticket_auto_assign', '0', 'Assegna automaticamente i ticket allo staff'),
                    ('email_notifications_enabled', '1', 'Abilita notifiche email'),
                    ('max_attachment_size', '10485760', 'Dimensione massima allegati (10MB)')";
            if (!$connection->query($sql)) {
                $errors[] = "Errore inserimento impostazioni: " . $connection->error;
            } else {
                $inserted[] = "Impostazioni inserite";
            }
        } else {
            $inserted[] = "Impostazioni già presenti";
        }
        
        $connection->close();
        
        if (!empty($errors)) {
            return [
                'success' => false,
                'error' => 'Errori durante l\'inserimento dati:',
                'errors' => $errors,
                'inserted' => $inserted
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Dati di base inseriti con successo.',
            'inserted' => $inserted
        ];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Verifica l'installazione
function verifyInstallation($host, $user, $pass, $name) {
    try {
        $connection = new mysqli($host, $user, $pass, $name);
        
        if ($connection->connect_error) {
            return ['success' => false, 'error' => 'Connessione fallita: ' . $connection->connect_error];
        }
        
        $requiredTables = [
            'roles', 'users', 'categories', 'priorities', 'tickets',
            'ticket_messages', 'attachments', 'ticket_logs', 'settings',
            'companies', 'company_domains', 'api_keys', 'api_tokens',
            'api_logs', 'api_rate_limits', 'password_reset_tokens',
            'csrf_tokens', 'remember_tokens', 'staff_categories',
            'ticket_message_reads'
        ];
        
        $missingTables = [];
        $existingTables = [];
        
        foreach ($requiredTables as $table) {
            $result = $connection->query("SHOW TABLES LIKE '$table'");
            if ($result && $result->num_rows > 0) {
                $existingTables[] = $table;
            } else {
                $missingTables[] = $table;
            }
        }
        
        $connection->close();
        
        if (!empty($missingTables)) {
            return [
                'success' => false,
                'error' => 'Tabelle mancanti:',
                'missing' => $missingTables,
                'existing' => $existingTables
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Tutte le tabelle sono state create correttamente.',
            'tables' => $existingTables
        ];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// Crea il file di configurazione
function createConfigFile($dbConfig, $siteConfig) {
    $configContent = <<<EOL
<?php
/**
 * Ticket Manager - Configuration File
 * Generated by installation script on " . date('Y-m-d H:i:s') . "
 */

// ======================
// DATABASE CONFIGURATION
// ======================
define('DB_HOST', '{$dbConfig['db_host']}');
define('DB_NAME', '{$dbConfig['db_name']}');
define('DB_USER', '{$dbConfig['db_user']}');
define('DB_PASS', '{$dbConfig['db_pass']}');
define('DB_CHARSET', '{$dbConfig['db_charset']}');

// ======================
// SITE CONFIGURATION
// ======================
define('SITE_NAME', '{$siteConfig['site_name']}');
define('SITE_URL', '{$siteConfig['site_url']}');
define('SITE_EMAIL', '{$siteConfig['site_email']}');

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
define('SMTP_HOST', '');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_ENCRYPTION', null);

// ======================
// IMAP CONFIGURATION
// ======================
define('IMAP_HOST', '');
define('IMAP_USER', '');
define('IMAP_PASS', '');
define('IMAP_EMAIL', '');

// ======================
// CRONJOB CONFIGURATION
// ======================
define('CRON_KEY', bin2hex(random_bytes(32)));

// ======================
// SECURITY CONFIGURATION
// ======================
define('SESSION_TIMEOUT', 3600);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900);

// ======================
// reCAPTCHA CONFIGURATION
// ======================
define('RECAPTCHA_ENABLED', false);
define('RECAPTCHA_SITE_KEY', '');
define('RECAPTCHA_SECRET_KEY', '');
define('RECAPTCHA_VERSION', 'v3');

// ======================
// OAUTH CONFIGURATION (Microsoft)
// ======================
define('OAUTH_MICROSOFT_ENABLED', false);
define('OAUTH_MICROSOFT_CLIENT_ID', '');
define('OAUTH_MICROSOFT_CLIENT_SECRET', '');
define('OAUTH_MICROSOFT_TENANT_ID', 'common');

// ======================
// TICKET CONFIGURATION
// ======================
define('TICKET_PREFIX', 'TKT');
define('MAX_ATTACHMENT_SIZE', 10 * 1024 * 1024);
define('ALLOWED_ATTACHMENT_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'rar']);

// ======================
// DEBUG CONFIGURATION
// ======================
define('DEBUG', false);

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
spl_autoload_register(function (\$class) {
    \$file = BASE_PATH . '/includes/classes/' . \$class . '.php';
    if (file_exists(\$file)) {
        require \$file;
    }
});
EOL;
    
    // Sostituisci i placeholder
    foreach ($dbConfig as $key => $value) {
        $configContent = str_replace('{' . $key . '}', addslashes($value), $configContent);
    }
    foreach ($siteConfig as $key => $value) {
        $configContent = str_replace('{' . $key . '}', addslashes($value), $configContent);
    }
    
    // Scrivi il file
    $configPath = __DIR__ . '/config.php';
    if (file_put_contents($configPath, $configContent)) {
        return ['success' => true, 'message' => "File di configurazione creato: $configPath"];
    }
    
    return ['success' => false, 'error' => "Impossibile scrivere il file: $configPath"];
}

// Crea l'utente admin
function createAdminUser($host, $user, $pass, $name, $adminEmail, $adminPassword) {
    try {
        $connection = new mysqli($host, $user, $pass, $name);
        
        if ($connection->connect_error) {
            return ['success' => false, 'error' => 'Connessione fallita: ' . $connection->connect_error];
        }
        
        // Hash password
        $passwordHash = password_hash($adminPassword, PASSWORD_BCRYPT);
        
        // Get admin role
        $result = $connection->query("SELECT id FROM roles WHERE name = 'admin'");
        if (!$result || $result->num_rows === 0) {
            $connection->close();
            return ['success' => false, 'error' => 'Ruolo admin non trovato.'];
        }
        
        $role = $result->fetch_assoc();
        $roleId = $role['id'];
        
        // Get generic company
        $result = $connection->query("SELECT id FROM companies WHERE name = 'Generico'");
        $companyId = null;
        if ($result && $result->num_rows > 0) {
            $company = $result->fetch_assoc();
            $companyId = $company['id'];
        }
        
        // Check if user already exists
        $stmt = $connection->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $adminEmail);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $connection->close();
            return ['success' => true, 'message' => 'Utente admin già esiste.'];
        }
        
        // Extract name parts from email
        $firstName = 'Admin';
        $lastName = '';
        
        if (strpos($adminEmail, '@') !== false) {
            $emailParts = explode('@', $adminEmail);
            $username = $emailParts[0];
            $nameParts = explode('.', $username);
            $firstName = ucfirst($nameParts[0] ?? 'Admin');
            $lastName = ucfirst($nameParts[1] ?? '');
        }
        
        // Insert user
        $stmt = $connection->prepare("INSERT INTO users (role_id, company_id, email, password, first_name, last_name, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->bind_param("iissss", $roleId, $companyId, $adminEmail, $passwordHash, $firstName, $lastName);
        
        $result = $stmt->execute();
        
        if (!$result) {
            $connection->close();
            return ['success' => false, 'error' => 'Errore nella creazione utente: ' . $connection->error];
        }
        
        $connection->close();
        return ['success' => true, 'message' => "Utente admin creato: $adminEmail"];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

// ======================
// MAIN INSTALLATION FLOW
// ======================

// Step 0: Check if already installed
if (file_exists(__DIR__ . '/config.php')) {
    showHeader('Installazione');
    echo "<div class='alert alert-warning'>";
    echo "    <h4 class='alert-heading'><i class='bi bi-exclamation-triangle-fill me-2'></i> Attenzione!</h4>";
    echo "    <p>Il file di configurazione esiste già. Se vuoi reinstallare, elimina prima il file <code>config.php</code>.</p>";
    echo "    <div class='d-grid gap-2'>";
    echo "        <a href='login.php' class='btn btn-primary'>Vai al Login</a>";
    echo "    </div>";
    echo "</div>";
    showFooter();
    exit();
}

// Get current step from POST or GET
$step = isset($_POST['step']) ? (int)$_POST['step'] : (isset($_GET['step']) ? (int)$_GET['step'] : 0);

// Step 1: Process database config
if ($step == 1) {
    showHeader('Installazione in corso...');
    
    $dbConfig = [
        'db_host' => trim($_POST['db_host'] ?? ''),
        'db_name' => trim($_POST['db_name'] ?? ''),
        'db_user' => trim($_POST['db_user'] ?? ''),
        'db_pass' => $_POST['db_pass'] ?? '',
        'db_charset' => trim($_POST['db_charset'] ?? 'utf8mb4')
    ];
    
    // Validate
    if (empty($dbConfig['db_host']) || empty($dbConfig['db_name']) || empty($dbConfig['db_user'])) {
        showConfigForm('Tutti i campi sono obbligatori.', $dbConfig);
    }
    
    // Show progress
    echo "<h4>Configurazione Database</h4>";
    
    // Create database
    showStep('Creazione database', 'default', 'Creazione del database ' . htmlspecialchars($dbConfig['db_name']) . '...');
    $result = createDatabase($dbConfig['db_host'], $dbConfig['db_user'], $dbConfig['db_pass'], $dbConfig['db_name'], $dbConfig['db_charset']);
    showStep('Creazione database', $result['success'] ? 'success' : 'error', 
             $result['success'] ? $result['message'] : $result['error']);
    
    if (!$result['success']) {
        echo "<div class='d-grid gap-2'>";
        echo "    <a href='install.php' class='btn btn-secondary'>Torna indietro</a>";
        echo "</div>";
        showFooter();
        exit();
    }
    
    // Import schema
    showStep('Importazione schema', 'default', 'Importazione dello schema SQL...');
    $result = importSchema($dbConfig['db_host'], $dbConfig['db_user'], $dbConfig['db_pass'], $dbConfig['db_name'], $dbConfig['db_charset']);
    showStep('Importazione schema', $result['success'] ? 'success' : 'error', 
             $result['success'] ? $result['message'] : ($result['error'] . '<br>' . implode('<br>', $result['errors'] ?? [])));
    
    if (!$result['success']) {
        echo "<div class='alert alert-warning'>";
        echo "    <p>Si sono verificati errori durante l'importazione. Potrebbe essere necessario eseguire manualmente alcune query.</p>";
        echo "</div>";
    }
    
    // Insert default data
    showStep('Inserimento dati di base', 'default', 'Inserimento di ruoli, categorie, priorità e impostazioni...');
    $result = insertDefaultData($dbConfig['db_host'], $dbConfig['db_user'], $dbConfig['db_pass'], $dbConfig['db_name']);
    showStep('Inserimento dati di base', $result['success'] ? 'success' : 'error', 
             $result['success'] ? $result['message'] . '<br>Dati inseriti: ' . implode(', ', $result['inserted']) : ($result['error'] . '<br>' . implode('<br>', $result['errors'] ?? [])));
    
    if (!$result['success']) {
        echo "<div class='alert alert-warning'>";
        echo "    <p>Si sono verificati errori durante l'inserimento dei dati di base.</p>";
        echo "</div>";
    }
    
    // Verify installation
    showStep('Verifica installazione', 'default', 'Verifica delle tabelle create...');
    $result = verifyInstallation($dbConfig['db_host'], $dbConfig['db_user'], $dbConfig['db_pass'], $dbConfig['db_name']);
    showStep('Verifica installazione', $result['success'] ? 'success' : 'error', 
             $result['success'] ? $result['message'] : ($result['error'] . '<br>Tabelle mancanti: ' . implode(', ', $result['missing'] ?? [])));
    
    if (!$result['success']) {
        echo "<div class='alert alert-warning'>";
        echo "    <p>Alcune tabelle mancanti. Potrebbe essere necessario eseguire manualmente alcune query.</p>";
        echo "</div>";
    }
    
    // Go to site config - PASS DB CONFIG AS HIDDEN FIELDS
    showSiteConfigForm($dbConfig);
}

// Step 2: Process site config and create admin
if ($step == 2) {
    showHeader('Installazione in corso...');
    
    // Get db config from POST
    $dbConfig = [
        'db_host' => trim($_POST['db_host'] ?? ''),
        'db_name' => trim($_POST['db_name'] ?? ''),
        'db_user' => trim($_POST['db_user'] ?? ''),
        'db_pass' => $_POST['db_pass'] ?? '',
        'db_charset' => trim($_POST['db_charset'] ?? 'utf8mb4')
    ];
    
    $siteConfig = [
        'site_name' => trim($_POST['site_name'] ?? 'Ticket Manager'),
        'site_url' => rtrim($_POST['site_url'] ?? 'http://localhost/ticket-manager', '/'),
        'site_email' => trim($_POST['site_email'] ?? 'supporto@tuaazienda.it'),
        'admin_email' => trim($_POST['admin_email'] ?? 'admin@tuaazienda.it'),
        'admin_password' => $_POST['admin_password'] ?? ''
    ];
    
    // Validate
    if (empty($siteConfig['admin_password'])) {
        showSiteConfigForm($dbConfig, 'La password admin è obbligatoria.', $siteConfig);
    }
    
    echo "<h4>Configurazione Sito</h4>";
    
    // Create config file
    showStep('Creazione file di configurazione', 'default', 'Creazione del file config.php...');
    $result = createConfigFile($dbConfig, $siteConfig);
    showStep('Creazione file di configurazione', $result['success'] ? 'success' : 'error', 
             $result['success'] ? $result['message'] : $result['error']);
    
    if (!$result['success']) {
        echo "<div class='d-grid gap-2'>";
        echo "    <a href='install.php?step=1' class='btn btn-secondary'>Torna indietro</a>";
        echo "</div>";
        showFooter();
        exit();
    }
    
    // Create admin user
    showStep('Creazione utente admin', 'default', 'Creazione dell\'utente amministratore...');
    $result = createAdminUser(
        $dbConfig['db_host'],
        $dbConfig['db_user'],
        $dbConfig['db_pass'],
        $dbConfig['db_name'],
        $siteConfig['admin_email'],
        $siteConfig['admin_password']
    );
    showStep('Creazione utente admin', $result['success'] ? 'success' : 'error', 
             $result['success'] ? $result['message'] : $result['error']);
    
    if (!$result['success']) {
        echo "<div class='alert alert-warning'>";
        echo "    <p>L'utente admin non è stato creato, ma puoi crearlo manualmente dopo il login.</p>";
        echo "</div>";
    }
    
    // Show completion page
    showCompletionPage($dbConfig, $siteConfig);
}

// Default: Show config form
showConfigForm();
