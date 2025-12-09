<?php

namespace App\Models;

use App\Models\Photo;
use App\Models\Plant;
use App\Models\Inspection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    protected $table = "equipment"; 
    protected $primaryKey = 'equipment_id'; 

    protected $fillable = [
        'equipment_id',
        'tag_no',
        'description',
        'dosh_reg_no',
        'plant_id'
    ];

    public $timestamps = false;

    /**
     * Get the photo that belongs to equipment
     */
    public function photo(): HasMany
    {
        return $this->hasMany(Photo::class, 'equipment_id');
    }

    /**
     * Get the plant that owns the equipment.
     */
    public function plant(): BelongsTo
    {
        return $this->belongsTo(Plant::class, 'plant_id');
    }

    /**
     * Get the photo that belongs to equipment
     */
    public function inspection(): HasMany
    {
        return $this->hasMany(Inspection::class, 'equipment_id');
    }
}
