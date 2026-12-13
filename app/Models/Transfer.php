<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transfer extends Model
{
    protected $fillable = ['source_id', 'destination_id', 'amount_cents', 'occurred_on', 'note', 'confirmation_id', 'card_payment_kind'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'occurred_on' => 'date'];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'source_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'destination_id');
    }
}
