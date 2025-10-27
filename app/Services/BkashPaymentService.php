<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Models\Payment;
use App\Models\PaymentGatewaySetting;
use App\Exceptions\BkashPaymentException;
use Exception;
use Illuminate\Support\Facades\Log;

class BkashPaymentService
{
    protected string $baseUrl;
    protected string $appKey;
    protected string $appSecret;
    protected string $username;
    protected string $password;
    protected string $callbackUrl;
    protected string $mode;

    public function __construct()
    {
        $config = config('services.bkash');

        // Attempt dynamic override from DB (cached)
        $dynamic = cache()->remember('bkash_dynamic_setting', 60, function() {
            return PaymentGatewaySetting::gateway('bkash')->where('active', true)->first();
        });

        // Determine mode (sandbox/live)
        $this->mode = $dynamic->mode ?? ($config['mode'] ?? 'sandbox');
        
        // Set base URL based on mode
        if ($this->mode === 'live') {
            $this->baseUrl = isset($config['base_url_live']) ? rtrim($config['base_url_live'], '/') : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
        } else {
            $this->baseUrl = isset($config['base_url']) ? rtrim($config['base_url'], '/') : 'https://tokenized.sandbox.bka.sh/v1.2.0-beta';
        }

        // Provide safe fallbacks to avoid TypeError if config not set in test environment
        $this->appKey = $dynamic->app_key ?? ($config['app_key'] ?? 'test_key');
        $this->appSecret = $dynamic->app_secret ?? ($config['app_secret'] ?? 'test_secret');
        $this->username = $dynamic->username ?? ($config['username'] ?? 'test_user');
        $this->password = $dynamic->password ?? ($config['password'] ?? 'test_pass');
        $this->callbackUrl = $dynamic->callback_url ?? ($config['callback_url'] ?? url('/payment/bkash/callback'));
        
        // Validate environment before using fallback credentials
        if (app()->environment('production') && 
            (empty($this->appKey) || $this->appKey === 'test_key' ||
             empty($this->appSecret) || $this->appSecret === 'test_secret' ||
             empty($this->username) || $this->username === 'test_user' ||
             empty($this->password) || $this->password === 'test_pass')) {
            throw new \RuntimeException('Invalid payment gateway configuration in production');
        }
    }

