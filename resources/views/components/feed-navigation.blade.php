@props(['feeds', 'feed', 'locale'])

<nav {{ $attributes }} aria-label="{{ __('home.navigation') }}">
    <ul class="flex flex-wrap items-center">
        @foreach ($feeds as $tab)
            <li><a class="feed-nav-link" href="{{ route('home', ['lang' => $locale, 'feed' => $tab]) }}" @if ($feed === $tab) aria-current="page" @endif>{{ __("home.$tab") }}</a></li>
        @endforeach
        @if (config('board.demo'))
        <li><button type="button" disabled class="feed-nav-link opacity-65">{{ __('home.search') }}</button></li>
        <li><button type="button" disabled class="feed-nav-link opacity-65">{{ __('home.submit') }}</button></li>
        @else
            <li><a class="feed-nav-link" href="{{ route('home', ['feed' => 'search']) }}">{{ __('home.search') }}</a></li>
            @auth
                <li><a class="feed-nav-link" href="{{ route('submit') }}">{{ __('home.submit') }}</a></li>
                <li><a class="feed-nav-link" href="{{ route('home', ['feed' => 'bookmarks']) }}">{{ __('home.bookmarks') }}</a></li>
                <li><a class="feed-nav-link" href="{{ route('notifications') }}">{{ __('board.notifications') }}</a></li>
                <li><a class="feed-nav-link" href="{{ route('settings') }}">{{ __('board.settings') }}</a></li>
                @can('moderate')
                    <li><a class="feed-nav-link" href="{{ route('moderation') }}">{{ __('board.moderation') }}</a></li>
                @endcan
                <li><form method="post" action="{{ route('logout') }}">@csrf <button class="feed-nav-link">{{ __('board.logout') }}</button></form></li>
            @else
                <li><a class="feed-nav-link" href="{{ route('login') }}">{{ __('board.login') }}</a></li>
            @endauth
        @endif
    </ul>
</nav>
