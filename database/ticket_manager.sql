-- =============================================
-- Ticket Manager Database Schema
-- MySQL 5.7+ Required
-- =============================================

-- Create database if not exists (this will be handled by the install script)
-- CREATE DATABASE IF NOT EXISTS `ticket_manager` 
--   CHARACTER SET utf8mb4 
--   COLLATE utf8mb4_unicode_ci;

-- USE `ticket_manager`;

-- ======================
-- 1. ROLES
-- ======================
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL COMMENT 'admin, staff, client',
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default roles
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'admin', 'Amministratore del sistema'),
(2, 'staff', 'Operatore del supporto'),
(3, 'client', 'Cliente') 
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

-- ======================
-- 2. USERS
-- ======================
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL COMMENT '1=admin, 2=staff, 3=client',
  `company_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) DEFAULT NULL COMMENT 'NULL per OAuth',
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `oauth_provider` varchar(50) DEFAULT NULL COMMENT 'microsoft, google, ecc.',
  `oauth_id` varchar(255) DEFAULT NULL COMMENT 'ID univoco OAuth',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `login_attempts` int(11) NOT NULL DEFAULT 0,
  `login_locked_until` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `role_id` (`role_id`),
  KEY `company_id` (`company_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 3. CATEGORIES
-- ======================
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default categories
INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Problema Tecnico', 'Problemi tecnici generici'),
(2, 'Richesta Supporto', 'Richieste di assistenza'),
(3, 'Bug', 'Segnalazione bug'),
(4, 'Nuova Funzionalità', 'Richieste di nuove funzionalità'),
(5, 'Altro', 'Altre richieste') 
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

-- ======================
-- 4. PRIORITIES
-- ======================
CREATE TABLE IF NOT EXISTS `priorities` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `level` int(11) NOT NULL COMMENT '1=Alta, 2=Media, 3=Bassa',
  `color` varchar(20) NOT NULL DEFAULT '#000000' COMMENT 'Colore per il badge',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default priorities
INSERT INTO `priorities` (`id`, `name`, `level`, `color`) VALUES
(1, 'Alta', 1, '#dc3545'),
(2, 'Media', 2, '#ffc107'),
(3, 'Bassa', 3, '#28a745') 
ON DUPLICATE KEY UPDATE `level` = VALUES(`level`), `color` = VALUES(`color`);

-- ======================
-- 5. STAFF CATEGORIES (Limit staff to specific categories)
-- ======================
CREATE TABLE IF NOT EXISTS `staff_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'ID dello staff',
  `category_id` int(11) NOT NULL COMMENT 'ID della categoria',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_category` (`user_id`, `category_id`),
  KEY `user_id` (`user_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `staff_categories_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `staff_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 6. TICKETS
-- ======================
CREATE TABLE IF NOT EXISTS `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(20) NOT NULL COMMENT 'Es. TKT-2024-0001',
  `user_id` int(11) NOT NULL COMMENT 'ID del cliente che ha aperto il ticket',
  `company_id` int(11) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `priority_id` int(11) NOT NULL DEFAULT 3 COMMENT '1=Alta, 2=Media, 3=Bassa',
  `subject` varchar(255) NOT NULL,
  `status` enum('open','pending','resolved','closed') NOT NULL DEFAULT 'open',
  `assigned_to` int(11) DEFAULT NULL COMMENT 'ID dello staff assegnato',
  `email_thread_id` varchar(255) DEFAULT NULL COMMENT 'Thread-ID per raggruppare email',
  `source` enum('web','email','api') NOT NULL DEFAULT 'web' COMMENT 'Origine del ticket',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_number` (`ticket_number`),
  KEY `user_id` (`user_id`),
  KEY `company_id` (`company_id`),
  KEY `category_id` (`category_id`),
  KEY `priority_id` (`priority_id`),
  KEY `assigned_to` (`assigned_to`),
  KEY `email_thread_id` (`email_thread_id`),
  CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`priority_id`) REFERENCES `priorities` (`id`),
  CONSTRAINT `tickets_ibfk_4` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 7. TICKET MESSAGES
-- ======================
CREATE TABLE IF NOT EXISTS `ticket_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL COMMENT 'NULL se il messaggio è via email (non utente registrato)',
  `message` text NOT NULL,
  `is_internal` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = messaggio interno (solo staff)',
  `email_from` varchar(255) DEFAULT NULL COMMENT 'Indirizzo email del mittente (se via email)',
  `email_message_id` varchar(255) DEFAULT NULL COMMENT 'Message-ID dell''email',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `ticket_messages_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`),
  CONSTRAINT `ticket_messages_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 8. ATTACHMENTS
-- ======================
CREATE TABLE IF NOT EXISTS `attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_message_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL COMMENT 'Dimensione in bytes',
  `mime_type` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_message_id` (`ticket_message_id`),
  CONSTRAINT `attachments_ibfk_1` FOREIGN KEY (`ticket_message_id`) REFERENCES `ticket_messages` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 9. TICKET LOGS
-- ======================
CREATE TABLE IF NOT EXISTS `ticket_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL COMMENT 'NULL se azione automatica (es. email)',
  `action` varchar(100) NOT NULL COMMENT 'open, reply, assign, close, ecc.',
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `ticket_logs_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`),
  CONSTRAINT `ticket_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 10. SETTINGS
-- ======================
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL,
  `value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO `settings` (`key`, `value`, `description`) VALUES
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
('max_attachment_size', '10485760', 'Dimensione massima allegati (10MB)')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), `description` = VALUES(`description`);

