<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistantExchange extends Model
{
    protected $fillable = ['message', 'reply', 'draft', 'status'];

    protected function casts(): array
    {
        return ['draft' => 'array'];
    }
}
