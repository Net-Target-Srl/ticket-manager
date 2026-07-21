<?php
/**
 * 403 Forbidden Error Page
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../functions.php';

$siteName = getSetting('site_name', SITE_NAME);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Accesso negato | <?php echo Security::escape($siteName); ?></title>
    <link href="<?php echo SITE_URL; ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row min-vh-100">
            <div class="col-md-6 offset-md-3 align-self-center">
                <div class="card shadow">
                    <div class="card-body text-center">
                        <h1 class="display-1 text-warning">403</h1>
                        <h3 class="mb-4">Accesso negato</h3>
                        <p class="text-muted mb-4">Non hai i permessi per accedere a questa pagina.</p>
                        <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">Torna alla home</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="<?php echo SITE_URL; ?>/assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
