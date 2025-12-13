<?php
// app/Models/User.php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role', 'qualification',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function inspectionsAsInspector()
    {
        return $this->hasMany(Inspection::class, 'inspector_id');
    }

    public function inspectionsAsManager()
    {
        return $this->hasMany(Inspection::class, 'manager_id');
    }

    public function activity()
    {
        return $this->hasMany(Activity::class, 'user_id');
    }

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isManager()
    {
        return $this->role === 'manager';
    }

    public function isInspector()
    {
        return $this->role === 'inspector';
    }

    public function canManagePlants()
    {
        return $this->isAdmin();
    }

    public function canManageLibrary()
    {
        return $this->isAdmin();
    }
}