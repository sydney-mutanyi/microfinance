<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();

        // Checked on every request, so deactivating someone takes effect at once
        if ($user->status === 'inactive') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors([
                'email' => 'Your account has been deactivated. Please contact the administrator.',
            ]);
        }

        if (in_array($user->role, $roles)) {
            return $next($request);
        }

        // If admin, they can access anything unless strictly forbidden
        if ($user->role === 'admin') {
            return $next($request);
        }

        if ($user->role === 'user') {
            return redirect('/portal')->with('error', 'You do not have permission to access this page.');
        }

        return redirect('/')->with('error', 'You do not have permission to access this page.');
    }
}
