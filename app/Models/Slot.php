<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Slot extends Model
{
    protected $fillable = [
        'capacity',
        'remaining',
    ];

    public function holds()
    {
        return $this->hasMany(Hold::class);
    }
}
