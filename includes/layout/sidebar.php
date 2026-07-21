<?php
/**
 * Sidebar Template
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/auth.php';

$user = Auth::getUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';

// Get unread ticket count for staff
$unreadCount = 0;
if (in_array($role, ['admin', 'staff'])) {
    $unreadCount = getUnreadTicketCount($user['id']);
}

// Get client unread messages count
$clientUnreadCount = 0;
if ($role === 'client') {
    $db = db();
    $tickets = getClientTickets($user['id']);
    foreach ($tickets as $ticket) {
        $unread = $db->fetch(
            "SELECT COUNT(*) as count FROM ticket_messages tm 
             LEFT JOIN ticket_message_reads tmr ON tm.id = tmr.message_id AND tmr.user_id = ?
             WHERE tm.ticket_id = ? AND tmr.id IS NULL AND tm.user_id != ?",
            [$user['id'], $ticket['id'], $user['id']]
        )['count'];
        $clientUnreadCount += $unread;
    }
}
?>

<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <div class="d-flex align-items-center px-3 mb-4">
            <img src="<?php echo getGravatarUrl($user['email'], 40); ?>" 
                 alt="<?php echo Security::escape($user['first_name'] . ' ' . $user['last_name']); ?>" 
                 class="rounded-circle me-2" width="40" height="40">
            <div>
                <small class="text-muted">Ciao,</small>
                <h6 class="mb-0"><?php echo Security::escape($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                <small class="text-muted"><?php echo ucfirst(Security::escape($role)); ?></small>
            </div>
        </div>
        
        <ul class="nav nav-pills flex-column mb-auto">
            <?php if ($role === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'admin/dashboard') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/admin/dashboard">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'admin/users') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/admin/users">
                        <i class="bi bi-people me-2"></i> Utenti
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'admin/companies') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/admin/companies">
                        <i class="bi bi-buildings me-2"></i> Aziende
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'admin/categories') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/admin/categories">
                        <i class="bi bi-tags me-2"></i> Categorie
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'admin/api_keys') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/admin/api_keys">
                        <i class="bi bi-key me-2"></i> API Keys
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'admin/settings') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/admin/settings">
                        <i class="bi bi-gear me-2"></i> Impostazioni
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'staff/tickets') !== false || strpos($currentPage, 'staff/ticket') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/staff/tickets">
                        <i class="bi bi-ticket-perforated me-2"></i> Ticket
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge bg-danger ms-2"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php elseif ($role === 'staff'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'staff/dashboard') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/staff/dashboard">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'staff/tickets') !== false || strpos($currentPage, 'staff/ticket') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/staff/tickets">
                        <i class="bi bi-ticket-perforated me-2"></i> Ticket
                        <?php if ($unreadCount > 0): ?>
                            <span class="badge bg-danger ms-2"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php elseif ($role === 'client'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'client/dashboard') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/client/dashboard">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        <?php if ($clientUnreadCount > 0): ?>
                            <span class="badge bg-danger ms-2"><?php echo $clientUnreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo strpos($currentPage, 'client/ticket/open') !== false ? 'active' : ''; ?>" 
                       href="<?php echo SITE_URL; ?>/client/ticket/open">
                        <i class="bi bi-plus-lg me-2"></i> Nuovo Ticket
                    </a>
                </li>
            <?php endif; ?>
        </ul>
        
        <hr>
        
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-dark text-decoration-none dropdown-toggle" 
               id="dropdownUser" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="<?php echo getGravatarUrl($user['email'], 32); ?>" 
                     alt="" class="rounded-circle me-2" width="32" height="32">
                <strong><?php echo Security::escape($user['first_name']); ?></strong>
            </a>
            <ul class="dropdown-menu dropdown-menu-dark text-small shadow" aria-labelledby="dropdownUser">
                <li>
                    <a class="dropdown-item" href="<?php echo SITE_URL; ?>/auth/logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i> Esci
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
