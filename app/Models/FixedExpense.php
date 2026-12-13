<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixedExpense extends Model
{
    protected $fillable = ['name', 'amount_cents', 'due_on', 'monthly_day', 'remind_days', 'completed_at'];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'due_on' => 'immutable_date',
            'monthly_day' => 'integer',
            'remind_days' => 'integer',
            'completed_at' => 'datetime',
        ];
    }
}
