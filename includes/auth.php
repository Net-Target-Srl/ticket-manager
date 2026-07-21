<?php
/**
 * Authentication System
 * Custom + OAuth Microsoft
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/functions.php';

class Auth {
    
    /**
     * Login user with email and password
     */
    public static function login($email, $password, $remember = false) {
        $db = db();
        
        // Validate input
        $email = Security::sanitize($email);
        
        // Check rate limiting
        if (!Security::checkRateLimit('login_' . $email, MAX_LOGIN_ATTEMPTS, LOGIN_LOCKOUT_TIME)) {
            return ['success' => false, 'error' => 'Troppe tentativi di accesso. Riprova tra qualche minuto.'];
        }
        
        // Get user
        $user = $db->fetch("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email]);
        
        if (!$user) {
            return ['success' => false, 'error' => 'Credenziali non valide.'];
        }
        
        // Check if account is locked
        if ($user['login_locked_until'] && strtotime($user['login_locked_until']) > time()) {
            return ['success' => false, 'error' => 'Account temporaneamente bloccato. Riprova tra qualche minuto.'];
        }
        
        // Check password
        if (!empty($user['password'])) {
            if (!Security::verifyPassword($password, $user['password'])) {
                // Increment login attempts
                $db->update('users', [
                    'login_attempts' => $user['login_attempts'] + 1,
                    'login_locked_until' => ($user['login_attempts'] + 1 >= MAX_LOGIN_ATTEMPTS) 
                        ? date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_TIME) 
                        : null
                ], ['id' => $user['id']]);
                
                return ['success' => false, 'error' => 'Credenziali non valide.'];
            }
        } else {
            // User has no password (OAuth only)
            return ['success' => false, 'error' => 'Utente registrato solo con OAuth. Usa il login OAuth.'];
        }
        
        // Reset login attempts
        $db->update('users', [
            'login_attempts' => 0,
            'login_locked_until' => null,
            'last_login' => date('Y-m-d H:i:s')
        ], ['id' => $user['id']]);
        
        // Start session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Regenerate session ID
        session_regenerate_id(true);
        
        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = getRoleById($user['role_id'])['name'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        
        // Set remember me cookie
        if ($remember) {
            $token = Security::randomString(64);
            $expiry = time() + (30 * 24 * 60 * 60); // 30 days
            
            setcookie(
                'remember_me',
                $token,
                $expiry,
                '/',
                '',
                true,
                true
            );
            
            $db->insert('remember_tokens', [
                'user_id' => $user['id'],
                'token' => $token,
                'expires_at' => date('Y-m-d H:i:s', $expiry)
            ]);
        }
        
        // Add login log
        addTicketLog(null, 'login', null, 'Utente ' . $user['email'] . ' ha effettuato il login');
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $db = db();
        
        // Delete remember me token
        if (isset($_COOKIE['remember_me'])) {
            $db->delete('remember_tokens', ['token' => $_COOKIE['remember_me']]);
            setcookie('remember_me', '', time() - 3600, '/');
        }
        
        // Delete CSRF tokens
        if (isset($_SESSION['user_id'])) {
            $db->delete('csrf_tokens', ['user_id' => $_SESSION['user_id']]);
        }
        
        // Add logout log
        if (isset($_SESSION['user_id'])) {
            $userId = $_SESSION['user_id'];
            addTicketLog(null, 'logout', null, 'Utente ID ' . $userId . ' ha effettuato il logout');
        }
        
        // Destroy session
        session_unset();
        session_destroy();
        
        return true;
    }
    
    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        return Security::isLoggedIn();
    }
    
    /**
     * Check if user has a specific role
     */
    public static function hasRole($role) {
        return Security::hasRole($role);
    }
    
    /**
     * Get current user
     */
    public static function getUser() {
        if (!self::isLoggedIn()) {
            return null;
        }
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return getUserById($_SESSION['user_id']);
    }
    
    /**
     * Register new user
     */
    public static function register($data) {
        $db = db();
        
        // Validate input
        $data = Security::sanitize($data);
        
        // Check if email already exists
        $existingUser = $db->fetch("SELECT id FROM users WHERE email = ?", [$data['email']]);
        if ($existingUser) {
            return ['success' => false, 'error' => 'Email già registrata.'];
        }
        
        // Check reCAPTCHA
        if (RECAPTCHA_ENABLED && !verifyRecaptcha($data['recaptcha_response'] ?? '')) {
            return ['success' => false, 'error' => 'Verifica reCAPTCHA fallita.'];
        }
        
        // Hash password
        $data['password'] = Security::hashPassword($data['password']);
        
        // Set default role (client)
        $clientRole = $db->fetch("SELECT id FROM roles WHERE name = 'client'");
        $data['role_id'] = $clientRole['id'];
        
        // Insert user
        $userId = $db->insert('users', [
            'role_id' => $data['role_id'],
            'email' => $data['email'],
            'password' => $data['password'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'is_active' => 1
        ]);
        
        if (!$userId) {
            return ['success' => false, 'error' => 'Errore nella registrazione.'];
        }
        
        // Auto-login after registration
        $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * OAuth Microsoft Login
     */
    public static function oauthMicrosoftLogin() {
        if (!OAUTH_MICROSOFT_ENABLED) {
            return ['success' => false, 'error' => 'OAuth Microsoft non abilitato.'];
        }
        
        $clientId = getSetting('oauth_microsoft_client_id', OAUTH_MICROSOFT_CLIENT_ID);
        $tenantId = getSetting('oauth_microsoft_tenant_id', OAUTH_MICROSOFT_TENANT_ID);
        $redirectUri = SITE_URL . '/auth/oauth_callback.php';
        
        $authUrl = "https://login.microsoftonline.com/$tenantId/oauth2/v2.0/authorize";
        $state = Security::randomString(32);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['oauth_state'] = $state;
        $_SESSION['oauth_provider'] = 'microsoft';
        
        $params = [
            'client_id' => $clientId,
            'response_type' => 'code',
            'redirect_uri' => $redirectUri,
            'scope' => 'openid profile email',
            'state' => $state
        ];
        
        $url = $authUrl . '?' . http_build_query($params);
        
        return ['success' => true, 'url' => $url];
    }
    
    /**
     * OAuth Microsoft Callback
     */
    public static function oauthMicrosoftCallback($code, $state) {
        if (!OAUTH_MICROSOFT_ENABLED) {
            return ['success' => false, 'error' => 'OAuth Microsoft non abilitato.'];
        }
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Verify state
        if (!isset($_SESSION['oauth_state']) || !hash_equals($_SESSION['oauth_state'], $state)) {
            return ['success' => false, 'error' => 'Stato OAuth non valido.'];
        }
        
        $clientId = getSetting('oauth_microsoft_client_id', OAUTH_MICROSOFT_CLIENT_ID);
        $clientSecret = getSetting('oauth_microsoft_client_secret', OAUTH_MICROSOFT_CLIENT_SECRET);
        $tenantId = getSetting('oauth_microsoft_tenant_id', OAUTH_MICROSOFT_TENANT_ID);
        $redirectUri = SITE_URL . '/auth/oauth_callback.php';
        
        // Get access token
        $tokenUrl = "https://login.microsoftonline.com/$tenantId/oauth2/v2.0/token";
        $tokenData = [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code'
        ];
        
        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($tokenData)
            ]
        ];
        
        $context = stream_context_create($options);
        $response = file_get_contents($tokenUrl, false, $context);
        $token = json_decode($response, true);
        
        if (isset($token['error'])) {
            return ['success' => false, 'error' => $token['error_description'] ?? 'Errore nel recupero del token.'];
        }
        
        // Get user info
        $userInfoUrl = "https://graph.microsoft.com/v1.0/me";
        $options = [
            'http' => [
                'header' => "Authorization: Bearer " . $token['access_token'] . "\r\n",
                'method' => 'GET'
            ]
        ];
        
        $context = stream_context_create($options);
        $response = file_get_contents($userInfoUrl, false, $context);
        $userInfo = json_decode($response, true);
        
        if (isset($userInfo['error'])) {
            return ['success' => false, 'error' => 'Errore nel recupero delle informazioni utente.'];
        }
        
        $db = db();
        
        // Check if user exists
        $user = $db->fetch("SELECT * FROM users WHERE oauth_provider = 'microsoft' AND oauth_id = ?", [$userInfo['id']]);
        
        if (!$user) {
            // Check if email exists
            $existingUser = $db->fetch("SELECT * FROM users WHERE email = ?", [$userInfo['mail'] ?? $userInfo['userPrincipalName']]);
            
            if ($existingUser) {
                // Update existing user with OAuth info
                $db->update('users', [
                    'oauth_provider' => 'microsoft',
                    'oauth_id' => $userInfo['id'],
                    'first_name' => $userInfo['givenName'] ?? $existingUser['first_name'],
                    'last_name' => $userInfo['surname'] ?? $existingUser['last_name']
                ], ['id' => $existingUser['id']]);
                
                $user = $existingUser;
            } else {
                // Create new user
                $clientRole = $db->fetch("SELECT id FROM roles WHERE name = 'client'");
                
                $userId = $db->insert('users', [
                    'role_id' => $clientRole['id'],
                    'email' => $userInfo['mail'] ?? $userInfo['userPrincipalName'],
                    'first_name' => $userInfo['givenName'] ?? '',
                    'last_name' => $userInfo['surname'] ?? '',
                    'oauth_provider' => 'microsoft',
                    'oauth_id' => $userInfo['id'],
                    'is_active' => 1
                ]);
                
                $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
            }
        }
        
        // Log in the user
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = getRoleById($user['role_id'])['name'];
        $_SESSION['role_id'] = $user['role_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['last_name'] = $user['last_name'];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['oauth_access_token'] = $token['access_token'];
        $_SESSION['oauth_refresh_token'] = $token['refresh_token'] ?? null;
        
        // Update last login
        $db->update('users', ['last_login' => date('Y-m-d H:i:s')], ['id' => $user['id']]);
        
        // Add login log
        addTicketLog(null, 'login', null, 'Utente ' . $user['email'] . ' ha effettuato il login via OAuth Microsoft');
        
        return ['success' => true, 'user' => $user];
    }
    
    /**
     * Check if user can access a category (for staff)
     */
    public static function canAccessCategory($userId, $categoryId) {
        if (self::hasRole('admin')) {
            return true;
        }
        
        return canStaffAccessCategory($userId, $categoryId);
    }
    
    /**
     * Get all users
     */
    public static function getAllUsers($role = null, $active = null) {
        $db = db();
        $sql = "SELECT * FROM users";
        $params = [];
        $where = [];
        
        if ($role !== null) {
            $where[] = "role_id = ?";
            $params[] = is_array($role) ? implode(',', $role) : $role;
        }
        
        if ($active !== null) {
            $where[] = "is_active = ?";
            $params[] = $active;
        }
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        
        $sql .= " ORDER BY role_id, last_name, first_name";
        
        return $db->fetchAll($sql, $params);
    }
    
    /**
     * Create user (admin only)
     */
    public static function createUser($data) {
        $db = db();
        
        // Validate input
        $data = Security::sanitize($data);
        
        // Check if email already exists
        $existingUser = $db->fetch("SELECT id FROM users WHERE email = ?", [$data['email']]);
        if ($existingUser) {
            return ['success' => false, 'error' => 'Email già registrata.'];
        }
        
        // Hash password if provided
        if (!empty($data['password'])) {
            $data['password'] = Security::hashPassword($data['password']);
        } else {
            $data['password'] = null;
        }
        
        // Insert user
        $userId = $db->insert('users', [
            'role_id' => $data['role_id'],
            'email' => $data['email'],
            'password' => $data['password'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'is_active' => $data['is_active'] ?? 1
        ]);
        
        if (!$userId) {
            return ['success' => false, 'error' => 'Errore nella creazione dell\'utente.'];
        }
        
        // If staff, set categories
        if ($data['role_id'] == 2 && isset($data['categories'])) {
            foreach ($data['categories'] as $categoryId) {
                $db->insert('staff_categories', [
                    'user_id' => $userId,
                    'category_id' => $categoryId
                ]);
            }
        }
        
        return ['success' => true, 'user_id' => $userId];
    }
    
    /**
     * Update user
     */
    public static function updateUser($userId, $data) {
        $db = db();
        
        // Validate input
        $data = Security::sanitize($data);
        
        // Check if user exists
        $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        if (!$user) {
            return ['success' => false, 'error' => 'Utente non trovato.'];
        }
        
        // Hash password if provided
        if (!empty($data['password'])) {
            $data['password'] = Security::hashPassword($data['password']);
        } else {
            unset($data['password']);
        }
        
        // Update user
        $db->update('users', $data, ['id' => $userId]);
        
        // If staff, update categories
        if ($user['role_id'] == 2 && isset($data['categories'])) {
            // Delete existing categories
            $db->delete('staff_categories', ['user_id' => $userId]);
            
            // Insert new categories
            foreach ($data['categories'] as $categoryId) {
                $db->insert('staff_categories', [
                    'user_id' => $userId,
                    'category_id' => $categoryId
                ]);
            }
        }
        
        return ['success' => true];
    }
    
    /**
     * Delete user
     */
    public static function deleteUser($userId) {
        $db = db();
        
        // Check if user exists
        $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        if (!$user) {
            return ['success' => false, 'error' => 'Utente non trovato.'];
        }
        
        // Don't allow deletion of current user
        if (self::isLoggedIn() && $_SESSION['user_id'] == $userId) {
            return ['success' => false, 'error' => 'Non puoi eliminare il tuo account.'];
        }
        
        // Delete related data
        $db->delete('staff_categories', ['user_id' => $userId]);
        $db->delete('csrf_tokens', ['user_id' => $userId]);
        $db->delete('remember_tokens', ['user_id' => $userId]);
        
        // Delete user
        $db->delete('users', ['id' => $userId]);
        
        return ['success' => true];
    }
    
    /**
     * Check session timeout
     */
    public static function checkSessionTimeout() {
        if (!self::isLoggedIn()) {
            return true;
        }
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > SESSION_TIMEOUT)) {
            self::logout();
            return false;
        }
        
        return true;
    }
}

