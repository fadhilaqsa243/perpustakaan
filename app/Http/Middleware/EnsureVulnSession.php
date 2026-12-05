<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVulnSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! session('vuln_user_id')) {
            return redirect()->route('vuln.login');
        }

        return $next($request);
    }
}
