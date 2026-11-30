<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="__('home.submit')">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="mb-3 text-base font-bold">{{ __('home.submit') }}</h1>
        <form method="post" action="{{ route('submit') }}" class="max-w-lg space-y-2 text-sm">
            @csrf
            <label class="block">
                {{ __('board.type') }}
                <select name="type" class="block border border-slate-400 px-2 py-1">
                    @foreach (['link', 'ask', 'show'] as $type)
                        <option value="{{ $type }}" @selected(old('type') === $type)>{{ $type === 'link' ? __('board.link') : __('home.'.$type) }}</option>
                    @endforeach
                </select>
            </label>
            @error('type')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            <x-board-input name="title" :value="old('title')" required maxlength="200" dir="auto" />
            <x-board-input name="url" type="url" :value="old('url')" maxlength="2048" dir="ltr" />
            <label class="block">{{ __('board.body') }}
                <textarea name="body" dir="auto" rows="5" maxlength="15000" class="block w-full border border-slate-400 px-2 py-1">{{ old('body') }}</textarea>
            </label>
            @error('body')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            <button class="pagination-link">{{ __('board.publish') }}</button>
        </form>
    </main>
</x-feed-layout>
