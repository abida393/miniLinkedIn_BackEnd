<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Skill extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    public $timestamps = false;
    
    protected $fillable = ['profile_id', 'name', 'category', 'level'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
