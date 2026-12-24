<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePersonalCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user->category === 'personal' && ! $user->isAdmin(), 403, 'This feature is available for personal accounts.');

        return $next($request);
    }
}
