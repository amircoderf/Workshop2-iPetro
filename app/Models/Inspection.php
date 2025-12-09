<?php

namespace App\Models;

use App\Models\Inspector;
use App\Models\Manager;
use App\Models\Photo_report;
use App\Models\Equipment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspection extends Model
{
    protected $table = "inspection"; 
    protected $primaryKey = 'inspection_id'; 

    protected $fillable = [
        'report_no',
        'report_date',
        'due_date',
        'inspector_id',
        'manager_id',
        'equipment_id',
        'report_status',
    ];

    public $timestamps = false;

    /**
     * Get the inspector that make the inspection\.
     */
    public function inspector(): BelongsTo
    {
        return $this->belongsTo(Inspector::class, 'inspector_id');
    }

    /**
     * Get the manager that approve the inspection.
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(Manager::class, 'manager_id');  
    }

    /**
     * Get the photo report for the inspection.
     */
    public function photoReport(): HasMany
    {
        return $this->hasMany(Photo_report::class, 'inspection_id');
    }

    /**
     * Get the equipment that owns the inspection.
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');  
    }

    /**
     * Get all photos for this inspection through photo reports
     */
    public function photos()
    {
        return $this->hasManyThrough(Photo::class, Photo_report::class, 'inspection_id', 'photo_id', 'inspection_id', 'photo_id');
    }
}
