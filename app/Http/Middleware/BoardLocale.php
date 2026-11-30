<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class BoardLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->query('lang');
        if (in_array($locale, ['fa', 'en'], true)) {
            $request->session()->put('board_locale', $locale);
        }
        App::setLocale($request->session()->get('board_locale', 'fa'));

        return $next($request);
    }
}
