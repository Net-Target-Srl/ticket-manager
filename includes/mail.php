<?php
/**
 * Mailer Class for SMTP and IMAP
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/companies.php';

// Load PHPMailer if not already loaded
if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

class Mailer {
    
    /**
     * Send email using SMTP
     */
    public function send($to, $subject, $message, $fromName = null, $fromEmail = null, $attachments = []) {
        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->Port = SMTP_PORT;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            
            if (defined('SMTP_ENCRYPTION') && SMTP_ENCRYPTION) {
                $mail->SMTPSecure = SMTP_ENCRYPTION;
            }
            
            // Recipients
            $mail->setFrom($fromEmail ?: SMTP_USER, $fromName ?: SITE_NAME);
            
            if (is_array($to)) {
                foreach ($to as $email) {
                    $mail->addAddress($email);
                }
            } else {
                $mail->addAddress($to);
            }
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            $mail->AltBody = strip_tags($message);
            
            // Attachments
            foreach ($attachments as $attachment) {
                if (is_array($attachment)) {
                    $mail->addAttachment($attachment['path'], $attachment['name'] ?? '');
                } else {
                    $mail->addAttachment($attachment);
                }
            }
            
            return $mail->send();
        } catch (Exception $e) {
            if (DEBUG) {
                error_log("Mailer Error: " . $e->getMessage());
            }
            return false;
        }
    }
    
    /**
     * Fetch emails from IMAP
     */
    public function fetchEmails() {
        $emails = [];
        
        try {
            // Connect to IMAP
            $mailbox = imap_open(IMAP_HOST, IMAP_USER, IMAP_PASS);
            
            if (!$mailbox) {
                throw new Exception("Failed to connect to IMAP: " . imap_last_error());
            }
            
            // Search for unseen emails
            $search = imap_search($mailbox, 'UNSEEN');
            
            if ($search === false) {
                imap_close($mailbox);
                return $emails;
            }
            
            // Process each email
            foreach ($search as $emailNumber) {
                $email = $this->parseEmail($mailbox, $emailNumber);
                if ($email) {
                    $emails[] = $email;
                    
                    // Mark as seen
                    imap_setflag_full($mailbox, $emailNumber, "\\Seen");
                }
            }
            
            imap_close($mailbox);
            
        } catch (Exception $e) {
            if (DEBUG) {
                error_log("IMAP Error: " . $e->getMessage());
            }
        }
        
        return $emails;
    }
    
    /**
     * Parse an email from IMAP
     */
    private function parseEmail($mailbox, $emailNumber) {
        $header = imap_headerinfo($mailbox, $emailNumber);
        $body = imap_body($mailbox, $emailNumber);
        $structure = imap_fetchstructure($mailbox, $emailNumber);
        
        $email = [
            'from' => $this->parseEmailAddress($header->from),
            'to' => $this->parseEmailAddress($header->to),
            'subject' => $this->decodeMimeHeader($header->subject),
            'message_id' => $header->message_id,
            'thread_id' => $header->thread_id ?? $header->message_id,
            'date' => $header->date,
            'body' => $this->cleanEmailBody($body),
            'is_html' => $this->isHtmlEmail($structure),
            'attachments' => []
        ];
        
        // Parse attachments
        $email['attachments'] = $this->parseAttachments($mailbox, $emailNumber, $structure);
        
        return $email;
    }
    
    /**
     * Parse email address from header
     */
    private function parseEmailAddress($address) {
        if (is_array($address)) {
            return $address[0]->mailbox . '@' . $address[0]->host;
        }
        return $address;
    }
    
    /**
     * Decode MIME header
     */
    private function decodeMimeHeader($header) {
        if (preg_match_all('/=\?([^?]+)\?([^?]+)\?([^?]+)\?=/i', $header, $matches)) {
            foreach ($matches[0] as $i => $match) {
                $charset = $matches[1][$i];
                $encoding = $matches[2][$i];
                $text = $matches[3][$i];
                
                switch (strtolower($encoding)) {
                    case 'b':
                        $text = base64_decode($text);
                        break;
                    case 'q':
                        $text = quoted_printable_decode($text);
                        break;
                }
                
                $header = str_replace($match, $text, $header);
            }
        }
        
        return $header;
    }
    
    /**
     * Clean email body
     */
    private function cleanEmailBody($body) {
        // Remove quoted text (replies)
        $body = preg_replace('/>.*\n/m', '', $body);
        
        // Remove extra whitespace
        $body = preg_replace('/\s+/', ' ', $body);
        
        // Trim
        $body = trim($body);
        
        return $body;
    }
    
    /**
     * Check if email is HTML
     */
    private function isHtmlEmail($structure) {
        if ($structure->type == 1) { // Multipart
            foreach ($structure->parts as $part) {
                if ($part->subtype == 'HTML') {
                    return true;
                }
            }
        } elseif ($structure->subtype == 'HTML') {
            return true;
        }
        return false;
    }
    
    /**
     * Parse email attachments
     */
    private function parseAttachments($mailbox, $emailNumber, $structure, $partNumber = 0) {
        $attachments = [];
        
        if ($structure->type == 1) { // Multipart
            foreach ($structure->parts as $i => $part) {
                $attachments = array_merge(
                    $attachments,
                    $this->parseAttachments($mailbox, $emailNumber, $part, $i + 1)
                );
            }
        } elseif ($structure->type == 0 && $structure->disposition == 'ATTACHMENT') {
            $attachment = [
                'name' => $this->decodeMimeHeader($structure->dparameters[0]->value),
                'size' => $structure->bytes,
                'type' => $structure->type . '/' . $structure->subtype
            ];
            
            // Get attachment content
            $content = imap_fetchbody($mailbox, $emailNumber, $partNumber);
            if ($structure->encoding == 3) { // Base64
                $content = base64_decode($content);
            } elseif ($structure->encoding == 4) { // Quoted-printable
                $content = quoted_printable_decode($content);
            }
            
            $attachment['content'] = $content;
            $attachments[] = $attachment;
        }
        
        return $attachments;
    }
    
    /**
     * Process incoming email and create/update ticket
     */
    public function processIncomingEmail($email) {
        $db = db();
        
        // Check if this is a reply to an existing ticket
        $ticket = $db->fetch(
            "SELECT * FROM tickets WHERE email_thread_id = ?",
            [$email['thread_id']]
        );
        
        if ($ticket) {
            // Add message to existing ticket
            return $this->addEmailToTicket($ticket, $email);
        }
        
        // Check if sender is a registered user
        $user = $db->fetch("SELECT * FROM users WHERE email = ?", [$email['from']]);
        
        if (!$user) {
            // Try to find company by domain
            $company = Company::getCompanyByEmailDomain($email['from']);
            
            if ($company) {
                // Create user with company association
                $userId = $this->createUserFromEmail($email['from'], $company['company_id']);
                $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
            } else {
                // Use generic company
                $genericCompany = Company::getGenericCompany();
                if ($genericCompany) {
                    $userId = $this->createUserFromEmail($email['from'], $genericCompany['id']);
                    $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
                } else {
                    // Send notification to admin about unregistered user
                    $this->notifyAdminAboutUnregisteredEmail($email);
                    return false;
                }
            }
        }
        
        // Create new ticket
        return $this->createTicketFromEmail($user, $email);
    }
    
    /**
     * Create user from email (for unregistered users)
     */
    private function createUserFromEmail($email, $companyId) {
        $db = db();
        
        // Extract name from email (before @)
        $emailParts = explode('@', $email);
        $username = $emailParts[0];
        
        // Try to extract first and last name
        $nameParts = explode('.', $username);
        $firstName = ucfirst($nameParts[0] ?? $username);
        $lastName = ucfirst($nameParts[1] ?? '');
        
        // Get client role
        $clientRole = $db->fetch("SELECT id FROM roles WHERE name = 'client'");
        
        // Insert user
        $userId = $db->insert('users', [
            'role_id' => $clientRole['id'],
            'company_id' => $companyId,
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'is_active' => 1
        ]);
        
        return $userId;
    }
    
    /**
     * Add email to existing ticket
     */
    private function addEmailToTicket($ticket, $email) {
        $db = db();
        
        // Check if sender is the client or staff
        $user = $db->fetch("SELECT * FROM users WHERE email = ?", [$email['from']]);
        $userId = $user ? $user['id'] : null;
        
        // Insert message
        $messageId = $db->insert('ticket_messages', [
            'ticket_id' => $ticket['id'],
            'user_id' => $userId,
            'message' => $email['body'],
            'email_from' => $email['from'],
            'email_message_id' => $email['message_id']
        ]);
        
        // Save attachments
        foreach ($email['attachments'] as $attachment) {
            $fileName = basename($attachment['name']);
            $filePath = ATTACHMENTS_PATH . '/' . uniqid('tkt_' . $ticket['ticket_number'] . '_', true) . '_' . $fileName;
            
            if (file_put_contents($filePath, $attachment['content'])) {
                $db->insert('attachments', [
                    'ticket_message_id' => $messageId,
                    'file_name' => $attachment['name'],
                    'file_path' => $filePath,
                    'file_size' => $attachment['size'],
                    'mime_type' => $attachment['type']
                ]);
            }
        }
        
        // Update ticket status and timestamp
        $db->update('tickets', ['updated_at' => date('Y-m-d H:i:s')], ['id' => $ticket['id']]);
        
        // Add log
        addTicketLog($ticket['id'], 'email_reply', null, 'Risposta via email da ' . $email['from']);
        
        // Send notification to staff
        $this->notifyStaffAboutNewMessage($ticket, $email);
        
        return true;
    }
    
    /**
     * Create new ticket from email
     */
    private function createTicketFromEmail($user, $email) {
        $db = db();
        
        // Determine company from user or email domain
        $companyId = $user['company_id'];
        if (!$companyId) {
            $company = Company::getCompanyByEmailDomain($email['from']);
            $companyId = $company ? $company['company_id'] : null;
        }
        
        // If no company found, use generic
        if (!$companyId) {
            $genericCompany = Company::getGenericCompany();
            $companyId = $genericCompany ? $genericCompany['id'] : null;
        }
        
        // Determine category (use first available or default)
        $category = $db->fetch("SELECT * FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1");
        $categoryId = $category ? $category['id'] : 1;
        
        // Determine priority (default to medium)
        $priority = $db->fetch("SELECT * FROM priorities WHERE level = 2 LIMIT 1");
        $priorityId = $priority ? $priority['id'] : 2;
        
        // Generate ticket number
        $ticketNumber = generateTicketNumber();
        
        // Insert ticket
        $ticketId = $db->insert('tickets', [
            'ticket_number' => $ticketNumber,
            'user_id' => $user['id'],
            'company_id' => $companyId,
            'category_id' => $categoryId,
            'priority_id' => $priorityId,
            'subject' => $email['subject'],
            'status' => 'open',
            'email_thread_id' => $email['thread_id'],
            'source' => 'email'
        ]);
        
        // Insert message
        $messageId = $db->insert('ticket_messages', [
            'ticket_id' => $ticketId,
            'user_id' => $user['id'],
            'message' => $email['body'],
            'email_from' => $email['from'],
            'email_message_id' => $email['message_id']
        ]);
        
        // Save attachments
        foreach ($email['attachments'] as $attachment) {
            $fileName = basename($attachment['name']);
            $filePath = ATTACHMENTS_PATH . '/' . uniqid('tkt_' . $ticketNumber . '_', true) . '_' . $fileName;
            
            if (file_put_contents($filePath, $attachment['content'])) {
                $db->insert('attachments', [
                    'ticket_message_id' => $messageId,
                    'file_name' => $attachment['name'],
                    'file_path' => $filePath,
                    'file_size' => $attachment['size'],
                    'mime_type' => $attachment['type']
                ]);
            }
        }
        
        // Add log
        addTicketLog($ticketId, 'open', null, 'Ticket aperto via email');
        
        // Send notification to staff
        $this->notifyStaffAboutNewTicket($ticketId);
        
        // Send confirmation to client
        $this->sendTicketConfirmation($user['email'], $ticketNumber);
        
        return true;
    }
    
    /**
     * Notify admin about email from unregistered user
     */
    private function notifyAdminAboutUnregisteredEmail($email) {
        $siteName = getSetting('site_name', SITE_NAME);
        $siteEmail = getSetting('site_email', SITE_EMAIL);
        
        $subject = "[$siteName] Email da utente non registrato";
        $message = "Hai ricevuto un'email da un utente non registrato:\n\n";
        $message .= "Da: " . $email['from'] . "\n";
        $message .= "Oggetto: " . $email['subject'] . "\n\n";
        $message .= "Puoi registrare manualmente l'utente o rispondere direttamente.";
        
        // Get admin users
        $db = db();
        $admins = $db->fetchAll("SELECT email FROM users WHERE role_id = 1 AND is_active = 1");
        
        foreach ($admins as $admin) {
            $this->send($admin['email'], $subject, $message);
        }
    }
    
    /**
     * Notify staff about new ticket
     */
    private function notifyStaffAboutNewTicket($ticketId) {
        $db = db();
        $ticket = $db->fetch("SELECT * FROM tickets WHERE id = ?", [$ticketId]);
        $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$ticket['user_id']]);
        $category = $db->fetch("SELECT * FROM categories WHERE id = ?", [$ticket['category_id']]);
        $priority = $db->fetch("SELECT * FROM priorities WHERE id = ?", [$ticket['priority_id']]);
        $company = Company::getCompanyById($ticket['company_id']);
        
        $siteName = getSetting('site_name', SITE_NAME);
        $siteUrl = SITE_URL;
        
        $subject = "[$siteName] Nuovo ticket #" . $ticket['ticket_number'];
        $message = "E' stato aperto un nuovo ticket:\n\n";
        $message .= "Numero: " . $ticket['ticket_number'] . "\n";
        $message .= "Cliente: " . $user['first_name'] . ' ' . $user['last_name'] . "\n";
        $message .= "Email: " . $user['email'] . "\n";
        if ($company) {
            $message .= "Azienda: " . $company['name'] . "\n";
        }
        $message .= "Oggetto: " . $ticket['subject'] . "\n";
        $message .= "Categoria: " . $category['name'] . "\n";
        $message .= "Priorità: " . $priority['name'] . "\n\n";
        $message .= "Visualizza il ticket: " . $siteUrl . "/staff/ticket_view.php?id=" . $ticket['id'];
        
        // Get staff users that can access this category
        $staff = $db->fetchAll(
            "SELECT DISTINCT u.email 
             FROM users u 
             JOIN staff_categories sc ON u.id = sc.user_id 
             WHERE u.role_id = 2 AND u.is_active = 1 
             AND (sc.category_id = ? OR ? IN (SELECT category_id FROM staff_categories WHERE user_id = u.id))",
            [$ticket['category_id'], $ticket['category_id']]
        );
        
        // Also include admins
        $admins = $db->fetchAll("SELECT email FROM users WHERE role_id = 1 AND is_active = 1");
        $staff = array_merge($staff, $admins);
        
        foreach ($staff as $member) {
            $this->send($member['email'], $subject, $message);
        }
    }
    
    /**
     * Notify staff about new message in ticket
     */
    private function notifyStaffAboutNewMessage($ticket, $email) {
        $db = db();
        $user = $db->fetch("SELECT * FROM users WHERE id = ?", [$ticket['user_id']]);
        $category = $db->fetch("SELECT * FROM categories WHERE id = ?", [$ticket['category_id']]);
        $priority = $db->fetch("SELECT * FROM priorities WHERE id = ?", [$ticket['priority_id']]);
        $company = Company::getCompanyById($ticket['company_id']);
        
        $siteName = getSetting('site_name', SITE_NAME);
        $siteUrl = SITE_URL;
        
        $subject = "[$siteName] Nuovo messaggio nel ticket #" . $ticket['ticket_number'];
        $message = "E' stato aggiunto un nuovo messaggio al ticket:\n\n";
        $message .= "Numero: " . $ticket['ticket_number'] . "\n";
        $message .= "Cliente: " . $user['first_name'] . ' ' . $user['last_name'] . "\n";
        if ($company) {
            $message .= "Azienda: " . $company['name'] . "\n";
        }
        $message .= "Oggetto: " . $ticket['subject'] . "\n";
        $message .= "Da: " . $email['from'] . "\n\n";
        $message .= "Visualizza il ticket: " . $siteUrl . "/staff/ticket_view.php?id=" . $ticket['id'];
        
        // Get staff users that can access this category
        $staff = $db->fetchAll(
            "SELECT DISTINCT u.email 
             FROM users u 
             JOIN staff_categories sc ON u.id = sc.user_id 
             WHERE u.role_id = 2 AND u.is_active = 1 
             AND (sc.category_id = ? OR ? IN (SELECT category_id FROM staff_categories WHERE user_id = u.id))",
            [$ticket['category_id'], $ticket['category_id']]
        );
        
        // Also include admins
        $admins = $db->fetchAll("SELECT email FROM users WHERE role_id = 1 AND is_active = 1");
        $staff = array_merge($staff, $admins);
        
        // Don't notify the sender if they are staff
        foreach ($staff as $member) {
            if ($member['email'] !== $email['from']) {
                $this->send($member['email'], $subject, $message);
            }
        }
    }
    
    /**
     * Send ticket confirmation to client
     */
    private function sendTicketConfirmation($email, $ticketNumber) {
        $siteName = getSetting('site_name', SITE_NAME);
        $siteUrl = SITE_URL;
        
        $subject = "[$siteName] Ticket #$ticketNumber ricevuto";
        $message = "Gentile cliente,\n\n";
        $message .= "abbiamo ricevuto il suo ticket #$ticketNumber.\n\n";
        $message .= "Il nostro team lo esaminerà al più presto e le risponderà.\n\n";
        $message .= "Può monitorare lo stato del suo ticket qui: " . $siteUrl . "/client/ticket_view.php?number=$ticketNumber\n\n";
        $message .= "Cordiali saluti,\n";
        $message .= "Il team di supporto\n";
        
        $this->send($email, $subject, $message);
    }
}
