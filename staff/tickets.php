<?php
/**
 * Staff Tickets List Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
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

// Get filter parameters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : null;
$status = isset($_GET['status']) ? $_GET['status'] : null;
$priorityId = isset($_GET['priority']) ? (int)$_GET['priority'] : null;
$assignedTo = isset($_GET['assigned']) ? (int)$_GET['assigned'] : null;
$search = isset($_GET['search']) ? Security::sanitize($_GET['search']) : '';

// Get tickets
$tickets = getStaffTickets($user['id'], $categoryId, $status, $priorityId, $limit, $offset);

// Get total count for pagination
$totalTickets = count(getStaffTickets($user['id'], $categoryId, $status, $priorityId));
$totalPages = ceil($totalTickets / $limit);

// Get filter options
$categories = getCategories();
$priorities = getPriorities();
$staffUsers = Auth::getAllUsers(['staff'], 1);

// Add current user to staff list for filter
$staffUsers[] = $user;

// Get unread messages count for each ticket
$db = db();
foreach ($tickets as &$ticket) {
    $ticket['unread_messages'] = $db->fetch(
        "SELECT COUNT(*) as count FROM ticket_messages tm 
         LEFT JOIN ticket_message_reads tmr ON tm.id = tmr.message_id AND tmr.user_id = ?
         WHERE tm.ticket_id = ? AND tmr.id IS NULL AND tm.user_id != ?",
        [$user['id'], $ticket['id'], $user['id']]
    )['count'];
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $action = $_POST['action'];
    $ticketIds = $_POST['ticket_ids'] ?? [];
    
    if (!empty($ticketIds) && Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        foreach ($ticketIds as $ticketId) {
            $ticketId = (int)$ticketId;
            
            switch ($action) {
                case 'assign_to_me':
                    $db->update('tickets', ['assigned_to' => $user['id']], ['id' => $ticketId]);
                    addTicketLog($ticketId, 'assign', null, 'Assegnato a ' . $user['first_name'] . ' ' . $user['last_name']);
                    break;
                
                case 'mark_open':
                    $db->update('tickets', ['status' => 'open'], ['id' => $ticketId]);
                    addTicketLog($ticketId, 'status_change', 'pending', 'open');
                    break;
                
                case 'mark_pending':
                    $db->update('tickets', ['status' => 'pending'], ['id' => $ticketId]);
                    addTicketLog($ticketId, 'status_change', 'open', 'pending');
                    break;
                
                case 'mark_resolved':
                    $db->update('tickets', ['status' => 'resolved'], ['id' => $ticketId]);
                    addTicketLog($ticketId, 'status_change', null, 'resolved');
                    break;
                
                case 'mark_closed':
                    $db->update('tickets', ['status' => 'closed'], ['id' => $ticketId]);
                    addTicketLog($ticketId, 'status_change', null, 'closed');
                    break;
            }
        }
        
        // Refresh tickets
        $tickets = getStaffTickets($user['id'], $categoryId, $status, $priorityId, $limit, $offset);
        $success = 'Azione eseguita con successo!';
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
    <title>Ticket | <?php echo Security::escape($siteName); ?></title>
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
                    <h1 class="h2">Ticket</h1>
                </div>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <?php echo Security::escape($success); ?>
                    </div>
                <?php endif; ?>
                
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row g-3">
                                <div class="col-md-2">
                                    <select name="category" class="form-select">
                                        <option value="">Tutte le categorie</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                <?php echo $categoryId === $category['id'] ? 'selected' : ''; ?>>
                                                <?php echo Security::escape($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="status" class="form-select">
                                        <option value="">Tutti gli stati</option>
                                        <option value="open" <?php echo $status === 'open' ? 'selected' : ''; ?>>Aperti</option>
                                        <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                                        <option value="resolved" <?php echo $status === 'resolved' ? 'selected' : ''; ?>>Risolti</option>
                                        <option value="closed" <?php echo $status === 'closed' ? 'selected' : ''; ?>>Chiusi</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="priority" class="form-select">
                                        <option value="">Tutte le priorità</option>
                                        <?php foreach ($priorities as $priority): ?>
                                            <option value="<?php echo $priority['id']; ?>" 
                                                <?php echo $priorityId === $priority['id'] ? 'selected' : ''; ?>>
                                                <?php echo Security::escape($priority['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <select name="assigned" class="form-select">
                                        <option value="">Tutti gli assegnatari</option>
                                        <option value="0" <?php echo $assignedTo === 0 ? 'selected' : ''; ?>>Non assegnati</option>
                                        <?php foreach ($staffUsers as $staff): ?>
                                            <option value="<?php echo $staff['id']; ?>" 
                                                <?php echo $assignedTo === $staff['id'] ? 'selected' : ''; ?>>
                                                <?php echo Security::escape($staff['first_name'] . ' ' . $staff['last_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Cerca..." 
                                           value="<?php echo Security::escape($search); ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="bi bi-funnel me-1"></i> Filtra
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if (empty($tickets)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i> Nessun ticket trovato.
                    </div>
                <?php else: ?>
                    <form method="POST" action="">
                        <input type="hidden" name="bulk_action" value="1">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        
                        <div class="card mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <select name="action" class="form-select form-select-sm" style="width: 200px;">
                                            <option value="">Azioni di massa</option>
                                            <option value="assign_to_me">Assegna a me</option>
                                            <option value="mark_open">Segna come aperto</option>
                                            <option value="mark_pending">Segna come in attesa</option>
                                            <option value="mark_resolved">Segna come risolto</option>
                                            <option value="mark_closed">Segna come chiuso</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary ms-2">
                                            <i class="bi bi-check-lg me-1"></i> Applica
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>
                                                    <input type="checkbox" id="selectAll" class="form-check-input">
                                                </th>
                                                <th>#</th>
                                                <th>Oggetto</th>
                                                <th>Cliente</th>
                                                <th>Categoria</th>
                                                <th>Priorità</th>
                                                <th>Stato</th>
                                                <th>Assegnato a</th>
                                                <th>Messaggi non letti</th>
                                                <th>Ultimo aggiornamento</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tickets as $ticket): ?>
                                                <tr class="<?php echo $ticket['unread_messages'] > 0 ? 'table-active' : ''; ?>">
                                                    <td>
                                                        <input type="checkbox" name="ticket_ids[]" 
                                                               value="<?php echo $ticket['id']; ?>" 
                                                               class="form-check-input">
                                                    </td>
                                                    <td>
                                                        <a href="<?php echo SITE_URL; ?>/staff/ticket/view?id=<?php echo $ticket['id']; ?>">
                                                            <?php echo Security::escape($ticket['ticket_number']); ?>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <a href="<?php echo SITE_URL; ?>/staff/ticket/view?id=<?php echo $ticket['id']; ?>">
                                                            <?php echo Security::escape(truncate($ticket['subject'], 40)); ?>
                                                        </a>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $client = getUserById($ticket['user_id']);
                                                        echo $client ? Security::escape($client['first_name'] . ' ' . $client['last_name']) : 'N/D';
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $category = getCategoryById($ticket['category_id']);
                                                        echo $category ? Security::escape($category['name']) : 'N/D';
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        $priority = getPriorityById($ticket['priority_id']);
                                                        if ($priority):
                                                        ?>
                                                            <span class="badge <?php echo getPriorityBadgeClass($priority['id']); ?>">
                                                                <?php echo Security::escape($priority['name']); ?>
                                                            </span>
                                                        <?php else: ?>
                                                            N/D
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="badge <?php echo getStatusBadgeClass($ticket['status']); ?>">
                                                            <?php echo ucfirst(Security::escape($ticket['status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <?php 
                                                        if ($ticket['assigned_to']) {
                                                            $assignedUser = getUserById($ticket['assigned_to']);
                                                            echo Security::escape($assignedUser['first_name'] . ' ' . $assignedUser['last_name']);
                                                        } else {
                                                            echo '<span class="text-muted">Non assegnato</span>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td>
                                                        <?php if ($ticket['unread_messages'] > 0): ?>
                                                            <span class="badge bg-danger">
                                                                <?php echo $ticket['unread_messages']; ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-muted">0</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo formatDate($ticket['updated_at']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <nav aria-label="Page navigation">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>&category=<?php echo $categoryId; ?>&status=<?php echo $status; ?>&priority=<?php echo $priorityId; ?>&assigned=<?php echo $assignedTo; ?>&search=<?php echo urlencode($search); ?>" aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo $categoryId; ?>&status=<?php echo $status; ?>&priority=<?php echo $priorityId; ?>&assigned=<?php echo $assignedTo; ?>&search=<?php echo urlencode($search); ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>&category=<?php echo $categoryId; ?>&status=<?php echo $status; ?>&priority=<?php echo $priorityId; ?>&assigned=<?php echo $assignedTo; ?>&search=<?php echo urlencode($search); ?>" aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
    
    <script>
        // Select all checkboxes
        document.getElementById('selectAll').addEventListener('click', function(e) {
            const checkboxes = document.querySelectorAll('input[name="ticket_ids[]"]');
            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
            });
        });
    </script>
</body>
</html>
