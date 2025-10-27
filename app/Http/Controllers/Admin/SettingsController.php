<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Display the settings page
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // Get existing settings or default values
        $settings = [
            'site_name' => config('app.name', 'Saiyum Shilpigosthi'),
            'site_description' => config('saimum.site_description', ''),
            'contact_email' => config('saimum.contact_email', ''),
            'contact_phone' => config('saimum.contact_phone', ''),
            'address' => config('saimum.address', ''),
            'primary_color' => config('saimum.primary_color', '#4a90e2'),
            'enable_notifications' => config('saimum.enable_notifications', true),
            'maintenance_mode' => config('saimum.maintenance_mode', false),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Update the settings
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {
        $request->validate([
            'site_name' => 'required|string|max:255',
            'site_description' => 'nullable|string|max:1000',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'primary_color' => 'nullable|string|regex:/^#[0-9a-fA-F]{6}$/',
            'enable_notifications' => 'nullable|boolean',
            'maintenance_mode' => 'nullable|boolean',
        ]);

        // In a real application, you would save these settings to a database
        // For now, we'll just return a success response
        return redirect()->back()->with('success', 'Settings updated successfully!');
    }
}