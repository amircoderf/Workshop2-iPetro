<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Finding extends Model
{
    protected $fillable = [
        'description',
        'is_predefined', 'is_active'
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