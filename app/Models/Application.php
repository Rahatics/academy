<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    use HasFactory;

    protected $fillable = [
        'form_id',
        'name',
        'email',
        'phone',
        'address',
        'date_of_birth',
        'occupation',
        'skills',
        'experience',
        'motivation',
        'reference',
        'application_id',
        'public_application_code',
        'status',
        'subject',
        'total_fee',
        'payment_status',
        'payment_due_at',
    'payment_deferred_at',
        'paid_at',
        'internal_invoice',
    'payment_attempt_token',
    'payment_gateway',
        'academic_class',
        'gender',
        'form_title',
        'data'
    ];

    protected $casts = [
        'data' => 'array',
        'payment_due_at' => 'datetime',
    'payment_deferred_at' => 'datetime',
        'paid_at' => 'datetime'
    ];

    protected $dates = [
        'created_at',
        'updated_at'
    ];

    // Relationship with Form
    public function form()
    {
        return $this->belongsTo(Form::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // Relationship with Subject
    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    // Accessor to get subject by code
    public function getSubjectByCodeAttribute()
    {
        if ($this->subject) {
            return Subject::where('code', $this->subject)->first();
        }
        return null;
    }

    // Accessor to calculate age
    public function getAgeAttribute()
    {
        if ($this->date_of_birth) {
            return now()->diffInYears($this->date_of_birth);
        }
        return null;
    }
    
    // Route model binding key
    public function getRouteKeyName()
    {
        return 'id';
    }
}