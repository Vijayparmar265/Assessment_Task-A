@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">{{ $product->name }}</h2>
        <p class="card-subtitle">SKU: {{ $product->sku }}</p>
    </div>
    
    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 2rem;">
        <!-- Image -->
        <div>
            <div id="productImageContainer" style="position: relative;">
                @if($product->primaryImage)
                    <img id="productImage" src="{{ asset('storage/' . $product->primaryImage->path) }}" 
                         alt="{{ $product->name }}" 
                         style="width: 100%; border-radius: 0.5rem; margin-bottom: 1rem;">
                @else
                    <div id="productImage" style="width: 100%; aspect-ratio: 1; background: var(--light); border-radius: 0.5rem; display: flex; align-items: center; justify-content: center; font-size: 4rem; margin-bottom: 1rem;">
                        📦
                    </div>
                @endif
            </div>
            
            <button onclick="openQuickUpload()" class="btn btn-primary" style="width: 100%; margin-bottom: 0.5rem;">
                📷 Upload New Image
            </button>
            
            @if($product->images->count() > 1)
            <button onclick="toggleImageGallery()" class="btn btn-secondary" style="width: 100%;">
                View All Images ({{ $product->images->where('variant_type', 'original')->unique('upload_id')->count() }})
            </button>
            @endif
        </div>
        
        <!-- Details -->
        <div>
            <h3 style="margin-bottom: 1rem;">Product Details</h3>
            
            <div style="background: var(--light); padding: 1.5rem; border-radius: 0.5rem; margin-bottom: 1rem;">
                <p style="margin-bottom: 0.5rem;"><strong>SKU:</strong> {{ $product->sku }}</p>
                <p style="margin-bottom: 0.5rem;"><strong>Price:</strong> ${{ number_format($product->price, 2) }}</p>
                <p style="margin-bottom: 0.5rem;"><strong>Stock:</strong> {{ $product->stock_quantity }} units</p>
                <p style="margin-bottom: 0.5rem;"><strong>Created:</strong> {{ $product->created_at->format('F d, Y') }}</p>
                <p><strong>Last Updated:</strong> {{ $product->updated_at->format('F d, Y') }}</p>
            </div>
            
            @if($product->description)
            <div>
                <h4 style="margin-bottom: 0.5rem;">Description</h4>
                <p style="color: var(--text-light); line-height: 1.8;">
                    {{ $product->description }}
                </p>
            </div>
            @endif
        </div>
    </div>
</div>

@if($product->images->count() > 0)
<div class="card" id="imageGallery" style="display: none;">
    <div class="card-header">
        <h2 class="card-title">📷 All Images & Variants</h2>
        <p class="card-subtitle">{{ $product->images->count() }} total images</p>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem;">
        @foreach($product->images as $image)
        <div style="border: 2px solid {{ $product->primary_image_id === $image->id ? 'var(--primary)' : 'var(--border)' }}; border-radius: 0.5rem; padding: 0.75rem; cursor: pointer; transition: all 0.3s;" 
             onclick="viewImage('{{ asset('storage/' . $image->path) }}', '{{ $image->variant_type }}', {{ $image->width }}, {{ $image->height }}, {{ $image->id }})">
            <img src="{{ asset('storage/' . $image->path) }}" 
                 alt="{{ $product->name }} - {{ $image->variant_type }}" 
                 style="width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 0.25rem; margin-bottom: 0.5rem;">
            
            <div style="text-align: center;">
                <p style="font-size: 0.75rem; margin-bottom: 0.25rem;">
                    <span class="badge badge-primary">{{ ucfirst(str_replace('_', ' ', $image->variant_type)) }}</span>
                </p>
                <p style="font-size: 0.7rem; color: var(--text-light); margin-bottom: 0.25rem;">
                    {{ $image->width }} x {{ $image->height }}
                </p>
                <p style="font-size: 0.7rem; color: var(--text-light);">
                    {{ number_format($image->file_size / 1024, 1) }} KB
                </p>
                @if($product->primary_image_id === $image->id)
                    <span class="badge badge-success" style="margin-top: 0.25rem;">Primary</span>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
