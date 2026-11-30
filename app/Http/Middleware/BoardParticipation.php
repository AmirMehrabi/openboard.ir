<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BoardParticipation
{
    public function handle(Request $request, Closure $next): Response
    {
        $until = $request->user()->suspended_until;
        abort_if($until && now()->lt($until), 403);

        return $next($request);
    }
}
