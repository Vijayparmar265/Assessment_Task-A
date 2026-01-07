@extends('layouts.app')

@section('title', 'Import Products from CSV')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/import-index.css') }}">
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 Import Products from CSV</h2>
        <p class="card-subtitle">Upload a CSV file to bulk import products with automatic upsert logic</p>
    </div>
    
    <div class="alert alert-info">
        <strong>ℹ️ CSV Format Required:</strong>
        <ul style="margin: 0.5rem 0 0 1.5rem; line-height: 1.8;">
            <li><strong>Required columns:</strong> sku, name, price, stock_quantity</li>
            <li><strong>Optional columns:</strong> description, image_uuid</li>
            <li>Missing required columns will mark rows as invalid</li>
            <li>Duplicate SKUs will update existing products</li>
        </ul>
    </div>
    
    <!-- Drag & Drop Zone -->
    <div id="dropZone" class="drop-zone">
        <div class="drop-zone-icon">📁</div>
        <div class="drop-zone-text">Drag & Drop CSV file here</div>
        <div class="drop-zone-hint">or click to browse (max 50MB)</div>
        <input type="file" id="fileInput" accept=".csv,.txt" style="display: none;">
    </div>
    
    <!-- File Info -->
    <div id="fileInfo" style="display: none; margin-top: 1.5rem;">
        <h3 style="margin-bottom: 1rem;">📄 File Information</h3>
        <div style="background: var(--light); padding: 1rem; border-radius: 0.5rem;">
            <p><strong>Filename:</strong> <span id="fileName"></span></p>
            <p><strong>Size:</strong> <span id="fileSize"></span></p>
            <p><strong>Rows:</strong> <span id="rowCount">Validating...</span></p>
        </div>
    </div>
    
    <!-- Validation Results -->
    <div id="validationResults" style="display: none; margin-top: 1.5rem;"></div>
    
    <!-- Progress Section -->
    <div id="progressSection" style="display: none; margin-top: 1.5rem;">
        <h3 style="margin-bottom: 1rem;">⏳ Import Progress</h3>
        
        <!-- Live Statistics -->
        <div id="liveStats" class="stats-grid" style="margin-bottom: 1.5rem;">
            <div class="stat-card primary">
                <div class="stat-value" id="liveTotal">0</div>
                <div class="stat-label">Total Rows</div>
            </div>
            <div class="stat-card success">
                <div class="stat-value" id="liveImported">0</div>
                <div class="stat-label">✅ Imported</div>
            </div>
            <div class="stat-card info">
                <div class="stat-value" id="liveUpdated">0</div>
                <div class="stat-label">🔄 Updated</div>
            </div>
            <div class="stat-card danger">
                <div class="stat-value" id="liveInvalid">0</div>
                <div class="stat-label">❌ Invalid</div>
            </div>
        </div>
        
        <!-- Progress Bar -->
        <div class="progress">
            <div id="progressBar" class="progress-bar" style="width: 0%">
                <span id="progressPercentage" style="font-size: 0.75rem; font-weight: 600;"></span>
            </div>
        </div>
        <p id="progressText" class="text-center mt-1" style="color: var(--text-light); font-weight: 600;"></p>
        
        <!-- Processing Details -->
        <div id="processingDetails" style="margin-top: 1rem; padding: 1rem; background: var(--light); border-radius: 0.5rem; font-size: 0.9rem;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                <span>⏱️ Processing Speed:</span>
                <span id="processingSpeed" style="font-weight: 600;">-</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                <span>📊 Processed:</span>
                <span id="processedCount" style="font-weight: 600;">0 / 0</span>
            </div>
            <div style="display: flex; justify-content: space-between;">
                <span>⏳ Estimated Time:</span>
                <span id="estimatedTime" style="font-weight: 600;">-</span>
            </div>
        </div>
    </div>
    
    <!-- Results Section -->
    <div id="resultsSection" style="display: none; margin-top: 1.5rem;"></div>
    
    <!-- Action Buttons -->
    <div id="actionButtons" style="display: none; margin-top: 1.5rem; text-align: center;">
        <button id="validateBtn" class="btn btn-secondary" style="margin-right: 1rem;">
            Validate CSV
        </button>
        <button id="importBtn" class="btn btn-primary">
            Start Import
        </button>
    </div>
</div>
@endsection

@section('scripts')
<script>
const csrfToken = '{{ csrf_token() }}';
let selectedFile = null;
let importLogId = null;

const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');
const fileInfo = document.getElementById('fileInfo');
const fileName = document.getElementById('fileName');
const fileSize = document.getElementById('fileSize');
const rowCount = document.getElementById('rowCount');
const validationResults = document.getElementById('validationResults');
const progressSection = document.getElementById('progressSection');
const resultsSection = document.getElementById('resultsSection');
const actionButtons = document.getElementById('actionButtons');
const validateBtn = document.getElementById('validateBtn');
const importBtn = document.getElementById('importBtn');
const progressBar = document.getElementById('progressBar');
const progressText = document.getElementById('progressText');

