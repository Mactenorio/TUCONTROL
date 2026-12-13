<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovementChange extends Model
{
    protected $fillable = ['action', 'previous', 'current'];

    protected function casts(): array
    {
        return ['previous' => 'array', 'current' => 'array'];
    }
}
