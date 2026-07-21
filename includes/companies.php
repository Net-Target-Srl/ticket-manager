<?php
/**
 * Companies Helper Functions
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/functions.php';

class Company {
    
    /**
     * Get all companies
     */
    public static function getAllCompanies($active = null) {
        $db = db();
        $sql = "SELECT * FROM companies";
        $params = [];
        
        if ($active !== null) {
            $sql .= " WHERE is_active = ?";
            $params[] = $active;
        }
        
        $sql .= " ORDER BY name";
        
        return $db->fetchAll($sql, $params);
    }
    
    /**
     * Get company by ID
     */
    public static function getCompanyById($companyId) {
        $db = db();
        return $db->fetch("SELECT * FROM companies WHERE id = ?", [$companyId]);
    }
    
    /**
     * Get company by name
     */
    public static function getCompanyByName($name) {
        $db = db();
        return $db->fetch("SELECT * FROM companies WHERE name = ?", [$name]);
    }
    
    /**
     * Create company
     */
    public static function createCompany($data) {
        $db = db();
        
        // Validate required fields
        if (empty($data['name'])) {
            return ['success' => false, 'error' => 'Il nome è obbligatorio.'];
        }
        
        // Check if company already exists
        $existing = $db->fetch("SELECT id FROM companies WHERE name = ?", [$data['name']]);
        if ($existing) {
            return ['success' => false, 'error' => 'Un\'azienda con questo nome esiste già.'];
        }
        
        // Insert company
        $companyId = $db->insert('companies', [
            'name' => Security::sanitize($data['name']),
            'description' => Security::sanitize($data['description'] ?? ''),
            'address' => Security::sanitize($data['address'] ?? ''),
            'city' => Security::sanitize($data['city'] ?? ''),
            'phone' => Security::sanitize($data['phone'] ?? ''),
            'email' => Security::sanitize($data['email'] ?? ''),
            'is_active' => $data['is_active'] ?? 1
        ]);
        
        if (!$companyId) {
            return ['success' => false, 'error' => 'Errore nella creazione dell\'azienda.'];
        }
        
        // Add domains if provided
        if (!empty($data['domains']) && is_array($data['domains'])) {
            foreach ($data['domains'] as $domain) {
                $domain = trim($domain);
                if (!empty($domain)) {
                    self::addCompanyDomain($companyId, $domain);
                }
            }
        }
        
        return ['success' => true, 'company_id' => $companyId];
    }
    
    /**
     * Update company
     */
    public static function updateCompany($companyId, $data) {
        $db = db();
        
        // Check if company exists
        $company = self::getCompanyById($companyId);
        if (!$company) {
            return ['success' => false, 'error' => 'Azienda non trovata.'];
        }
        
        // Prepare update data
        $updateData = [];
        if (isset($data['name'])) {
            $updateData['name'] = Security::sanitize($data['name']);
        }
        if (isset($data['description'])) {
            $updateData['description'] = Security::sanitize($data['description']);
        }
        if (isset($data['address'])) {
            $updateData['address'] = Security::sanitize($data['address']);
        }
        if (isset($data['city'])) {
            $updateData['city'] = Security::sanitize($data['city']);
        }
        if (isset($data['phone'])) {
            $updateData['phone'] = Security::sanitize($data['phone']);
        }
        if (isset($data['email'])) {
            $updateData['email'] = Security::sanitize($data['email']);
        }
        if (isset($data['is_active'])) {
            $updateData['is_active'] = $data['is_active'];
        }
        
        if (!empty($updateData)) {
            $db->update('companies', $updateData, ['id' => $companyId]);
        }
        
        // Update domains if provided
        if (isset($data['domains']) && is_array($data['domains'])) {
            // Delete existing domains
            $db->delete('company_domains', ['company_id' => $companyId]);
            
            // Add new domains
            foreach ($data['domains'] as $domain) {
                $domain = trim($domain);
                if (!empty($domain)) {
                    self::addCompanyDomain($companyId, $domain);
                }
            }
        }
        
        return ['success' => true];
    }
    
    /**
     * Delete company
     */
    public static function deleteCompany($companyId) {
        $db = db();
        
        // Check if company exists
        $company = self::getCompanyById($companyId);
        if (!$company) {
            return ['success' => false, 'error' => 'Azienda non trovata.'];
        }
        
        // Check if company is used
        $usersCount = $db->fetch("SELECT COUNT(*) as count FROM users WHERE company_id = ?", [$companyId])['count'];
        $ticketsCount = $db->fetch("SELECT COUNT(*) as count FROM tickets WHERE company_id = ?", [$companyId])['count'];
        
        if ($usersCount > 0 || $ticketsCount > 0) {
            return ['success' => false, 'error' => 'Non puoi eliminare questa azienda perché è usata da utenti o ticket.'];
        }
        
        // Delete company domains
        $db->delete('company_domains', ['company_id' => $companyId]);
        
        // Delete company
        $db->delete('companies', ['id' => $companyId]);
        
        return ['success' => true];
    }
    
    /**
     * Get all domains for a company
     */
    public static function getCompanyDomains($companyId) {
        $db = db();
        return $db->fetchAll(
            "SELECT * FROM company_domains WHERE company_id = ? ORDER BY domain",
            [$companyId]
        );
    }
    
    /**
     * Get all domains with company info
     */
    public static function getAllDomains() {
        $db = db();
        return $db->fetchAll(
            "SELECT cd.*, c.name as company_name 
             FROM company_domains cd 
             JOIN companies c ON cd.company_id = c.id 
             WHERE cd.is_active = 1 
             ORDER BY c.name, cd.domain"
        );
    }
    
    /**
     * Add domain to company
     */
    public static function addCompanyDomain($companyId, $domain) {
        $db = db();
        
        // Normalize domain (remove protocol and www)
        $domain = self::normalizeDomain($domain);
        
        // Check if domain already exists
        $existing = $db->fetch("SELECT id FROM company_domains WHERE domain = ?", [$domain]);
        if ($existing) {
            return ['success' => false, 'error' => 'Questo dominio è già associato a un\'altra azienda.'];
        }
        
        // Insert domain
        $db->insert('company_domains', [
            'company_id' => $companyId,
            'domain' => $domain,
            'is_active' => 1
        ]);
        
        return ['success' => true];
    }
    
    /**
     * Remove domain from company
     */
    public static function removeCompanyDomain($domainId) {
        $db = db();
        return $db->delete('company_domains', ['id' => $domainId]);
    }
    
    /**
     * Get company by email domain
     */
    public static function getCompanyByEmailDomain($email) {
        $domain = self::extractDomainFromEmail($email);
        if (!$domain) {
            return null;
        }
        
        $db = db();
        $companyDomain = $db->fetch(
            "SELECT cd.company_id, c.* 
             FROM company_domains cd 
             JOIN companies c ON cd.company_id = c.id 
             WHERE cd.domain = ? AND cd.is_active = 1 AND c.is_active = 1",
            [$domain]
        );
        
        return $companyDomain ?: null;
    }
    
    /**
     * Extract domain from email
     */
    public static function extractDomainFromEmail($email) {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return null;
        }
        
        $domain = $parts[1];
        return self::normalizeDomain($domain);
    }
    
    /**
     * Normalize domain (remove www. and protocol)
     */
    public static function normalizeDomain($domain) {
        // Remove protocol if present
        $domain = preg_replace('/^https?:\/\//i', '', $domain);
        
        // Remove www. if present
        $domain = preg_replace('/^www\./i', '', $domain);
        
        // Remove trailing slash
        $domain = rtrim($domain, '/');
        
        // Convert to lowercase
        $domain = strtolower($domain);
        
        return $domain;
    }
    
    /**
     * Get generic company
     */
    public static function getGenericCompany() {
        $db = db();
        return $db->fetch("SELECT * FROM companies WHERE name = 'Generico' LIMIT 1");
    }
    
    /**
     * Get company ID by email domain
     */
    public static function getCompanyIdByEmail($email) {
        $company = self::getCompanyByEmailDomain($email);
        return $company ? $company['company_id'] : null;
    }
    
    /**
     * Get users by company
     */
    public static function getUsersByCompany($companyId) {
        $db = db();
        return $db->fetchAll(
            "SELECT * FROM users WHERE company_id = ? ORDER BY last_name, first_name",
            [$companyId]
        );
    }
    
    /**
     * Get tickets by company
     */
    public static function getTicketsByCompany($companyId, $limit = null, $offset = 0) {
        $db = db();
        $sql = "SELECT * FROM tickets WHERE company_id = ? ORDER BY updated_at DESC";
        $params = [$companyId];
        
        if ($limit !== null) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }
        
        return $db->fetchAll($sql, $params);
    }
    
    /**
     * Count tickets by company
     */
    public static function countTicketsByCompany($companyId) {
        $db = db();
        $result = $db->fetch(
            "SELECT COUNT(*) as count FROM tickets WHERE company_id = ?",
            [$companyId]
        );
        return $result['count'];
    }
    
    /**
     * Count users by company
     */
    public static function countUsersByCompany($companyId) {
        $db = db();
        $result = $db->fetch(
            "SELECT COUNT(*) as count FROM users WHERE company_id = ?",
            [$companyId]
        );
        return $result['count'];
    }
}
