@props(['comment', 'threads', 'ballots', 'canDownvote', 'depth', 'pageIds', 'locked', 'page'])
@php
    $replies = $threads->get($comment->id, collect());
    $context = ! $pageIds->has($comment->id);
    $editable = ! $context && (int) auth()->id() === (int) $comment->user_id && auth()->user()?->hasVerifiedEmail();
    $canReply = ! $context && ! $locked && $depth < 8 && auth()->user()?->hasVerifiedEmail();
@endphp

<li id="comment-{{ $comment->id }}" class="scroll-mt-4">
    <details open class="comment-thread min-w-0">
        <summary class="flex min-h-7 w-fit max-w-full cursor-pointer list-none flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted">
            <span class="inline-flex size-4 items-center justify-center rounded-sm border border-line font-mono text-[11px] leading-none">
                <span class="comment-collapse" aria-hidden="true">−</span>
                <span class="comment-expand" aria-hidden="true">+</span>
                <span class="sr-only">{{ __('board.comment_thread') }}</span>
            </span>
            @if ($comment->hidden_at)
                <span>{{ __('board.removed') }}</span>
            @else
                <bdi class="font-bold text-ink">{{ $comment->name }}</bdi>
                <x-board-date :value="$comment->created_at" />
                @if ($comment->edited_at)<span>{{ __('board.edited') }}</span>@endif
            @endif
            @if ($context)<span>· {{ __('board.thread_context') }}</span>@endif
        </summary>

        <div class="ms-2 border-s border-line ps-3 sm:ps-4">
            @if (! $comment->hidden_at)
                <p dir="auto" class="my-1 [text-align:match-parent] text-sm leading-[1.8] whitespace-pre-wrap wrap-anywhere">{{ $comment->body }}</p>
            @endif
            <div class="flex flex-wrap items-start gap-x-3 gap-y-1 text-xs text-muted">
                @if ($canReply)
                    <details @if((string) old('parent_id') === (string) $comment->id && $errors->has('body')) open @endif class="open:basis-full">
                        <summary class="w-fit cursor-pointer list-none py-1 font-semibold text-brand-hover underline underline-offset-2">{{ __('board.reply') }}</summary>
                        <x-board-comment-form :post="$comment->submission_id" :parent="$comment->id" />
                    </details>
                @endif
                <a href="{{ request()->fullUrlWithQuery(['thread' => $page]) }}#comment-{{ $comment->id }}" class="py-1 underline-offset-2 hover:underline">{{ __('post.permalink') }}</a>
                @if (! $context && ! $comment->hidden_at)
                    <x-board-vote kind="comment" :item="$comment" :vote="$ballots->get($comment->id, 0)" :downvote="$canDownvote" />
                    @if (auth()->user()?->hasVerifiedEmail())
                        <details class="open:basis-full">
                            <summary class="w-fit cursor-pointer list-none py-1 underline-offset-2 hover:underline">{{ __('board.comment_actions') }}</summary>
                            <div class="ms-1 border-s border-line ps-3">
                                @if ($editable)
                                    <details>
                                        <summary class="w-fit cursor-pointer py-1 text-brand-hover">{{ __('board.edit') }}</summary>
                                        <form method="post" action="{{ route('comment.update', [$comment->submission_id, $comment->id]) }}" class="my-2 max-w-md text-sm">
                                            @csrf
                                            @method('PATCH')
                                            <label>{{ __('board.comment') }}<textarea name="body" dir="auto" required maxlength="5000" rows="3" class="block w-full border border-slate-400 px-2 py-1">{{ $comment->body }}</textarea></label>
                                            <button class="pagination-link">{{ __('board.edit') }}</button>
                                        </form>
                                    </details>
                                    <details>
                                        <summary class="w-fit cursor-pointer py-1 text-brand-hover">{{ __('board.delete') }}</summary>
                                        <form method="post" action="{{ route('comment.delete', [$comment->submission_id, $comment->id]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="pagination-link text-xs">{{ __('board.confirm_delete') }}</button>
                                        </form>
                                    </details>
                                @endif
                                <x-board-report :post="$comment->submission_id" :comment="$comment->id" />
                            </div>
                        </details>
                    @endif
                @endif
            </div>
        </div>

        @if ($replies->isNotEmpty())
            <ul role="list" @class(['mt-2 space-y-3', 'ms-2 border-s border-line ps-3 sm:ps-4' => $depth < 3])>
                @foreach ($replies as $reply)
                    <x-board-comment :comment="$reply" :$threads :$ballots :$canDownvote :depth="$depth + 1" :$pageIds :$locked :$page />
                @endforeach
            </ul>
        @endif
    </details>
</li>
