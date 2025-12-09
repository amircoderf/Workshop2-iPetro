<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    protected $table = 'equipment';
    protected $fillable = [
        'tag_no', 'description', 'equipment_type', 'manufacturer', 
        'serial_number', 'status', 'dosh_reg_no', 'plant_id'
    ];

    public function plant()
    {
        return $this->belongsTo(Plant::class);
    }

    public function inspections()
    {
        return $this->hasMany(Inspection::class);
    }

    public function photos()
    {
        return $this->hasMany(EquipmentPhoto::class)->orderBy('order');
    }

    public function getPhotoAttribute()
    {
        return $this->photos()->first();
    }

    public function getPhotoUrlAttribute()
    {
        $photo = $this->photo;
        return $photo ? $photo->thumb_url : asset('images/equipment-placeholder.png');
    }
}
