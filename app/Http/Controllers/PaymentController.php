<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\BkashPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Session;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentController extends BasePaymentController
{
    public function payNow(Request $request, Application $application, PaymentService $service)
    {
        abort_unless(Config::get('payment.enabled'), 404);
        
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
        
        if($application->payment_status === 'paid') {
            return redirect()->route('forms.payment.success', $application);
        }
        $gateway = $request->input('gateway', 'dummy');
        if(!in_array($gateway, Config::get('payment.gateways', ['dummy']))) {
            $gateway = 'dummy';
        }
            // Idempotency: token generation & early-exit if a recent in-flight attempt exists (<10s)
            $now = now();
            $reuseWindowSeconds = 10;
            if($application->payment_attempt_token && $application->updated_at && $application->updated_at->gt($now->subSeconds($reuseWindowSeconds))) {
                // If there is already a successful payment, redirect; else reuse existing initiated record
                $existing = $application->payments()->where('status','initiated')->latest()->first();
                if($existing && $gateway === 'dummy') {
                    $service->markSuccess($existing);
                    return redirect()->route('forms.payment.success', $application);
                }
            }
            // Assign / refresh attempt token
            $application->payment_attempt_token = bin2hex(random_bytes(8));
            $application->save();
        if($gateway === 'dummy') {
            // Create or reuse last initiated payment
            $payment = $application->payments()->where('gateway','dummy')->latest()->first();
            if(!$payment || $payment->status !== 'initiated') {
                $payment = $service->initiate($application, 'dummy');
            }
            $service->markSuccess($payment);
            return redirect()->route('forms.payment.success', $application);
        }
        if($gateway === 'easypay') {
            // Get Easypay credentials from config
            $baseUrl = config('services.easypay.base_url');
            $apiKey = config('services.easypay.key');
            $secretKey = config('services.easypay.secret');
            $merchantId = config('services.easypay.merchant_id');

            // Prepare payment data
            $amount = (float)$application->total_fee;
            if($amount <= 0) {
                // Fallback to dummy path for zero fee
                $payment = $service->initiate($application, 'dummy');
                $service->markSuccess($payment);
                return redirect()->route('forms.payment.success', $application);
            }

            $paymentData = [
                'merchant_id' => $merchantId,
                'amount' => $amount,
                'customer_name' => $application->name,
                'customer_email' => $application->email,
                'description' => 'Application Fee Payment',
                'callback_url' => route('easypay.callback'),
                'redirect_url' => route('forms.payment.success', $application),
            ];

            // Make API request to Easypay
            $response = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'X-SECRET-KEY' => $secretKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post("{$baseUrl}/api/payment/process", $paymentData);

            // Handle response
            if ($response->successful()) {
                $responseData = $response->json();
                if (isset($responseData['checkout_url'])) {
                    // Create a payment record
                    $payment = $service->initiate($application, 'easypay');
                    $payment->meta = array_merge($payment->meta ?? [], [
                        'easypay_payment_id' => $responseData['payment_id'] ?? null,
                    ]);
                    $payment->save();
                    
                    return redirect()->away($responseData['checkout_url']);
                }
            }

            // Log error for debugging
            Log::error('Easypay payment initiation failed', [
                'response' => $response->body(),
                'data' => $paymentData
            ]);

            return redirect()->route('forms.payment.decision', $application)
                ->withErrors(['gateway' => 'Easypay payment initiation failed. Please try again.']);
        }
        // Fallback
        $payment = $service->initiate($application, 'dummy');
        $service->markSuccess($payment);
        return redirect()->route('forms.payment.success', $application);
    }

    public function payLater(Request $request, Application $application)
    {
        abort_unless(Config::get('payment.enabled'), 404);
        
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
        
        // Keep pending_unpaid, just info redirect
        return redirect()->route('forms.payment.decision', $application)
            ->with('info', 'আপনি পরে পেমেন্ট করতে পারবেন (২৪ ঘন্টার মধ্যে)।');
    }

    public function success(Application $application)
    {
        abort_unless(Config::get('payment.enabled'), 404);
        if($application->payment_status !== 'paid') {
            return redirect()->route('forms.payment.decision', $application);
        }
        return view('forms.payment_success', ['application' => $application]);
    }

    public function receiptPdf(Application $application)
    {
        abort_unless(Config::get('payment.enabled'), 404);
        if($application->payment_status !== 'paid') {
            return redirect()->route('forms.payment.decision', $application);
        }
        
        // Load the PDF view with application data
        $pdf = Pdf::loadView('forms.payment_receipt_pdf', ['application' => $application]);
        
        // Set paper size and orientation
        $pdf->setPaper('A4', 'portrait');
        
        // Return the PDF as a download
        return $pdf->download('payment_receipt_'.$application->public_application_code.'.pdf');
    }

    public function decision(Application $application)
    {
        abort_unless(Config::get('payment.enabled'), 404);
        
        // Check if application has unpaid status
        if ($application->payment_status !== 'pending_unpaid') {
            return redirect()->route('application');
        }
        
        // Get breakdown from session
        $breakdown = session('recent_fee_breakdown', []);
        
        return view('forms.payment_decision', [
            'application' => $application,
            'breakdown' => $breakdown
        ]);
    }
}