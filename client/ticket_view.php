<?php
/**
 * View Ticket Page (Client)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . /../includes/companies.php;
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Check authentication
if (!Auth::isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'staff', 'client'])) {
    Security::redirect(SITE_URL . '/login');
    exit();
}

$user = Auth::getUser();
$siteName = getSetting('site_name', SITE_NAME);

// Get ticket ID
$ticketId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$ticketNumber = isset($_GET['number']) ? Security::sanitize($_GET['number']) : null;

// Get ticket by ID or number
$ticket = null;
if ($ticketId > 0) {
    $ticket = getTicketById($ticketId);
} elseif ($ticketNumber) {
    $ticket = getTicketByNumber($ticketNumber);
    $ticketId = $ticket ? $ticket['id'] : 0;
}

if (!$ticket) {
    header("HTTP/1.0 404 Not Found");
    include __DIR__ . '/../includes/errors/404.php';
$company = Company::getCompanyById($ticket["company_id"]);
    exit();
}

// Check if user can access this ticket
if ($user['role'] === 'client' && $ticket['user_id'] !== $user['id']) {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/../includes/errors/403.php';
    exit();
}

// Get ticket details
$category = getCategoryById($ticket['category_id']);
$priority = getPriorityById($ticket['priority_id']);
$messages = getTicketMessages($ticket['id']);
$logs = getTicketLogs($ticket['id']);

// Mark messages as read for this user
$db = db();
foreach ($messages as $message) {
    if ($message['user_id'] != $user['id']) {
        // Check if already read
        $read = $db->fetch(
            "SELECT * FROM ticket_message_reads WHERE message_id = ? AND user_id = ?",
            [$message['id'], $user['id']]
        );
        
        if (!$read) {
            $db->insert('ticket_message_reads', [
                'message_id' => $message['id'],
                'user_id' => $user['id'],
                'read_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
}

// Handle reply form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply'])) {
    // Validate CSRF token
    if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token di sicurezza non valido.';
    } else {
        $message = Security::sanitize($_POST['message'] ?? '');
        
        if (empty($message)) {
            $error = 'Il messaggio è obbligatorio.';
        } else {
            // Insert message
            $messageId = $db->insert('ticket_messages', [
                'ticket_id' => $ticket['id'],
                'user_id' => $user['id'],
                'message' => $message
            ]);
            
            // Handle file uploads
            if (isset($_FILES['attachments']) && !empty($_FILES['attachments']['name'][0])) {
                $attachments = $_FILES['attachments'];
                $fileCount = count($attachments['name']);
                
                for ($i = 0; $i < $fileCount; $i++) {
                    $file = [
                        'name' => $attachments['name'][$i],
                        'type' => $attachments['type'][$i],
                        'tmp_name' => $attachments['tmp_name'][$i],
                        'error' => $attachments['error'][$i],
                        'size' => $attachments['size'][$i]
                    ];
                    
                    if ($file['error'] === UPLOAD_ERR_OK) {
                        $upload = Security::uploadFile($file, ATTACHMENTS_PATH, 'tkt_' . $ticket['ticket_number'] . '_');
                        
                        if ($upload['success']) {
                            $db->insert('attachments', [
                                'ticket_message_id' => $messageId,
                                'file_name' => $upload['file_name'],
                                'file_path' => $upload['file_path'],
                                'file_size' => $upload['size'],
                                'mime_type' => $upload['mime_type']
                            ]);
                        }
                    }
                }
            }
            
            // Update ticket status and timestamp
            $db->update('tickets', ['updated_at' => date('Y-m-d H:i:s')], ['id' => $ticket['id']]);
            
            // Add log
            addTicketLog($ticket['id'], 'reply', null, 'Risposta del cliente');
            
            // Send notification to staff
            $siteUrl = SITE_URL;
            $subject = "[$siteName] Nuovo messaggio nel ticket #" . $ticket['ticket_number'];
            $notificationMessage = "E' stato aggiunto un nuovo messaggio al ticket:\n\n";
            $notificationMessage .= "Numero: " . $ticket['ticket_number'] . "\n";
            $notificationMessage .= "Cliente: {$user['first_name']} {$user['last_name']}\n";
            $notificationMessage .= "Oggetto: " . $ticket['subject'] . "\n\n";
            $notificationMessage .= "Visualizza il ticket: $siteUrl/staff/ticket_view.php?id={$ticket['id']}";
            
            // Get staff users that can access this category
            $staff = $db->fetchAll(
                "SELECT DISTINCT u.email 
                 FROM users u 
                 JOIN staff_categories sc ON u.id = sc.user_id 
                 WHERE u.role_id = 2 AND u.is_active = 1 
                 AND sc.category_id = ?",
                [$ticket['category_id']]
            );
            
            // Also include admins
            $admins = $db->fetchAll("SELECT email FROM users WHERE role_id = 1 AND is_active = 1");
            $staff = array_merge($staff, $admins);
            
            foreach ($staff as $member) {
                sendEmailNotification($member['email'], $subject, $notificationMessage);
            }
            
            // Refresh messages
            $messages = getTicketMessages($ticket['id']);
            $success = 'Messaggio inviato con successo!';
        }
    }
}

// Generate CSRF token
$csrfToken = Security::generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo Security::escape($ticket['ticket_number']); ?> | <?php echo Security::escape($siteName); ?></title>
    <link href="<?php echo SITE_URL; ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/layout/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../includes/layout/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Ticket #<?php echo Security::escape($ticket['ticket_number']); ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="<?php echo SITE_URL; ?>/client/dashboard" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Indietro
                        </a>
                    </div>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo Security::escape($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <?php echo Security::escape($success); ?>
                    </div>
                <?php endif; ?>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><?php echo Security::escape($ticket['subject']); ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <dl class="row mb-0">
                                    <dt class="col-sm-4">Numero:</dt>
                                    <dd class="col-sm-8">#<?php echo Security::escape($ticket['ticket_number']); ?></dd>
                                    
                                    <dt class="col-sm-4">Stato:</dt>
                                    <dd class="col-sm-8">
                                        <span class="badge <?php echo getStatusBadgeClass($ticket['status']); ?>">
                                            <?php echo ucfirst(Security::escape($ticket['status'])); ?>
                                        </span>
                                    </dd>
                                    
                                    <dt class="col-sm-4">Categoria:</dt>
                                    <dd class="col-sm-8">
                                        <?php echo $category ? Security::escape($category['name']) : 'N/D'; ?>
                                    </dd>
                                    
                                    <dt class="col-sm-4">Priorità:</dt>
                                    <dd class="col-sm-8">
                                        <?php if ($priority): ?>
                                            <span class="badge <?php echo getPriorityBadgeClass($priority['id']); ?>">
                                                <?php echo Security::escape($priority['name']); ?>
                                            </span>
                                        <?php else: ?>
                                            N/D
                                        <?php endif; ?>
                                    </dd>
                                </dl>
                            </div>
                            <div class="col-md-6">

                                    <dt class="col-sm-4">Azienda:</dt>
                                    <dd class="col-sm-8">
                                        <?php echo $company ? Security::escape($company['name']) : 'N/D'; ?>
                                    </dd>
                                <dl class="row mb-0">
                                    <dt class="col-sm-4">Aperto il:</dt>
                                    <dd class="col-sm-8"><?php echo formatDate($ticket['created_at']); ?></dd>
                                    
                                    <dt class="col-sm-4">Ultimo aggiornamento:</dt>
                                    <dd class="col-sm-8"><?php echo formatDate($ticket['updated_at']); ?></dd>
                                    
                                    <?php if ($ticket['assigned_to']): ?>
                                        <?php $assignedUser = getUserById($ticket['assigned_to']); ?>
                                        <dt class="col-sm-4">Assegnato a:</dt>
                                        <dd class="col-sm-8">
                                            <?php echo Security::escape($assignedUser['first_name'] . ' ' . $assignedUser['last_name']); ?>
                                        </dd>
                                    <?php endif; ?>
                                    
                                    <dt class="col-sm-4">Sorgente:</dt>
                                    <dd class="col-sm-8">
                                        <span class="badge bg-info">
                                            <?php echo ucfirst(Security::escape($ticket['source'])); ?>
                                        </span>
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Messaggi</h5>
                    </div>
                    <div class="card-body">
                        <div class="message-list">
                            <?php foreach ($messages as $message): ?>
                                <?php 
                                $messageUser = $message['user_id'] ? getUserById($message['user_id']) : null;
                                $attachments = getMessageAttachments($message['id']);
                                $isClient = ($message['user_id'] === $user['id'] || $message['email_from'] === $user['email']);
                                $isStaff = in_array($user['role'], ['admin', 'staff']);
                                
                                // Determine if message is internal (only visible to staff)
                                $isInternal = $message['is_internal'] && !$isStaff;
                                
                                if ($isInternal) continue;
                                
                                $senderName = 'Sistema';
                                $senderEmail = '';
                                
                                if ($messageUser) {
                                    $senderName = $messageUser['first_name'] . ' ' . $messageUser['last_name'];
                                    $senderEmail = $messageUser['email'];
                                } elseif ($message['email_from']) {
                                    $senderName = $message['email_from'];
                                    $senderEmail = $message['email_from'];
                                }
                                
                                $senderAvatar = getGravatarUrl($senderEmail, 40);
                                $messageClass = $isClient ? 'message-client' : 'message-staff';
                                if ($message['user_id'] === null && $message['email_from'] !== $user['email']) {
                                    $messageClass = 'message-staff';
                                }
                                ?>
                                
                                <div class="message <?php echo $messageClass; ?> mb-4">
                                    <div class="d-flex mb-2">
                                        <img src="<?php echo $senderAvatar; ?>" alt="" class="rounded-circle me-2" width="40" height="40">
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0">
                                                    <?php echo Security::escape($senderName); ?>
                                                    <?php if ($message['email_from'] && !$messageUser): ?>
                                                        <small class="text-muted">(<?php echo Security::escape($message['email_from']); ?>)</small>
                                                    <?php endif; ?>
                                                </h6>
                                                <small class="text-muted"><?php echo formatDate($message['created_at']); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="message-content">
                                        <p class="mb-2"><?php echo nl2br(Security::escape($message['message'])); ?></p>
                                        
                                        <?php if (!empty($attachments)): ?>
                                            <div class="attachments mt-2">
                                                <strong>Allegati:</strong>
                                                <div class="mt-1">
                                                    <?php foreach ($attachments as $attachment): ?>
                                                        <div class="attachment mb-1">
                                                            <a href="<?php echo SITE_URL; ?>/download.php?file=<?php echo urlencode($attachment['file_path']); ?>" 
                                                               class="btn btn-sm btn-outline-primary" target="_blank">
                                                                <i class="bi bi-paperclip me-1"></i> 
                                                                <?php echo Security::escape($attachment['file_name']); ?> 
                                                                (<?php echo formatFileSize($attachment['file_size']); ?>)
                                                            </a>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <?php if ($ticket['status'] !== 'closed'): ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Aggiungi una risposta</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <input type="hidden" name="reply" value="1">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                
                                <div class="mb-3">
                                    <label for="message" class="form-label">Messaggio <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="attachments" class="form-label">Allegati</label>
                                    <input type="file" class="form-control" id="attachments" name="attachments[]" multiple>
                                    <small class="form-text text-muted">
                                        Puoi caricare più file. Dimensione massima: <?php echo MAX_ATTACHMENT_SIZE / 1024 / 1024; ?>MB
                                    </small>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i> Invia risposta
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i> 
                        Questo ticket è chiuso. Non puoi aggiungere nuove risposte.
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
</body>
</html>
