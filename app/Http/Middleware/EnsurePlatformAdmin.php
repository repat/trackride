<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if (! $user->isPlatformAdmin()) {
            abort(403, 'Platform administrator access required.');
        }

        if (! $user->isActive()) {
            abort(403, 'This account is suspended.');
        }

        app(TenantContext::class)->setPlatform();

        return $next($request);
    }
}
