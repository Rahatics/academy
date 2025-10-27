<?php

namespace App\Services;

use App\Models\PaymentGatewaySetting;
use Illuminate\Support\Facades\Cache;

class PaymentGatewayRegistry
{
    /**
     * Return enabled gateways ordered by explicit priority (settings first) then config fallback.
     */
    public function enabled(): array
    {
        return Cache::remember('enabled_payment_gateways', 30, function(){
            $db = PaymentGatewaySetting::where('active', true)->pluck('gateway')->toArray();
            $config = config('payment.gateways', []);
            $merged = array_values(array_unique(array_merge($db, $config)));
            // Filter out ones explicitly disabled in DB
            $disabled = PaymentGatewaySetting::where('active', false)->pluck('gateway')->toArray();
            return array_values(array_diff($merged, $disabled));
        });
    }

    /** Clear cache after admin updates */
    public function clearCache(): void
    {
        Cache::forget('enabled_payment_gateways');
    }
}
