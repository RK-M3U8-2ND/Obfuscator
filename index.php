<?php
// index.php – Main UI

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

// Generate CSRF token
$csrf_token = generate_csrf_token();
send_secure_headers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Private Obfuscator</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>🔒 Private Obfuscator</h1>
            <p>Obfuscate your code – all processing stays on your server</p>
        </header>

        <main>
            <div class="upload-area" id="uploadArea">
                <div class="upload-icon">📁</div>
                <p>Drag &amp; drop your file here, or <span class="browse-link" id="browseLink">browse</span></p>
                <input type="file" id="fileInput" style="display:none;">
                <div id="fileInfo"></div>
            </div>

            <form id="obfuscateForm" style="display:none;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="language">Language</label>
                        <select name="language" id="language">
                            <option value="auto">Auto-detect</option>
                            <option value="html">HTML</option>
                            <option value="css">CSS</option>
                            <option value="js">JavaScript</option>
                            <option value="json">JSON</option>
                            <option value="php">PHP</option>
                            <option value="nodejs">Node.js</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="level">Protection Level</label>
                        <select name="level" id="level">
                            <option value="light">Light</option>
                            <option value="medium" selected>Medium</option>
                            <option value="extreme">Extreme</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group checkbox">
                        <input type="checkbox" name="minify" id="minify" checked>
                        <label for="minify">Minify output</label>
                    </div>
                    <div class="form-group">
                        <label for="advanced">Advanced Options (future)</label>
                        <input type="text" id="advanced" placeholder="Not implemented" disabled>
                    </div>
                </div>

                <button type="submit" id="obfuscateBtn">🚀 Start Obfuscation</button>
            </form>

            <div id="progressContainer" style="display:none;">
                <div class="progress-bar">
                    <div id="progressFill" style="width:0%"></div>
                </div>
                <div id="progressStatus">Initializing...</div>
            </div>

            <div id="resultContainer" style="display:none;">
                <h2>✅ Obfuscation Complete</h2>
                <div id="resultDetails"></div>
                <a id="downloadLink" href="#" class="download-btn">⬇ Download Obfuscated File</a>
                <button id="newObfuscationBtn" class="secondary-btn">Start New</button>
            </div>
        </main>
    </div>

    <script src="app.js"></script>
</body>
</html>