@props(['kind', 'item', 'vote' => 0, 'downvote' => false])
@if (config('board.voting') && auth()->user()?->hasVerifiedEmail() && (int) $item->user_id !== (int) auth()->id())
    <form method="post" action="{{ route('vote.update', [$kind, $item->id]) }}"
        x-data="boardVote(@js((int) $vote), @js(config('board.scores') ? (int) $item->score : null), @js(__('board.vote_failed')))"
        x-on:submit.prevent="cast($event.submitter)" class="inline-flex items-center gap-1">
        @csrf
        <button name="value" value="{{ $vote == 1 ? 0 : 1 }}" data-direction="1" aria-pressed="{{ $vote == 1 ? 'true' : 'false' }}"
            x-bind:aria-pressed="vote === 1" x-bind:disabled="busy" class="icon-control" aria-label="{{ __('home.vote') }}"><x-feed-icon name="vote" /></button>
        @if ($downvote || $vote == -1)
            <button name="value" value="{{ $vote == -1 ? 0 : -1 }}" data-direction="-1" aria-pressed="{{ $vote == -1 ? 'true' : 'false' }}"
                x-bind:aria-pressed="vote === -1" x-bind:disabled="busy" class="icon-control" aria-label="{{ __('board.downvote') }}"><x-feed-icon name="vote" class="rotate-180" /></button>
        @endif
        @if (config('board.scores'))
            <span aria-live="polite" x-text="formattedScore">{{ Number::format($item->score, locale: app()->getLocale()) }}</span>
        @endif
        <span role="status" x-text="failure" class="text-xs text-red-700"></span>
    </form>
@elseif (config('board.scores'))
    <span>{{ __('home.score', ['count' => Number::format($item->score, locale: app()->getLocale())]) }}</span>
@endif
