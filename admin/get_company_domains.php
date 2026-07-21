<?php
/**
 * Get Company Domains (AJAX endpoint)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/companies.php';

// Check authentication
if (!Auth::isLoggedIn() || !Auth::hasRole('admin')) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Accesso negato']);
    exit();
}

$companyId = isset($_GET['company_id']) ? (int)$_GET['company_id'] : 0;

if (!$companyId) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'ID azienda non valido']);
    exit();
}

$domains = Company::getCompanyDomains($companyId);
$domainList = array_map(function($domain) {
    return $domain['domain'];
}, $domains);

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'domains' => $domainList
]);
