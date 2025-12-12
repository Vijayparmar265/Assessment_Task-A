@extends('layouts.app')

@section('title', 'Import #' . $import->id)

@section('styles')
<link rel="stylesheet" href="{{ asset('css/import-show.css') }}">
@endsection

@section('content')
<div class="card">
    <div class="detail-header">
        <div class="detail-info">
            <h2>📋 Import Details #{{ $import->id }}</h2>
            <div class="detail-filename">
                <span>📄</span>
                <span>{{ $import->filename }}</span>
            </div>
        </div>
    </div>
    
    <!-- Status Banner -->
    <div class="status-banner {{ $import->status }}">
        <div class="status-icon">
            @if($import->status === 'completed')
                ✅
            @elseif($import->status === 'processing')
                ⏳
            @else
                ❌
            @endif
        </div>
        <div class="status-content">
            <h3>
                @if($import->status === 'completed')
                    Import Completed Successfully
                @elseif($import->status === 'processing')
                    Import is Processing
                @else
                    Import Failed
                @endif
            </h3>
            <div class="timeline">
                <div class="timeline-item">
                    <span>🚀</span>
                    <span><strong>Started:</strong> {{ $import->started_at ? $import->started_at->format('M d, Y H:i:s') : '-' }}</span>
                </div>
                @if($import->completed_at)
                <div class="timeline-item">
                    <span>🏁</span>
                    <span><strong>Completed:</strong> {{ $import->completed_at->format('M d, Y H:i:s') }}</span>
                </div>
                <div class="timeline-item">
                    <span>⏱️</span>
                    <span><strong>Duration:</strong> {{ $import->started_at->diffForHumans($import->completed_at, true) }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>
    
    <!-- Progress Bar -->
    @if($import->total_rows > 0)
    <div class="progress-section">
        <div class="progress-header">
            <span class="progress-label">Import Progress</span>
            <span class="progress-percentage">{{ number_format($import->getProgressPercentage(), 1) }}%</span>
        </div>
        <div class="progress-bar-wrapper">
            <div class="progress-bar-fill" style="width: {{ $import->getProgressPercentage() }}%">
                @if($import->getProgressPercentage() > 10)
                    {{ number_format($import->getProgressPercentage(), 0) }}%
                @endif
            </div>
        </div>
    </div>
    @endif
    
    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-value">{{ number_format($import->total_rows) }}</div>
            <div class="stat-label">Total Rows</div>
        </div>
        
        <div class="stat-card success">
            <div class="stat-value">{{ number_format($import->imported_count) }}</div>
            <div class="stat-label">Imported (New)</div>
        </div>
        
        <div class="stat-card info">
            <div class="stat-value">{{ number_format($import->updated_count) }}</div>
            <div class="stat-label">Updated (Existing)</div>
        </div>
        
        <div class="stat-card danger">
            <div class="stat-value">{{ number_format($import->invalid_count) }}</div>
            <div class="stat-label">Invalid Rows</div>
        </div>
        
        @if($import->duplicate_count > 0)
        <div class="stat-card warning">
            <div class="stat-value">{{ number_format($import->duplicate_count) }}</div>
            <div class="stat-label">Duplicates Handled</div>
        </div>
        @endif
    </div>
    
    <!-- Error Details -->
    @if($import->status === 'failed' && $import->error_details)
    <div class="error-section">
        <h4>
            <span>⚠️</span>
            <span>Error Details</span>
        </h4>
        <div class="error-details">{{ json_encode($import->error_details, JSON_PRETTY_PRINT) }}</div>
    </div>
    @endif
    
    <!-- Actions -->
    <div class="action-buttons">
        <a href="{{ route('import.history') }}" class="btn btn-secondary">
            ← Back to History
        </a>
        @if($import->status === 'completed')
        <a href="{{ route('products.index') }}" class="btn btn-primary">
            View Products →
        </a>
        @endif
        @if($import->status === 'failed')
        <a href="{{ route('import.index') }}" class="btn btn-primary">
            Try Again →
        </a>
        @endif
    </div>
</div>

@if($import->status === 'processing')
<script>
    // Auto-refresh for processing imports
    const importId = {{ $import->id }};
    let refreshInterval;
    
    function updateImportStatus() {
        fetch(`{{ url('/task-a/import') }}/${importId}/status`, {
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const summary = data.data.summary;
                
                // Update statistics with animation
                updateStatValue('.stat-card.primary .stat-value', summary.total);
                updateStatValue('.stat-card.success .stat-value', summary.imported);
                updateStatValue('.stat-card.info .stat-value', summary.updated);
                updateStatValue('.stat-card.danger .stat-value', summary.invalid);
                
                // Update progress bar
                const progressBar = document.querySelector('.progress-bar-fill');
                const progressPercentage = document.querySelector('.progress-percentage');
                if (progressBar && progressPercentage) {
                    progressBar.style.width = summary.progress + '%';
                    progressPercentage.textContent = summary.progress.toFixed(1) + '%';
                    
                    if (summary.progress > 10) {
                        progressBar.textContent = Math.round(summary.progress) + '%';
                    }
                }
                
                // If completed or failed, reload the page
                if (data.data.status === 'completed' || data.data.status === 'failed') {
                    clearInterval(refreshInterval);
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                }
            }
        })
        .catch(error => {
            console.error('Error fetching import status:', error);
        });
    }
    
    function updateStatValue(selector, newValue) {
        const element = document.querySelector(selector);
        if (element) {
            const currentValue = parseInt(element.textContent.replace(/,/g, '')) || 0;
            if (currentValue !== newValue) {
                element.style.transform = 'scale(1.1)';
                element.style.color = 'var(--primary)';
                
                setTimeout(() => {
                    element.textContent = newValue.toLocaleString();
                    element.style.transform = 'scale(1)';
                    element.style.color = '';
                }, 200);
            }
        }
    }
    
    // Start polling every 2 seconds
    refreshInterval = setInterval(updateImportStatus, 2000);
    
    // Initial update
    updateImportStatus();
</script>
@endif
@endsection
