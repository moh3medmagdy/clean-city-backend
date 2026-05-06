<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'license_number',
        'description',
        'coverage_areas',
        'contact_person',
        'contact_phone',
        'address',
        'rating',
        'total_reports_assigned',
        'total_reports_resolved',
        'is_active',
        'logo',
    ];

    protected $casts = [
        'coverage_areas' => 'array',
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}