<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    protected $fillable = [
        'inspection_id', 'photo_group', 'group_position', 'filename', 'path', 'caption', 'date_taken', 'order'
    ];

    protected function casts(): array
    {
        return [
            'date_taken' => 'date',
        ];
    }

    public function inspection()
    {
        return $this->belongsTo(Inspection::class);
    }

    public function photoReport()
    {
        return $this->hasOne(PhotoReport::class);
    }

    public function getUrlAttribute()
    {
        return asset('storage/' . $this->path);
    }

    // Get the photo number (e.g., "1.1", "1.2", "1.3", "2.1", etc.)
    public function getPhotoNumberAttribute()
    {
        return $this->photo_group . '.' . $this->group_position;
    }

    // Get all photos grouped by photo_group
    public static function getGroupedPhotos($inspectionId)
    {
        return static::where('inspection_id', $inspectionId)
            ->orderBy('photo_group')
            ->orderBy('group_position')
            ->with(['photoReport.finding', 'photoReport.recommendation'])
            ->get()
            ->groupBy('photo_group');
    }

    // Get the next available group number for an inspection
    public static function getNextGroupNumber($inspectionId)
    {
        $maxGroup = static::where('inspection_id', $inspectionId)->max('photo_group');
        return ($maxGroup ?? 0) + 1;
    }

    // Get photos in the same group
    public function getGroupPhotos()
    {
        return static::where('inspection_id', $this->inspection_id)
            ->where('photo_group', $this->photo_group)
            ->orderBy('group_position')
            ->get();
    }
}