<?php
/**
 * Security Helper Functions
 */

require_once __DIR__ . '/../config.php';

class Security {
    
    /**
     * Sanitize input data
     */
    public static function sanitize($data) {
        if (is_array($data)) {
            return array_map([self, 'sanitize'], $data);
        }
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }

    /**
     * Sanitize for SQL (use prepared statements instead when possible)
     */
    public static function sanitizeSQL($data) {
        return addslashes($data);
    }

    /**
     * Generate CSRF token
     */
    public static function generateCsrfToken() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();
        
        // Store in database for additional security
        $db = db();
        $db->insert('csrf_tokens', [
            'user_id' => isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null,
            'token' => $token,
            'session_id' => session_id(),
            'expires_at' => date('Y-m-d H:i:s', time() + 3600) // 1 hour
        ]);
        
        return $token;
    }

    /**
     * Validate CSRF token
     */
    public static function validateCsrfToken($token) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check session token
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            return false;
        }
        
        // Check token expiration
        if (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time'] > 3600)) {
            return false;
        }
        
        // Check database token
        $db = db();
        $csrfToken = $db->fetch(
            "SELECT * FROM csrf_tokens WHERE token = ? AND session_id = ? AND expires_at > NOW()",
            [$token, session_id()]
        );
        
        if (!$csrfToken) {
            return false;
        }
        
        // Delete used token
        $db->delete('csrf_tokens', ['token' => $token, 'session_id' => session_id()]);
        
        return true;
    }

    /**
     * Generate a secure random string
     */
    public static function randomString($length = 32) {
        return bin2hex(random_bytes($length));
    }

    /**
     * Hash password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Check if user is logged in
     */
    public static function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    /**
     * Check user role
     */
    public static function hasRole($role) {
        if (!self::isLoggedIn()) {
            return false;
        }
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (is_array($role)) {
            return in_array($_SESSION['role'], $role);
        }
        
        return $_SESSION['role'] === $role;
    }

    /**
     * Redirect to a URL
     */
    public static function redirect($url) {
        header("Location: $url");
        exit();
    }

    /**
     * Escape output for HTML
     */
    public static function escape($data) {
        return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }

    /**
     * Validate file upload
     */
    public static function validateFileUpload($file, $allowedTypes = [], $maxSize = null) {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['valid' => false, 'error' => 'File non caricato correttamente'];
        }
        
        if ($maxSize === null) {
            $maxSize = MAX_ATTACHMENT_SIZE;
        }
        
        if ($file['size'] > $maxSize) {
            return ['valid' => false, 'error' => 'File troppo grande. Massimo ' . ($maxSize / 1024 / 1024) . 'MB'];
        }
        
        if (empty($allowedTypes)) {
            $allowedTypes = ALLOWED_ATTACHMENT_TYPES;
        }
        
        $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExt, $allowedTypes)) {
            return ['valid' => false, 'error' => 'Tipo di file non permesso'];
        }
        
        // Check MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        // Additional security checks
        $fileName = $file['name'];
        if (preg_match('/\.php$|\.phtml$|\.php5$|\.phar$/i', $fileName)) {
            return ['valid' => false, 'error' => 'Tipo di file non permesso'];
        }
        
        return ['valid' => true, 'ext' => $fileExt, 'mime' => $mime, 'size' => $file['size']];
    }

    /**
     * Upload file securely
     */
    public static function uploadFile($file, $destinationDir, $prefix = '') {
        $validation = self::validateFileUpload($file);
        if (!$validation['valid']) {
            return ['success' => false, 'error' => $validation['error']];
        }
        
        $ext = $validation['ext'];
        $mime = $validation['mime'];
        $size = $validation['size'];
        
        // Generate unique filename
        $uniqueId = uniqid($prefix, true);
        $fileName = $uniqueId . '.' . $ext;
        $filePath = $destinationDir . '/' . $fileName;
        
        // Create directory if not exists
        if (!file_exists($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            return [
                'success' => true,
                'file_name' => $file['name'],
                'file_path' => $filePath,
                'stored_name' => $fileName,
                'mime_type' => $mime,
                'size' => $size
            ];
        }
        
        return ['success' => false, 'error' => 'Errore nel caricamento del file'];
    }

    /**
     * Check rate limiting
     */
    public static function checkRateLimit($key, $maxAttempts = 5, $timeWindow = 60) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $key = 'rate_limit_' . $key;
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['attempts' => 0, 'first_attempt' => time()];
        }
        
        $now = time();
        $windowPassed = $now - $_SESSION[$key]['first_attempt'] > $timeWindow;
        
        if ($windowPassed) {
            $_SESSION[$key] = ['attempts' => 0, 'first_attempt' => $now];
        }
        
        $_SESSION[$key]['attempts']++;
        
        if ($_SESSION[$key]['attempts'] > $maxAttempts) {
            return false;
        }
        
        return true;
    }

    /**
     * Get client IP address
     */
    public static function getClientIP() {
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        // Handle multiple IPs (e.g., from proxy)
        if (strpos($ip, ',') !== false) {
            $ips = explode(',', $ip);
            $ip = trim($ips[0]);
        }
        
        return $ip;
    }
}
