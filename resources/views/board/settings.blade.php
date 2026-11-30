<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="__('board.settings')">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="text-base font-bold">{{ __('board.settings') }}</h1>
        <a class="text-xs underline" href="{{ route('home', ['feed' => 'hidden']) }}">{{ __('home.hidden') }}</a>
        @if (session('status'))<p role="status" class="my-2 text-sm">{{ session('status') }}</p>@endif
        <form method="post" action="{{ route('settings.profile') }}" class="my-3 max-w-xs space-y-2 text-sm">
            @csrf
            <label class="block">{{ __('board.bio') }}
                <textarea name="bio" class="block w-full border border-slate-400 px-2 py-1" maxlength="500" rows="3">{{ old('bio', auth()->user()->bio) }}</textarea>
            </label>
            @error('bio')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
            <button class="pagination-link">{{ __('board.save_profile') }}</button>
        </form>
        <form method="post" action="{{ route('settings.password') }}" class="my-3 max-w-xs space-y-2 text-sm">
            @csrf
            <h2 class="font-bold">{{ __('board.change_password') }}</h2>
            <x-board-input name="current_password" type="password" autocomplete="current-password" required />
            <x-board-input name="password" type="password" autocomplete="new-password" required />
            <x-board-input name="password_confirmation" type="password" autocomplete="new-password" required />
            <button class="pagination-link">{{ __('board.change_password') }}</button>
        </form>
        <form method="post" action="{{ route('settings.export') }}" class="my-3 max-w-xs space-y-2 text-sm">
            @csrf
            <h2 class="font-bold">{{ __('board.export') }}</h2>
            <x-board-input name="current_password" type="password" autocomplete="current-password" required />
            <button class="pagination-link">{{ __('board.export') }}</button>
        </form>
    </main>
</x-feed-layout>
