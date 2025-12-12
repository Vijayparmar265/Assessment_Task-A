@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0;">
        <div style="flex: 1;">
            <p style="color: var(--text-light); font-size: 0.875rem;">
                Showing 
                <span style="font-weight: 600; color: var(--text);">{{ $paginator->firstItem() }}</span>
                to 
                <span style="font-weight: 600; color: var(--text);">{{ $paginator->lastItem() }}</span>
                of 
                <span style="font-weight: 600; color: var(--text);">{{ $paginator->total() }}</span>
                results
            </p>
        </div>

        <div style="flex: 1; display: flex; justify-content: center;">
            <div style="display: flex; gap: 0.25rem; align-items: center;">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span style="padding: 0.5rem 0.75rem; border: 1px solid var(--border); border-radius: 0.375rem; color: var(--text-light); background: var(--light); cursor: not-allowed;">
                        ← Previous
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" 
                       style="padding: 0.5rem 0.75rem; border: 1px solid var(--border); border-radius: 0.375rem; color: var(--primary); background: white; text-decoration: none; transition: all 0.2s;"
                       onmouseover="this.style.background='var(--light)'; this.style.borderColor='var(--primary)';"
                       onmouseout="this.style.background='white'; this.style.borderColor='var(--border)';">
                        ← Previous
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <span style="padding: 0.5rem 0.75rem; color: var(--text-light);">{{ $element }}</span>
                    @endif

                    {{-- Array Of Links --}}
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span style="padding: 0.5rem 0.75rem; border: 2px solid var(--primary); border-radius: 0.375rem; color: white; background: var(--primary); font-weight: 600; min-width: 2.5rem; text-align: center;">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" 
                                   style="padding: 0.5rem 0.75rem; border: 1px solid var(--border); border-radius: 0.375rem; color: var(--text); background: white; text-decoration: none; transition: all 0.2s; min-width: 2.5rem; text-align: center;"
                                   onmouseover="this.style.background='var(--light)'; this.style.borderColor='var(--primary)'; this.style.color='var(--primary)';"
                                   onmouseout="this.style.background='white'; this.style.borderColor='var(--border)'; this.style.color='var(--text)';">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" 
                       style="padding: 0.5rem 0.75rem; border: 1px solid var(--border); border-radius: 0.375rem; color: var(--primary); background: white; text-decoration: none; transition: all 0.2s;"
                       onmouseover="this.style.background='var(--light)'; this.style.borderColor='var(--primary)';"
                       onmouseout="this.style.background='white'; this.style.borderColor='var(--border)';">
                        Next →
                    </a>
                @else
                    <span style="padding: 0.5rem 0.75rem; border: 1px solid var(--border); border-radius: 0.375rem; color: var(--text-light); background: var(--light); cursor: not-allowed;">
                        Next →
                    </span>
                @endif
            </div>
        </div>

        <div style="flex: 1; display: flex; justify-content: flex-end;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label for="perPage" style="color: var(--text-light); font-size: 0.875rem;">Per page:</label>
                <select id="perPage" 
                        onchange="window.location.href = '{{ $paginator->url(1) }}&per_page=' + this.value"
                        style="padding: 0.375rem 0.75rem; border: 1px solid var(--border); border-radius: 0.375rem; background: white; color: var(--text); cursor: pointer;">
                    <option value="10" {{ request('per_page', 20) == 10 ? 'selected' : '' }}>10</option>
                    <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20</option>
                    <option value="50" {{ request('per_page', 20) == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page', 20) == 100 ? 'selected' : '' }}>100</option>
                </select>
            </div>
        </div>
    </nav>
@endif
