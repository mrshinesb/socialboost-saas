<?php

namespace App\Http\Middleware;

use App\Services\Region;
use Closure;
use Illuminate\Http\Request;

class ApplyRegion
{
    public function handle(Request $request, Closure $next)
    {
        app()->setLocale('en');
        if ($request->is('favicon.png', 'media/*', 'reels/*', 'template-assets/*')) {
            return $next($request);
        }

        $region = new Region;
        app()->instance(Region::class, $region);
        if (! $request->is('admin/*')) {
            $region->apply($request->user());
        }

        return $next($request);
    }
}
