@extends('layouts.app')

@section('title', 'Import History')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/import-history.css') }}">
@endsection

@section('content')
<div class="card">
    <div class="import-history-header">
        <div>
            <h2 class="card-title">📜 Import History</h2>
            <p class="card-subtitle">View all CSV import logs and statistics</p>
        </div>
        <a href="{{ route('import.index') }}" class="btn btn-primary">+ New Import</a>
    </div>
    
    @if($imports->count() > 0)
        <div class="import-list">
            @foreach($imports as $import)
            <div class="import-card {{ $import->status }}">
                <div class="import-card-header">
                    <div class="import-info">
                        <div class="import-id">Import #{{ $import->id }}</div>
                        <div class="import-filename">{{ $import->filename }}</div>
                        <div class="import-meta">
                            <div class="import-meta-item">
                                <span>📅</span>
                                <span>{{ $import->started_at ? $import->started_at->format('M d, Y') : '-' }}</span>
                            </div>
                            <div class="import-meta-item">
                                <span>🕐</span>
                                <span>{{ $import->started_at ? $import->started_at->format('H:i') : '-' }}</span>
                            </div>
                            @if($import->completed_at)
                            <div class="import-meta-item">
                                <span>⏱️</span>
                                <span>{{ $import->started_at->diffForHumans($import->completed_at, true) }}</span>
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="import-actions">
                        @if($import->status === 'completed')
                            <span class="status-badge completed">
                                <span>✓</span>
                                <span>Completed</span>
                            </span>
                        @elseif($import->status === 'processing')
                            <span class="status-badge processing">
                                <span>⏳</span>
                                <span>Processing</span>
                            </span>
                        @else
                            <span class="status-badge failed">
                                <span>✗</span>
                                <span>Failed</span>
                            </span>
                        @endif
                        <a href="{{ route('import.show', $import->id) }}" class="btn-view">
                            View Details
                        </a>
                    </div>
                </div>

                <div class="import-stats">
                    <div class="stat-item total">
                        <div class="stat-item-value">{{ number_format($import->total_rows) }}</div>
                        <div class="stat-item-label">Total Rows</div>
                    </div>
                    <div class="stat-item imported">
                        <div class="stat-item-value">{{ number_format($import->imported_count) }}</div>
                        <div class="stat-item-label">Imported</div>
                    </div>
                    <div class="stat-item updated">
                        <div class="stat-item-value">{{ number_format($import->updated_count) }}</div>
                        <div class="stat-item-label">Updated</div>
                    </div>
                    <div class="stat-item invalid">
                        <div class="stat-item-value">{{ number_format($import->invalid_count) }}</div>
                        <div class="stat-item-label">Invalid</div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        
        <div class="pagination-wrapper">
            {{ $imports->links('vendor.pagination.custom') }}
        </div>
    @else
        <div class="empty-state">
            <div class="empty-state-icon">📜</div>
            <h3 class="empty-state-title">No Import History</h3>
            <p class="empty-state-text">
                No imports have been performed yet. Start your first CSV import to see it here.
            </p>
            <a href="{{ route('import.index') }}" class="btn btn-primary">
                Start First Import
            </a>
        </div>
    @endif
</div>
@endsection
