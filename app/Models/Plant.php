<?php

namespace App\Models;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plant extends Model
{
    protected $table = "plant"; 
    protected $primaryKey = 'plant_id'; 

    protected $fillable = [
        'location',
        'name'
    ];

    public $timestamps = false;

    /**
     * Get the equipment that belongs to plant.
     */
    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class, 'plant_id');
    }
}
