<?php
/**
 * API Configuration
 */

require_once __DIR__ . '/../config.php';

// API Configuration
define('API_ENABLED', true);
define('API_KEY_HEADER', 'X-API-KEY');
define('API_TOKEN_HEADER', 'Authorization');

// Rate Limiting
define('API_RATE_LIMIT', 100); // Requests per hour
define('API_RATE_LIMIT_WINDOW', 3600); // 1 hour in seconds

// API Version
define('API_VERSION', 'v1');

// CORS Configuration
define('API_CORS_ORIGIN', '*'); // Allow all origins (change in production)
define('API_CORS_METHODS', 'GET, POST, PUT, DELETE, OPTIONS');
define('API_CORS_HEADERS', 'Content-Type, ' . API_KEY_HEADER . ', ' . API_TOKEN_HEADER);

// API Response Format
define('API_RESPONSE_FORMAT', 'json'); // json or xml

// Error Codes
define('API_ERROR_INVALID_KEY', 401);
define('API_ERROR_INVALID_TOKEN', 401);
define('API_ERROR_RATE_LIMIT', 429);
define('API_ERROR_INVALID_REQUEST', 400);
define('API_ERROR_NOT_FOUND', 404);
define('API_ERROR_FORBIDDEN', 403);
define('API_ERROR_SERVER', 500);

// Success Codes
define('API_SUCCESS', 200);
define('API_CREATED', 201);
define('API_NO_CONTENT', 204);
