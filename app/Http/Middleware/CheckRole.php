<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && $user->isBlocked()) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan oleh admin. Hubungi admin untuk informasi lebih lanjut.']);
        }
        if ($user && in_array($user->role, $roles, true)) {
            return $next($request);
        }

        abort(403, 'Akses ditolak.');
    }
}