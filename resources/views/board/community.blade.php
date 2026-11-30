<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="__('community.'.$page)">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="mb-3 text-base font-bold">{{ __('community.'.$page) }}</h1>
        <p class="max-w-xl text-sm leading-relaxed">{{ __('community.'.$page.'_text') }}</p>
    </main>
</x-feed-layout>
