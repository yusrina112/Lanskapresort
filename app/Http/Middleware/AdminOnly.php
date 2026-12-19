<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        // Belum login: simpan alamat tujuan, lalu lempar ke Google.
        if (! $request->user()) {
            session(['url.intended' => $request->fullUrl()]);

            return redirect()->route('google.redirect');
        }

        // Sudah login tapi bukan email admin: tolak.
        abort_unless(
            strtolower((string) $request->user()->email) === strtolower((string) config('lanskap.admin_email')),
            403
        );

        return $next($request);
    }
}