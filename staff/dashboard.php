<?php
/**
 * Staff Dashboard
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

// Get statistics
$db = db();

// Total tickets
$totalTickets = $db->fetch("SELECT COUNT(*) as count FROM tickets")['count'];

// Open tickets
$openTickets = $db->fetch(
    "SELECT COUNT(*) as count FROM tickets WHERE status = 'open'",
    []
)['count'];

// Pending tickets
$pendingTickets = $db->fetch(
    "SELECT COUNT(*) as count FROM tickets WHERE status = 'pending'",
    []
)['count'];

// Tickets assigned to me
$myTickets = $db->fetch(
    "SELECT COUNT(*) as count FROM tickets WHERE assigned_to = ?",
    [$user['id']]
)['count'];

// Recent tickets
$recentTickets = getStaffTickets($user['id'], null, null, null, 5);

// Get categories for this staff member
$staffCategories = getStaffCategories($user['id']);
$categoryIds = array_column($staffCategories, 'id');

// Get tickets by category
$ticketsByCategory = [];
if (!empty($categoryIds)) {
    foreach ($categoryIds as $categoryId) {
        $count = $db->fetch(
            "SELECT COUNT(*) as count FROM tickets WHERE category_id = ? AND status IN ('open', 'pending')",
            [$categoryId]
        )['count'];
        $ticketsByCategory[$categoryId] = $count;
    }
}

// Get tickets by priority
$ticketsByPriority = [];
$priorities = getPriorities();
foreach ($priorities as $priority) {
    $count = $db->fetch(
        "SELECT COUNT(*) as count FROM tickets WHERE priority_id = ? AND status IN ('open', 'pending')",
        [$priority['id']]
    )['count'];
    $ticketsByPriority[$priority['id']] = $count;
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
                    <h1 class="h2">Dashboard</h1>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-ticket-perforated fs-1"></i>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?php echo $totalTickets; ?></h3>
                                        <p class="mb-0">Ticket totali</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-danger">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-exclamation-triangle fs-1"></i>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?php echo $openTickets; ?></h3>
                                        <p class="mb-0">Aperti</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-hourglass-split fs-1"></i>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?php echo $pendingTickets; ?></h3>
                                        <p class="mb-0">In attesa</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-person-check fs-1"></i>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?php echo $myTickets; ?></h3>
                                        <p class="mb-0">Assegnati a me</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Ticket per Categoria</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($staffCategories)): ?>
                                    <p class="text-muted">Nessuna categoria assegnata.</p>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($staffCategories as $category): ?>
                                            <a href="<?php echo SITE_URL; ?>/staff/tickets?category=<?php echo $category['id']; ?>" 
                                               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                                <?php echo Security::escape($category['name']); ?>
                                                <span class="badge bg-primary rounded-pill">
                                                    <?php echo $ticketsByCategory[$category['id']] ?? 0; ?>
                                                </span>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Ticket per Priorità</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group">
                                    <?php foreach ($priorities as $priority): ?>
                                        <a href="<?php echo SITE_URL; ?>/staff/tickets?priority=<?php echo $priority['id']; ?>" 
                                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                            <span class="badge <?php echo getPriorityBadgeClass($priority['id']); ?> me-2">
                                                <?php echo Security::escape($priority['name']); ?>
                                            </span>
                                            <span class="badge bg-primary rounded-pill">
                                                <?php echo $ticketsByPriority[$priority['id']] ?? 0; ?>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Ticket Recenti</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentTickets)): ?>
                            <p class="text-muted">Nessun ticket recente.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Oggetto</th>
                                            <th>Cliente</th>
                                            <th>Priorità</th>
                                            <th>Stato</th>
                                            <th>Ultimo aggiornamento</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentTickets as $ticket): ?>
                                            <tr>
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
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <a href="<?php echo SITE_URL; ?>/staff/tickets" class="btn btn-outline-primary">
                                <i class="bi bi-ticket-perforated me-1"></i> Vedi tutti i ticket
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
</body>
</html>
