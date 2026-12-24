@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-center gap-2 mt-12 mb-8" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="w-8 h-8 flex items-center justify-center rounded text-gray-400" aria-disabled="true">&laquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium transition text-gray-600 hover:bg-gray-100" aria-label="Previous page">&laquo;</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="w-8 h-8 flex items-center justify-center rounded text-gray-400">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium bg-teal-700 text-white shadow-sm" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium transition text-gray-600 hover:bg-gray-100">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="w-8 h-8 flex items-center justify-center rounded text-sm font-medium transition text-gray-600 hover:bg-gray-100" aria-label="Next page">&raquo;</a>
        @else
            <span class="w-8 h-8 flex items-center justify-center rounded text-gray-400" aria-disabled="true">&raquo;</span>
        @endif
    </nav>
@endif
