@props(['comment', 'anchor', 'author', 'locale'])

<li id="{{ $anchor }}">
    <details open class="group/comment">
        <summary class="w-fit cursor-pointer py-0.5 text-xs text-muted">
            <bdi dir="ltr" class="font-semibold text-ink">{{ $comment['author'] }}</bdi>
            @if ($comment['author'] === $author)
                <span class="ms-1 text-brand-hover">{{ __('post.author') }}</span>
            @endif
            <span class="ms-1">{{ trans_choice('home.hours', $comment['age'], ['count' => Number::format($comment['age'], locale: $locale)]) }}</span>
        </summary>
        <p dir="auto" class="mt-0.5 text-sm leading-relaxed wrap-anywhere">{{ $comment['body'] }}</p>
        <a href="#{{ $anchor }}" class="text-xs text-muted underline">{{ __('post.permalink') }}</a>

        @if (! empty($comment['replies']))
            <ul role="list" class="mt-2 space-y-2 border-s border-line ps-2 sm:ps-4">
                @foreach ($comment['replies'] as $reply)
                    <x-discussion-comment :comment="$reply" :anchor="$anchor.'-'.$loop->iteration" :$author :$locale />
                @endforeach
            </ul>
        @endif
    </details>
</li>
