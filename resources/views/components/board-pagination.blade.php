@props(['pages'])
@if ($pages->hasPages())
    <nav aria-label="{{ __('home.pagination') }}" class="mt-3 flex flex-wrap items-center gap-2 text-xs text-muted">
        @if ($pages->previousPageUrl())
            <a rel="prev" class="pagination-link" href="{{ $pages->previousPageUrl() }}">{{ __('home.previous') }}</a>
        @endif
        <span>{{ __('home.page', ['current' => Number::format($pages->currentPage(), locale: app()->getLocale()), 'last' => Number::format($pages->lastPage(), locale: app()->getLocale())]) }}</span>
        @if ($pages->nextPageUrl())
            <a rel="next" class="pagination-link" href="{{ $pages->nextPageUrl() }}">{{ __('home.next') }}</a>
        @endif
    </nav>
@endif