const productId = {{ $product->id }};
const imageableType = 'App\\\\Models\\\\Product';

function toggleImageGallery() {
    const gallery = document.getElementById('imageGallery');
    gallery.style.display = gallery.style.display === 'none' ? 'block' : 'none';
}

function openQuickUpload() {
    const modal = document.createElement('div');
    modal.id = 'uploadModal';
    modal.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000;';
    
    modal.innerHTML = `
        <div style="background: white; border-radius: 1rem; padding: 2rem; max-width: 500px; width: 90%;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="margin: 0;">📷 Upload Product Image</h3>
                <button onclick="closeUploadModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            
            <div id="dropZone" style="border: 2px dashed var(--border); border-radius: 0.5rem; padding: 3rem 2rem; text-align: center; cursor: pointer; transition: all 0.3s;">
                <div style="font-size: 4rem; margin-bottom: 0.5rem;">🖼️</div>
                <div style="font-weight: 600; margin-bottom: 0.5rem;">Click or drag image here</div>
                <div style="font-size: 0.875rem; color: var(--text-light);">JPG, PNG, GIF, WebP, BMP (max 10MB)</div>
                <input type="file" id="fileInput" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/bmp" style="display: none;">
            </div>
            
            <div id="progress" style="display: none; margin-top: 1.5rem;">
                <div style="background: var(--light); border-radius: 0.5rem; height: 10px; overflow: hidden; margin-bottom: 0.5rem;">
                    <div id="progressBar" style="background: var(--primary); height: 100%; width: 0%; transition: width 0.3s;"></div>
                </div>
                <p id="progressText" style="text-align: center; font-size: 0.875rem; color: var(--text-light);"></p>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    
    dropZone.addEventListener('click', () => fileInput.click());
    
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.style.borderColor = 'var(--primary)';
        dropZone.style.background = 'var(--light)';
    });
    
    dropZone.addEventListener('dragleave', () => {
        dropZone.style.borderColor = 'var(--border)';
        dropZone.style.background = 'transparent';
    });
    
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.style.borderColor = 'var(--border)';
        dropZone.style.background = 'transparent';
        if (e.dataTransfer.files.length > 0) {
            handleFileUpload(e.dataTransfer.files[0], imageableType);
        }
    });
    
    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleFileUpload(e.target.files[0], imageableType);
        }
    });
}

function closeUploadModal() {
    const modal = document.getElementById('uploadModal');
    if (modal) modal.remove();
}

async function handleFileUpload(file, imageableType) {
    if (!file.type.startsWith('image/')) {
        alert('Please select an image file');
        return;
    }
    
    if (file.size > 10 * 1024 * 1024) {
        alert('File size must be less than 10MB');
        return;
    }
    
    const progressDiv = document.getElementById('progress');
    const progressBar = document.getElementById('progressBar');
    const progressText = document.getElementById('progressText');
    
    progressDiv.style.display = 'block';
    progressText.textContent = 'Uploading...';
    
    const CHUNK_SIZE = 1024 * 1024;
    const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
    
    try {
        const checksum = await calculateChecksum(file);
        
        const initResponse = await fetch('{{ route('uploads.initialize') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                filename: file.name,
                mime_type: file.type,
                total_size: file.size,
                total_chunks: totalChunks,
                checksum: checksum,
                chunk_size: CHUNK_SIZE
            })
        });
        
        const initData = await initResponse.json();
        if (!initData.success) throw new Error(initData.message);
        
        const uploadUuid = initData.data.uuid;
        
        for (let i = 0; i < totalChunks; i++) {
            const start = i * CHUNK_SIZE;
            const end = Math.min(start + CHUNK_SIZE, file.size);
            const chunk = file.slice(start, end);
            
            const formData = new FormData();
            formData.append('chunk_number', i);
            formData.append('chunk_file', chunk);
            
            const chunkResponse = await fetch(`{{ url('/task-a/uploads') }}/${uploadUuid}/chunk`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });
            
            const chunkData = await chunkResponse.json();
            if (!chunkData.success) throw new Error(chunkData.message);
            
            const progress = ((i + 1) / totalChunks) * 100;
            progressBar.style.width = progress + '%';
            progressText.textContent = `Uploading: ${progress.toFixed(0)}%`;
        }
        
        progressText.textContent = 'Processing image...';
        const completeResponse = await fetch(`{{ url('/task-a/uploads') }}/${uploadUuid}/complete`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                imageable_type: imageableType,
                imageable_id: productId,
                set_as_primary: true
            })
        });
        
        // Check if response is JSON
        const contentType = completeResponse.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            const text = await completeResponse.text();
            console.error('Non-JSON response:', text);
            throw new Error('Server returned an error. Check console for details.');
        }
        
        const completeData = await completeResponse.json();
        if (!completeData.success) {
            console.error('Upload failed:', completeData);
            throw new Error(completeData.message || completeData.error || 'Upload failed');
        }
        
        progressBar.style.width = '100%';
        progressText.textContent = '✅ Upload complete!';
        
        setTimeout(() => {
            closeUploadModal();
            location.reload();
        }, 1000);
        
    } catch (error) {
        console.error('Upload error:', error);
        progressText.textContent = `❌ Error: ${error.message}`;
        progressText.style.color = 'var(--danger)';
    }
}

async function setAsPrimary(imageId) {
    if (!confirm('Set this as the primary product image?')) return;
    
    try {
        const response = await fetch(`{{ url('/task-a/products') }}/${productId}/set-primary-image`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ image_id: imageId })
        });
        
        const data = await response.json();
        if (data.success) {
            location.reload();
        } else {
            alert('Failed to set primary image: ' + data.message);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

function viewImage(imagePath, variant, width, height, imageId) {
    const modal = document.createElement('div');
    modal.id = 'imageViewModal';
    modal.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.9); display: flex; align-items: center; justify-content: center; z-index: 2000; padding: 2rem;';
    
    modal.innerHTML = `
        <div style="max-width: 90vw; max-height: 90vh; position: relative;">
            <button onclick="closeImageView()" style="position: absolute; top: -40px; right: 0; background: white; border: none; border-radius: 50%; width: 40px; height: 40px; font-size: 1.5rem; cursor: pointer; display: flex; align-items: center; justify-content: center;">&times;</button>
            
            <img src="${imagePath}" alt="${variant}" style="max-width: 100%; max-height: 80vh; border-radius: 0.5rem; display: block; margin-bottom: 1rem;">
            
            <div style="background: white; padding: 1rem; border-radius: 0.5rem; text-align: center;">
                <p style="margin-bottom: 0.5rem;"><strong>Variant:</strong> ${variant.replace('_', ' ').toUpperCase()}</p>
                <p style="margin-bottom: 0.5rem;"><strong>Dimensions:</strong> ${width} x ${height} px</p>
                <p style="margin-bottom: 1rem;"><strong>Path:</strong> <code style="background: var(--light); padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.875rem;">${imagePath}</code></p>
                <button onclick="setAsPrimary(${imageId})" class="btn btn-primary">Set as Primary</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeImageView();
    });
}

function closeImageView() {
    const modal = document.getElementById('imageViewModal');
    if (modal) modal.remove();
}

async function calculateChecksum(file) {
    const buffer = await file.arrayBuffer();
    const hashBuffer = await crypto.subtle.digest('SHA-256', buffer);
    const hashArray = Array.from(new Uint8Array(hashBuffer));
    return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
}
</script>
@endsection
