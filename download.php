<?php
// download.php – Secure file download

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

// Secure headers
send_secure_headers();

// Get file ID
$id = isset($_GET['id']) ? basename($_GET['id']) : '';
if (empty($id)) {
    http_response_code(400);
    exit('Missing file ID');
}

// Prevent directory traversal
$filepath = OUTPUT_DIR . '/' . $id;
if (!file_exists($filepath) || !is_file($filepath)) {
    http_response_code(404);
    exit('File not found');
}

// Optional: limit access via session token or CSRF (optional)
// For simplicity, we allow download if ID exists.

// Determine MIME type
$ext = strtolower(pathinfo($filepath, PATHINFO_EXTENSION));
$mime_map = [
    'html' => 'text/html',
    'htm'  => 'text/html',
    'css'  => 'text/css',
    'js'   => 'application/javascript',
    'json' => 'application/json',
    'php'  => 'text/plain',
    'node' => 'text/plain',
];
$mime = $mime_map[$ext] ?? 'application/octet-stream';

// Send headers
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($filepath) . '"');
header('Content-Length: ' . filesize($filepath));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// Output file and delete immediately after download? 
// We'll delete after streaming to save space.
readfile($filepath);

// Delete the file after download (cleanup)
unlink($filepath);

exit;
?>