<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function showLoginForm()
    {
        if (session()->has('admin_logged_in')) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }
    
    public function login(Request $request)
    {
        // Simple validation
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);
        
        // Hardcoded credentials for testing
        if ($credentials['email'] === 'admin@saimum.org' && 
            $credentials['password'] === 'password123') {
            
            // Set session
            session([
                'admin_logged_in' => true,
                'admin_email' => $credentials['email'],
                'admin_name' => 'Admin User'
            ]);
            
            // Regenerate session
            $request->session()->regenerate();
            
            return redirect()->intended(route('admin.dashboard'));
        }
        
        // Failed login
        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->withInput($request->only('email'));
    }
    
    public function logout(Request $request)
    {
        // Clear session
        session()->forget(['admin_logged_in', 'admin_email', 'admin_name']);
        
        // Invalidate session
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        
        return redirect('/');
    }
}