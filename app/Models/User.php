<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'classroom_id',
        'house_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    /**
     * Get the classroom associated with the student.
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    /**
     * Get the house associated with the user.
     */
    public function house(): BelongsTo
    {
        return $this->belongsTo(House::class, 'house_id');
    }

    /**
     * Get all points assigned to the user.
     */
    public function points(): HasMany
    {
        return $this->hasMany(Point::class, 'user_id');
    }

    /**
     * Check if the user is an Admin.
     */
    public function isAdmin(): bool
    {
        return strtolower($this->role) === 'admin';
    }

    /**
     * Check if the user is a Teacher.
     */
    public function isTeacher(): bool
    {
        return strtolower($this->role) === 'teacher';
    }

    /**
     * Ensure role is always lowercase when saving.
     */
    public function setRoleAttribute($value)
    {
        $this->attributes['role'] = strtolower($value);
    }
}
