<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Telemetry extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'device_id',
        'recorded_at',
        'voltage',
        'current',
        'temperature',
        'power_output',
        'battery_level',
        'raw_payload'
    ];


    public function device()
    {
        return $this->belongsTo(Devices::class, 'device_id', 'id');
    }
}
