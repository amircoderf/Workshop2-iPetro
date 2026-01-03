<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RejectionReason extends Model
{
    protected $fillable = ['reason'];

    public function inspections()
    {
        return $this->belongsToMany(Inspection::class, 'inspection_rejection_reason')
                    ->withTimestamps();
    }
}
