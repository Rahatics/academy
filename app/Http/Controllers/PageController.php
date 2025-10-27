<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Form;

class PageController extends Controller
{
    public function home()
    {
        // Redirect admin users to admin dashboard
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        
        return view('home');
    }
    
    public function about()
    {
        return view('about');
    }
    
    public function notices()
    {
        return view('notices');
    }
    
    public function application()
    {
        // Get all active forms
        $forms = Form::where('status', 'active')->get();
        return view('application', compact('forms'));
    }
    
    public function applicationStatus()
    {
        return view('application-status');
    }
    
    public function contact()
    {
        return view('contact');
    }
    
    public function login()
    {
        // Redirect to admin login since that's the only login we have
        return redirect()->route('admin.login');
    }
    
    public function adminLogin()
    {
        // If already logged in as admin, redirect to dashboard
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        
        return view('admin.auth.login');
    }
}