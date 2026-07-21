<?php
/**
 * Admin Dashboard
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Check authentication
if (!Auth::isLoggedIn() || !Auth::hasRole('admin')) {
    Security::redirect(SITE_URL . '/login');
    exit();
}

$user = Auth::getUser();
$siteName = getSetting('site_name', SITE_NAME);

// Get statistics
$db = db();

// Total users
$totalUsers = $db->fetch("SELECT COUNT(*) as count FROM users")['count'];
$totalAdmins = $db->fetch("SELECT COUNT(*) as count FROM users WHERE role_id = 1")['count'];
$totalStaff = $db->fetch("SELECT COUNT(*) as count FROM users WHERE role_id = 2")['count'];
$totalClients = $db->fetch("SELECT COUNT(*) as count FROM users WHERE role_id = 3")['count'];

// Total tickets
$totalTickets = $db->fetch("SELECT COUNT(*) as count FROM tickets")['count'];
$openTickets = $db->fetch("SELECT COUNT(*) as count FROM tickets WHERE status = 'open'")['count'];
$pendingTickets = $db->fetch("SELECT COUNT(*) as count FROM tickets WHERE status = 'pending'")['count'];
$resolvedTickets = $db->fetch("SELECT COUNT(*) as count FROM tickets WHERE status = 'resolved'")['count'];
$closedTickets = $db->fetch("SELECT COUNT(*) as count FROM tickets WHERE status = 'closed'")['count'];

// Total categories
$totalCategories = $db->fetch("SELECT COUNT(*) as count FROM categories")['count'];

// Recent activity
$recentLogs = $db->fetchAll(
    "SELECT tl.*, u.first_name, u.last_name, u.email as user_email 
     FROM ticket_logs tl 
     LEFT JOIN users u ON tl.user_id = u.id 
     ORDER BY tl.created_at DESC 
     LIMIT 10"
);

// Get tickets by category
$ticketsByCategory = $db->fetchAll(
    "SELECT c.name, COUNT(t.id) as count 
     FROM categories c 
     LEFT JOIN tickets t ON c.id = t.category_id 
     GROUP BY c.id, c.name"
);

// Get tickets by priority
$ticketsByPriority = $db->fetchAll(
    "SELECT p.name, p.color, COUNT(t.id) as count 
     FROM priorities p 
     LEFT JOIN tickets t ON p.id = t.priority_id 
     GROUP BY p.id, p.name, p.color"
);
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
                    <h1 class="h2">Dashboard Amministratore</h1>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-people fs-1"></i>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?php echo $totalUsers; ?></h3>
                                        <p class="mb-0">Utenti totali</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-success">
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
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-tags fs-1"></i>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?php echo $totalCategories; ?></h3>
                                        <p class="mb-0">Categorie</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-exclamation-triangle fs-1"></i>
                                    <div class="ms-3">
                                        <h3 class="mb-0"><?php echo $openTickets; ?></h3>
                                        <p class="mb-0">Ticket aperti</p>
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
                                <h5 class="mb-0">Utenti per Ruolo</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group">
                                    <a href="<?php echo SITE_URL; ?>/admin/users?role=1" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        Amministratori
                                        <span class="badge bg-primary rounded-pill"><?php echo $totalAdmins; ?></span>
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>/admin/users?role=2" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        Staff
                                        <span class="badge bg-success rounded-pill"><?php echo $totalStaff; ?></span>
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>/admin/users?role=3" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        Clienti
                                        <span class="badge bg-info rounded-pill"><?php echo $totalClients; ?></span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Ticket per Stato</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group">
                                    <a href="<?php echo SITE_URL; ?>/staff/tickets?status=open" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        Aperti
                                        <span class="badge bg-danger rounded-pill"><?php echo $openTickets; ?></span>
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>/staff/tickets?status=pending" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        In attesa
                                        <span class="badge bg-warning rounded-pill"><?php echo $pendingTickets; ?></span>
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>/staff/tickets?status=resolved" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        Risolti
                                        <span class="badge bg-info rounded-pill"><?php echo $resolvedTickets; ?></span>
                                    </a>
                                    <a href="<?php echo SITE_URL; ?>/staff/tickets?status=closed" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        Chiusi
                                        <span class="badge bg-secondary rounded-pill"><?php echo $closedTickets; ?></span>
                                    </a>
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
                                <?php if (empty($ticketsByCategory)): ?>
                                    <p class="text-muted">Nessun dato disponibile.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Categoria</th>
                                                    <th class="text-end">Ticket</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($ticketsByCategory as $category): ?>
                                                    <tr>
                                                        <td><?php echo Security::escape($category['name']); ?></td>
                                                        <td class="text-end"><?php echo $category['count']; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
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
                                <?php if (empty($ticketsByPriority)): ?>
                                    <p class="text-muted">Nessun dato disponibile.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Priorità</th>
                                                    <th class="text-end">Ticket</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($ticketsByPriority as $priority): ?>
                                                    <tr>
                                                        <td>
                                                            <span class="badge" style="background-color: <?php echo Security::escape($priority['color']); ?>;">
                                                                <?php echo Security::escape($priority['name']); ?>
                                                            </span>
                                                        </td>
                                                        <td class="text-end"><?php echo $priority['count']; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Attività Recenti</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recentLogs)): ?>
                            <p class="text-muted">Nessuna attività registrata.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Data</th>
                                            <th>Utente</th>
                                            <th>Azione</th>
                                            <th>Ticket</th>
                                            <th>Dettagli</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentLogs as $log): ?>
                                            <tr>
                                                <td><?php echo formatDate($log['created_at']); ?></td>
                                                <td>
                                                    <?php 
                                                    if ($log['user_id']) {
                                                        echo Security::escape($log['first_name'] . ' ' . $log['last_name']);
                                                    } else {
                                                        echo 'Sistema';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo Security::escape($log['action']); ?></td>
                                                <td>
                                                    <?php 
                                                    if ($log['ticket_id']) {
                                                        $ticket = getTicketById($log['ticket_id']);
                                                        echo $ticket ? '<a href="' . SITE_URL . '/staff/ticket/view?id=' . $ticket['id'] . '">' . Security::escape($ticket['ticket_number']) . '</a>' : 'N/D';
                                                    } else {
                                                        echo '-';
                                                    }
                                                    ?>
                                                </td>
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
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
</body>
</html>
