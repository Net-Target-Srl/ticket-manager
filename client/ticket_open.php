<?php
/**
 * Open New Ticket Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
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

// Get categories and priorities
$categories = getCategories();
$priorities = getPriorities();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['open_ticket'])) {
    $db = db();
    
    // Validate CSRF token
    if (!Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token di sicurezza non valido.';
    } else {
        $subject = Security::sanitize($_POST['subject'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $priorityId = (int)($_POST['priority_id'] ?? 3);
        $message = Security::sanitize($_POST['message'] ?? '');
        
        $errors = [];
        
        if (empty($subject)) {
            $errors[] = 'L\'oggetto è obbligatorio.';
        }
        
        if ($categoryId <= 0) {
            $errors[] = 'Seleziona una categoria valida.';
        }
        
        if (empty($message)) {
            $errors[] = 'Il messaggio è obbligatorio.';
        }
        
        // Check reCAPTCHA
        $recaptchaEnabled = getSetting('recaptcha_enabled', RECAPTCHA_ENABLED) == '1';
        if ($recaptchaEnabled && !verifyRecaptcha($_POST['g-recaptcha-response'] ?? '')) {
            $errors[] = 'Verifica reCAPTCHA fallita.';
        }
        
        if (empty($errors)) {
            // Generate ticket number
            $ticketNumber = generateTicketNumber();
            
            // Insert ticket
            $ticketId = $db->insert('tickets', [
                'ticket_number' => $ticketNumber,
                'user_id' => $user['id'],
                'category_id' => $categoryId,
                'priority_id' => $priorityId,
                'subject' => $subject,
                'status' => 'open',
                'source' => 'web'
            ]);
            
            // Insert message
            $messageId = $db->insert('ticket_messages', [
                'ticket_id' => $ticketId,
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
                        $upload = Security::uploadFile($file, ATTACHMENTS_PATH, 'tkt_' . $ticketNumber . '_');
                        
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
            
            // Add log
            addTicketLog($ticketId, 'open', null, 'Ticket aperto dal cliente');
            
            // Send notification to staff
            $category = getCategoryById($categoryId);
            $priority = getPriorityById($priorityId);
            
            $siteUrl = SITE_URL;
            $subject = "[$siteName] Nuovo ticket #$ticketNumber";
            $message = "E' stato aperto un nuovo ticket:\n\n";
            $message .= "Numero: $ticketNumber\n";
            $message .= "Cliente: {$user['first_name']} {$user['last_name']}\n";
            $message .= "Email: {$user['email']}\n";
            $message .= "Oggetto: $subject\n";
            $message .= "Categoria: {$category['name']}\n";
            $message .= "Priorità: {$priority['name']}\n\n";
            $message .= "Visualizza il ticket: $siteUrl/staff/ticket_view.php?id=$ticketId";
            
            // Get staff users that can access this category
            $staff = $db->fetchAll(
                "SELECT DISTINCT u.email 
                 FROM users u 
                 JOIN staff_categories sc ON u.id = sc.user_id 
                 WHERE u.role_id = 2 AND u.is_active = 1 
                 AND sc.category_id = ?",
                [$categoryId]
            );
            
            // Also include admins
            $admins = $db->fetchAll("SELECT email FROM users WHERE role_id = 1 AND is_active = 1");
            $staff = array_merge($staff, $admins);
            
            foreach ($staff as $member) {
                sendEmailNotification($member['email'], $subject, $message);
            }
            
            // Send confirmation to client
            $clientSubject = "[$siteName] Ticket #$ticketNumber ricevuto";
            $clientMessage = "Gentile {$user['first_name']},\n\n";
            $clientMessage .= "abbiamo ricevuto il suo ticket #$ticketNumber.\n\n";
            $clientMessage .= "Il nostro team lo esaminerà al più presto e le risponderà.\n\n";
            $clientMessage .= "Può monitorare lo stato del suo ticket qui: $siteUrl/client/ticket_view.php?id=$ticketId\n\n";
            $clientMessage .= "Cordiali saluti,\n";
            $clientMessage .= "Il team di supporto";
            
            sendEmailNotification($user['email'], $clientSubject, $clientMessage);
            
            // Redirect to ticket view
            Security::redirect(SITE_URL . "/client/ticket/view?id=$ticketId");
            exit();
        }
    }
}

// Generate CSRF token
$csrfToken = Security::generateCsrfToken();
$recaptchaEnabled = getSetting('recaptcha_enabled', RECAPTCHA_ENABLED) == '1';
$recaptchaSiteKey = getSetting('recaptcha_site_key', RECAPTCHA_SITE_KEY);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuovo Ticket | <?php echo Security::escape($siteName); ?></title>
    <link href="<?php echo SITE_URL; ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <?php if ($recaptchaEnabled && $recaptchaSiteKey): ?>
        <?php if (getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v2'): ?>
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        <?php else: ?>
            <script src="https://www.google.com/recaptcha/api.js?render=<?php echo $recaptchaSiteKey; ?>" async defer></script>
        <?php endif; ?>
    <?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/../includes/layout/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include __DIR__ . '/../includes/layout/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Nuovo Ticket</h1>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <?php echo Security::escape($error); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-1"><?php echo Security::escape($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="" enctype="multipart/form-data">
                            <input type="hidden" name="open_ticket" value="1">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            
                            <div class="mb-3">
                                <label for="subject" class="form-label">Oggetto <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="subject" name="subject" 
                                       value="<?php echo isset($subject) ? Security::escape($subject) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="category_id" class="form-label">Categoria <span class="text-danger">*</span></label>
                                    <select class="form-select" id="category_id" name="category_id" required>
                                        <option value="">Seleziona una categoria</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo (isset($categoryId) && $categoryId == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo Security::escape($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="priority_id" class="form-label">Priorità</label>
                                    <select class="form-select" id="priority_id" name="priority_id">
                                        <?php foreach ($priorities as $priority): ?>
                                            <option value="<?php echo $priority['id']; ?>" 
                                                <?php echo (isset($priorityId) && $priorityId == $priority['id']) ? 'selected' : ''; ?>>
                                                <?php echo Security::escape($priority['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="message" class="form-label">Messaggio <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="message" name="message" rows="10" required>
<?php echo isset($message) ? Security::escape($message) : ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="attachments" class="form-label">Allegati</label>
                                <input type="file" class="form-control" id="attachments" name="attachments[]" multiple>
                                <small class="form-text text-muted">
                                    Puoi caricare più file. Dimensione massima: <?php echo MAX_ATTACHMENT_SIZE / 1024 / 1024; ?>MB
                                </small>
                            </div>
                            
                            <?php if ($recaptchaEnabled): ?>
                                <?php if (getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v2'): ?>
                                    <div class="mb-3">
                                        <div class="g-recaptcha" data-sitekey="<?php echo $recaptchaSiteKey; ?>"></div>
                                    </div>
                                <?php else: ?>
                                    <input type="hidden" id="recaptcha-response" name="g-recaptcha-response">
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between">
                                <a href="<?php echo SITE_URL; ?>/client/dashboard" class="btn btn-outline-secondary">
                                    <i class="bi bi-arrow-left me-1"></i> Indietro
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i> Invia Ticket
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
    
    <?php if ($recaptchaEnabled && getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v3'): ?>
        <script>
            grecaptcha.ready(function() {
                grecaptcha.execute('<?php echo $recaptchaSiteKey; ?>', {action: 'ticket_open'}).then(function(token) {
                    document.getElementById('recaptcha-response').value = token;
                });
            });
        </script>
    <?php endif; ?>
</body>
</html>
