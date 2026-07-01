<?php
// security.php – Security functions

require_once __DIR__ . '/config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Generate and store CSRF token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validate uploaded file
 */
function validate_upload($file) {
    // Check error
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Upload failed with error code: ' . $file['error']];
    }

    // Check size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['error' => 'File too large. Maximum size: ' . (MAX_FILE_SIZE / 1024 / 1024) . ' MB'];
    }

    // Extension check
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['error' => 'Unsupported file type: .' . $ext];
    }

    // MIME type check (if finfo available)
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, ALLOWED_MIME_TYPES)) {
            // Allow some extra flexibility for PHP (text/x-php, etc.)
            if (!in_array($mime, ['text/x-php', 'application/x-php', 'text/plain'])) {
                return ['error' => 'Invalid MIME type: ' . $mime];
            }
        }
    }

    // Additional security: reject files with double extensions or dangerous content
    $basename = basename($file['name']);
    if (preg_match('/\.[^.]+\./', $basename)) {
        return ['error' => 'Suspicious filename pattern'];
    }

    // Scan for malicious PHP code in non-PHP files? (simple)
    if ($ext !== 'php') {
        $content = file_get_contents($file['tmp_name']);
        if (preg_match('/<\?php/i', $content)) {
            // Allow <?php only if it's a PHP file; for others, reject
            return ['error' => 'PHP code detected in non-PHP file'];
        }
    }

    return ['success' => true];
}

/**
 * Sanitize filename (allow only safe characters)
 */
function sanitize_filename($name) {
    // Remove any path components
    $name = basename($name);
    // Allow alphanumeric, dash, underscore, dot
    return preg_replace('/[^a-zA-Z0-9\-_.]/', '', $name);
}

/**
 * Rate limiting (by IP)
 */
function rate_limit_check() {
    $ip = $_SERVER['REMOTE_ADDR'];
    $key = 'rate_limit_' . md5($ip);
    $window = RATE_LIMIT_WINDOW;
    $max = RATE_LIMIT_MAX;

    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 1, 'first_request' => time()];
        return true;
    }

    $data = $_SESSION[$key];
    $now = time();

    // Reset if window expired
    if ($now - $data['first_request'] > $window) {
        $_SESSION[$key] = ['count' => 1, 'first_request' => $now];
        return true;
    }

    if ($data['count'] >= $max) {
        return false;
    }

    $_SESSION[$key]['count']++;
    return true;
}

/**
 * Send secure headers
 */
function send_secure_headers() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * Prevent directory listing (via .htaccess already, but ensure)
 */
function prevent_directory_listing() {
    // Already set in .htaccess
}
?>