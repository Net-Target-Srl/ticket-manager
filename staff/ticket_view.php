<?php
/**
 * View Ticket Page (Staff)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . /../includes/companies.php;
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Check authentication
if (!Auth::isLoggedIn() || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    Security::redirect(SITE_URL . '/login');
    exit();
}

$user = Auth::getUser();
$siteName = getSetting('site_name', SITE_NAME);

// Get ticket ID
$ticketId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get ticket
$ticket = getTicketById($ticketId);

if (!$ticket) {
    header("HTTP/1.0 404 Not Found");
    include __DIR__ . '/../includes/errors/404.php';
    exit();
}

// Check if staff can access this category
if (!Auth::canAccessCategory($user['id'], $ticket['category_id']) && !Auth::hasRole('admin')) {
    header("HTTP/1.0 403 Forbidden");
    include __DIR__ . '/../includes/errors/403.php';
    exit();
}

// Get ticket details
$company = Company::getCompanyById($ticket["company_id"]);
$category = getCategoryById($ticket['category_id']);
$priority = getPriorityById($ticket['priority_id']);
$client = getUserById($ticket['user_id']);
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
        $isInternal = isset($_POST['is_internal']) ? 1 : 0;
        
        if (empty($message)) {
            $error = 'Il messaggio è obbligatorio.';
        } else {
            // Insert message
            $messageId = $db->insert('ticket_messages', [
                'ticket_id' => $ticket['id'],
                'user_id' => $user['id'],
                'message' => $message,
                'is_internal' => $isInternal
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
            addTicketLog($ticket['id'], 'reply', null, 'Risposta dello staff');
            
            // Send notification to client
            $siteUrl = SITE_URL;
            $subject = "[$siteName] Nuovo messaggio nel ticket #" . $ticket['ticket_number'];
            $notificationMessage = "E' stato aggiunto un nuovo messaggio al suo ticket:\n\n";
            $notificationMessage .= "Numero: " . $ticket['ticket_number'] . "\n";
            $notificationMessage .= "Oggetto: " . $ticket['subject'] . "\n\n";
            $notificationMessage .= "Visualizza il ticket: $siteUrl/client/ticket_view.php?id={$ticket['id']}\n\n";
            $notificationMessage .= "Può rispondere direttamente da questa pagina.";
            
            sendEmailNotification($client['email'], $subject, $notificationMessage);
            
            // Refresh messages
            $messages = getTicketMessages($ticket['id']);
            $success = 'Messaggio inviato con successo!';
        }
    }
}

// Handle status change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $newStatus = $_POST['status'];
        $oldStatus = $ticket['status'];
        
        if ($newStatus !== $oldStatus) {
            $db->update('tickets', ['status' => $newStatus], ['id' => $ticket['id']]);
            addTicketLog($ticket['id'], 'status_change', $oldStatus, $newStatus);
            
            // Refresh ticket
            $ticket = getTicketById($ticketId);
            $success = 'Stato aggiornato con successo!';
        }
    }
}

// Handle assignment change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_assignment'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $newAssignedTo = $_POST['assigned_to'];
        $oldAssignedTo = $ticket['assigned_to'];
        
        if ($newAssignedTo !== $oldAssignedTo) {
            $db->update('tickets', ['assigned_to' => $newAssignedTo === '0' ? null : $newAssignedTo], ['id' => $ticket['id']]);
            
            $assignedUser = $newAssignedTo !== '0' ? getUserById($newAssignedTo) : null;
            $oldAssignedUser = $oldAssignedTo ? getUserById($oldAssignedTo) : null;
            
            addTicketLog($ticket['id'], 'assign', 
                $oldAssignedUser ? $oldAssignedUser['first_name'] . ' ' . $oldAssignedUser['last_name'] : 'Non assegnato',
                $assignedUser ? $assignedUser['first_name'] . ' ' . $assignedUser['last_name'] : 'Non assegnato'
            );
            
            // Refresh ticket
            $ticket = getTicketById($ticketId);
            $success = 'Assegnazione aggiornata con successo!';
        }
    }
}

// Handle priority change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_priority'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $newPriorityId = (int)$_POST['priority_id'];
        $oldPriorityId = $ticket['priority_id'];
        
        if ($newPriorityId !== $oldPriorityId) {
            $db->update('tickets', ['priority_id' => $newPriorityId], ['id' => $ticket['id']]);
            addTicketLog($ticket['id'], 'priority_change', $oldPriorityId, $newPriorityId);
            
            // Refresh ticket
            $ticket = getTicketById($ticketId);
            $priority = getPriorityById($ticket['priority_id']);
            $success = 'Priorità aggiornata con successo!';
        }
    }
}

// Get staff users for assignment
$staffUsers = Auth::getAllUsers(['admin', 'staff'], 1);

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
                        <a href="<?php echo SITE_URL; ?>/staff/tickets" class="btn btn-outline-secondary me-2">
                            <i class="bi bi-arrow-left me-1"></i> Indietro
                        </a>
                        <?php if ($ticket['status'] !== 'closed'): ?>
                            <div class="btn-group">
                                <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-three-dots me-1"></i> Azioni
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li>
                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#changeStatusModal">
                                            <i class="bi bi-arrow-repeat me-2"></i> Cambia stato
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#changeAssignmentModal">
                                            <i class="bi bi-person-check me-2"></i> Assegna a...
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#changePriorityModal">
                                            <i class="bi bi-exclamation-triangle me-2"></i> Cambia priorità
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="" onsubmit="return confirm('Sei sicuro di voler chiudere questo ticket?');">
                                            <input type="hidden" name="change_status" value="1">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                            <input type="hidden" name="status" value="closed">
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="bi bi-x-circle me-2"></i> Chiudi ticket
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        <?php endif; ?>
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
                                <dl class="row mb-0">
                                    <dt class="col-sm-4">Cliente:</dt>
                                    <dd class="col-sm-8">
                                        <?php echo $client ? Security::escape($client['first_name'] . ' ' . $client['last_name']) : 'N/D'; ?>
                                        <?php if ($client): ?>

                                    <dt class="col-sm-4">Azienda:</dt>
                                    <dd class="col-sm-8">
                                        <?php echo $company ? Security::escape($company['name']) : 'N/D'; ?>
                                    </dd>
                                            <br><small class="text-muted"><?php echo Security::escape($client['email']); ?></small>
                                        <?php endif; ?>
                                    </dd>
                                    
                                    <dt class="col-sm-4">Aperto il:</dt>
                                    <dd class="col-sm-8"><?php echo formatDate($ticket['created_at']); ?></dd>
                                    
                                    <dt class="col-sm-4">Ultimo aggiornamento:</dt>
                                    <dd class="col-sm-8"><?php echo formatDate($ticket['updated_at']); ?></dd>
                                    
                                    <dt class="col-sm-4">Assegnato a:</dt>
                                    <dd class="col-sm-8">
                                        <?php 
                                        if ($ticket['assigned_to']) {
                                            $assignedUser = getUserById($ticket['assigned_to']);
                                            echo Security::escape($assignedUser['first_name'] . ' ' . $assignedUser['last_name']);
                                        } else {
                                            echo '<span class="text-muted">Non assegnato</span>';
                                        }
                                        ?>
                                    </dd>
                                    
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
                                $isClient = ($message['user_id'] === $client['id'] || $message['email_from'] === $client['email']);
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
                                if ($message['user_id'] === null && $message['email_from'] !== $client['email']) {
                                    $messageClass = 'message-staff';
                                }
                                
                                // Check if message is internal
                                $isInternalMessage = $message['is_internal'];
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
                                                    <?php if ($isInternalMessage): ?>
                                                        <span class="badge bg-secondary ms-2">Interno</span>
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
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="is_internal" name="is_internal">
                                    <label class="form-check-label" for="is_internal">
                                        Messaggio interno (solo staff)
                                    </label>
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
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Cronologia</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($logs)): ?>
                            <p class="text-muted">Nessuna attività registrata.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Data</th>
                                            <th>Utente</th>
                                            <th>Azione</th>
                                            <th>Dettagli</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($logs as $log): ?>
                                            <tr>
                                                <td><?php echo formatDate($log['created_at']); ?></td>
                                                <td>
                                                    <?php 
                                                    if ($log['user_id']) {
                                                        $logUser = getUserById($log['user_id']);
                                                        echo Security::escape($logUser['first_name'] . ' ' . $logUser['last_name']);
                                                    } else {
                                                        echo 'Sistema';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo Security::escape($log['action']); ?></td>
                                                <td>
                                                    <?php 
                                                    if ($log['old_value'] && $log['new_value']) {
                                                        echo Security::escape($log['old_value']) . ' → ' . Security::escape($log['new_value']);
                                                    } elseif ($log['new_value']) {
                                                        echo Security::escape($log['new_value']);
                                                    }
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Change Status Modal -->
    <div class="modal fade" id="changeStatusModal" tabindex="-1" aria-labelledby="changeStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="change_status" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="changeStatusModalLabel">Cambia stato</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="status" class="form-label">Nuovo stato</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="">Seleziona uno stato</option>
                                <option value="open" <?php echo $ticket['status'] === 'open' ? 'selected' : ''; ?>>Aperto</option>
                                <option value="pending" <?php echo $ticket['status'] === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                                <option value="resolved" <?php echo $ticket['status'] === 'resolved' ? 'selected' : ''; ?>>Risolto</option>
                                <option value="closed" <?php echo $ticket['status'] === 'closed' ? 'selected' : ''; ?>>Chiuso</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Salva</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Change Assignment Modal -->
    <div class="modal fade" id="changeAssignmentModal" tabindex="-1" aria-labelledby="changeAssignmentModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="change_assignment" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="changeAssignmentModalLabel">Assegna ticket</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="assigned_to" class="form-label">Assegna a</label>
                            <select class="form-select" id="assigned_to" name="assigned_to" required>
                                <option value="0">Non assegnato</option>
                                <?php foreach ($staffUsers as $staff): ?>
                                    <option value="<?php echo $staff['id']; ?>" 
                                        <?php echo $ticket['assigned_to'] === $staff['id'] ? 'selected' : ''; ?>>
                                        <?php echo Security::escape($staff['first_name'] . ' ' . $staff['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Salva</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Change Priority Modal -->
    <div class="modal fade" id="changePriorityModal" tabindex="-1" aria-labelledby="changePriorityModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="change_priority" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="changePriorityModalLabel">Cambia priorità</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="priority_id" class="form-label">Nuova priorità</label>
                            <select class="form-select" id="priority_id" name="priority_id" required>
                                <?php foreach ($priorities as $priority): ?>
                                    <option value="<?php echo $priority['id']; ?>" 
                                        <?php echo $ticket['priority_id'] === $priority['id'] ? 'selected' : ''; ?>>
                                        <?php echo Security::escape($priority['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Salva</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
</body>
</html>
