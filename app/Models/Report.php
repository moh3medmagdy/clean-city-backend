<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'report_code',
        'user_id',
        'lat',
        'lng',
        'address',
        'description',
        'category',
        'severity',
        'status',
    ];

    protected $casts = [
        'lat' => 'decimal:8',
        'lng' => 'decimal:8',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function images()
    {
        return $this->hasMany(ReportImage::class);
    }

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($report) {
            $report->report_code = '#CC-' . str_pad(random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        });
    }
}