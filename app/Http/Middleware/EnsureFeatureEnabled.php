<?php

namespace App\Http\Middleware;

use App\Support\IntranetSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ausgeschaltete Bereiche gibt es nicht: 404 für Seiten und API. */
class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(IntranetSettings::enabled($feature), 404);

        return $next($request);
    }
}
