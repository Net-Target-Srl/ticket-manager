<?php
/**
 * API Keys Management Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/api.php';

// Check authentication
if (!Auth::isLoggedIn() || !Auth::hasRole('admin')) {
    Security::redirect(SITE_URL . '/login');
    exit();
}

$user = Auth::getUser();
$siteName = getSetting('site_name', SITE_NAME);

// Get API keys
$apiKeys = API::getAllApiKeys();

// Get users for assignment
$users = Auth::getAllUsers();

// Handle API key creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_api_key'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $data = [
            'user_id' => $_POST['user_id'] ?? null,
            'name' => Security::sanitize($_POST['name'] ?? ''),
            'permissions' => $_POST['permissions'] ?? [],
            'ip_whitelist' => $_POST['ip_whitelist'] ?? null,
            'rate_limit' => (int)($_POST['rate_limit'] ?? API_RATE_LIMIT),
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'expires_at' => !empty($_POST['expires_at']) ? $_POST['expires_at'] : null
        ];
        
        $result = API::createApiKey($data);
        
        if ($result) {
            $success = 'API Key creata con successo! Salva queste credenziali in un posto sicuro:';
            $newApiKey = [
                'id' => $result['id'],
                'key' => $result['key'],
                'secret' => $result['secret']
            ];
        } else {
            $error = 'Errore nella creazione della API Key.';
        }
    }
}

// Handle API key revocation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['revoke_api_key'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $apiKeyId = (int)$_POST['api_key_id'];
        
        API::revokeApiKey($apiKeyId);
        $success = 'API Key revocata con successo!';
        
        // Refresh API keys
        $apiKeys = API::getAllApiKeys();
    }
}

// Handle API key deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_api_key'])) {
    if (Security::validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $apiKeyId = (int)$_POST['api_key_id'];
        
        API::deleteApiKey($apiKeyId);
        $success = 'API Key eliminata con successo!';
        
        // Refresh API keys
        $apiKeys = API::getAllApiKeys();
    }
}

// Generate CSRF token
$csrfToken = Security::generateCsrfToken();

// Get all permissions
$allPermissions = [
    'tickets:read' => 'Leggi ticket',
    'tickets:create' => 'Crea ticket',
    'tickets:update' => 'Aggiorna ticket',
    'tickets:delete' => 'Elimina ticket',
    'users:read' => 'Leggi utenti',
    'users:create' => 'Crea utenti',
    'users:update' => 'Aggiorna utenti',
    'categories:read' => 'Leggi categorie',
    'categories:create' => 'Crea categorie',
    'categories:update' => 'Aggiorna categorie',
    'categories:delete' => 'Elimina categorie',
    'priorities:read' => 'Leggi priorità',
    'api_keys:read' => 'Leggi API Keys',
    'api_keys:create' => 'Crea API Keys',
    'api_keys:delete' => 'Elimina API Keys'
];
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione API Keys | <?php echo Security::escape($siteName); ?></title>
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
                    <h1 class="h2">Gestione API Keys</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createApiKeyModal">
                            <i class="bi bi-plus-lg me-1"></i> Nuova API Key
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
                
                <?php if (isset($newApiKey)): ?>
                    <div class="alert alert-info">
                        <h5 class="alert-heading">Nuova API Key</h5>
                        <p>Salva queste credenziali in un posto sicuro. Non saranno più visualizzate:</p>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">API Key ID:</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="<?php echo $newApiKey['id']; ?>" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo $newApiKey['id']; ?>')">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Client ID (API Key):</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="<?php echo $newApiKey['key']; ?>" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo $newApiKey['key']; ?>')">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Client Secret:</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" value="<?php echo $newApiKey['secret']; ?>" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('<?php echo $newApiKey['secret']; ?>')">
                                            <i class="bi bi-clipboard"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <p class="mb-0">Usa queste credenziali per autenticarti con l'API:</p>
                        <pre><code>POST /api/<?php echo API_VERSION; ?>/auth
{
    "grant_type": "client_credentials",
    "client_id": "<?php echo $newApiKey['key']; ?>",
    "client_secret": "<?php echo $newApiKey['secret']; ?>"
}</code></pre>
                    </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <?php if (empty($apiKeys)): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i> Nessuna API Key trovata.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nome</th>
                                            <th>Utente</th>
                                            <th>Stato</th>
                                            <th>Rate Limit</th>
                                            <th>Ultimo utilizzo</th>
                                            <th>Scadenza</th>
                                            <th>Azioni</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($apiKeys as $key): ?>
                                            <tr>
                                                <td><?php echo $key['id']; ?></td>
                                                <td><?php echo Security::escape($key['name']); ?></td>
                                                <td>
                                                    <?php 
                                                    if ($key['user_id']) {
                                                        $user = getUserById($key['user_id']);
                                                        echo $user ? Security::escape($user['first_name'] . ' ' . $user['last_name']) : 'N/D';
                                                    } else {
                                                        echo '<span class="text-muted">Sistema</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php if ($key['is_active']): ?>
                                                        <span class="badge bg-success">Attiva</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Disattivata</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $key['rate_limit']; ?>/ora</td>
                                                <td><?php echo $key['last_used'] ? formatDate($key['last_used']) : 'Mai'; ?></td>
                                                <td><?php echo $key['expires_at'] ? formatDate($key['expires_at']) : 'Mai'; ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-primary" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#viewApiKeyModal"
                                                                data-api-key-id="<?php echo $key['id']; ?>">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                        <?php if ($key['is_active']): ?>
                                                            <form method="POST" action="" 
                                                                  onsubmit="return confirm('Sei sicuro di voler revocare questa API Key?');">
                                                                <input type="hidden" name="revoke_api_key" value="1">
                                                                <input type="hidden" name="api_key_id" value="<?php echo $key['id']; ?>">
                                                                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                                                                <button type="submit" class="btn btn-outline-warning">
                                                                    <i class="bi bi-lock"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <form method="POST" action="" 
                                                              onsubmit="return confirm('Sei sicuro di voler eliminare questa API Key?');">
                                                            <input type="hidden" name="delete_api_key" value="1">
                                                            <input type="hidden" name="api_key_id" value="<?php echo $key['id']; ?>">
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
                
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Documentazione API</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Autenticazione</h6>
                                <p>Usa le credenziali API Key per ottenere un token:</p>
                                <pre><code>POST /api/<?php echo API_VERSION; ?>/auth
Headers:
  Content-Type: application/json

Body:
{
    "grant_type": "client_credentials",
    "client_id": "TUA_API_KEY",
    "client_secret": "TUA_API_SECRET"
}

Response:
{
    "access_token": "JWT_TOKEN",
    "token_type": "Bearer",
    "expires_in": 3600
}</code></pre>
                            </div>
                            <div class="col-md-6">
                                <h6>Esempio: Creare un Ticket</h6>
                                <p>Usa il token ottenuto per creare un ticket:</p>
                                <pre><code>POST /api/<?php echo API_VERSION; ?>/tickets
Headers:
  Authorization: Bearer JWT_TOKEN
  Content-Type: application/json

Body:
{
    "subject": "Problema con il login",
    "message": "Non riesco ad accedere al sistema",
    "category_id": 1,
    "priority_id": 2
}</code></pre>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6>Endpoint Disponibili</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Endpoint</th>
                                        <th>Metodo</th>
                                        <th>Descrizione</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><code>/auth</code></td>
                                        <td>POST</td>
                                        <td>Ottieni token di accesso</td>
                                    </tr>
                                    <tr>
                                        <td><code>/tickets</code></td>
                                        <td>GET</td>
                                        <td>Elenca ticket</td>
                                    </tr>
                                    <tr>
                                        <td><code>/tickets</code></td>
                                        <td>POST</td>
                                        <td>Crea nuovo ticket</td>
                                    </tr>
                                    <tr>
                                        <td><code>/tickets/{id}</code></td>
                                        <td>GET</td>
                                        <td>Ottieni dettagli ticket</td>
                                    </tr>
                                    <tr>
                                        <td><code>/tickets/{id}</code></td>
                                        <td>PUT/PATCH</td>
                                        <td>Aggiorna ticket</td>
                                    </tr>
                                    <tr>
                                        <td><code>/users</code></td>
                                        <td>GET</td>
                                        <td>Elenca utenti</td>
                                    </tr>
                                    <tr>
                                        <td><code>/users/{id}</code></td>
                                        <td>GET</td>
                                        <td>Ottieni dettagli utente</td>
                                    </tr>
                                    <tr>
                                        <td><code>/categories</code></td>
                                        <td>GET</td>
                                        <td>Elenca categorie</td>
                                    </tr>
                                    <tr>
                                        <td><code>/priorities</code></td>
                                        <td>GET</td>
                                        <td>Elenca priorità</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-2"></i> 
                            L'API base URL è: <code><?php echo SITE_URL; ?>/api/<?php echo API_VERSION; ?>/</code>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <!-- Create API Key Modal -->
    <div class="modal fade" id="createApiKeyModal" tabindex="-1" aria-labelledby="createApiKeyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="">
                    <input type="hidden" name="create_api_key" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="createApiKeyModalLabel">Nuova API Key</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="name" class="form-label">Nome <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" required>
                            <small class="form-text text-muted">Nome descrittivo per questa API Key</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="user_id" class="form-label">Utente</label>
                            <select class="form-select" id="user_id" name="user_id">
                                <option value="">Nessun utente (Sistema)</option>
                                <?php foreach ($users as $userItem): ?>
                                    <option value="<?php echo $userItem['id']; ?>">
                                        <?php echo Security::escape($userItem['first_name'] . ' ' . $userItem['last_name']); ?> 
                                        (<?php echo Security::escape($userItem['email']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="form-text text-muted">Seleziona un utente per limitare l'accesso</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Permessi</label>
                            <div class="row">
                                <?php foreach ($allPermissions as $permission => $description): ?>
                                    <div class="col-md-4 mb-2">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" 
                                                   id="permission_<?php echo str_replace(':', '_', $permission); ?>" 
                                                   name="permissions[]" 
                                                   value="<?php echo $permission; ?>">
                                            <label class="form-check-label" for="permission_<?php echo str_replace(':', '_', $permission); ?>">
                                                <?php echo Security::escape($description); ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="ip_whitelist" class="form-label">IP Whitelist</label>
                            <input type="text" class="form-control" id="ip_whitelist" name="ip_whitelist" 
                                   placeholder="192.168.1.1, 10.0.0.1">
                            <small class="form-text text-muted">IP separati da virgola (lascia vuoto per tutti)</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="rate_limit" class="form-label">Rate Limit (richieste/ora)</label>
                            <input type="number" class="form-control" id="rate_limit" name="rate_limit" 
                                   value="<?php echo API_RATE_LIMIT; ?>" min="1">
                        </div>
                        
                        <div class="mb-3">
                            <label for="expires_at" class="form-label">Scadenza</label>
                            <input type="date" class="form-control" id="expires_at" name="expires_at">
                            <small class="form-text text-muted">Lascia vuoto per nessuna scadenza</small>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                            <label class="form-check-label" for="is_active">Attiva</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annulla</button>
                        <button type="submit" class="btn btn-primary">Crea API Key</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- View API Key Modal -->
    <div class="modal fade" id="viewApiKeyModal" tabindex="-1" aria-labelledby="viewApiKeyModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewApiKeyModalLabel">Dettagli API Key</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="apiKeyDetails">
                    <!-- Details will be loaded via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Chiudi</button>
                </div>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/layout/footer.php'; ?>
    
    <script>
        // Copy to clipboard function
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                // Show success message
                const button = event.target.closest('button');
                const originalIcon = button.innerHTML;
                button.innerHTML = '<i class="bi bi-check-lg"></i>';
                setTimeout(() => {
                    button.innerHTML = originalIcon;
                }, 2000);
            });
        }
        
        // Load API key details
        const viewApiKeyModal = document.getElementById('viewApiKeyModal');
        viewApiKeyModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const apiKeyId = button.getAttribute('data-api-key-id');
            
            // Fetch API key details via AJAX
            fetch('<?php echo SITE_URL; ?>/api/<?php echo API_VERSION; ?>/auth?api_key_id=' + apiKeyId, {
                headers: {
                    '<?php echo API_KEY_HEADER; ?>': '<?php echo $apiKeys[0]['key'] ?? ''; ?>'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.api_keys) {
                    const apiKey = data.data.api_keys.find(k => k.id == apiKeyId);
                    if (apiKey) {
                        const modalBody = viewApiKeyModal.querySelector('.modal-body');
                        modalBody.innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <dl class="row">
                                        <dt class="col-sm-4">ID:</dt>
                                        <dd class="col-sm-8">${apiKey.id}</dd>
                                        
                                        <dt class="col-sm-4">Nome:</dt>
                                        <dd class="col-sm-8">${apiKey.name}</dd>
                                        
                                        <dt class="col-sm-4">Utente:</dt>
                                        <dd class="col-sm-8">${apiKey.user_id ? 'Utente #' + apiKey.user_id : 'Sistema'}</dd>
                                        
                                        <dt class="col-sm-4">Stato:</dt>
                                        <dd class="col-sm-8">${apiKey.is_active ? '<span class="badge bg-success">Attiva</span>' : '<span class="badge bg-secondary">Disattivata</span>'}</dd>
                                        
                                        <dt class="col-sm-4">Rate Limit:</dt>
                                        <dd class="col-sm-8">${apiKey.rate_limit}/ora</dd>
                                    </dl>
                                </div>
                                <div class="col-md-6">
                                    <dl class="row">
                                        <dt class="col-sm-4">Creata il:</dt>
                                        <dd class="col-sm-8">${apiKey.created_at}</dd>
                                        
                                        <dt class="col-sm-4">Ultimo utilizzo:</dt>
                                        <dd class="col-sm-8">${apiKey.last_used || 'Mai'}</dd>
                                        
                                        <dt class="col-sm-4">Scadenza:</dt>
                                        <dd class="col-sm-8">${apiKey.expires_at || 'Mai'}</dd>
                                    </dl>
                                </div>
                            </div>
                            <hr>
                            <h6>Permessi</h6>
                            <div class="row">
                                <?php foreach ($allPermissions as $permission => $description): ?>
                                    <div class="col-md-4 mb-2">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" disabled 
                                                   <?php echo in_array($permission, json_decode(apiKey.permissions || '[]', true)) ? 'checked' : ''; ?>>
                                            <label class="form-check-label">
                                                <?php echo Security::escape($description); ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        `;
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        });
    </script>
</body>
</html>
