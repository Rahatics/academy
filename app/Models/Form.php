<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Form extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name',
        'description',
        'fields',
        'template',
        'status',
        'created_by'
    ];
    
    protected $casts = [
        'fields' => 'array'
    ];
    
    public function admin()
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }
    
    public function applications()
    {
        return $this->hasMany(Application::class);
    }
    
    /**
     * Check if payment is required for this form
     *
     * @return bool
     */
    public function isPaymentRequired()
    {
        return isset($this->fields['settings']['paymentRequired']) && 
               $this->fields['settings']['paymentRequired'] === true;
    }
    
    /**
     * Get the payment amount for this form
     *
     * @return float|null
     */
    public function getPaymentAmount()
    {
        if ($this->isPaymentRequired() && isset($this->fields['settings']['paymentAmount'])) {
            return (float) $this->fields['settings']['paymentAmount'];
        }
        
        return null;
    }
}