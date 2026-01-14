<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotoReport extends Model
{
    protected $fillable = [
        'photo_id', 'finding_id', 'custom_finding',
        'recommendation_id', 'custom_recommendation', 'category'
    ];

    public function photo()
    {
        return $this->belongsTo(Photo::class);
    }

    public function finding()
    {
        return $this->belongsTo(Finding::class);
    }

    public function recommendation()
    {
        return $this->belongsTo(Recommendation::class);
    }

    public function getFindingTextAttribute()
    {
        return $this->custom_finding ?: $this->finding?->description;
    }

    public function getRecommendationTextAttribute()
    {
        return $this->custom_recommendation ?: $this->recommendation?->description;
    }
}