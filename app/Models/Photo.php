<?php

namespace App\Models;

use App\Models\Photo_report;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo extends Model
{
    protected $table = "photo"; 
    protected $primaryKey = 'photo_id'; 

    protected $fillable = [
        'photo_id',
        'file_path',
        'caption',
        'date_taken',
        'equipment_id'
    ];

    public $timestamps = false;

    /**
     * Get the photo report associated with the photo.
     */
    public function photoReport(): HasOne
    {
        return $this->hasOne(Photo_report::class, 'photo_id');
    }

    /**
     * Get the user that owns the phone.
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}
