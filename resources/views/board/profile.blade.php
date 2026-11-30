<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="$member->name">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="text-base font-bold"><bdi>{{ $member->name }}</bdi></h1>
        <div class="text-xs text-muted"><x-board-date :value="$member->created_at" /></div>
        @if ($member->bio)<p dir="auto" class="my-2 text-sm">{{ $member->bio }}</p>@endif
        <nav class="my-2 flex items-center gap-3 text-sm" aria-label="{{ __('board.profile') }}">
            @foreach (['submissions', 'comments'] as $section)
                <a class="text-brand-hover underline" @if ($tab === $section) aria-current="page" @endif href="{{ route('profile', ['username' => $member->name, 'tab' => $section]) }}">{{ __('board.'.$section) }}</a>
            @endforeach
        </nav>
        <ul role="list" class="space-y-2 text-sm">
            @forelse ($entries as $entry)
                <li><a class="hover:underline" href="{{ route('post.show', $entry->submission_id ?? $entry->id) }}{{ $tab === 'comments' ? '#discussion' : '' }}" dir="auto">{{ $entry->title }}</a></li>
            @empty
                <li class="text-muted">{{ __('home.empty') }}</li>
            @endforelse
        </ul>
        <x-board-pagination :pages="$entries" />
    </main>
</x-feed-layout>
