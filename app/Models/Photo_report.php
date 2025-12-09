<?php

namespace App\Models;

use App\Models\Recommendation;
use App\Models\Inspection;
use App\Models\Finding;
use App\Models\Photo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Photo_report extends Model
{
    protected $table = "photo_report"; 
    protected $primaryKey = 'photo_report_id'; 

    protected $fillable = [
        'inspection_id',
        'finding_id',
        'recommendation_id',
        'photo_id'
    ];

    //public $timestamps = false;

    /**
     * Get the recommendation associated with the photo report.
     */
    public function recommendation(): BelongsTo
    {
        return $this->belongsTo(Recommendation::class, 'recommendation_id');
    }

    /**
     * Get the inspection associated with the photo report.
     */
    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class, 'inspection_id');
    }

    /**
     * Get the finding associated with the photo report.
     */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(Finding::class, 'finding_id');
    }

    /**
     * Get the photo associated with the photo report.
     */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(Photo::class, 'photo_id');
    }

    /**
     * Get all photos for multiple photos scenario
     */
    public function photos()
    {
        return $this->hasMany(Photo::class, 'photo_report_id', 'photo_report_id');
    }
}