-- ======================
-- 11. PASSWORD RESET TOKENS
-- ======================
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `token` (`token`),
  CONSTRAINT `password_reset_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 12. CSRF TOKENS
-- ======================
CREATE TABLE IF NOT EXISTS `csrf_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `token` varchar(255) NOT NULL,
  `session_id` varchar(255) DEFAULT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `token` (`token`),
  KEY `session_id` (`session_id`),
  CONSTRAINT `csrf_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 13. TICKET MESSAGE READS
-- ======================
CREATE TABLE IF NOT EXISTS `ticket_message_reads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `message_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `read_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `message_user` (`message_id`, `user_id`),
  KEY `message_id` (`message_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `ticket_message_reads_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `ticket_messages` (`id`),
  CONSTRAINT `ticket_message_reads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 14. COMPANIES
-- ======================
CREATE TABLE IF NOT EXISTS `companies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default company for generic tickets
INSERT INTO `companies` (`id`, `name`, `description`) VALUES
(1, 'Generico', 'Azienda generica per clienti non associati') 
ON DUPLICATE KEY UPDATE `description` = VALUES(`description`);

-- ======================
-- 15. COMPANY DOMAINS
-- ======================
CREATE TABLE IF NOT EXISTS `company_domains` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `domain` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `domain` (`domain`),
  KEY `company_id` (`company_id`),
  CONSTRAINT `company_domains_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 16. API KEYS
-- ======================
CREATE TABLE IF NOT EXISTS `api_keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL COMMENT 'NULL for system-wide keys',
  `name` varchar(100) NOT NULL COMMENT 'Name of the API key',
  `key` varchar(64) NOT NULL COMMENT 'API key hash',
  `secret` varchar(64) DEFAULT NULL COMMENT 'API secret (for OAuth-like flow)',
  `permissions` text DEFAULT NULL COMMENT 'JSON array of permissions',
  `ip_whitelist` text DEFAULT NULL COMMENT 'JSON array of allowed IPs',
  `rate_limit` int(11) DEFAULT 100 COMMENT 'Requests per hour',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_used` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `api_keys_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 17. API TOKENS
-- ======================
CREATE TABLE IF NOT EXISTS `api_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `api_key_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL COMMENT 'JWT or random token',
  `token_hash` varchar(255) NOT NULL COMMENT 'Hash of the token',
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `api_key_id` (`api_key_id`),
  CONSTRAINT `api_tokens_ibfk_1` FOREIGN KEY (`api_key_id`) REFERENCES `api_keys` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 18. API LOGS
-- ======================
CREATE TABLE IF NOT EXISTS `api_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `api_key_id` int(11) DEFAULT NULL,
  `endpoint` varchar(255) NOT NULL,
  `method` varchar(10) NOT NULL,
  `request_data` text DEFAULT NULL,
  `response_data` text DEFAULT NULL,
  `status_code` int(11) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `api_key_id` (`api_key_id`),
  KEY `endpoint` (`endpoint`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `api_logs_ibfk_1` FOREIGN KEY (`api_key_id`) REFERENCES `api_keys` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 19. API RATE LIMITS
-- ======================
CREATE TABLE IF NOT EXISTS `api_rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `api_key_id` int(11) NOT NULL,
  `request_count` int(11) NOT NULL DEFAULT 0,
  `window_start` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `api_key_id` (`api_key_id`),
  CONSTRAINT `api_rate_limits_ibfk_1` FOREIGN KEY (`api_key_id`) REFERENCES `api_keys` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 20. REMEMBER TOKENS
-- ======================
CREATE TABLE IF NOT EXISTS `remember_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `token` (`token`),
  CONSTRAINT `remember_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ======================
-- 21. ADD FOREIGN KEYS FOR COMPANY_ID
-- ======================
-- These need to be added after both tables exist

-- Add foreign key to users.company_id
ALTER TABLE `users` 
ADD CONSTRAINT `users_ibfk_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;

-- Add foreign key to tickets.company_id
ALTER TABLE `tickets` 
ADD CONSTRAINT `tickets_ibfk_company` 
FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) 
ON DELETE SET NULL ON UPDATE CASCADE;
