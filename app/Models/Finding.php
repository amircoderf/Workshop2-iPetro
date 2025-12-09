<?php

namespace App\Models;

use App\Models\Photo_report;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Finding extends Model
{
    protected $table = "finding"; 
    protected $primaryKey = 'finding_id'; 

    protected $fillable = [
        'finding_id',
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
     * Get the photo reports associated with the finding.
     */
    public function photoReport(): HasMany
    {
        return $this->hasMany(Photo_report::class, 'finding_id');
    }
}
