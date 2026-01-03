<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inspection extends Model
{
    protected $fillable = [
        'report_no', 'report_date', 'due_date', 
        'inspector_id', 'manager_id', 'equipment_id', 'status', 'rejection_reason'
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function inspector()
    {
        return $this->belongsTo(User::class, 'inspector_id');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    public function photos()
    {
        return $this->hasMany(Photo::class)->orderBy('order');
    }

    public function rejectionReasons()
    {
        return $this->belongsToMany(RejectionReason::class, 'inspection_rejection_reason')
                    ->withTimestamps();
    }
}