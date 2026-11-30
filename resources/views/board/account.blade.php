<x-feed-layout :locale="app()->getLocale()" :feed="null" :feeds="['new', 'ask', 'show', 'active']" :title="__('board.'.$screen)">
    <main id="submissions" class="mx-auto max-w-feed px-3 py-4">
        <h1 class="mb-3 text-base font-bold">{{ __('board.'.$screen) }}</h1>
        @if (session('status'))
            <p role="status" class="my-2 text-sm">{{ session('status') }}</p>
        @endif
        @if ($screen === 'verify')
            <p class="text-sm">{{ __('board.verify_help') }}</p>
            <form method="post" action="{{ route('verification.send') }}">
                @csrf
                <button class="pagination-link text-sm">{{ __('board.resend') }}</button>
            </form>
        @else
            @php($action = ['login' => 'login', 'register' => 'register', 'forgot' => 'password.email', 'reset' => 'password.update'][$screen])
            <form method="post" action="{{ route($action) }}" class="max-w-xs space-y-2 text-sm">
                @csrf
                @if ($screen === 'reset')
                    <input type="hidden" name="token" value="{{ $token }}">
                @endif
                @if ($screen === 'register')
                    <x-board-input name="name" autocomplete="username" :value="old('name')" required maxlength="32" />
                @endif
                <x-board-input name="email" type="email" autocomplete="email" :value="old('email', request()->query('email'))" required maxlength="254" />
                @if ($screen !== 'forgot')
                    <x-board-input name="password" type="password" :autocomplete="$screen === 'login' ? 'current-password' : 'new-password'" required maxlength="72" />
                @endif
                @if (in_array($screen, ['register', 'reset'], true))
                    <x-board-input name="password_confirmation" type="password" autocomplete="new-password" required maxlength="72" />
                @endif
                @if ($screen === 'login')
                    <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1"> {{ __('board.remember') }}</label>
                @endif
                <button class="pagination-link">{{ __('board.'.$screen) }}</button>
            </form>
            @if ($screen === 'login')
                <div class="mt-2 flex gap-3 text-xs text-brand-hover">
                    <a class="underline" href="{{ route('register') }}">{{ __('board.register') }}</a>
                    <a class="underline" href="{{ route('password.request') }}">{{ __('board.forgot') }}</a>
                </div>
            @endif
        @endif
    </main>
</x-feed-layout>
