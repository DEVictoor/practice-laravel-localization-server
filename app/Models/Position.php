<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use MatanYadaev\EloquentSpatial\Objects\Point;
use MatanYadaev\EloquentSpatial\Traits\HasSpatial;

class Position extends Model
{
    use HasSpatial;
    use SoftDeletes;

    protected $fillable = [
        'vehicle_id',
        'location',
        'speed',
        'heading',
        'reported_at',
    ];

    protected $casts = [
        'location' => Point::class,
        'reported_at' => 'datetime',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
}
