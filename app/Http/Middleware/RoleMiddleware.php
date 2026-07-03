<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (!in_array($user->role, $roles)) {
            abort(403, 'Unauthorized access. You do not have the required role.');
        }

        if (in_array($user->status, ['pending', 'inactive', 'rejected'])) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Account access denied.');
        }

        return $next($request);
    }
}