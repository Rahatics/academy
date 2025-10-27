<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Log;

/**
 * Skeleton Nagad gateway service (init + execute pattern placeholder).
 * Real API integration to be implemented later.
 */
class NagadPaymentService
{
    public function initiate(float $amount, string $reference): Payment
    {
        return Payment::create([
            'gateway' => 'nagad',
            'status' => 'initiated',
            'amount' => $amount,
            'currency' => 'BDT',
            'meta' => [
                'placeholder' => true,
                'reference' => $reference,
            ]
        ]);
    }

    public function execute(Payment $payment): Payment
    {
        if ($payment->status !== 'initiated') {
            return $payment; // idempotent guard
        }
        $meta = $payment->meta ?? [];
        $meta['executed_placeholder'] = true;
        $payment->status = 'executed';
        $payment->executed_at = now();
        $payment->meta = $meta;
        $payment->save();
        return $payment;
    }
}
