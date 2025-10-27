<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'fee'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'fee' => 'decimal:2'
    ];

    // Relationship with Applications
    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    protected static function booted()
    {
        $clear = function(){
            try { cache()->forget('active_subjects_list'); } catch (\Throwable $e) { /* swallow */ }
        };
        static::created($clear);
        static::updated($clear);
    static::deleted($clear);
    }
}
