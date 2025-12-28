<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicle extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $fillable = ['company_id', 'plate', 'vin', 'status'];

    public function company()
    {
        return $this->belongTo(Company::class);
    }

    public function positions()
    {
        return $this->hasMany(Position::class);
    }
}
