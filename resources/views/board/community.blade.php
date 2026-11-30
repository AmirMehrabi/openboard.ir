<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="__('community.'.$page)">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="mb-3 text-base font-bold">{{ __('community.'.$page) }}</h1>
        @if ($page === 'guidelines')
            <div class="max-w-2xl space-y-4 text-sm leading-relaxed">
                @foreach (__('community.guidelines_sections') as $heading => $rules)
                    <section>
                        <h2 class="mb-1 font-bold">{{ $heading }}</h2>
                        <ul class="list-disc space-y-1.5 ps-5">
                            @foreach ($rules as $rule)
                                <li>{{ $rule }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                <p class="text-xs text-muted"><a href="https://news.ycombinator.com/newsguidelines.html" class="underline">{{ __('community.guidelines_credit') }}</a></p>
            </div>
        @else
            <p class="max-w-xl text-sm leading-relaxed">{{ __('community.about_text') }}</p>
        @endif
    </main>
</x-feed-layout>
