<?php
/**
 * Footer Template
 */

require_once __DIR__ . '/../../config.php';
?>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="<?php echo SITE_URL; ?>/assets/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/app.js"></script>
    
    <!-- Feather Icons (if needed) -->
    <script src="https://cdn.jsdelivr.net/npm/feather-icons@4.28.0/dist/feather.min.js"></script>
    <script>
        feather.replace();
    </script>
    
    <?php if (DEBUG): ?>
        <!-- Debug info -->
        <div class="debug-info" style="display: none;">
            <pre><?php print_r($_SESSION); ?></pre>
        </div>
    <?php endif; ?>
    
</body>
</html>
