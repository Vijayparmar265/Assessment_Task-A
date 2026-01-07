@extends('layouts.app')

@section('title', 'Upload Image -' . $product->name)

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">🖼️ Upload Product Image</h2>
        <p class="card-subtitle">Product: <strong>{{ $product->name }}</strong> (SKU: {{ $product->sku }})</p>
    </div>
    
    <div class="alert alert-info">
        <strong>✨ Chunked Upload Features:</strong>
        <ul style="margin: 0.5rem 0 0 1.5rem; line-height: 1.8;">
            <li>Resume capability - upload can be resumed if interrupted</li>
            <li>Automatic variant generation (256px, 512px, 1024px)</li>
            <li>Aspect ratio maintained in all sizes</li>
            <li>SHA-256 checksum validation for integrity</li>
        </ul>
    </div>
    
    <!-- Drag & Drop Zone -->
    <div id="dropZone" class="drop-zone">
        <div class="drop-zone-icon">🖼️</div>
        <div class="drop-zone-text">Drag & Drop image here</div>
        <div class="drop-zone-hint">or click to browse (JPG, PNG, max 10MB)</div>
        <input type="file" id="fileInput" accept="image/*" style="display: none;">
    </div>
    
    <!-- File Info -->
    <div id="fileInfo" style="display: none; margin-top: 1.5rem;">
        <h3 style="margin-bottom: 1rem;">📄 File Information</h3>
        <div style="background: var(--light); padding: 1rem; border-radius: 0.5rem;">
            <p><strong>Filename:</strong> <span id="fileName"></span></p>
            <p><strong>Size:</strong> <span id="fileSize"></span></p>
            <p><strong>Type:</strong> <span id="fileType"></span></p>
        </div>
        
        <div class="text-center mt-2">
            <button id="uploadBtn" class="btn btn-primary">
                Start Chunked Upload
            </button>
        </div>
    </div>
    
    <!-- Progress Section -->
    <div id="progressSection" style="display: none; margin-top: 1.5rem;">
        <h3 style="margin-bottom: 1rem;">⏳ Upload Progress</h3>
        
        <div class="progress">
            <div id="progressBar" class="progress-bar" style="width: 0%"></div>
        </div>
        <p id="progressText" class="text-center mt-1" style="color: var(--text-light);"></p>
        
        <div class="text-center mt-2">
            <button id="pauseBtn" class="btn btn-warning" style="display: none;">
                Pause Upload
            </button>
            <button id="resumeBtn" class="btn btn-success" style="display: none;">
                Resume Upload
            </button>
            <button id="cancelBtn" class="btn btn-danger">
                Cancel Upload
            </button>
        </div>
    </div>
    
    <!-- Results Section -->
    <div id="resultsSection" style="display: none; margin-top: 1.5rem;"></div>
</div>

<!-- Existing Images -->
@if($product->images->count() > 0)
<div class="card">
    <div class="card-header">
        <h2 class="card-title">📷 Existing Images</h2>
        <p class="card-subtitle">All uploaded images and variants</p>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
        @foreach($product->images->where('variant', 'original')->unique('upload_id') as $image)
        <div style="border: 2px solid var(--border); border-radius: 0.5rem; padding: 1rem;">
            <img src="{{ asset('storage/' . $image->path) }}" 
                 alt="Product image" 
                 style="width: 100%; height: 150px; object-fit: cover; border-radius: 0.5rem; margin-bottom: 0.5rem;">
            <p style="font-size: 0.8rem; color: var(--text-light); margin-bottom: 0.5rem;">
                {{ $image->width }} x {{ $image->height }}
            </p>
            @if($product->primary_image_id === $image->id)
                <span class="badge badge-success">Primary</span>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
const CHUNK_SIZE = 1024 * 1024; // 1MB chunks
let selectedFile = null;
let uploadUuid = null;
let currentChunk = 0;
let totalChunks = 0;
let isPaused = false;

const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');
const fileInfo = document.getElementById('fileInfo');
const uploadBtn = document.getElementById('uploadBtn');
const progressSection = document.getElementById('progressSection');
const resultsSection = document.getElementById('resultsSection');
const progressBar = document.getElementById('progressBar');
const progressText = document.getElementById('progressText');
const pauseBtn = document.getElementById('pauseBtn');
const resumeBtn = document.getElementById('resumeBtn');
const cancelBtn = document.getElementById('cancelBtn');

// Drag & Drop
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
    
    if (e.dataTransfer.files.length > 0) {
        handleFileSelect(e.dataTransfer.files[0]);
    }
});

fileInput.addEventListener('change', (e) => {
    if (e.target.files.length > 0) {
        handleFileSelect(e.target.files[0]);
    }
});

