<?php
/**
 * Categories Management Page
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

// Get categories
$categories = getCategories();

// Handle category creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_category'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $name = Security::sanitize($_POST['name'] ?? '');
        $description = Security::sanitize($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($name)) {
            $error = 'Il nome è obbligatorio.';
        } else {
            $db = db();
            
            // Check if category already exists
            $existing = $db->fetch("SELECT id FROM categories WHERE name = ?", [$name]);
            if ($existing) {
                $error = 'Una categoria con questo nome esiste già.';
            } else {
                $db->insert('categories', [
                    'name' => $name,
                    'description' => $description,
                    'is_active' => $isActive
                ]);
                
                $success = 'Categoria creata con successo!';
                // Refresh categories
                $categories = getCategories();
            }
        }
    }
}

// Handle category update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $categoryId = (int)$_POST['category_id'];
        $name = Security::sanitize($_POST['name'] ?? '');
        $description = Security::sanitize($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($name)) {
            $error = 'Il nome è obbligatorio.';
        } else {
            $db = db();
            
            // Check if category already exists (excluding current)
            $existing = $db->fetch(
                "SELECT id FROM categories WHERE name = ? AND id != ?",
                [$name, $categoryId]
            );
            if ($existing) {
                $error = 'Una categoria con questo nome esiste già.';
            } else {
                $db->update('categories', [
                    'name' => $name,
                    'description' => $description,
                    'is_active' => $isActive
                ], ['id' => $categoryId]);
                
                $success = 'Categoria aggiornata con successo!';
                // Refresh categories
                $categories = getCategories();
            }
        }
    }
}

// Handle category deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $categoryId = (int)$_POST['category_id'];
        
        $db = db();
        
        // Check if category is used in tickets
        $ticketsCount = $db->fetch(
            "SELECT COUNT(*) as count FROM tickets WHERE category_id = ?",
            [$categoryId]
        )['count'];
        
        if ($ticketsCount > 0) {
            $error = 'Non puoi eliminare questa categoria perché è usata in ' . $ticketsCount . ' ticket.';
        } else {
            $db->delete('categories', ['id' => $categoryId]);
            
            $success = 'Categoria eliminata con successo!';
            // Refresh categories
            $categories = getCategories();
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
    <title>Gestione Categorie | <?php echo Security::escape($siteName); ?></title>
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
                    <h1 class="h2">Gestione Categorie</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                            <i class="bi bi-plus-lg me-1"></i> Nuova Categoria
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
                
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> Nessuna categoria trovata.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nome</th>
                                            <th>Descrizione</th>
                                            <th>Stato</th>
                                            <th>Ticket</th>
                                            <th>Azioni</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td><?php echo $category['id']; ?></td>
                                                <td><?php echo Security::escape($category['name']); ?></td>
                                                <td><?php echo Security::escape($category['description'] ?: '-'); ?></td>
                                                <td>
                                                    <?php if ($category['is_active']): ?>
                                                        <span class="badge bg-success">Attiva</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Disattivata</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php 
                                                    $db = db();
                                                    $count = $db->fetch(
                                                        "SELECT COUNT(*) as count FROM tickets WHERE category_id = ?",
                                                        [$category['id']]
                                                    )['count'];
                                                    echo $count;
                                                    ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editCategoryModal"
                                                                data-category-id="<?php echo $category['id']; ?>"
                                                                data-name="<?php echo Security::escape($category['name']); ?>"
                                                                data-description="<?php echo Security::escape($category['description'] ?: ''); ?>"
                                                                data-is-active="<?php echo $category['is_active']; ?>">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <form method="POST" action="" 
                                                              onsubmit="return confirm('Sei sicuro di voler eliminare questa categoria?');">
                                                            <input type="hidden" name="delete_category" value="1">
                                                            <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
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
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Create Category Modal -->
    <div class="modal fade" id="createCategoryModal" tabindex="-1" aria-labelledby="createCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="create_category" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="createCategoryModalLabel">Nuova Categoria</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nome <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Descrizione</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                            <label class="form-check-label" for="is_active">Attiva</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Crea Categoria</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="update_category" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="category_id" id="edit_category_id" value="">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="editCategoryModalLabel">Modifica Categoria</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_name" class="form-label">Nome <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_description" class="form-label">Descrizione</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="edit_is_active" name="is_active">
                            <label class="form-check-label" for="edit_is_active">Attiva</label>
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
        // Populate edit modal with category data
        const editCategoryModal = document.getElementById('editCategoryModal');
        editCategoryModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const categoryId = button.getAttribute('data-category-id');
            const name = button.getAttribute('data-name');
            const description = button.getAttribute('data-description');
            const isActive = button.getAttribute('data-is-active');
            
            const modal = editCategoryModal.querySelector('.modal-body');
            modal.querySelector('#edit_category_id').value = categoryId;
            modal.querySelector('#edit_name').value = name;
            modal.querySelector('#edit_description').value = description;
            modal.querySelector('#edit_is_active').checked = isActive === '1';
        });
    </script>
</body>
</html>
