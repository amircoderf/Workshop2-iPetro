<?php

namespace App\Models;

use App\Models\Photo_Report;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recommendation extends Model
{
    protected $table = "recommendation"; 
    protected $primaryKey = 'recommendation_id'; 

    protected $fillable = [
        'inspection_id',
        'description',
        'is_predefined',
        'is_active'
    ];

    protected function casts(): array
    {
        return [
            'is_predefined' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    //public $timestamps = false;

    /**
     * Get the photoReport recommendation.
     */
    public function photoReport(): HasMany
    {
        return $this->hasMany(Photo_report::class, 'recommendation_id');
    }
}
