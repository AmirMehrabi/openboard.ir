<x-feed-layout :$locale :$feed :$feeds :title="$item['title']" :post="$item['id']">
    <main id="submissions" class="mx-auto max-w-feed px-3 pt-3 pb-6">
        <p class="mb-2 text-xs text-muted">{{ __('home.sample') }}</p>

        <article id="post" class="max-w-2xl" x-data="{ voted: false, saved: false }">
            <h1 dir="auto" class="text-start text-base leading-snug font-bold wrap-anywhere">
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" class="hover:text-brand-hover hover:underline">{{ $item['title'] }}</a>
                @else
                    {{ $item['title'] }}
                @endif
            </h1>
            <div class="mt-1 flex flex-wrap items-center gap-x-2 text-xs text-muted">
                @if ($item['type'] !== 'link')
                    <span class="text-brand-hover">{{ __('home.'.$item['type']) }}</span>
                @endif
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" class="underline hover:text-brand-hover"><bdi dir="ltr">{{ $item['domain'] }}</bdi></a>
                @endif
                <bdi dir="ltr">{{ $item['author'] }}</bdi>
                <span>{{ trans_choice('home.hours', $item['age'], ['count' => Number::format($item['age'], locale: $locale)]) }}</span>
                <a href="{{ route('post.show', ['post' => $item['id'], 'lang' => $locale]) }}" class="underline hover:text-brand-hover">{{ __('post.permalink') }}</a>
            </div>

            @if ($body)
                <p dir="auto" class="mt-2 text-sm leading-relaxed wrap-anywhere">{{ $body }}</p>
            @endif

            <div class="mt-1 flex flex-wrap items-center gap-1 text-xs text-muted">
                <button type="button" class="icon-control" disabled x-bind:disabled="false" aria-pressed="false" x-bind:aria-pressed="voted.toString()" x-on:click="voted = !voted" aria-label="{{ __('home.vote') }}">
                    <x-feed-icon name="vote" />
                </button>
                <span aria-live="polite">
                    <span x-show="!voted">{{ __('home.score', ['count' => Number::format($item['score'], locale: $locale)]) }}</span>
                    <span x-show="voted" style="display: none">{{ __('home.score', ['count' => Number::format($item['score'] + 1, locale: $locale)]) }}</span>
                </span>
                <button type="button" class="icon-control" disabled x-bind:disabled="false" aria-pressed="false" x-bind:aria-pressed="saved.toString()" x-on:click="saved = !saved" aria-label="{{ __('home.bookmark') }}">
                    <x-feed-icon name="bookmark" />
                </button>
                @if ($item['reportable'])
                    <button type="button" class="icon-control" disabled aria-label="{{ __('home.report') }}"><x-feed-icon name="report" /></button>
                @endif
            </div>
        </article>

        <section id="discussion" class="mt-3 max-w-2xl border-t border-line pt-3" aria-labelledby="discussion-heading">
            <h2 id="discussion-heading" class="text-sm font-bold">{{ __('post.discussion') }}</h2>
            <p id="discussion-note" class="mt-1 text-xs text-muted">{{ __('post.sample') }}</p>

            <div class="my-3 max-w-md" x-data="{ draft: '', preview: '' }">
                <label for="comment-draft" class="block text-xs font-semibold">{{ __('post.comment') }}</label>
                <textarea id="comment-draft" rows="3" maxlength="2000" dir="auto" aria-describedby="discussion-note"
                    disabled x-bind:disabled="false" x-model="draft"
                    class="mt-1 block w-full border border-slate-400 px-2 py-1 text-sm disabled:bg-wash"></textarea>
                <button type="button" disabled x-bind:disabled="!draft.trim()" x-on:click="preview = draft.trim()"
                    class="pagination-link mt-1 text-xs disabled:text-muted">{{ __('post.preview') }}</button>
                <p dir="auto" aria-live="polite" x-text="preview" class="mt-1 text-sm whitespace-pre-wrap wrap-anywhere"></p>
            </div>

            @if ($threads)
                <ol role="list" class="space-y-3">
                    @foreach ($threads as $comment)
                        <x-discussion-comment :$comment :anchor="'comment-'.$loop->iteration" :author="$item['author']" :$locale />
                    @endforeach
                </ol>
            @else
                <p class="text-sm text-muted">{{ __('post.empty') }}</p>
            @endif
        </section>
    </main>
</x-feed-layout>
