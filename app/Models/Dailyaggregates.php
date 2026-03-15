<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Dailyaggregates extends Model
{
    use HasFactory;



    protected $fillable = [
        'device_id',
        'date',
        'avg_voltage',
        'min_voltage',
        'max_voltage',
        'current',
        'avg_temperature',
        'min_temperature',
        'max_temperature',
        'avg_power_output',
        'total_power_output',
        'reading_count',
        'uptime_percentage'
    ];

    public function device()
    {
        return $this->belongsTo(Devices::class, 'device_id', 'id');
    }
}
