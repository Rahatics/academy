<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Payment;
use App\Constants\PaymentConstants;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Create a payment record (dummy gateway for now).
     */
    public function initiate(Application $application, string $gateway = 'dummy'): Payment
    {
        return DB::transaction(function() use ($application, $gateway) {
            return Payment::create([
                'application_id' => $application->id,
                'gateway' => $gateway,
                'status' => 'initiated',
                'amount' => $application->total_fee,
                'currency' => 'BDT',
                'meta' => ['phase' => 'dummy_init']
            ]);
        });
    }

    /**
     * Mark payment success and mark application paid (idempotent).
     */
    public function markSuccess(Payment $payment): Payment
    {
        if($payment->status === 'success') {
            return $payment; // idempotent
        }
        return DB::transaction(function() use ($payment){
            $meta = $payment->meta ?? [];
            $meta['dummy_success'] = true;
            $payment->status = 'success';
            $payment->meta = $meta;
            $payment->save();
            $app = $payment->application()->lockForUpdate()->first();
            if($app->payment_status !== 'paid') {
                $app->payment_status = 'paid';
                $app->paid_at = now();
                if(!$app->internal_invoice) {
                    $app->internal_invoice = $this->generateInvoice();
                }
                if(!$app->public_application_code) {
                    $app->public_application_code = $this->generatePublicCode();
                }
                $app->save();
                
                // Automatically set status to reviewed when payment is paid (only if current status is pending)
                if ($app->status === 'pending') {
                    $app->status = 'reviewed';
                    $app->save();
                }
            }
            return $payment;
        });
    }

    /**
     * Mark payment failed (no state change to application except maybe logging).
     */
    public function markFailed(Payment $payment, string $reason): Payment
    {
        if($payment->status === 'success') {
            return $payment; // cannot fail after success
        }
        $meta = $payment->meta ?? [];
        $meta['failed_reason'] = $reason;
        $payment->status = 'failed';
        $payment->meta = $meta;
        $payment->save();
        return $payment;
    }

    /**
     * Ensure the related application is marked paid (idempotent) without mutating gateway-specific payment status.
     */
    public function settleApplicationFromPayment(Payment $payment): void
    {
        DB::transaction(function() use ($payment) {
            $app = $payment->application()->lockForUpdate()->first();
            if(!$app) return;
            if($app->payment_status !== 'paid') {
                $app->payment_status = 'paid';
                $app->paid_at = now();
                if(!$app->internal_invoice) {
                    $app->internal_invoice = $this->generateInvoice();
                }
                if(!$app->public_application_code) {
                    $app->public_application_code = $this->generatePublicCode();
                }
                $app->save();
                
                // Automatically set status to reviewed when payment is paid (only if current status is pending)
                if ($app->status === 'pending') {
                    $app->status = 'reviewed';
                    $app->save();
                }
            }
        });
    }

    /**
     * Generate unique invoice code.
     */
    protected function generateInvoice(): string
    {
        $prefix = config('payment.invoice_prefix', PaymentConstants::INVOICE_PREFIX);
        $date = now()->format('Ymd');
        $pad = (int)config('payment.invoice_sequence_pad', PaymentConstants::INVOICE_SEQUENCE_PAD);

        return DB::transaction(function() use ($prefix, $date, $pad) {
            $row = DB::table('invoice_sequences')->where('sequence_date', $date)->lockForUpdate()->first();
            if(!$row) {
                DB::table('invoice_sequences')->insert([
                    'sequence_date' => $date,
                    'last_number' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $seq = 1;
            } else {
                $seq = $row->last_number + 1;
                DB::table('invoice_sequences')->where('sequence_date', $date)->update([
                    'last_number' => $seq,
                    'updated_at' => now(),
                ]);
            }
            $suffix = str_pad((string)$seq, $pad, '0', STR_PAD_LEFT);
            return $prefix.'-'.$date.'-'.$suffix;
        }, 3);
    }

    /**
     * Perform a refund for gateways that don't have specialized service logic (e.g. dummy).
     * Supports partial refunds accumulating until full amount reached.
     * Idempotent for zero/invalid amounts.
     *
     * @throws \InvalidArgumentException if amount invalid
     */
    public function refund(Payment $payment, float $amount, ?string $reason = null): Payment
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Refund amount must be positive');
        }

        if (!in_array($payment->status, ['executed','success'])) {
            throw new \RuntimeException('Only executed/success payments can be refunded');
        }

        if (!$payment->canRefund($amount)) {
            throw new \RuntimeException('Amount exceeds refundable balance (remaining: '.$payment->refundableAmount().')');
        }

        $newRefunded = (float)($payment->refunded_amount ?? 0) + $amount;

        $refundMeta = $payment->refund_meta ?? [];
        $refundMeta['entries'][] = [
            'amount' => $amount,
            'reason' => $reason,
            'at' => now()->toDateTimeString(),
        ];

        $payment->refunded_amount = $newRefunded;
        $payment->refund_status = $newRefunded >= (float)$payment->amount ? 'refunded' : 'partially_refunded';
        $payment->refund_meta = $refundMeta;
        $payment->refunded_at = now();
        $payment->save();

        return $payment;
    }

    /**
     * Generate a public application code revealed only after successful payment.
     * Uses the same format as application_id: APP-YEAR-RANDOM6CHARS
     */
    protected function generatePublicCode(): string
    {
        $prefix = config('payment.public_code_prefix', PaymentConstants::PUBLIC_CODE_PREFIX);
        $year = now()->format('Y');
        
        // Generate random 6 character string (similar to application_id)
        $random = strtoupper(Str::random(6));
        
        // Check if this code already exists
        $publicCode = $prefix.'-'.$year.'-'.$random;
        while (Application::where('public_application_code', $publicCode)->exists()) {
            $random = strtoupper(Str::random(6));
            $publicCode = $prefix.'-'.$year.'-'.$random;
        }
        
        return $publicCode;
    }
}