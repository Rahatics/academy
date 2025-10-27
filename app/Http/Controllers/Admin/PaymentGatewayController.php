<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentGatewaySetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PaymentGatewayController extends Controller
{
    public function index()
    {
        // Get all available gateways from config
        $availableGateways = config('payment.gateways', []);
        
        // Get configured gateways from database
        $configuredGateways = PaymentGatewaySetting::all()->keyBy('gateway');
        
        // Prepare data to show all available gateways with their configuration status
        $gateways = [];
        foreach ($availableGateways as $gateway) {
            $setting = $configuredGateways->get($gateway);
            $gateways[] = [
                'name' => $gateway,
                'configured' => $configuredGateways->has($gateway),
                'setting' => $setting,
                'active' => $setting ? $setting->active : false,
                'mode' => $setting ? $setting->mode : 'sandbox',
                'valid' => $setting ? $setting->validateCredentials() : false
            ];
        }
        
        // Log for debugging
        Log::info('Payment gateways data', [
            'availableGateways' => $availableGateways,
            'configuredGatewaysCount' => $configuredGateways->count(),
            'gateways' => $gateways
        ]);
        
        return view('admin.payment-gateways.index', compact('gateways'));
    }

    public function edit(string $gateway)
    {
        // Validate that the gateway is in the available list
        $availableGateways = config('payment.gateways', []);
        if (!in_array($gateway, $availableGateways)) {
            abort(404, 'Gateway not available');
        }
        
        $setting = PaymentGatewaySetting::firstOrCreate(['gateway' => $gateway], [
            'active' => false,
            'mode' => 'sandbox'
        ]);
        return view('admin.payment-gateways.edit', compact('setting'));
    }

    public function update(Request $request, string $gateway)
    {
        // Validate that the gateway is in the available list
        $availableGateways = config('payment.gateways', []);
        if (!in_array($gateway, $availableGateways)) {
            abort(404, 'Gateway not available');
        }
        
        $validated = $request->validate([
            'active' => 'sometimes|boolean',
            'mode' => 'required|in:sandbox,live',
            'merchant_id' => 'nullable|string|max:191',
            'app_key' => 'nullable|string|max:191',
            'app_secret' => 'nullable|string',
            'callback_url' => 'nullable|url',
        ]);

        $setting = PaymentGatewaySetting::firstOrCreate(['gateway' => $gateway]);
        $setting->fill($validated);
        // The active field is already properly handled by fill() with validation
        // Remove the manual assignment since it's redundant and can cause issues
        $setting->save();

        // Validate credentials if gateway is being activated
        if ($setting->active && !$setting->validateCredentials()) {
            return redirect()->back()->withInput()->withErrors(['credentials' => 'Please provide all required credentials for this gateway.']);
        }

        // Test credentials if gateway is being activated and not dummy
        if ($setting->active && $gateway !== 'dummy') {
            try {
                $service = $this->getPaymentService($gateway);
                if ($service && method_exists($service, 'testCredentials')) {
                    if (!$service->testCredentials()) {
                        return redirect()->back()->withInput()->withErrors(['credentials' => 'Invalid credentials. Please check your settings.']);
                    }
                }
            } catch (\Exception $e) {
                $errorMessage = 'Error testing credentials: ' . $e->getMessage();
                return redirect()->back()->withInput()->withErrors(['credentials' => $errorMessage]);
            }
        }

        // Clear all relevant caches
        $this->clearAllCaches();

        return redirect()->route('admin.payment-gateways.index')
            ->with('status', ucfirst($gateway).' settings updated successfully');
    }

    /**
     * Get the appropriate payment service for a gateway
     */
    private function getPaymentService(string $gateway)
    {
        // For now, we don't have a specific service for Easypay
        // In the future, we could create one if needed
        return null;
    }

    /**
     * Clear all relevant caches
     */
    private function clearAllCaches(): void
    {
        Cache::forget('enabled_payment_gateways');
    }
}