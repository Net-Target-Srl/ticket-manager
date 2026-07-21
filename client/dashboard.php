<?php
/**
 * Client Dashboard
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

// Get client tickets
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$tickets = getClientTickets($user['id'], $limit, $offset);
$totalTickets = count(getClientTickets($user['id']));
$totalPages = ceil($totalTickets / $limit);

// Get categories for filter
$categories = getCategories();
$priorities = getPriorities();

// Handle status filter
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
if ($statusFilter !== 'all') {
    $tickets = array_filter($tickets, function($ticket) use ($statusFilter) {
        return $ticket['status'] === $statusFilter;
    });
}

// Get unread messages count for each ticket
foreach ($tickets as &$ticket) {
    $db = db();
    $ticket['unread_messages'] = $db->fetch(
        "SELECT COUNT(*) as count FROM ticket_messages tm 
         LEFT JOIN ticket_message_reads tmr ON tm.id = tmr.message_id AND tmr.user_id = ?
         WHERE tm.ticket_id = ? AND tmr.id IS NULL AND tm.user_id != ?",
        [$user['id'], $ticket['id'], $user['id']]
    )['count'];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?php echo Security::escape($siteName); ?></title>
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
                    <h1 class="h2">I miei Ticket</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="<?php echo SITE_URL; ?>/client/ticket/open" class="btn btn-primary">
                            <i class="bi bi-plus-lg me-1"></i> Nuovo Ticket
                        </a>
                    </div>
                </div>
                
                <?php if (empty($tickets)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i> Non hai ancora aperto nessun ticket.
                    </div>
                <?php else: ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <form method="GET" action="">
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <select name="status" class="form-select">
                                                    <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>Tutti gli stati</option>
                                                    <option value="open" <?php echo $statusFilter === 'open' ? 'selected' : ''; ?>>Aperti</option>
                                                    <option value="pending" <?php echo $statusFilter === 'pending' ? 'selected' : ''; ?>>In attesa</option>
                                                    <option value="resolved" <?php echo $statusFilter === 'resolved' ? 'selected' : ''; ?>>Risolti</option>
                                                    <option value="closed" <?php echo $statusFilter === 'closed' ? 'selected' : ''; ?>>Chiusi</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <button type="submit" class="btn btn-outline-primary">
                                                    <i class="bi bi-funnel me-1"></i> Filtra
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Oggetto</th>
                                            <th>Categoria</th>
                                            <th>Priorità</th>
                                            <th>Stato</th>
                                            <th>Ultimo aggiornamento</th>
                                            <th>Messaggi non letti</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tickets as $ticket): ?>
                                            <tr class="<?php echo $ticket['unread_messages'] > 0 ? 'table-active' : ''; ?>">
                                                <td>
                                                    <a href="<?php echo SITE_URL; ?>/client/ticket/view?id=<?php echo $ticket['id']; ?>">
                                                        <?php echo Security::escape($ticket['ticket_number']); ?>
                                                    </a>
                                                </td>
                                                <td>
                                                    <a href="<?php echo SITE_URL; ?>/client/ticket/view?id=<?php echo $ticket['id']; ?>">
                                                        <?php echo Security::escape(truncate($ticket['subject'], 50)); ?>
                                                    </a>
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
                                                <td><?php echo formatDate($ticket['updated_at']); ?></td>
                                                <td>
                                                    <?php if ($ticket['unread_messages'] > 0): ?>
                                                        <span class="badge bg-danger">
                                                            <?php echo $ticket['unread_messages']; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">0</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $statusFilter; ?>" aria-label="Previous">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $statusFilter; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $statusFilter; ?>" aria-label="Next">
                                                <span aria-hidden="true">&raquo;</span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
</body>
</html>
