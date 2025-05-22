<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Point extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'teacher_id',
        'points',
        'type',
        'reason',
    ];
    
    public function student() {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    public function teacher() {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
