<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Alert extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'device_id',
        'alert_type',
        'severity',
        'message',
        'acknowledged_at',
        'acknowledged_by',

    ];

    public function device()
    {
        return $this->belongsTo(Devices::class, 'device_id', 'id');
    }
}