function handleFileSelect(file) {
    if (!file.type.startsWith('image/')) {
        alert('Please select an image file');
        return;
    }
    
    if (file.size > 10 * 1024 * 1024) {
        alert('File size must be less than 10MB');
        return;
    }
    
    selectedFile = file;
    totalChunks = Math.ceil(file.size / CHUNK_SIZE);
    
    document.getElementById('fileName').textContent = file.name;
    document.getElementById('fileSize').textContent = formatFileSize(file.size);
    document.getElementById('fileType').textContent = file.type;
    
    fileInfo.style.display = 'block';
}

uploadBtn.addEventListener('click', initializeUpload);

async function initializeUpload() {
    if (!selectedFile) return;
    
    uploadBtn.disabled = true;
    progressSection.style.display = 'block';
    progressText.textContent = 'Initializing upload...';
    
    try {
        // Calculate checksum
        const checksum = await calculateChecksum(selectedFile);
        
        // Initialize upload
        const response = await fetch('{{ route('uploads.initialize') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                filename: selectedFile.name,
                mime_type: selectedFile.type,
                total_size: selectedFile.size,
                total_chunks: totalChunks,
                checksum: checksum,
                chunk_size: CHUNK_SIZE
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            uploadUuid = data.data.uuid;
            currentChunk = 0;
            uploadNextChunk();
        } else {
            throw new Error(data.message || 'Failed to initialize upload');
        }
    } catch (error) {
        progressText.textContent = `Error: ${error.message}`;
        uploadBtn.disabled = false;
    }
}

async function uploadNextChunk() {
    if (isPaused) return;
    
    if (currentChunk >= totalChunks) {
        completeUpload();
        return;
    }
    
    const start = currentChunk * CHUNK_SIZE;
    const end = Math.min(start + CHUNK_SIZE, selectedFile.size);
    const chunk = selectedFile.slice(start, end);
    
    const formData = new FormData();
    formData.append('chunk_number', currentChunk);
    formData.append('chunk_file', chunk);
    
    try {
        const response = await fetch(`{{ url('/task-a/uploads') }}/${uploadUuid}/chunk`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            const progress = ((currentChunk + 1) / totalChunks) * 100;
            progressBar.style.width = progress + '%';
            progressText.textContent = `Uploading: ${progress.toFixed(1)}% (Chunk ${currentChunk + 1} of ${totalChunks})`;
            
            currentChunk++;
            uploadNextChunk();
        } else {
            throw new Error(data.message || 'Failed to upload chunk');
        }
    } catch (error) {
        progressText.textContent = `Error: ${error.message}`;
        resumeBtn.style.display = 'inline-block';
    }
}

async function completeUpload() {
    progressText.textContent = 'Finalizing upload and generating variants...';
    
    try {
        const response = await fetch(`{{ url('/task-a/uploads') }}/${uploadUuid}/complete`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                imageable_type: 'App\\Models\\Product',
                imageable_id: {{ $product->id }},
                set_as_primary: true,
                process_sync: true
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showSuccess();
        } else {
            throw new Error(data.error || data.message || 'Failed to complete upload');
        }
    } catch (error) {
        progressText.textContent = `❌ Error: ${error.message}`;
        console.error('Upload error:', error);
    }
}

function showSuccess() {
    progressBar.style.width = '100%';
    progressText.textContent = 'Upload completed! Processing variants in background...';
    
    resultsSection.innerHTML = `
        <div class="alert alert-success">
            <h3>✅ Upload Completed Successfully!</h3>
            <p>Your image has been uploaded and is being processed in the background.</p>
            <p>Variants (256px, 512px, 1024px) will be generated automatically.</p>
            <div class="text-center mt-2">
                <a href="{{ route('products.show', $product->id) }}" class="btn btn-primary">
                    View Product
                </a>
                <button onclick="location.reload()" class="btn btn-secondary" style="margin-left: 1rem;">
                    Upload Another
                </button>
            </div>
        </div>
    `;
    resultsSection.style.display = 'block';
    cancelBtn.style.display = 'none';
}

pauseBtn.addEventListener('click', () => {
    isPaused = true;
    pauseBtn.style.display = 'none';
    resumeBtn.style.display = 'inline-block';
    progressText.textContent = 'Upload paused';
});

resumeBtn.addEventListener('click', () => {
    isPaused = false;
    resumeBtn.style.display = 'none';
    pauseBtn.style.display = 'inline-block';
    uploadNextChunk();
});

cancelBtn.addEventListener('click', async () => {
    if (confirm('Are you sure you want to cancel this upload?')) {
        if (uploadUuid) {
            await fetch(`{{ url('/task-a/uploads') }}/${uploadUuid}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                }
            });
        }
        location.reload();
    }
});

async function calculateChecksum(file) {
    const buffer = await file.arrayBuffer();
    const hashBuffer = await crypto.subtle.digest('SHA-256', buffer);
    const hashArray = Array.from(new Uint8Array(hashBuffer));
    return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
}

function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(2) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}
</script>
@endsection
