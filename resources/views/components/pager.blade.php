{{-- "Showing 1–15 of 40" with Previous / Next, for a paginated list. --}}
@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="ui-pager" aria-label="Pages">
        <span>Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}</span>
        <div>
            @if ($paginator->onFirstPage())
                <span class="ui-btn ui-btn-sm" aria-disabled="true">Previous</span>
            @else
                <a class="ui-btn ui-btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif
            <span>Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
            @if ($paginator->hasMorePages())
                <a class="ui-btn ui-btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="ui-btn ui-btn-sm" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
