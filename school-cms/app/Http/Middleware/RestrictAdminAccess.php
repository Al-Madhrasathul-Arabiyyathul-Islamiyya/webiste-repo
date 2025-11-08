<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

class RestrictAdminAccess
{
    /**
     * Handle an incoming request.
     *
     * Ensures that only users who exist in the database can access the admin panel.
     * This prevents unauthorized users from the Google Workspace domain from 
     * accessing the admin panel even if OAuth is successful.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Allow unauthenticated users to access login pages
        if (!Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();
        
        // Check if the authenticated user exists in our database and is active
        $dbUser = User::where('email', $user->email)->where('is_active', true)->first();
        
        if (!$dbUser) {
            // User not found in database or not active - logout and redirect
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            return redirect('/admin/login')->with('error', 
                'Access denied. You are not authorized to access this admin panel. Please contact your system administrator.'
            );
        }

        // Additional check: ensure the authenticated user ID matches database user ID
        if ($user->id !== $dbUser->id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            return redirect('/admin/login')->with('error', 
                'Authentication error. Please try logging in again.'
            );
        }

        return $next($request);
    }
}
