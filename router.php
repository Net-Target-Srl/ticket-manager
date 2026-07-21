<?php
/**
 * Front Controller for Non-Apache Servers
 * 
 * Questo file gestisce il routing per server che non supportano .htaccess
 * (es: Nginx, LiteSpeed, ecc.)
 */

// Get the requested path
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = $_SERVER['SCRIPT_NAME'];

// Remove the script name from the request URI
$path = substr($requestUri, strlen($scriptName));
$path = trim($path, '/');

// If path is empty, set to default
if (empty($path)) {
    $path = '';
}

// Set the url parameter for index.php
$_GET['url'] = $path;

// Include the main index.php
require_once __DIR__ . '/index.php';
