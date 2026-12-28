<?php

namespace App\Http\Middleware;

use App\Services\InstallerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app(InstallerService::class)->isInstalled()) {
            return redirect()->route('install.index');
        }

        return $next($request);
    }
}
