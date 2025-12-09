<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentPhoto extends Model
{
    protected $fillable = [
        'equipment_id', 'filename', 'path', 'order'
    ];

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function getUrlAttribute()
    {
        return asset('storage/' . $this->path);
    }

    public function getThumbUrlAttribute()
    {
        return asset('storage/' . dirname($this->path) . '/thumb_' . $this->filename);
    }
}
