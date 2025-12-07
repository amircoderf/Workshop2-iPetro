<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    protected $table = 'equipment';
    protected $fillable = [
        'name', 'plant_id', 'type', 'serial_number', 'description',
        'tag_no', 'dosh_reg_no' // Keep existing fields for backward compatibility
    ];

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function inspections()
    {
        return $this->hasMany(Inspection::class);
    }
}
