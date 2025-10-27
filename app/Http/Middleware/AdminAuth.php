<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Check if admin is logged in
        if (!session()->has('admin_logged_in') || !session('admin_logged_in')) {
            // Clear any existing session data
            session()->flush();
            
            // Redirect to admin login page
            return redirect()->route('admin.login')->with('error', 'You must be logged in to access the admin panel.');
        }

        return $next($request);
    }
}