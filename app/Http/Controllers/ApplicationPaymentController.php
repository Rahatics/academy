<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class ApplicationPaymentController extends BasePaymentController
{
    // Pay Later action: user chooses not to pay immediately
    public function payLater(Request $request, Application $application)
    {
        // Basic guards
        if ($application->payment_status !== 'pending_unpaid') {
            return redirect()->back()->with('info', 'এই আবেদনের পেমেন্ট স্ট্যাটাস এখন আর Pending নয়।');
        }
        
        // Regenerate session ID after critical operations to prevent session fixation
        if (Session::get('recent_application_id') !== $application->id) {
            $request->session()->regenerate(true); // Regenerate and delete old session
            abort(403);
        }
        
        // Use common validation
        if (!$this->validatePaymentSession($application)) {
            return redirect()->route('forms.payment.decision', $application)
                ->withErrors(['payment' => 'Payment window expired']);
        }
        
        // Mark defer timestamp (idempotent)
        if (!$application->payment_deferred_at) {
            $application->payment_deferred_at = now();
            $application->save();
        }
        // Message: no public code yet
        return redirect()->route('application-status')
            ->with('info', 'পেমেন্ট পরে করার জন্য সংরক্ষণ হয়েছে। ২৪ ঘন্টার মধ্যে পেমেন্ট না করলে আবেদনটি মুছে যাবে।');
    }
}