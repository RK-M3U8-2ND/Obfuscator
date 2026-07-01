<?php
// config.php – Global configuration

// Paths
define('BASE_DIR', __DIR__);
define('TEMP_DIR', BASE_DIR . '/temp');
define('UPLOAD_DIR', TEMP_DIR . '/uploads');
define('OUTPUT_DIR', TEMP_DIR . '/output');

// File limits
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50 MB
define('MAX_POST_SIZE', 55 * 1024 * 1024);

// Allowed extensions (lowercase)
define('ALLOWED_EXTENSIONS', [
    'html', 'htm', 'css', 'js', 'json', 'php', 'node' // .node is for Node.js scripts
]);

// MIME types (for additional validation)
define('ALLOWED_MIME_TYPES', [
    'text/html',
    'text/css',
    'application/javascript',
    'application/json',
    'text/plain',       // fallback
    'application/x-php',
    'text/x-php',
]);

// Protection levels
define('LEVELS', ['light', 'medium', 'extreme']);

// Rate limiting: max requests per IP per hour
define('RATE_LIMIT_MAX', 30);
define('RATE_LIMIT_WINDOW', 3600); // seconds

// Session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
ini_set('session.cookie_samesite', 'Strict');

// Error reporting (production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', BASE_DIR . '/logs/error.log');

// Ensure temp directories exist
foreach ([TEMP_DIR, UPLOAD_DIR, OUTPUT_DIR] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}
?>