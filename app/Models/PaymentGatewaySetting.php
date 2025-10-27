<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PaymentGatewaySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'gateway','active','mode','merchant_id','app_key','app_secret','callback_url','extra'
    ];

    protected $casts = [
        'active' => 'boolean',
        'extra' => 'array'
    ];

    // Automatically encrypt sensitive fields when setting them
    public function setAppSecretAttribute($value)
    {
        $this->attributes['app_secret'] = $value ? Crypt::encryptString($value) : null;
    }

    // Automatically decrypt sensitive fields when getting them
    public function getAppSecretAttribute($value)
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    public function scopeGateway($query, string $gateway)
    {
        return $query->where('gateway', $gateway);
    }

    /**
     * Validate gateway credentials
     */
    public function validateCredentials(): bool
    {
        // For dummy gateway, no validation needed
        if ($this->gateway === 'dummy') {
            return true;
        }

        // For Easypay gateway, check if required fields are present
        if ($this->gateway === 'easypay') {
            if (empty($this->merchant_id) || empty($this->app_key) || empty($this->app_secret)) {
                return false;
            }
            return true;
        }

        // For other gateways (bkash, nagad), check if required fields are present
        if (empty($this->app_key) || empty($this->app_secret) || empty($this->username) || empty($this->password)) {
            return false;
        }

        return true;
    }
}