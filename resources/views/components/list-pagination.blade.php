@props(['paginator'])

@if($paginator->hasPages())
<div class="mt-4 sm:mt-5 flex items-center justify-between flex-wrap gap-2 sm:gap-3">
    <p class="text-xs sm:text-sm text-gray-500">
        Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }} results
    </p>
    <div class="flex items-center gap-1">
        {{-- Previous --}}
        @if($paginator->onFirstPage())
            <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs sm:text-sm text-gray-300 bg-white border border-gray-200 cursor-not-allowed select-none">&larr; Prev</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}"
               class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs sm:text-sm text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 transition-colors">&larr; Prev</a>
        @endif

        {{-- Page numbers --}}
        @foreach($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
            @if($page === $paginator->currentPage())
                <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs sm:text-sm font-semibold bg-blue-600 text-white border border-blue-600">{{ $page }}</span>
            @elseif($page === 1 || $page === $paginator->lastPage() || abs($page - $paginator->currentPage()) <= 2)
                <a href="{{ $url }}"
                   class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs sm:text-sm text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 transition-colors">{{ $page }}</a>
            @elseif(abs($page - $paginator->currentPage()) === 3)
                <span class="px-1.5 sm:px-2 text-gray-400 text-xs sm:text-sm select-none">…</span>
            @endif
        @endforeach

        {{-- Next --}}
        @if($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}"
               class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs sm:text-sm text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 transition-colors">Next &rarr;</a>
        @else
            <span class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs sm:text-sm text-gray-300 bg-white border border-gray-200 cursor-not-allowed select-none">Next &rarr;</span>
        @endif
    </div>
</div>
@endif
