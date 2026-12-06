<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (!$request->user()) {
            return redirect()->route('login.masyarakat');
        }

        if ($request->user()->role !== $role) {
            if ($request->user()->role === 'admin') {
                return redirect()->route('admin.dashboard');
            }

            if ($request->user()->role === 'kepala_desa') {
                return redirect()->route('kades.dashboard');
            }

            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
