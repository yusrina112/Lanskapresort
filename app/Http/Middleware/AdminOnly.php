<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('login'));
        }
        if (! ($user->isAdmin() && $user->is_active)) {
            // Tampilkan email akun yang sedang login (bukan email admin) supaya mudah menelusuri salah akun.
            abort(403, 'Anda masuk sebagai '.$user->email.'. Halaman ini khusus akun admin.');
        }

        return $next($request);
    }
}