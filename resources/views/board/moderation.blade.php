<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="__('board.moderation')">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="mb-3 text-base font-bold">{{ __('board.moderation') }}</h1>
        @if (! $unlocked)
            <form method="post" action="{{ route('moderation.unlock') }}" class="max-w-xs space-y-2 text-sm">
                @csrf
                <x-board-input name="password" type="password" required autocomplete="current-password" />
                <x-board-input name="code" inputmode="numeric" required autocomplete="one-time-code" maxlength="6" />
                <button class="pagination-link">{{ __('board.moderator_unlock') }}</button>
            </form>
        @else
            @error('reason')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            @error('action')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            <ul role="list" class="space-y-3 text-sm">
                @forelse ($reports as $report)
                    <li class="border-b border-line pb-2">
                        <a href="{{ route('post.show', $report->submission_id) }}" class="underline">{{ $report->title }}</a>
                        <span class="text-xs text-muted">{{ __('board.'.($report->reason === 'duplicate' ? 'duplicate_report' : $report->reason)) }}</span>
                        @if ($report->comment_body)<p dir="auto" class="text-xs">{{ $report->comment_body }}</p>@endif
                        <details>
                            <summary class="w-fit cursor-pointer text-xs text-brand-hover">{{ __('board.review') }}</summary>
                            <form method="post" action="{{ route('moderation.resolve', $report->id) }}" class="mt-2 max-w-sm space-y-2">
                                @csrf
                                <label>{{ __('board.review') }}
                                    <select name="action" class="border border-slate-400 p-1">
                                        @foreach (['dismiss', 'hide', 'restore', 'lock', 'unlock'] as $action)
                                            <option value="{{ $action }}">{{ __('board.action_'.$action) }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <x-board-input name="reason" maxlength="1000" required />
                                <button class="pagination-link">{{ __('board.apply') }}</button>
                            </form>
                        </details>
                    </li>
                @empty
                    <li>{{ __('home.empty') }}</li>
                @endforelse
            </ul>
            <x-board-pagination :pages="$reports" />
        @endif
    </main>
</x-feed-layout>
