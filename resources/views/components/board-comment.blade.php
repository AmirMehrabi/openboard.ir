@props(['comment', 'threads', 'ballots', 'canDownvote', 'depth'])
<li id="comment-{{ $comment->id }}">
    <details open>
        <summary class="w-fit cursor-pointer py-0.5 text-xs text-muted">
            @if (! $comment->hidden_at)
                <bdi class="font-semibold text-ink">{{ $comment->name }}</bdi>
                <x-board-date :value="$comment->created_at" />
                @if ($comment->edited_at)<span>{{ __('board.edited') }}</span>@endif
            @else
                {{ __('board.removed') }}
            @endif
        </summary>
        @if (! $comment->hidden_at)
            <p dir="auto" class="text-sm leading-relaxed whitespace-pre-wrap wrap-anywhere">{{ $comment->body }}</p>
            <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                <a href="#comment-{{ $comment->id }}" class="underline">{{ __('post.permalink') }}</a>
                <x-board-vote kind="comment" :item="$comment" :vote="$ballots->get($comment->id, 0)" :downvote="$canDownvote" />
            </div>
            @if ((int) auth()->id() === (int) $comment->user_id && auth()->user()?->hasVerifiedEmail())
                <details>
                    <summary class="w-fit cursor-pointer text-xs text-brand-hover">{{ __('board.edit') }}</summary>
                    <form method="post" action="{{ route('comment.update', [$comment->submission_id, $comment->id]) }}" class="my-2 max-w-md text-sm">
                        @csrf
                        @method('PATCH')
                        <label>{{ __('board.comment') }}<textarea name="body" dir="auto" required maxlength="5000" rows="3" class="block w-full border border-slate-400 px-2 py-1">{{ $comment->body }}</textarea></label>
                        <button class="pagination-link">{{ __('board.edit') }}</button>
                    </form>
                </details>
                <details>
                    <summary class="w-fit cursor-pointer text-xs text-brand-hover">{{ __('board.delete') }}</summary>
                    <form method="post" action="{{ route('comment.delete', [$comment->submission_id, $comment->id]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="pagination-link text-xs">{{ __('board.confirm_delete') }}</button>
                    </form>
                </details>
            @endif
            <x-board-report :post="$comment->submission_id" :comment="$comment->id" />
            @if ($depth < 8 && auth()->user()?->hasVerifiedEmail())
                <details>
                    <summary class="w-fit cursor-pointer py-1 text-xs text-brand-hover">{{ __('board.reply') }}</summary>
                    <x-board-comment-form :post="$comment->submission_id" :parent="$comment->id" />
                </details>
            @endif
        @endif
        @if ($threads->has($comment->id))
            <ul role="list" @class(['mt-2 space-y-2', 'border-s border-line ps-2 sm:ps-4' => $depth < 3])>
                @foreach ($threads->get($comment->id) as $reply)
                    <x-board-comment :comment="$reply" :$threads :$ballots :$canDownvote :depth="$depth + 1" />
                @endforeach
            </ul>
        @endif
    </details>
</li>
