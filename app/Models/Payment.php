<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'application_id',
        'gateway',
        'intent',
        'invoice_number',
        'payer_reference',
        'transaction_id',
        'payment_id',
        'merchant_invoice_number',
        'status',
        'amount',
        'currency',
        'meta',
        'executed_at',
        'refund_transaction_id',
        'refunded_amount',
        'refund_status',
        'refund_meta',
        'refunded_at'
    ];

    protected $casts = [
        'meta' => 'array',
        'refund_meta' => 'array',
        'executed_at' => 'datetime',
        'refunded_at' => 'datetime'
    ];

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function refundableAmount(): float
    {
        $paid = (float)($this->amount ?? 0);
        $refunded = (float)($this->refunded_amount ?? 0);
        return max(0, $paid - $refunded);
    }

    public function canRefund(float $amount): bool
    {
        return $amount > 0 && $amount <= $this->refundableAmount();
    }
}
