<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    protected $table = 'equipment';
    protected $fillable = ['tag_no', 'description', 'dosh_reg_no', 'plant_id'];

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function inspections()
    {
        return $this->hasMany(Inspection::class);
    }
}
