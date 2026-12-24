<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireVerifiedCustomer
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->needsVerification()) {
            return $request->expectsJson() || $request->is('api/*')
                ? response()->json([
                    'message' => 'Verify your email address first.',
                    'code' => 'email_verification_required',
                ], 403)
                : to_route('verification.notice');
        }

        return $next($request);
    }
}
