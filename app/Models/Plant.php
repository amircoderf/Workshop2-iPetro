<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plant extends Model
{
    protected $fillable = ['name', 'location'];

    public function equipment()
    {
        return $this->hasMany(Equipment::class);
    }
}

