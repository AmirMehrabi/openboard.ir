<x-feed-layout :$locale :$feed :$feeds>
    <main id="submissions" class="mx-auto max-w-feed px-3 pt-3 pb-5">
        <h1 class="sr-only">{{ __('home.'.$feed) }}</h1>
        <p class="mb-2 text-xs text-muted">{{ __('home.sample') }}</p>

        @if ($submissions->isEmpty())
            <div class="py-4 text-sm text-muted">
                <p>{{ __('home.empty') }}</p>
                <a class="mt-3 inline-flex min-h-11 items-center font-semibold text-brand-hover hover:underline" href="{{ $submissions->url(1) }}">{{ __('home.back') }}</a>
            </div>
        @else
            <ol start="{{ $submissions->firstItem() }}" role="list" class="space-y-2">
                @foreach ($submissions as $item)
                    <x-submission-row :$item :rank="$submissions->firstItem() + $loop->index" />
                @endforeach
            </ol>
            @if ($submissions->hasPages())
                <nav aria-label="{{ __('home.pagination') }}" class="mt-3 flex flex-wrap items-center gap-2 text-xs text-muted">
                    @if ($submissions->previousPageUrl())
                        <a rel="prev" class="pagination-link" href="{{ $submissions->previousPageUrl() }}">{{ __('home.previous') }}</a>
                    @endif
                    <span class="px-1">{{ __('home.page', ['current' => Number::format($submissions->currentPage(), locale: $locale), 'last' => Number::format($submissions->lastPage(), locale: $locale)]) }}</span>
                    @if ($submissions->nextPageUrl())
                        <a rel="next" class="pagination-link" href="{{ $submissions->nextPageUrl() }}">{{ __('home.next') }}</a>
                    @endif
                </nav>
            @endif
        @endif
    </main>
</x-feed-layout>
