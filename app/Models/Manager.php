<?php

namespace App\Models;

use App\Models\Inspection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manager extends Model
{
    protected $table = "manager"; 
    protected $primaryKey = 'manager_id'; 

    protected $fillable = [
        'full_name',
        'email',
        'password'
    ];

    public $timestamps = false;

    /**
     * Get the inspections made by the manager.
     */
    public function inspection(): HasMany
    {
        return $this->hasMany(Inspection::class, 'manager_id');
    }
}
