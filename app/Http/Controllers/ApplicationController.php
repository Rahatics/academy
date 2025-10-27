<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ApplicationService;

class ApplicationController extends Controller
{
    protected $applicationService;

    public function __construct(ApplicationService $applicationService)
    {
        $this->applicationService = $applicationService;
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'required|string',
            'dob' => 'required|date',
            'occupation' => 'required|string|max:255',
            'skills' => 'nullable|string',
            'experience' => 'nullable|string',
            'motivation' => 'required|string',
            'reference' => 'nullable|string|max:255',
            'subject' => 'nullable|string|max:255',
            'academic_class' => 'nullable|string|max:100',
            'gender' => 'nullable|string|in:male,female,other',
            'form_title' => 'nullable|string|max:255',
        ]);

        $application = $this->applicationService->createApplication($validatedData);

    return redirect()->back()->with('success', 'আপনার আবেদন সফলভাবে গৃহীত হয়েছে। পেমেন্ট সম্পন্ন হলে পাবলিক আবেদন কোড প্রদান করা হবে।');
    }

    public function checkStatus(Request $request)
    {
        $request->validate([
            'application_id' => 'required|string'
        ]);

        $application = $this->applicationService->getApplicationByIdentifier($request->application_id);

        if ($application) {
            // If payment still pending and window not expired, prime session for payment decision/pay now flows
            if(in_array($application->payment_status, ['pending_unpaid','pending']) && (!$application->payment_due_at || $application->payment_due_at->isFuture())) {
                session(['recent_application_id' => $application->id]);
            }
            return view('application-status', compact('application'));
        } else {
            return redirect()->back()->with('error', 'আবেদন খুঁজে পাওয়া যায়নি। অনুগ্রহ করে সঠিক আবেদন আইডি অথবা ইমেইল দিন।');
        }
    }
}
