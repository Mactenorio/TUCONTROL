<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Movement extends Model
{
    use SoftDeletes;

    protected $fillable = ['account_id', 'category_id', 'type', 'amount_cents', 'occurred_on', 'note'];
    protected function casts(): array { return ['amount_cents' => 'integer', 'occurred_on' => 'date']; }
    public function account(): BelongsTo { return $this->belongsTo(Account::class); }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }

    public function changes(): HasMany
    {
        return $this->hasMany(MovementChange::class);
    }
}
