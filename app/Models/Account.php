<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    public const KIND_LABELS = ['cash' => 'Efectivo', 'bank' => 'Banco', 'card' => 'Tarjeta'];

    protected $attributes = ['opening_cents' => 0, 'is_savings' => false];
    protected $fillable = ['name', 'kind', 'opening_cents', 'credit_limit_cents', 'closing_day', 'due_day', 'is_savings'];

    protected function casts(): array
    {
        return [
            'opening_cents' => 'integer', 'is_savings' => 'boolean',
            'credit_limit_cents' => 'integer',
            'closing_day' => 'integer',
            'due_day' => 'integer',
        ];
    }

    public function isSavingsBank(): bool
    {
        return $this->kind === 'bank' && $this->is_savings;
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }
}
