<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EasypayController extends Controller
{
    public function initiatePayment(Request $request)
    {
        // Validate request data
        $validated = $request->validate([
            'amount' => 'required|numeric|min:10',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email',
            'product_name' => 'required|string',
        ]);

        // Get credentials and base URL from config
        $baseUrl = config('services.easypay.base_url');
        $apiKey = config('services.easypay.key');
        $secretKey = config('services.easypay.secret');
        $merchantId = config('services.easypay.merchant_id');

        // Prepare payment data
        $paymentData = [
            'merchant_id' => $merchantId,
            'amount' => $validated['amount'],
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'description' => $validated['product_name'],
            'callback_url' => route('easypay.callback'),
            'redirect_url' => config('app.url', 'http://localhost') . '/payment-success',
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
                return redirect($responseData['checkout_url']);
            }
        }

        // Log error for debugging
        Log::error('Easypay payment initiation failed', [
            'response' => $response->body(),
            'data' => $paymentData
        ]);

        return back()->with('error', 'Payment initiation failed. Please try again.');
    }

    public function handleCallback(Request $request)
    {
        // Verify the callback is from Easypay
        $apiKey = config('services.easypay.key');
        $secretKey = config('services.easypay.secret');
        $providedSignature = $request->header('X-Easypay-Signature');

        // Verify signature (implement your verification logic)
        // $expectedSignature = hash_hmac('sha256', $request->getContent(), $secretKey);
        // if (!hash_equals($expectedSignature, $providedSignature)) {
        //     return response()->json(['error' => 'Invalid signature'], 400);
        // }

        // Process payment status
        $orderId = $request->input('order_id');
        $status = $request->input('status');
        $transactionId = $request->input('transaction_id');

        // Update your database with payment status
        // Example:
        // $order = Order::where('easypay_order_id', $orderId)->first();
        // if ($order) {
        //     $order->status = $status;
        //     $order->transaction_id = $transactionId;
        //     $order->save();
        // }

        // Return success response
        return response()->json(['status' => 'success']);
    }
}
