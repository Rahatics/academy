<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Application;
use App\Models\Form;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // Check if admin is logged in (either through Auth or simple session)
        if (!session('admin_logged_in')) {
            return redirect()->route('admin.login');
        }
        
        // Get dashboard data
        $totalApplications = Application::count();
        $pendingApplications = Application::where('status', 'pending')->count();
        $approvedApplications = Application::where('status', 'accepted')->count();
        $rejectedApplications = Application::where('status', 'rejected')->count();
        
        // Get form data
        $totalForms = Form::count();
        $activeForms = Form::where('status', 'active')->count();
        
        // Get recent applications
        $recentApplications = Application::latest()->take(5)->get();
        
        return view('admin.dashboard', compact(
            'totalApplications',
            'pendingApplications',
            'approvedApplications',
            'rejectedApplications',
            'recentApplications',
            'totalForms',
            'activeForms'
        ));
    }
}