// Drag & Drop Events
dropZone.addEventListener('click', () => fileInput.click());

dropZone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropZone.classList.add('drag-over');
});

dropZone.addEventListener('dragleave', () => {
    dropZone.classList.remove('drag-over');
});

dropZone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        handleFileSelect(files[0]);
    }
});

fileInput.addEventListener('change', (e) => {
    if (e.target.files.length > 0) {
        handleFileSelect(e.target.files[0]);
    }
});

 function handleFileSelect(file) {
    if (!file.name.endsWith('.csv') && !file.name.endsWith('.txt')) {
        alert('Please select a CSV file');
        return;
    }
    
    if (file.size > 50 * 1024 * 1024) {
        alert('File size must be less than 50MB');
        return;
    }
    
    selectedFile = file;
    
    // Show file info
    fileName.textContent = file.name;
    fileSize.textContent = formatFileSize(file.size);
    fileInfo.style.display = 'block';
    actionButtons.style.display = 'block';
    
    // Auto-validate
    validateCSV();
}

async function validateCSV() {
    if (!selectedFile) return;
    
    rowCount.textContent = 'Validating...';
    validationResults.style.display = 'none';
    
    const formData = new FormData();
    formData.append('file', selectedFile);
    
    try {
        const response = await fetch('{{ route('import.validate') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            rowCount.textContent = data.data.row_count.toLocaleString();
            validationResults.innerHTML = `
                <div class="alert alert-success">
                    ✅ CSV file is valid!<br>
                    <strong>Rows:</strong> ${data.data.row_count.toLocaleString()}<br>
                    <strong>Columns:</strong> ${data.data.headers.join(', ')}
                </div>
            `;
            validationResults.style.display = 'block';
            importBtn.disabled = false;
        } else {
            rowCount.textContent = 'Invalid';
            validationResults.innerHTML = `
                <div class="alert alert-danger">
                    ❌ CSV file is invalid!<br>
                    ${data.errors.join('<br>')}
                </div>
            `;
            validationResults.style.display = 'block';
            importBtn.disabled = true;
        }
    } catch (error) {
        rowCount.textContent = 'Error';
        validationResults.innerHTML = `
            <div class="alert alert-danger">
                ❌ Failed to validate CSV: ${error.message}
            </div>
        `;
        validationResults.style.display = 'block';
        importBtn.disabled = true;
    }
}

validateBtn.addEventListener('click', validateCSV);

importBtn.addEventListener('click', async () => {
    if (!selectedFile) return;
    
    progressSection.style.display = 'block';
    resultsSection.style.display = 'none';
    importBtn.disabled = true;
    validateBtn.disabled = true;
    progressBar.style.width = '0%';
    progressText.textContent = 'Starting import...';
    
    // Initialize live stats
    pollStartTime = Date.now();
    document.getElementById('liveTotal').textContent = '0';
    document.getElementById('liveImported').textContent = '0';
    document.getElementById('liveUpdated').textContent = '0';
    document.getElementById('liveInvalid').textContent = '0';
    
    const formData = new FormData();
    formData.append('file', selectedFile);
    // Don't send process_async at all - let backend default to false
    
    try {
        // Show processing animation
        progressBar.style.width = '50%';
        progressText.textContent = 'Processing CSV file...';
        
        const response = await fetch('{{ route('import.import') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            body: formData
        });
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await response.text();
            console.error('Non-JSON response:', text);
            throw new Error('Server returned HTML instead of JSON. Check server logs for errors.');
        }
        
        const data = await response.json();
        console.log('Import response:', data);
        
        if (data.success) {
            // Check if we got immediate results (synchronous processing)
            if (data.data && data.data.summary) {
                progressBar.style.width = '100%';
                progressText.textContent = 'Import completed successfully!';
                updateLiveStats(data.data.summary);
                showResults(data.data.summary);
                return;
            }

            // Async processing (queue worker is running)
            importLogId = data.data.import_log_id;
            progressText.textContent = 'Import queued, processing...';
            progressBar.style.width = '10%';
            
            pollImportStatus();
        } else {
            const errorMsg = data.message || 'Import failed';
            const errorDetails = data.error || data.errors || '';
            throw new Error(errorMsg + (errorDetails ? ': ' + JSON.stringify(errorDetails) : ''));
        }
    } catch (error) {
        console.error('Import error:', error);
        resultsSection.innerHTML = `
            <div class="alert alert-danger">
                <h3>❌ Import Failed</h3>
                <p><strong>Error:</strong> ${error.message}</p>
            </div>
        `;
        resultsSection.style.display = 'block';
        progressText.textContent = `Error: ${error.message}`;
        importBtn.disabled = false;
        validateBtn.disabled = false;
    }
});

let pollStartTime = null;
let lastProcessedCount = 0;
let pollCount = 0;

