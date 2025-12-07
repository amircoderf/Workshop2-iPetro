<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recommendation extends Model
{
    protected $fillable = [
        'code', 'description', 'priority',
        'is_predefined', 'is_active' // Keep existing fields
    ];

    protected function casts(): array
    {
        return [
            'is_predefined' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function photoReports()
    {
        return $this->hasMany(PhotoReport::class);
    }
}
