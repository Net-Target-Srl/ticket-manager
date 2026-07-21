<?php
/**
 * API Helper Functions
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../api/config.php';

class API {
    
    /**
     * Generate API key
     */
    public static function generateApiKey() {
        return Security::randomString(32);
    }
    
    /**
     * Generate API token (JWT-like)
     */
    public static function generateApiToken() {
        return Security::randomString(64);
    }
    
    /**
     * Hash API key/token
     */
    public static function hashApiKey($key) {
        return hash('sha256', $key);
    }
    
    /**
     * Create API key
     */
    public static function createApiKey($data) {
        $db = db();
        
        // Generate key and secret
        $key = self::generateApiKey();
        $secret = self::generateApiKey();
        
        // Hash the key for storage
        $keyHash = self::hashApiKey($key);
        $secretHash = self::hashApiKey($secret);
        
        // Prepare permissions
        $permissions = isset($data['permissions']) ? json_encode($data['permissions']) : null;
        $ipWhitelist = isset($data['ip_whitelist']) ? json_encode($data['ip_whitelist']) : null;
        
        // Insert API key
        $apiKeyId = $db->insert('api_keys', [
            'user_id' => $data['user_id'] ?? null,
            'name' => $data['name'],
            'key' => $keyHash,
            'secret' => $secretHash,
            'permissions' => $permissions,
            'ip_whitelist' => $ipWhitelist,
            'rate_limit' => $data['rate_limit'] ?? API_RATE_LIMIT,
            'is_active' => $data['is_active'] ?? 1,
            'expires_at' => isset($data['expires_at']) ? $data['expires_at'] : null
        ]);
        
        if (!$apiKeyId) {
            return false;
        }
        
        return [
            'id' => $apiKeyId,
            'key' => $key,
            'secret' => $secret,
            'key_hash' => $keyHash,
            'secret_hash' => $secretHash
        ];
    }
    
    /**
     * Validate API key
     */
    public static function validateApiKey($key) {
        $db = db();
        $keyHash = self::hashApiKey($key);
        
        $apiKey = $db->fetch(
            "SELECT * FROM api_keys WHERE key = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())",
            [$keyHash]
        );
        
        if (!$apiKey) {
            return false;
        }
        
        // Update last used
        $db->update('api_keys', ['last_used' => date('Y-m-d H:i:s')], ['id' => $apiKey['id']]);
        
        return $apiKey;
    }
    
    /**
     * Validate API token
     */
    public static function validateApiToken($token) {
        $db = db();
        $tokenHash = self::hashApiKey($token);
        
        $apiToken = $db->fetch(
            "SELECT at.*, ak.* 
             FROM api_tokens at 
             JOIN api_keys ak ON at.api_key_id = ak.id 
             WHERE at.token_hash = ? AND at.expires_at > NOW() AND ak.is_active = 1",
            [$tokenHash]
        );
        
        if (!$apiToken) {
            return false;
        }
        
        // Update last used for the key
        $db->update('api_keys', ['last_used' => date('Y-m-d H:i:s')], ['id' => $apiToken['api_key_id']]);
        
        return $apiToken;
    }
    
    /**
     * Check rate limiting
     */
    public static function checkRateLimit($apiKeyId) {
        $db = db();
        $now = time();
        
        // Get or create rate limit record
        $rateLimit = $db->fetch(
            "SELECT * FROM api_rate_limits WHERE api_key_id = ?",
            [$apiKeyId]
        );
        
        if (!$rateLimit) {
            $db->insert('api_rate_limits', [
                'api_key_id' => $apiKeyId,
                'request_count' => 1,
                'window_start' => date('Y-m-d H:i:s', $now)
            ]);
            return true;
        }
        
        // Check if window has expired
        $windowStart = strtotime($rateLimit['window_start']);
        if ($now - $windowStart > API_RATE_LIMIT_WINDOW) {
            $db->update('api_rate_limits', [
                'request_count' => 1,
                'window_start' => date('Y-m-d H:i:s', $now)
            ], ['id' => $rateLimit['id']]);
            return true;
        }
        
        // Check if limit exceeded
        $apiKey = $db->fetch("SELECT rate_limit FROM api_keys WHERE id = ?", [$apiKeyId]);
        $limit = $apiKey ? $apiKey['rate_limit'] : API_RATE_LIMIT;
        
        if ($rateLimit['request_count'] >= $limit) {
            return false;
        }
        
        // Increment request count
        $db->update('api_rate_limits', [
            'request_count' => $rateLimit['request_count'] + 1
        ], ['id' => $rateLimit['id']]);
        
        return true;
    }
    
    /**
     * Check IP whitelist
     */
    public static function checkIpWhitelist($apiKey, $ip) {
        if (empty($apiKey['ip_whitelist'])) {
            return true;
        }
        
        $whitelist = json_decode($apiKey['ip_whitelist'], true);
        if (!is_array($whitelist)) {
            return true;
        }
        
        return in_array($ip, $whitelist);
    }
    
    /**
     * Check permission
     */
    public static function checkPermission($apiKey, $permission) {
        if (empty($apiKey['permissions'])) {
            return true; // No permissions set = all allowed
        }
        
        $permissions = json_decode($apiKey['permissions'], true);
        if (!is_array($permissions)) {
            return true;
        }
        
        return in_array($permission, $permissions);
    }
    
    /**
     * Log API request
     */
    public static function logRequest($apiKeyId, $endpoint, $method, $requestData, $responseData, $statusCode) {
        $db = db();
        
        $db->insert('api_logs', [
            'api_key_id' => $apiKeyId,
            'endpoint' => $endpoint,
            'method' => $method,
            'request_data' => json_encode($requestData),
            'response_data' => json_encode($responseData),
            'status_code' => $statusCode,
            'ip_address' => Security::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }
    
    /**
     * Send API response
     */
    public static function sendResponse($data, $statusCode = API_SUCCESS, $message = null) {
        $response = [
            'success' => $statusCode >= 200 && $statusCode < 300,
            'status' => $statusCode,
            'data' => $data,
            'message' => $message,
            'timestamp' => date('c')
        ];
        
        // Set HTTP status code
        http_response_code($statusCode);
        
        // Set content type
        header('Content-Type: application/json');
        
        // Send CORS headers
        header('Access-Control-Allow-Origin: ' . API_CORS_ORIGIN);
        header('Access-Control-Allow-Methods: ' . API_CORS_METHODS);
        header('Access-Control-Allow-Headers: ' . API_CORS_HEADERS);
        
        // Send response
        echo json_encode($response, JSON_PRETTY_PRINT);
        exit();
    }
    
    /**
     * Send error response
     */
    public static function sendError($message, $statusCode = API_ERROR_INVALID_REQUEST, $errors = []) {
        $response = [
            'success' => false,
            'status' => $statusCode,
            'error' => $message,
            'errors' => $errors,
            'timestamp' => date('c')
        ];
        
        // Set HTTP status code
        http_response_code($statusCode);
        
        // Set content type
        header('Content-Type: application/json');
        
        // Send CORS headers
        header('Access-Control-Allow-Origin: ' . API_CORS_ORIGIN);
        header('Access-Control-Allow-Methods: ' . API_CORS_METHODS);
        header('Access-Control-Allow-Headers: ' . API_CORS_HEADERS);
        
        // Send response
        echo json_encode($response, JSON_PRETTY_PRINT);
        exit();
    }
    
    /**
     * Validate required fields
     */
    public static function validateRequired($data, $requiredFields) {
        $errors = [];
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                $errors[] = "Il campo '$field' è obbligatorio.";
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Get API key by ID
     */
    public static function getApiKeyById($id) {
        $db = db();
        return $db->fetch("SELECT * FROM api_keys WHERE id = ?", [$id]);
    }
    
    /**
     * Get all API keys
     */
    public static function getAllApiKeys($userId = null) {
        $db = db();
        $sql = "SELECT * FROM api_keys";
        $params = [];
        
        if ($userId !== null) {
            $sql .= " WHERE user_id = ?";
            $params[] = $userId;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        return $db->fetchAll($sql, $params);
    }
    
    /**
     * Revoke API key
     */
    public static function revokeApiKey($id) {
        $db = db();
        return $db->update('api_keys', ['is_active' => 0], ['id' => $id]);
    }
    
    /**
     * Delete API key
     */
    public static function deleteApiKey($id) {
        $db = db();
        
        // Delete related tokens
        $db->delete('api_tokens', ['api_key_id' => $id]);
        
        // Delete related logs
        $db->delete('api_logs', ['api_key_id' => $id]);
        
        // Delete related rate limits
        $db->delete('api_rate_limits', ['api_key_id' => $id]);
        
        // Delete API key
        return $db->delete('api_keys', ['id' => $id]);
    }
    
    /**
     * Generate JWT-like token
     */
    public static function generateJwtToken($apiKeyId, $expiry = 3600) {
        $token = self::generateApiToken();
        $tokenHash = self::hashApiKey($token);
        
        $db = db();
        $db->insert('api_tokens', [
            'api_key_id' => $apiKeyId,
            'token' => $token,
            'token_hash' => $tokenHash,
            'expires_at' => date('Y-m-d H:i:s', time() + $expiry)
        ]);
        
        return $token;
    }
}