    /**
     * Get OAuth token (cached for ~50 minutes by default)
     */
    public function token(): string
    {
        return Cache::remember('bkash_token', now()->addMinutes(50), function() {
            try {
                $response = Http::withHeaders([
                    'username' => $this->username,
                    'password' => $this->password,
                ])->post($this->baseUrl.'/tokenized/checkout/token/grant', [
                    'app_key' => $this->appKey,
                    'app_secret' => $this->appSecret,
                ]);

                if (!$response->ok()) {
                    throw new BkashPaymentException('bKash token error: '.$response->body(), $response->status());
                }

                $data = $response->json();
                
                // Check for bKash API errors
                if (!empty($data['statusCode']) && $data['statusCode'] !== '0000') {
                    throw new BkashPaymentException(
                        'bKash API error: '.$data['statusMessage'] ?? 'Unknown error', 
                        intval($data['statusCode']) ?? 0
                    );
                }
                
                // Check if id_token exists
                if (empty($data['id_token'])) {
                    throw new BkashPaymentException('bKash token missing id_token. Response: ' . json_encode($data));
                }
                
                return $data['id_token'];
            } catch (Exception $e) {
                // Log the error for debugging
                Log::error('bKash token generation failed', [
                    'exception' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                throw $e;
            }
        });
    }

    protected function authHeaders(): array
    {
        return [
            'Authorization' => $this->token(),
            'X-APP-Key' => $this->appKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /**
     * Initiate (create) a payment.
     */
    public function createPayment(float $amount, string $payerReference = null, string $intent = 'sale'): Payment
    {
        $merchantInvoiceNumber = 'INV-'.date('Ymd').'-'.Str::upper(Str::random(6));

        $payload = [
            'amount' => number_format($amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => $intent,
            'payerReference' => $payerReference ?? 'CUSTOMER',
            'merchantInvoiceNumber' => $merchantInvoiceNumber,
            'callbackURL' => $this->callbackUrl,
        ];

        $response = Http::withHeaders($this->authHeaders())
            ->post($this->baseUrl.'/tokenized/checkout/create', $payload);

        if (!$response->ok()) {
            throw new BkashPaymentException('bKash create payment error: '.$response->body(), $response->status());
        }

        $data = $response->json();
        if (!empty($data['statusCode']) && $data['statusCode'] !== '0000') {
            throw new BkashPaymentException('bKash create payment failed: '.$data['statusMessage'] ?? 'Unknown', 
                intval($data['statusCode']) ?? 0);
        }

        return Payment::create([
            'intent' => $intent,
            'gateway' => 'bkash',
            'status' => 'created',
            'amount' => $amount,
            'currency' => 'BDT',
            'payment_id' => $data['paymentID'] ?? null,
            'payer_reference' => $payerReference,
            'merchant_invoice_number' => $merchantInvoiceNumber,
            'meta' => $data,
        ]);
    }

    /**
     * Execute payment after user authorizes it.
     */
    public function executePayment(string $paymentId): Payment
    {
        $payment = Payment::where('payment_id', $paymentId)->firstOrFail();

        $response = Http::withHeaders($this->authHeaders())
            ->post($this->baseUrl.'/tokenized/checkout/execute', [
                'paymentID' => $paymentId,
            ]);

        if (!$response->ok()) {
            throw new BkashPaymentException('bKash execute payment error: '.$response->body(), $response->status());
        }

        $data = $response->json();
        if (!empty($data['statusCode']) && $data['statusCode'] !== '0000') {
            $payment->update(['status' => 'failed', 'meta' => $data]);
            throw new BkashPaymentException('bKash execute failed: '.$data['statusMessage'] ?? 'Unknown',
                intval($data['statusCode']) ?? 0);
        }

        $payment->update([
            'status' => 'executed',
            'transaction_id' => $data['trxID'] ?? null,
            'executed_at' => now(),
            'meta' => $data,
        ]);

        return $payment;
    }

    /**
     * Query payment status (useful for callback or polling)
     */
    public function queryPayment(string $paymentId): array
    {
        $response = Http::withHeaders($this->authHeaders())
            ->post($this->baseUrl.'/tokenized/checkout/payment/status', [
                'paymentID' => $paymentId,
            ]);

        if (!$response->ok()) {
            throw new BkashPaymentException('bKash query payment error: '.$response->body(), $response->status());
        }

        return $response->json();
    }

    /**
     * Refund a payment (full or partial)
     * bKash refund requires transaction (trxID) and amount
     */
    public function refundPayment(string $paymentId, float $amount, string $reason = null): Payment
    {
        $payment = Payment::where('payment_id', $paymentId)->firstOrFail();

        if (!$payment->canRefund($amount)) {
            throw new BkashPaymentException('Amount not refundable. Available: '.$payment->refundableAmount());
        }

        if (empty($payment->transaction_id)) {
            throw new BkashPaymentException('Cannot refund before execution');
        }

        $payload = [
            'paymentID' => $payment->payment_id,
            'trxID' => $payment->transaction_id,
            'amount' => number_format($amount, 2, '.', ''),
            'sku' => 'GENERAL',
            'reason' => $reason ?: 'Customer Request'
        ];

        $response = Http::withHeaders($this->authHeaders())
            ->post($this->baseUrl.'/tokenized/checkout/payment/refund', $payload);

        if (!$response->ok()) {
            throw new BkashPaymentException('bKash refund error: '.$response->body(), $response->status());
        }

        $data = $response->json();
        if (!empty($data['statusCode']) && $data['statusCode'] !== '0000') {
            throw new BkashPaymentException('bKash refund failed: '.($data['statusMessage'] ?? 'Unknown'),
                intval($data['statusCode']) ?? 0);
        }

        $payment->update([
            'refunded_amount' => $payment->refunded_amount + $amount,
            'refund_transaction_id' => $data['trxID'] ?? null,
            'refund_status' => $data['transactionStatus'] ?? null,
            'refund_meta' => $data,
            'status' => ($payment->refunded_amount + $amount >= $payment->amount) ? 'refunded' : 'partially_refunded'
        ]);

        return $payment;
    }

    /**
     * Test credentials validity
     */
    public function testCredentials(): bool
    {
        try {
            // Try to get a token to verify credentials
            $this->token();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}