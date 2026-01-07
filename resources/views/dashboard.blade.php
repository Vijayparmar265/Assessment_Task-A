@extends('layouts.app')

@section('title', 'Dashboard - Task A')

@section('content')
<div class="text-center mb-2" style="animation: fadeInUp 0.6s ease-out;">
    <h1 style="font-size: 3rem; font-weight: 800; background: linear-gradient(135deg, #ffffff 0%, rgba(255,255,255,0.95) 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; margin-bottom: 0.75rem; letter-spacing: -0.025em; text-shadow: 0 2px 4px rgba(0,0,0,0.1);">
        Bulk Import & Image Upload System
    </h1>
    <p style="color: rgba(255,255,255,0.95); font-size: 1.125rem; font-weight: 500; max-width: 42rem; margin: 0 auto; line-height: 1.6;">
        Production-ready Laravel implementation with chunked uploads and CSV import
    </p>
</div>

<!-- Statistics Grid -->
<div class="stats-grid">
    <div class="stat-card primary">
        <div class="stat-value">{{ number_format($stats['total_products']) }}</div>
        <div class="stat-label">Total Products</div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-value">{{ number_format($stats['completed_imports']) }}</div>
        <div class="stat-label">Completed Imports</div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-value">{{ number_format($stats['processing_imports']) }}</div>
        <div class="stat-label">Processing</div>
    </div>
    
    <div class="stat-card danger">
        <div class="stat-value">{{ number_format($stats['total_images']) }}</div>
        <div class="stat-label">Images Processed</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Quick Actions</h2>
        <p class="card-subtitle">Get started with bulk import or image upload</p>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.5rem;">
        <div style="padding: 2rem; border: 3px solid var(--primary); border-radius: 0.75rem; background: rgba(99,102,241,0.05);">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                <div style="font-size: 2.5rem;">1️⃣</div>
                <h3 style="font-size: 1.25rem; font-weight: 600; margin: 0; color: var(--primary);">
                    Import Products from CSV
                </h3>
            </div>
            <p style="color: var(--text-light); margin-bottom: 1rem;">
                Start by uploading your CSV file with product data
            </p>
            <a href="{{ route('import.index') }}" class="btn btn-primary" style="width: 100%;">
                📊 Start Import
            </a>
        </div>
        
        <div style="padding: 2rem; border: 3px solid var(--success); border-radius: 0.75rem; background: rgba(16,185,129,0.05);">
            <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                <div style="font-size: 2.5rem;">2️⃣</div>
                <h3 style="font-size: 1.25rem; font-weight: 600; margin: 0; color: var(--success);">
                    Add Images to Products
                </h3>
            </div>
            <p style="color: var(--text-light); margin-bottom: 1rem;">
                Upload images directly from the product list - quick & easy!
            </p>
            <a href="{{ route('products.index') }}" class="btn btn-success" style="width: 100%;">
                📷 Manage Products & Images
            </a>
        </div>
        
        <div style="padding: 1.5rem; border: 2px solid var(--border); border-radius: 0.75rem; transition: all 0.3s;" 
             onmouseover="this.style.borderColor='var(--info)'; this.style.background='rgba(59,130,246,0.05)'"
             onmouseout="this.style.borderColor='var(--border)'; this.style.background='transparent'">
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--info);">
                📜 Import History
            </h3>
            <p style="color: var(--text-light); margin-bottom: 1rem;">
                View all import logs and statistics
            </p>
            <a href="{{ route('import.history') }}" class="btn" style="background: var(--info); color: white;">
                View History
            </a>
        </div>
    </div>
</div>

<!-- Recent Imports -->
@if($stats['recent_imports']->count() > 0)
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recent Imports</h2>
        <p class="card-subtitle">Latest import activity</p>
    </div>
    
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Filename</th>
                <th>Total Rows</th>
                <th>Imported</th>
                <th>Updated</th>
                <th>Invalid</th>
                <th>Status</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($stats['recent_imports'] as $import)
            <tr>
                <td><strong>#{{ $import->id }}</strong></td>
                <td>{{ $import->filename }}</td>
                <td>{{ number_format($import->total_rows) }}</td>
                <td><span class="badge badge-success">{{ $import->imported_count }}</span></td>
                <td><span class="badge badge-info">{{ $import->updated_count }}</span></td>
                <td><span class="badge badge-danger">{{ $import->invalid_count }}</span></td>
                <td>
                    @if($import->status === 'completed')
                        <span class="badge badge-success">Completed</span>
                    @elseif($import->status === 'processing')
                        <span class="badge badge-warning">Processing</span>
                    @else
                        <span class="badge badge-danger">Failed</span>
                    @endif
                </td>
                <td>{{ $import->created_at->format('M d, Y') }}</td>
                <td>
                    <a href="{{ route('import.show', $import->id) }}" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.8rem;">
                        View Details
                    </a>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<!-- Features Overview -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">✨ System Features</h2>
        <p class="card-subtitle">What this system can do</p>
    </div>
    
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem;">
        <div>
            <h4 style="color: var(--primary); margin-bottom: 0.5rem;">✅ CSV Bulk Import</h4>
            <ul style="color: var(--text-light); line-height: 1.8; padding-left: 1.5rem;">
                <li>Upsert by SKU (create/update)</li>
                <li>10,000+ rows support</li>
                <li>Async processing</li>
                <li>Detailed statistics</li>
            </ul>
        </div>
        
        <div>
            <h4 style="color: var(--success); margin-bottom: 0.5rem;">🖼️ Chunked Uploads</h4>
            <ul style="color: var(--text-light); line-height: 1.8; padding-left: 1.5rem;">
                <li>Resume capability</li>
                <li>SHA-256 checksum</li>
                <li>Progress tracking</li>
                <li>No corruption</li>
            </ul>
        </div>
        
        <div>
            <h4 style="color: var(--info); margin-bottom: 0.5rem;">🎨 Image Processing</h4>
            <ul style="color: var(--text-light); line-height: 1.8; padding-left: 1.5rem;">
                <li>3 variants (256, 512, 1024)</li>
                <li>Aspect ratio maintained</li>
                <li>Background processing</li>
                <li>Idempotent operations</li>
            </ul>
        </div>
        
        <div>
            <h4 style="color: var(--warning); margin-bottom: 0.5rem;">🔒 Concurrency Safe</h4>
            <ul style="color: var(--text-light); line-height: 1.8; padding-left: 1.5rem;">
                <li>Database locks</li>
                <li>No duplicates</li>
                <li>Transaction support</li>
                <li>Error handling</li>
            </ul>
        </div>
    </div>
</div>
@endsection
