<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVulnModeEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = config('security.enable_vuln_routes') === true && in_array($request->ip(), config('security.vuln_allowed_ips'), true);

        abort_unless($enabled, 404);

        return $next($request);
    }
}
