<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Semua respons API berupa JSON (termasuk galat validasi / autentikasi). */
class ForceJson
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
