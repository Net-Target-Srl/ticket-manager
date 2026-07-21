<?php
/**
 * Companies Management Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/companies.php';

// Check authentication
if (!Auth::isLoggedIn() || !Auth::hasRole('admin')) {
    Security::redirect(SITE_URL . '/login');
    exit();
}

$user = Auth::getUser();
$siteName = getSetting('site_name', SITE_NAME);

// Get companies
$companies = Company::getAllCompanies();

// Get all domains
$allDomains = Company::getAllDomains();

// Handle company creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_company'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $data = [
            'name' => Security::sanitize($_POST['name'] ?? ''),
            'description' => Security::sanitize($_POST['description'] ?? ''),
            'address' => Security::sanitize($_POST['address'] ?? ''),
            'city' => Security::sanitize($_POST['city'] ?? ''),
            'phone' => Security::sanitize($_POST['phone'] ?? ''),
            'email' => Security::sanitize($_POST['email'] ?? ''),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'domains' => explode(',', $_POST['domains'] ?? '')
        ];
        
        $result = Company::createCompany($data);
        
        if ($result['success']) {
            $success = 'Azienda creata con successo!';
            // Refresh companies
            $companies = Company::getAllCompanies();
            $allDomains = Company::getAllDomains();
        } else {
            $error = $result['error'];
        }
    }
}

// Handle company update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_company'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $companyId = (int)$_POST['company_id'];
        $data = [
            'name' => Security::sanitize($_POST['name'] ?? ''),
            'description' => Security::sanitize($_POST['description'] ?? ''),
            'address' => Security::sanitize($_POST['address'] ?? ''),
            'city' => Security::sanitize($_POST['city'] ?? ''),
            'phone' => Security::sanitize($_POST['phone'] ?? ''),
            'email' => Security::sanitize($_POST['email'] ?? ''),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'domains' => explode(',', $_POST['domains'] ?? '')
        ];
        
        $result = Company::updateCompany($companyId, $data);
        
        if ($result['success']) {
            $success = 'Azienda aggiornata con successo!';
            // Refresh companies
            $companies = Company::getAllCompanies();
            $allDomains = Company::getAllDomains();
        } else {
            $error = $result['error'];
        }
    }
}

// Handle company deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_company'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $companyId = (int)$_POST['company_id'];
        
        $result = Company::deleteCompany($companyId);
        
        if ($result['success']) {
            $success = 'Azienda eliminata con successo!';
            // Refresh companies
            $companies = Company::getAllCompanies();
            $allDomains = Company::getAllDomains();
        } else {
            $error = $result['error'];
        }
    }
}

// Handle domain removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_domain'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $domainId = (int)$_POST['domain_id'];
        
        Company::removeCompanyDomain($domainId);
        $success = 'Dominio rimosso con successo!';
        
        // Refresh domains
        $allDomains = Company::getAllDomains();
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
    <title>Gestione Aziende | <?php echo Security::escape($siteName); ?></title>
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
                    <h1 class="h2">Gestione Aziende</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createCompanyModal">
                            <i class="bi bi-plus-lg me-1"></i> Nuova Azienda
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
                    <div class="card-header">
                        <h5 class="mb-0">Aziende</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($companies)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> Nessuna azienda trovata.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nome</th>
                                            <th>Descrizione</th>
                                            <th>Contatti</th>
                                            <th>Stato</th>
                                            <th>Utenti</th>
                                            <th>Ticket</th>
                                            <th>Azioni</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($companies as $company): ?>
                                            <tr>
                                                <td><?php echo $company['id']; ?></td>
                                                <td>
                                                    <strong><?php echo Security::escape($company['name']); ?></strong>
                                                    <?php if ($company['id'] == 1): ?>
                                                        <br><small class="text-muted">(Generico)</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo Security::escape(truncate($company['description'], 50)); ?></td>
                                                <td>
                                                    <?php if ($company['email']): ?>
                                                        <small><?php echo Security::escape($company['email']); ?></small><br>
                                                    <?php endif; ?>
                                                    <?php if ($company['phone']): ?>
                                                        <small><?php echo Security::escape($company['phone']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($company['is_active']): ?>
                                                        <span class="badge bg-success">Attiva</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Disattivata</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php echo Company::countUsersByCompany($company['id']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary">
                                                        <?php echo Company::countTicketsByCompany($company['id']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#editCompanyModal"
                                                                data-company-id="<?php echo $company['id']; ?>"
                                                                data-name="<?php echo Security::escape($company['name']); ?>"
                                                                data-description="<?php echo Security::escape($company['description'] ?: ''); ?>"
                                                                data-address="<?php echo Security::escape($company['address'] ?: ''); ?>"
                                                                data-city="<?php echo Security::escape($company['city'] ?: ''); ?>"
                                                                data-phone="<?php echo Security::escape($company['phone'] ?: ''); ?>"
                                                                data-email="<?php echo Security::escape($company['email'] ?: ''); ?>"
                                                                data-is-active="<?php echo $company['is_active']; ?>">
                                                            <i class="bi bi-pencil"></i>
                                                        </button>
                                                        <?php if ($company['id'] != 1): ?>
                                                            <form method="POST" action="" 
                                                                  onsubmit="return confirm('Sei sicuro di voler eliminare questa azienda?');">
                                                                <input type="hidden" name="delete_company" value="1">
                                                                <input type="hidden" name="company_id" value="<?php echo $company['id']; ?>">
                                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                                <button type="submit" class="btn btn-outline-danger">
                                                                    <i class="bi bi-trash"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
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
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Tutti i Domini</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($allDomains)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> Nessun dominio configurato.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Dominio</th>
                                            <th>Azienda</th>
                                            <th>Stato</th>
                                            <th>Azioni</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($allDomains as $domain): ?>
                                            <tr>
                                                <td><code><?php echo Security::escape($domain['domain']); ?></code></td>
                                                <td><?php echo Security::escape($domain['company_name']); ?></td>
                                                <td>
                                                    <?php if ($domain['is_active']): ?>
                                                        <span class="badge bg-success">Attivo</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Disattivato</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <form method="POST" action="" 
                                                          onsubmit="return confirm('Sei sicuro di voler rimuovere questo dominio?');">
                                                        <input type="hidden" name="remove_domain" value="1">
                                                        <input type="hidden" name="domain_id" value="<?php echo $domain['id']; ?>">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-2"></i> 
                            Quando un'email viene ricevuta, il sistema estrae il dominio e associa automaticamente il ticket all'azienda corrispondente.
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Create Company Modal -->
    <div class="modal fade" id="createCompanyModal" tabindex="-1" aria-labelledby="createCompanyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="create_company" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="createCompanyModalLabel">Nuova Azienda</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Nome <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="description" class="form-label">Descrizione</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="address" class="form-label">Indirizzo</label>
                                    <input type="text" class="form-control" id="address" name="address">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="city" class="form-label">Città</label>
                                    <input type="text" class="form-control" id="city" name="city">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Telefono</label>
                                    <input type="text" class="form-control" id="phone" name="phone">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="domains" class="form-label">Domini <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="domains" name="domains" 
                                   placeholder="esempio.com, esempio.it, esempio.net" required>
                            <small class="form-text text-muted">
                                Inserisci i domini email associati a questa azienda, separati da virgola.
                                Es: google.com, gmail.com
                            </small>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                            <label class="form-check-label" for="is_active">Attiva</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Crea Azienda</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Edit Company Modal -->
    <div class="modal fade" id="editCompanyModal" tabindex="-1" aria-labelledby="editCompanyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="update_company" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    <input type="hidden" name="company_id" id="edit_company_id" value="">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="editCompanyModalLabel">Modifica Azienda</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_name" class="form-label">Nome <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="edit_name" name="name" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_description" class="form-label">Descrizione</label>
                                    <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="edit_email" name="email">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="edit_address" class="form-label">Indirizzo</label>
                                    <input type="text" class="form-control" id="edit_address" name="address">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_city" class="form-label">Città</label>
                                    <input type="text" class="form-control" id="edit_city" name="city">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="edit_phone" class="form-label">Telefono</label>
                                    <input type="text" class="form-control" id="edit_phone" name="phone">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_domains" class="form-label">Domini <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_domains" name="domains" 
                                   placeholder="esempio.com, esempio.it, esempio.net" required>
                            <small class="form-text text-muted">
                                Inserisci i domini email associati a questa azienda, separati da virgola.
                            </small>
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
        // Populate edit modal with company data
        const editCompanyModal = document.getElementById('editCompanyModal');
        editCompanyModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const companyId = button.getAttribute('data-company-id');
            const name = button.getAttribute('data-name');
            const description = button.getAttribute('data-description');
            const address = button.getAttribute('data-address');
            const city = button.getAttribute('data-city');
            const phone = button.getAttribute('data-phone');
            const email = button.getAttribute('data-email');
            const isActive = button.getAttribute('data-is-active');
            
            const modal = editCompanyModal.querySelector('.modal-body');
            modal.querySelector('#edit_company_id').value = companyId;
            modal.querySelector('#edit_name').value = name;
            modal.querySelector('#edit_description').value = description;
            modal.querySelector('#edit_address').value = address;
            modal.querySelector('#edit_city').value = city;
            modal.querySelector('#edit_phone').value = phone;
            modal.querySelector('#edit_email').value = email;
            modal.querySelector('#edit_is_active').checked = isActive === '1';
            
            // Load domains for this company
            fetch('<?php echo SITE_URL; ?>/admin/get_company_domains.php?company_id=' + companyId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.domains) {
                        modal.querySelector('#edit_domains').value = data.domains.join(', ');
                    }
                });
        });
    </script>
</body>
</html>
