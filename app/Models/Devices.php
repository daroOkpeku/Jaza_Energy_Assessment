<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;
use Illuminate\Database\Eloquent\SoftDeletes;

class Devices extends Model
{
    use HasFactory, SoftDeletes;



    protected $fillable = [
        'device_uid',
        'name',
        'location_id',
        'device_type',
        'status',
        'last_seen_at',
        'metadata',
    ];


    public function location()
    {
        return $this->belongsTo(Locations::class, 'location_id', 'id');
    }


    public function alert()
    {
        return $this->hasMany(Alert::class, 'device_id', 'id');
    }


    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->device_uid)) {
                $model->device_uid = Uuid::uuid4()->toString();
            }
        });
    }
}
