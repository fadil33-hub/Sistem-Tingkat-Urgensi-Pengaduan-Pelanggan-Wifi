<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('auth_role')) {
            return redirect()->route('login')
                ->with('error', 'Silakan login sebagai admin terlebih dahulu.');
        }

        if ($request->session()->get('auth_role') !== 'admin') {
            return redirect()->route('pengaduan.index')
                ->with('error', 'Akses tersebut hanya untuk admin.');
        }

        return $next($request);
    }
}