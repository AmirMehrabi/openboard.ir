<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="__('board.notifications')">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="text-base font-bold">{{ __('board.notifications') }}</h1>
        @if ($items->isNotEmpty())
            <form method="post" action="{{ route('notifications.read') }}">@csrf <button class="pagination-link text-xs">{{ __('board.mark_read') }}</button></form>
        @endif
        <ul role="list" class="space-y-2 text-sm">
            @forelse ($items as $notice)
                <li @class(['font-semibold' => ! $notice->read_at])><a class="underline" href="{{ route('post.show', $notice->submission_id) }}#discussion" dir="auto">{{ $notice->title }}</a> <x-board-date :value="$notice->created_at" /></li>
            @empty
                <li class="text-muted">{{ __('board.no_notifications') }}</li>
            @endforelse
        </ul>
        <x-board-pagination :pages="$items" />
    </main>
</x-feed-layout>