async function pollImportStatus() {
    if (!importLogId) return;
    
    if (!pollStartTime) {
        pollStartTime = Date.now();
    }
    
    pollCount++;
    
    try {
        const response = await fetch(`{{ url('/task-a/import') }}/${importLogId}/status`, {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            const summary = data.data.summary;
            const progress = summary.progress || 0;
            
            // Update live statistics
            updateLiveStats(summary);
            
            // Update progress bar
            progressBar.style.width = progress + '%';
            if (progress > 5) {
                document.getElementById('progressPercentage').textContent = progress.toFixed(0) + '%';
            }
            
            // Calculate processed count
            const processed = summary.imported + summary.updated + summary.invalid;
            const remaining = summary.total - processed;
            
            // Update progress text
            progressText.textContent = `Processing: ${processed.toLocaleString()} of ${summary.total.toLocaleString()} rows (${remaining.toLocaleString()} remaining)`;
            
            // Update processing details
            updateProcessingDetails(summary, processed);
            
            if (data.data.status === 'completed') {
                showResults(summary);
            } else if (data.data.status === 'failed') {
                showError(data.data.error_details);
            } else {
                // Continue polling with faster interval for better real-time feel
                setTimeout(pollImportStatus, 1000);
            }
        }
    } catch (error) {
        progressText.textContent = `Error checking status: ${error.message}`;
    }
}

function updateLiveStats(summary) {
    // Animate the numbers
    animateValue('liveTotal', parseInt(document.getElementById('liveTotal').textContent.replace(/,/g, '')), summary.total, 500);
    animateValue('liveImported', parseInt(document.getElementById('liveImported').textContent.replace(/,/g, '')), summary.imported, 500);
    animateValue('liveUpdated', parseInt(document.getElementById('liveUpdated').textContent.replace(/,/g, '')), summary.updated, 500);
    animateValue('liveInvalid', parseInt(document.getElementById('liveInvalid').textContent.replace(/,/g, '')), summary.invalid, 500);
}

function updateProcessingDetails(summary, processed) {
    // Calculate processing speed
    const elapsedSeconds = (Date.now() - pollStartTime) / 1000;
    const rowsPerSecond = processed / elapsedSeconds;
    
    document.getElementById('processingSpeed').textContent = rowsPerSecond.toFixed(1) + ' rows/sec';
    document.getElementById('processedCount').textContent = `${processed.toLocaleString()} / ${summary.total.toLocaleString()}`;
    
    // Calculate estimated time remaining
    const remaining = summary.total - processed;
    if (rowsPerSecond > 0 && remaining > 0) {
        const secondsRemaining = remaining / rowsPerSecond;
        document.getElementById('estimatedTime').textContent = formatTime(secondsRemaining);
    } else {
        document.getElementById('estimatedTime').textContent = 'Calculating...';
    }
}

function animateValue(elementId, start, end, duration) {
    const element = document.getElementById(elementId);
    const range = end - start;
    const increment = range / (duration / 16); // 60fps
    let current = start;
    
    const timer = setInterval(() => {
        current += increment;
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
    }, 16);
}

function formatTime(seconds) {
    if (seconds < 60) {
        return Math.ceil(seconds) + ' seconds';
    } else if (seconds < 3600) {
        const minutes = Math.floor(seconds / 60);
        const secs = Math.ceil(seconds % 60);
        return `${minutes}m ${secs}s`;
    } else {
        const hours = Math.floor(seconds / 3600);
        const minutes = Math.floor((seconds % 3600) / 60);
        return `${hours}h ${minutes}m`;
    }
}

function showResults(summary) {
    progressBar.style.width = '100%';
    progressText.textContent = 'Import completed successfully!';
    
    resultsSection.innerHTML = `
        <div class="alert alert-success">
            <h3 style="margin-bottom: 1rem;">✅ Import Completed Successfully!</h3>
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="stat-value">${summary.total.toLocaleString()}</div>
                    <div class="stat-label">Total Rows</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-value">${summary.imported.toLocaleString()}</div>
                    <div class="stat-label">Imported</div>
                </div>
                <div class="stat-card info">
                    <div class="stat-value">${summary.updated.toLocaleString()}</div>
                    <div class="stat-label">Updated</div>
                </div>
                <div class="stat-card danger">
                    <div class="stat-value">${summary.invalid.toLocaleString()}</div>
                    <div class="stat-label">Invalid</div>
                </div>
            </div>
            <div class="text-center mt-2">
                <a href="{{ route('products.index') }}" class="btn btn-primary" style="font-size: 1.1rem; padding: 0.75rem 2rem;">
                    📷 View & Add Images to Products
                </a>
                <a href="{{ route('import.history') }}" class="btn btn-secondary" style="margin-left: 1rem;">View History</a>
            </div>
        </div>
    `;
    resultsSection.style.display = 'block';
}

function showError(errors) {
    resultsSection.innerHTML = `
        <div class="alert alert-danger">
            <h3>❌ Import Failed</h3>
            <pre>${JSON.stringify(errors, null, 2)}</pre>
        </div>
    `;
    resultsSection.style.display = 'block';
    importBtn.disabled = false;
    validateBtn.disabled = false;
}

function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(2) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}
</script>
@endsection
