// app.js – Frontend logic

document.addEventListener('DOMContentLoaded', () => {
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('fileInput');
    const browseLink = document.getElementById('browseLink');
    const fileInfo = document.getElementById('fileInfo');
    const form = document.getElementById('obfuscateForm');
    const obfuscateBtn = document.getElementById('obfuscateBtn');
    const progressContainer = document.getElementById('progressContainer');
    const progressFill = document.getElementById('progressFill');
    const progressStatus = document.getElementById('progressStatus');
    const resultContainer = document.getElementById('resultContainer');
    const resultDetails = document.getElementById('resultDetails');
    const downloadLink = document.getElementById('downloadLink');
    const newObfuscationBtn = document.getElementById('newObfuscationBtn');

    let selectedFile = null;

    // ---- Drag & Drop ----
    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            handleFile(files[0]);
        }
    });

    browseLink.addEventListener('click', (e) => {
        e.preventDefault();
        fileInput.click();
    });

    fileInput.addEventListener('change', () => {
        if (fileInput.files.length > 0) {
            handleFile(fileInput.files[0]);
        }
    });

    function handleFile(file) {
        selectedFile = file;
        fileInfo.textContent = `📄 ${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
        uploadArea.style.borderColor = '#6c5ce7';
        form.style.display = 'block';
        // Auto-detect language based on extension
        const ext = file.name.split('.').pop().toLowerCase();
        const langMap = {
            'html': 'html',
            'htm': 'html',
            'css': 'css',
            'js': 'js',
            'json': 'json',
            'php': 'php',
            'node': 'nodejs'
        };
        const langSelect = document.getElementById('language');
        if (langMap[ext]) {
            langSelect.value = langMap[ext];
        } else {
            langSelect.value = 'auto';
        }
    }

    // ---- Form Submit ----
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!selectedFile) return;

        const formData = new FormData();
        formData.append('source_file', selectedFile);
        formData.append('language', document.getElementById('language').value);
        formData.append('level', document.getElementById('level').value);
        formData.append('minify', document.getElementById('minify').checked ? '1' : '0');
        formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);

        // Disable button, show progress
        obfuscateBtn.disabled = true;
        obfuscateBtn.textContent = '⏳ Processing...';
        progressContainer.style.display = 'block';
        resultContainer.style.display = 'none';
        progressFill.style.width = '0%';
        progressStatus.textContent = 'Uploading...';

        try {
            const response = await fetch('process.php', {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(errorText || 'Server error');
            }

            const data = await response.json();
            if (!data.success) {
                throw new Error(data.error || 'Unknown error');
            }

            // Simulate progress steps (since we have no real-time progress)
            updateProgress(30, 'Obfuscating...');
            await sleep(300);
            updateProgress(60, 'Applying transformations...');
            await sleep(400);
            updateProgress(90, 'Finalizing...');
            await sleep(300);
            updateProgress(100, 'Complete!');

            // Show result
            resultContainer.style.display = 'block';
            const details = `
                <p><strong>Original:</strong> ${data.original_name}</p>
                <p><strong>Language:</strong> ${data.language}</p>
                <p><strong>Protection:</strong> ${data.level}</p>
                <p><strong>Processing Time:</strong> ${data.processing_time.toFixed(2)}s</p>
                <p><strong>Original Size:</strong> ${(data.size_original / 1024).toFixed(1)} KB</p>
                <p><strong>Obfuscated Size:</strong> ${(data.size_obfuscated / 1024).toFixed(1)} KB</p>
            `;
            resultDetails.innerHTML = details;
            downloadLink.href = `download.php?id=${data.download_id}`;

        } catch (err) {
            progressStatus.textContent = '❌ Error: ' + err.message;
            progressFill.style.background = '#e74c3c';
        } finally {
            obfuscateBtn.disabled = false;
            obfuscateBtn.textContent = '🚀 Start Obfuscation';
        }
    });

    function updateProgress(value, status) {
        progressFill.style.width = value + '%';
        progressStatus.textContent = status;
    }

    function sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }

    // ---- New Obfuscation ----
    newObfuscationBtn.addEventListener('click', () => {
        selectedFile = null;
        fileInfo.textContent = '';
        uploadArea.style.borderColor = '#3a3a4a';
        form.style.display = 'none';
        progressContainer.style.display = 'none';
        resultContainer.style.display = 'none';
        progressFill.style.background = 'linear-gradient(90deg, #6c5ce7, #a29bfe)';
        fileInput.value = '';
        // Reset file input
    });
});