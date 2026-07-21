<?php
/**
 * Registration Page
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (Auth::isLoggedIn()) {
    Security::redirect(SITE_URL . '/client/dashboard');
    exit();
}

$siteName = getSetting('site_name', SITE_NAME);
$recaptchaEnabled = getSetting('recaptcha_enabled', RECAPTCHA_ENABLED) == '1';
$recaptchaSiteKey = getSetting('recaptcha_site_key', RECAPTCHA_SITE_KEY);
$oauthMicrosoftEnabled = getSetting('oauth_microsoft_enabled', OAUTH_MICROSOFT_ENABLED) == '1';

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $data = [
        'first_name' => $_POST['first_name'] ?? '',
        'last_name' => $_POST['last_name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
        'recaptcha_response' => $_POST['g-recaptcha-response'] ?? ''
    ];
    
    // Validate input
    $errors = [];
    
    if (empty($data['first_name'])) {
        $errors[] = 'Il nome è obbligatorio.';
    }
    
    if (empty($data['last_name'])) {
        $errors[] = 'Il cognome è obbligatorio.';
    }
    
    if (empty($data['email']) || !Security::validateEmail($data['email'])) {
        $errors[] = 'Inserisci un indirizzo email valido.';
    }
    
    if (empty($data['password']) || strlen($data['password']) < 8) {
        $errors[] = 'La password deve essere di almeno 8 caratteri.';
    }
    
    if ($data['password'] !== $data['password_confirm']) {
        $errors[] = 'Le password non coincidono.';
    }
    
    // Validate reCAPTCHA
    if ($recaptchaEnabled && !verifyRecaptcha($data['recaptcha_response'])) {
        $errors[] = 'Verifica reCAPTCHA fallita.';
    }
    
    if (empty($errors)) {
        $result = Auth::register([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'recaptcha_response' => $data['recaptcha_response']
        ]);
        
        if ($result['success']) {
            // Auto-login after registration
            $loginResult = Auth::login($data['email'], $data['password']);
            if ($loginResult['success']) {
                Security::redirect(SITE_URL . '/client/dashboard');
                exit();
            }
        } else {
            $errors[] = $result['error'];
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
    <title>Registrati | <?php echo Security::escape($siteName); ?></title>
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
                            <h2 class="h4">Registrati</h2>
                            <p class="text-muted">Crea il tuo account</p>
                        </div>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <?php foreach ($errors as $error): ?>
                                    <p class="mb-1"><?php echo Security::escape($error); ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="register" value="1">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="first_name" class="form-label">Nome</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" 
                                           value="<?php echo isset($data['first_name']) ? Security::escape($data['first_name']) : ''; ?>" 
                                           required>
                                </div>
                                <div class="col-md-6">
                                    <label for="last_name" class="form-label">Cognome</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" 
                                           value="<?php echo isset($data['last_name']) ? Security::escape($data['last_name']) : ''; ?>" 
                                           required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo isset($data['email']) ? Security::escape($data['email']) : ''; ?>" 
                                       required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <small class="form-text text-muted">Minimo 8 caratteri</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password_confirm" class="form-label">Conferma Password</label>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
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
                            
                            <button type="submit" class="btn btn-primary w-100">Registrati</button>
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
                                    <i class="bi bi-microsoft me-2"></i> Registrati con Microsoft
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="mt-3 text-center">
                            <p class="text-muted">Hai già un account? 
                                <a href="<?php echo SITE_URL; ?>/login">Accedi</a>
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
                grecaptcha.execute('<?php echo $recaptchaSiteKey; ?>', {action: 'register'}).then(function(token) {
                    document.getElementById('recaptcha-response').value = token;
                });
            });
        </script>
    <?php endif; ?>
</body>
</html>
