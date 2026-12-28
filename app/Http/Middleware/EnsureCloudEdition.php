<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCloudEdition
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('trackride.edition') !== 'cloud') {
            abort(404);
        }

        return $next($request);
    }
}
