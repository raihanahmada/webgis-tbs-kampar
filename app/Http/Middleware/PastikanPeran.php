<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Membatasi rute untuk peran tertentu: ->middleware('peran:admin_ram'). */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        abort_unless($request->user()?->role === $peran, 403, 'Halaman ini bukan untuk peran Anda.');

        return $next($request);
    }
}
