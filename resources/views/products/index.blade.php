@extends('layouts.app')

@section('title', 'Products')

@section('content')
<div class="card">
    <div class="card-header flex justify-between items-center">
        <div>
            <h2 class="card-title">🛍️ Products</h2>
            <p class="card-subtitle">Manage your product catalog</p>
        </div>
        <a href="{{ route('import.index') }}" class="btn btn-primary">
            Import CSV
        </a>
    </div>
    
    @if($products->count() > 0)
    <table class="table">
        <thead>
            <tr>
                <th>Image</th>
                <th>SKU</th>
                <th>Name</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($products as $product)
            <tr>
                <td>
                    @if($product->primaryImage)
                        <img src="{{ asset('storage/' . $product->primaryImage->path) }}" 
                             alt="{{ $product->name }}" 
                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 0.5rem;">
                    @else
                        <div style="width: 50px; height: 50px; background: var(--light); border-radius: 0.5rem; display: flex; align-items: center; justify-content: center; color: var(--text-light);">
                            📦
                        </div>
                    @endif
                </td>
                <td><strong>{{ $product->sku }}</strong></td>
                <td>{{ $product->name }}</td>
                <td><strong>${{ number_format($product->price, 2) }}</strong></td>
                <td>
                    <span class="badge {{ $product->stock_quantity > 0 ? 'badge-success' : 'badge-danger' }}">
                        {{ $product->stock_quantity }}
                    </span>
                </td>
                <td>{{ $product->created_at->format('M d, Y') }}</td>
                <td>
                    <div class="flex gap-1">
                        <a href="{{ route('products.show', $product->id) }}" 
                           class="btn btn-secondary" 
                           style="padding: 0.5rem 1rem; font-size: 0.8rem;">
                            View
                        </a>
                        <button onclick="openImageUpload({{ $product->id }}, '{{ addslashes($product->name) }}', 'App\\\\Models\\\\Product')" 
                                class="btn btn-primary" 
                                style="padding: 0.5rem 1rem; font-size: 0.8rem;">
                            📷 Add Image
                        </button>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    
    <!-- Pagination -->
    <div style="margin-top: 1.5rem;">
        {{ $products->links('vendor.pagination.custom') }}
    </div>
    @else
    <div class="text-center" style="padding: 3rem;">
        <div style="font-size: 4rem; margin-bottom: 1rem;">📦</div>
        <h3 style="margin-bottom: 0.5rem;">No Products Yet</h3>
        <p style="color: var(--text-light); margin-bottom: 1.5rem;">
            Get started by importing products from a CSV file
        </p>
        <a href="{{ route('import.index') }}" class="btn btn-primary">
            Import Products
        </a>
    </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
function openImageUpload(productId, productName, imageableType = 'App\\Models\\Product') {
    const modal = document.createElement('div');
    modal.id = 'uploadModal';
    modal.style.cssText = 'position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 1000;';
    
    modal.innerHTML = `
        <div style="background: white; border-radius: 1rem; padding: 2rem; max-width: 500px; width: 90%;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                <h3 style="margin: 0;">📷 Upload Image</h3>
                <button onclick="closeUploadModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            
            <p style="color: var(--text-light); margin-bottom: 1rem;">Product: <strong>${productName}</strong></p>
            
            <div id="dropZone-${productId}" style="border: 2px dashed var(--border); border-radius: 0.5rem; padding: 2rem; text-align: center; cursor: pointer; transition: all 0.3s;">
                <div style="font-size: 3rem; margin-bottom: 0.5rem;">🖼️</div>
                <div style="font-weight: 600; margin-bottom: 0.25rem;">Click or drag image here</div>
                <div style="font-size: 0.875rem; color: var(--text-light);">JPG, PNG, GIF, WebP, BMP (max 10MB)</div>
                <input type="file" id="fileInput-${productId}" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/bmp" style="display: none;">
            </div>
            
            <div id="progress-${productId}" style="display: none; margin-top: 1rem;">
                <div style="background: var(--light); border-radius: 0.5rem; height: 8px; overflow: hidden; margin-bottom: 0.5rem;">
                    <div id="progressBar-${productId}" style="background: var(--primary); height: 100%; width: 0%; transition: width 0.3s;"></div>
                </div>
                <p id="progressText-${productId}" style="text-align: center; font-size: 0.875rem; color: var(--text-light);"></p>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    const dropZone = document.getElementById(`dropZone-${productId}`);
    const fileInput = document.getElementById(`fileInput-${productId}`);
    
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
            handleFileUpload(productId, e.dataTransfer.files[0], imageableType);
        }
    });
    
    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleFileUpload(productId, e.target.files[0], imageableType);
        }
    });
}

function closeUploadModal() {
    const modal = document.getElementById('uploadModal');
    if (modal) modal.remove();
}

async function handleFileUpload(productId, file, imageableType) {
    if (!file.type.startsWith('image/')) {
        alert('Please select an image file');
        return;
    }
    
    if (file.size > 10 * 1024 * 1024) {
        alert('File size must be less than 10MB');
        return;
    }
    
    const progressDiv = document.getElementById(`progress-${productId}`);
    const progressBar = document.getElementById(`progressBar-${productId}`);
    const progressText = document.getElementById(`progressText-${productId}`);
    
    progressDiv.style.display = 'block';
    progressText.textContent = 'Uploading...';
    
    const CHUNK_SIZE = 1024 * 1024; // 1MB
    const totalChunks = Math.ceil(file.size / CHUNK_SIZE);
    
    try {
        // Calculate checksum
        const checksum = await calculateChecksum(file);
        
        // Initialize upload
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
        
        // Upload chunks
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
        
        // Complete upload
        progressText.textContent = 'Processing...';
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
        console.log(completeResponse);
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

async function calculateChecksum(file) {
    const buffer = await file.arrayBuffer();
    const hashBuffer = await crypto.subtle.digest('SHA-256', buffer);
    const hashArray = Array.from(new Uint8Array(hashBuffer));
    return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
}
</script>
@endsection
