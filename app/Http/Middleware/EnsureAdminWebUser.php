<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminWebUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user) {
            return redirect()->route('admin.login');
        }

        if (! $user->is_active || $user->role !== UserRole::Admin->value) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors([
                'auth' => ' „ —›÷ «·Ê’Ê· ≈·Ï ·ÊÕ… «·≈œ«—….',
            ]);
        }

        return $next($request);
    }
}
