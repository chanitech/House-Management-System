<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class House extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function students() {
        return $this->hasMany(User::class);
    }

    public function points() {
        return $this->hasManyThrough(Point::class, User::class, 'house_id', 'user_id', 'id', 'id');
    }
}
