<?php

namespace App\Http\Middleware;

use App\Support\KasirSession;
use Closure;
use Illuminate\Http\Request;

class EnsureKasirSession
{
    public function handle(Request $request, Closure $next)
    {
        if (! KasirSession::current()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda belum membuka kasir.'], 403);
            }

            return redirect()->route('dashboard')->with('error', 'Anda belum membuka kasir.');
        }

        return $next($request);
    }
}
