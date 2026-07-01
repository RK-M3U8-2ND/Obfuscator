<?php
// process.php – AJAX handler for upload and obfuscation

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/engine.php';

// Secure headers
send_secure_headers();

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Check CSRF
$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($token)) {
    http_response_code(403);
    exit('Invalid CSRF token');
}

// Rate limiting
if (!rate_limit_check()) {
    http_response_code(429);
    exit('Too many requests. Please wait.');
}

// Check if file was uploaded
if (!isset($_FILES['source_file']) || $_FILES['source_file']['error'] === UPLOAD_ERR_NO_FILE) {
    http_response_code(400);
    exit('No file uploaded');
}

// Validate file
$validation = validate_upload($_FILES['source_file']);
if (isset($validation['error'])) {
    http_response_code(400);
    exit($validation['error']);
}

// Get language and level from POST
$language = isset($_POST['language']) ? strtolower($_POST['language']) : '';
$level = isset($_POST['level']) ? strtolower($_POST['level']) : 'light';
$minify = isset($_POST['minify']) ? filter_var($_POST['minify'], FILTER_VALIDATE_BOOLEAN) : true;

// Determine language from extension if not provided
if (empty($language)) {
    $ext = strtolower(pathinfo($_FILES['source_file']['name'], PATHINFO_EXTENSION));
    $map = [
        'html' => 'html',
        'htm'  => 'html',
        'css'  => 'css',
        'js'   => 'js',
        'json' => 'json',
        'php'  => 'php',
        'node' => 'nodejs',
    ];
    $language = $map[$ext] ?? 'html';
}

// Validate level
if (!in_array($level, LEVELS)) {
    $level = 'light';
}

// Options
$options = [
    'minify' => $minify,
];

// Read file content
$input = file_get_contents($_FILES['source_file']['tmp_name']);
$original_name = $_FILES['source_file']['name'];

// Instantiate engine
$obfuscator = new Obfuscator($input, $language, $level, $options);
$output = $obfuscator->obfuscate();

// Save output with random filename
$output_filename = bin2hex(random_bytes(16)) . '.' . pathinfo($original_name, PATHINFO_EXTENSION);
$output_path = OUTPUT_DIR . '/' . $output_filename;
file_put_contents($output_path, $output);

// Cleanup uploaded temp file
unlink($_FILES['source_file']['tmp_name']);

// Return JSON response with download ID
$response = [
    'success' => true,
    'download_id' => $output_filename,
    'original_name' => $original_name,
    'language' => $language,
    'level' => $level,
    'size_original' => strlen($input),
    'size_obfuscated' => strlen($output),
    'processing_time' => microtime(true) - $_SERVER['REQUEST_TIME_FLOAT'],
];

header('Content-Type: application/json');
echo json_encode($response);
?>