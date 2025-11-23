<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    protected $fillable = [
        'inspection_id', 'filename', 'path', 'caption', 'date_taken', 'order'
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
}