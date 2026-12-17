<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ScopeServerAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set('server_restrictions', $request->user()?->serverRestrictions() ?? []);

        return $next($request);
    }
}
