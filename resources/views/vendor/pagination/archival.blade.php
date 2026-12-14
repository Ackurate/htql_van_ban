@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Phân trang" class="flex items-center justify-between gap-4">
        <div class="flex flex-1 justify-between sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center min-h-[40px] px-4 py-2 text-sm font-medium text-ink-muted bg-raised border border-hairline rounded-lg cursor-default">
                    Trang trước
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center min-h-[40px] px-4 py-2 text-sm font-medium text-ink bg-surface border border-hairline rounded-lg hover:bg-hover transition-colors duration-150 ease-archival">
                    Trang trước
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center min-h-[40px] px-4 py-2 text-sm font-medium text-ink bg-surface border border-hairline rounded-lg hover:bg-hover transition-colors duration-150 ease-archival">
                    Trang sau
                </a>
            @else
                <span class="inline-flex items-center min-h-[40px] px-4 py-2 text-sm font-medium text-ink-muted bg-raised border border-hairline rounded-lg cursor-default">
                    Trang sau
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between gap-4">
            <p class="text-[13px] text-ink-secondary tabular">
                Hiển thị
                <span class="font-medium text-ink">{{ $paginator->firstItem() }}</span>
                đến
                <span class="font-medium text-ink">{{ $paginator->lastItem() }}</span>
                trong
                <span class="font-medium text-ink">{{ $paginator->total() }}</span>
                kết quả
            </p>

            <div class="inline-flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Trang trước" class="inline-flex items-center justify-center min-w-[36px] h-9 px-2.5 text-sm text-ink-muted bg-raised border border-hairline rounded-lg cursor-default">
                        <x-icon name="arrow-left" size="16" />
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước" class="inline-flex items-center justify-center min-w-[36px] h-9 px-2.5 text-sm text-ink bg-surface border border-hairline rounded-lg hover:bg-hover transition-colors duration-150 ease-archival">
                        <x-icon name="arrow-left" size="16" />
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="inline-flex items-center justify-center min-w-[36px] h-9 px-2 text-sm text-ink-muted">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex items-center justify-center min-w-[36px] h-9 px-3 text-sm font-medium tabular bg-accent text-accent-fg rounded-lg">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-[36px] h-9 px-3 text-sm font-medium tabular text-ink-secondary bg-surface border border-hairline rounded-lg hover:bg-hover hover:text-ink transition-colors duration-150 ease-archival">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang sau" class="inline-flex items-center justify-center min-w-[36px] h-9 px-2.5 text-sm text-ink bg-surface border border-hairline rounded-lg hover:bg-hover transition-colors duration-150 ease-archival">
                        <x-icon name="arrow-right" size="16" />
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Trang sau" class="inline-flex items-center justify-center min-w-[36px] h-9 px-2.5 text-sm text-ink-muted bg-raised border border-hairline rounded-lg cursor-default">
                        <x-icon name="arrow-right" size="16" />
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
