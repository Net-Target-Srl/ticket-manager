<?php
/**
 * Login Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    $role = $_SESSION['role'];
    switch ($role) {
        case 'admin':
            Security::redirect(SITE_URL . '/admin/dashboard');
            break;
        case 'staff':
            Security::redirect(SITE_URL . '/staff/dashboard');
            break;
        case 'client':
            Security::redirect(SITE_URL . '/client/dashboard');
            break;
    }
    exit();
}

$siteName = getSetting('site_name', SITE_NAME);
$recaptchaEnabled = getSetting('recaptcha_enabled', RECAPTCHA_ENABLED) == '1';
$recaptchaSiteKey = getSetting('recaptcha_site_key', RECAPTCHA_SITE_KEY);
$oauthMicrosoftEnabled = getSetting('oauth_microsoft_enabled', OAUTH_MICROSOFT_ENABLED) == '1';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);
    $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
    
    // Validate reCAPTCHA
    if ($recaptchaEnabled && !verifyRecaptcha($recaptchaResponse)) {
        $error = 'Verifica reCAPTCHA fallita.';
    } else {
        $result = Auth::login($email, $password, $remember);
        
        if ($result['success']) {
            $role = $result['user']['role_id'];
            switch ($role) {
                case 1: // admin
                    Security::redirect(SITE_URL . '/admin/dashboard');
                    break;
                case 2: // staff
                    Security::redirect(SITE_URL . '/staff/dashboard');
                    break;
                case 3: // client
                    Security::redirect(SITE_URL . '/client/dashboard');
                    break;
            }
            exit();
        } else {
            $error = $result['error'];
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
    <title>Accedi | <?php echo Security::escape($siteName); ?></title>
    <link href="<?php echo SITE_URL; ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
    <?php if ($recaptchaEnabled && $recaptchaSiteKey): ?>
        <?php if (getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v2'): ?>
            <script src="https://www.google.com/recaptcha/api.js" async defer></script>
        <?php else: ?>
            <script src="https://www.google.com/recaptcha/api.js?render=<?php echo $recaptchaSiteKey; ?>" async defer></script>
        <?php endif; ?>
    <?php endif; ?>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow mt-5">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <h2 class="h4">Accedi</h2>
                            <p class="text-muted">Inserisci le tue credenziali</p>
                        </div>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <?php echo Security::escape($error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="login" value="1">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo isset($email) ? Security::escape($email) : ''; ?>" 
                                       required autofocus>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            
                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                <label class="form-check-label" for="remember">Ricordami</label>
                            </div>
                            
                            <?php if ($recaptchaEnabled): ?>
                                <?php if (getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v2'): ?>
                                    <div class="mb-3">
                                        <div class="g-recaptcha" data-sitekey="<?php echo $recaptchaSiteKey; ?>"></div>
                                    </div>
                                <?php else: ?>
                                    <input type="hidden" id="recaptcha-response" name="g-recaptcha-response">
                                <?php endif; ?>
                            <?php endif; ?>
                            
                            <button type="submit" class="btn btn-primary w-100">Accedi</button>
                        </form>
                        
                        <?php if ($oauthMicrosoftEnabled): ?>
                            <div class="mt-3">
                                <div class="d-flex align-items-center">
                                    <hr class="flex-grow-1">
                                    <span class="mx-2 text-muted">oppure</span>
                                    <hr class="flex-grow-1">
                                </div>
                                <a href="<?php echo SITE_URL; ?>/oauth/callback?provider=microsoft" 
                                   class="btn btn-outline-primary w-100 mt-3">
                                    <i class="bi bi-microsoft me-2"></i> Accedi con Microsoft
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-3 text-center">
                            <p class="text-muted">Non hai un account? 
                                <a href="<?php echo SITE_URL; ?>/register">Registrati</a>
                            </p>
                            <p class="text-muted">
                                <a href="#">Password dimenticata?</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="<?php echo SITE_URL; ?>/assets/js/bootstrap.bundle.min.js"></script>
    <?php if ($recaptchaEnabled && getSetting('recaptcha_version', RECAPTCHA_VERSION) === 'v3'): ?>
        <script>
            grecaptcha.ready(function() {
                grecaptcha.execute('<?php echo $recaptchaSiteKey; ?>', {action: 'login'}).then(function(token) {
                    document.getElementById('recaptcha-response').value = token;
                });
            });
        </script>
    <?php endif; ?>
</body>
</html>