// Create remember_tokens table if not exists
function createRememberTokensTable() {
    $db = db();
    
    try {
        $db->query("
            CREATE TABLE IF NOT EXISTS remember_tokens (
                id int(11) NOT NULL AUTO_INCREMENT,
                user_id int(11) NOT NULL,
                token varchar(255) NOT NULL,
                expires_at timestamp NOT NULL,
                created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY user_id (user_id),
                KEY token (token),
                CONSTRAINT remember_tokens_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
    } catch (Exception $e) {
        // Table already exists or error
    }
}

// Initialize remember tokens table
createRememberTokensTable();

// Check remember me cookie on session start
if (session_status() === PHP_SESSION_NONE && isset($_COOKIE['remember_me'])) {
    $db = db();
    $token = $db->fetch("SELECT * FROM remember_tokens WHERE token = ? AND expires_at > NOW()", [$_COOKIE['remember_me']]);
    
    if ($token) {
        $user = $db->fetch("SELECT * FROM users WHERE id = ? AND is_active = 1", [$token['user_id']]);
        
        if ($user) {
            session_start();
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = getRoleById($user['role_id'])['name'];
            $_SESSION['role_id'] = $user['role_id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            
            // Update last login
            $db->update('users', ['last_login' => date('Y-m-d H:i:s')], ['id' => $user['id']]);
            
            // Extend token expiry
            $newExpiry = time() + (30 * 24 * 60 * 60);
            $db->update('remember_tokens', ['expires_at' => date('Y-m-d H:i:s', $newExpiry)], ['id' => $token['id']]);
            setcookie('remember_me', $_COOKIE['remember_me'], $newExpiry, '/');
        }
    }
}
