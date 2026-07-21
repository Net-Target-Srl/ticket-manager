<?php
/**
 * Users Management Page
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

// Get filter parameters
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$roleFilter = isset($_GET['role']) ? (int)$_GET['role'] : null;
$activeFilter = isset($_GET['active']) ? (int)$_GET['active'] : null;
$search = isset($_GET['search']) ? Security::sanitize($_GET['search']) : '';

// Get users
$users = Auth::getAllUsers($roleFilter, $activeFilter);

// Filter by search
if (!empty($search)) {
    $users = array_filter($users, function($user) use ($search) {
        return stripos($user['first_name'], $search) !== false ||
               stripos($user['last_name'], $search) !== false ||
               stripos($user['email'], $search) !== false;
    });
}

// Get total count for pagination
$totalUsers = count($users);
$totalPages = ceil($totalUsers / $limit);

// Paginate users
$users = array_slice($users, $offset, $limit);

// Get roles
$roles = getRoles();

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $data = [
            'first_name' => Security::sanitize($_POST['first_name'] ?? ''),
            'last_name' => Security::sanitize($_POST['last_name'] ?? ''),
            'email' => Security::sanitize($_POST['email'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'role_id' => (int)($_POST['role_id'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Set categories for staff
        if ($data['role_id'] == 2) {
            $data['categories'] = $_POST['categories'] ?? [];
        }
        
        $result = Auth::createUser($data);
        
        if ($result['success']) {
            $success = 'Utente creato con successo!';
            // Refresh users
            $users = Auth::getAllUsers($roleFilter, $activeFilter);
        } else {
            $error = $result['error'];
        }
    }
}

// Handle user update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $userId = (int)$_POST['user_id'];
        $data = [
            'first_name' => Security::sanitize($_POST['first_name'] ?? ''),
            'last_name' => Security::sanitize($_POST['last_name'] ?? ''),
            'email' => Security::sanitize($_POST['email'] ?? ''),
            'role_id' => (int)($_POST['role_id'] ?? 0),
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        // Set categories for staff
        if ($data['role_id'] == 2) {
            $data['categories'] = $_POST['categories'] ?? [];
        }
        
        // Only update password if provided
        if (!empty($_POST['password'])) {
            $data['password'] = $_POST['password'];
        }
        
        $result = Auth::updateUser($userId, $data);
        
        if ($result['success']) {
            $success = 'Utente aggiornato con successo!';
            // Refresh users
            $users = Auth::getAllUsers($roleFilter, $activeFilter);
        } else {
            $error = $result['error'];
        }
    }
}

// Handle user deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $userId = (int)$_POST['user_id'];
        
        $result = Auth::deleteUser($userId);
        
        if ($result['success']) {
            $success = 'Utente eliminato con successo!';
            // Refresh users
            $users = Auth::getAllUsers($roleFilter, $activeFilter);
        } else {
            $error = $result['error'];
        }
    }
}

// Get categories for staff
$categories = getCategories();

// Generate CSRF token
$csrfToken = Security::generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Utenti | <?php echo Security::escape($siteName); ?></title>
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
                    <h1 class="h2">Gestione Utenti</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                            <i class="bi bi-plus-lg me-1"></i> Nuovo Utente
                        </button>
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
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <select name="role" class="form-select">
                                        <option value="">Tutti i ruoli</option>
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?php echo $role['id']; ?>" 
                                                <?php echo $roleFilter === $role['id'] ? 'selected' : ''; ?>>
                                                <?php echo Security::escape($role['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <select name="active" class="form-select">
                                        <option value="">Tutti gli stati</option>
                                        <option value="1" <?php echo $activeFilter === 1 ? 'selected' : ''; ?>>Attivi</option>
                                        <option value="0" <?php echo $activeFilter === 0 ? 'selected' : ''; ?>>Disattivati</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <input type="text" name="search" class="form-control" 
                                           placeholder="Cerca utenti..." 
                                           value="<?php echo Security::escape($search); ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-outline-primary w-100">
                                        <i class="bi bi-funnel me-1"></i> Filtra
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if (empty($users)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i> Nessun utente trovato.
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nome</th>
                                            <th>Email</th>
                                            <th>Ruolo</th>
                                            <th>Stato</th>
                                            <th>Ultimo accesso</th>
                                            <th>Azioni</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $userItem): ?>
                                            <tr>
                                                <td><?php echo $userItem['id']; ?></td>
                                                <td>
                                                    <?php echo Security::escape($userItem['first_name'] . ' ' . $userItem['last_name']); ?>
                                                </td>
                                                <td><?php echo Security::escape($userItem['email']); ?></td>
                                                <td>
                                                    <?php 
                                                    $role = getRoleById($userItem['role_id']);
                                                    echo $role ? Security::escape($role['name']) : 'N/D';
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php if ($userItem['is_active']): ?>
                                                        <span class="badge bg-success">Attivo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Disattivato</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php echo $userItem['last_login'] ? formatDate($userItem['last_login']) : 'Mai'; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editUserModal" 
                                                                data-user-id="<?php echo $userItem['id']; ?>"
                                                                data-first-name="<?php echo Security::escape($userItem['first_name']); ?>"
                                                                data-last-name="<?php echo Security::escape($userItem['last_name']); ?>"
                                                                data-email="<?php echo Security::escape($userItem['email']); ?>"
                                                                data-role-id="<?php echo $userItem['role_id']; ?>"
                                                                data-is-active="<?php echo $userItem['is_active']; ?>">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <form method="POST" action="" 
                                                              onsubmit="return confirm('Sei sicuro di voler eliminare questo utente?');">
                                                            <input type="hidden" name="delete_user" value="1">
                                                            <input type="hidden" name="user_id" value="<?php echo $userItem['id']; ?>">
                                                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                            <button type="submit" class="btn btn-outline-danger">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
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
                                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&role=<?php echo $roleFilter; ?>&active=<?php echo $activeFilter; ?>&search=<?php echo urlencode($search); ?>" aria-label="Previous">
                                                <span aria-hidden="true">&laquo;</span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&role=<?php echo $roleFilter; ?>&active=<?php echo $activeFilter; ?>&search=<?php echo urlencode($search); ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $totalPages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&role=<?php echo $roleFilter; ?>&active=<?php echo $activeFilter; ?>&search=<?php echo urlencode($search); ?>" aria-label="Next">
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
    
    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="create_user" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="createUserModalLabel">Nuovo Utente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label">Nome <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label">Cognome <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="last_name" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <small class="form-text text-muted">Minimo 8 caratteri</small>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="role_id" class="form-label">Ruolo <span class="text-danger">*</span></label>
                                <select class="form-select" id="role_id" name="role_id" required>
                                    <option value="">Seleziona un ruolo</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>">
                                            <?php echo Security::escape($role['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="is_active" class="form-label">Stato</label>
                                <select class="form-select" id="is_active" name="is_active">
                                    <option value="1">Attivo</option>
                                    <option value="0">Disattivato</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3" id="categories-container" style="display: none;">
                            <label class="form-label">Categorie (solo per staff)</label>
                            <div class="form-check">
                                <?php foreach ($categories as $category): ?>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                               id="category_<?php echo $category['id']; ?>" 
                                               name="categories[]" 
                                               value="<?php echo $category['id']; ?>">
                                        <label class="form-check-label" for="category_<?php echo $category['id']; ?>">
                                            <?php echo Security::escape($category['name']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Crea Utente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="update_user" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="user_id" id="edit_user_id" value="">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="editUserModalLabel">Modifica Utente</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_first_name" class="form-label">Nome <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_first_name" name="first_name" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_last_name" class="form-label">Cognome <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_last_name" name="last_name" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_password" class="form-label">Nuova Password</label>
                            <input type="password" class="form-control" id="edit_password" name="password">
                            <small class="form-text text-muted">Lascia vuoto per non cambiare</small>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="edit_role_id" class="form-label">Ruolo <span class="text-danger">*</span></label>
                                <select class="form-select" id="edit_role_id" name="role_id" required>
                                    <option value="">Seleziona un ruolo</option>
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>">
                                            <?php echo Security::escape($role['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_is_active" class="form-label">Stato</label>
                                <select class="form-select" id="edit_is_active" name="is_active">
                                    <option value="1">Attivo</option>
                                    <option value="0">Disattivato</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3" id="edit_categories-container" style="display: none;">
                            <label class="form-label">Categorie (solo per staff)</label>
                            <div class="form-check">
                                <?php foreach ($categories as $category): ?>
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" 
                                               id="edit_category_<?php echo $category['id']; ?>" 
                                               name="categories[]" 
                                               value="<?php echo $category['id']; ?>">
                                        <label class="form-check-label" for="edit_category_<?php echo $category['id']; ?>">
                                            <?php echo Security::escape($category['name']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Salva Modifiche</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
    
    <script>
        // Show/hide categories based on role selection
        function toggleCategoriesContainer(show, containerId) {
            const container = document.getElementById(containerId);
            if (show) {
                container.style.display = 'block';
            } else {
                container.style.display = 'none';
            }
        }
        
        // For create modal
        document.getElementById('role_id').addEventListener('change', function() {
            toggleCategoriesContainer(this.value == '2', 'categories-container');
        });
        
        // For edit modal
        document.getElementById('edit_role_id').addEventListener('change', function() {
            toggleCategoriesContainer(this.value == '2', 'edit_categories-container');
        });
        
        // Populate edit modal with user data
        const editUserModal = document.getElementById('editUserModal');
        editUserModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const userId = button.getAttribute('data-user-id');
            const firstName = button.getAttribute('data-first-name');
            const lastName = button.getAttribute('data-last-name');
            const email = button.getAttribute('data-email');
            const roleId = button.getAttribute('data-role-id');
            const isActive = button.getAttribute('data-is-active');
            
            const modal = editUserModal.querySelector('.modal-body');
            modal.querySelector('#edit_user_id').value = userId;
            modal.querySelector('#edit_first_name').value = firstName;
            modal.querySelector('#edit_last_name').value = lastName;
            modal.querySelector('#edit_email').value = email;
            modal.querySelector('#edit_role_id').value = roleId;
            modal.querySelector('#edit_is_active').value = isActive;
            
            // Trigger change event to show/hide categories
            modal.querySelector('#edit_role_id').dispatchEvent(new Event('change'));
        });
    </script>
</body>
</html>
