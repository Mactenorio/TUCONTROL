<?php

namespace App\Models;

use App\Notifications\ResetAccountPassword;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $attributes = ['large_expense_cents' => 100000, 'monthly_savings_cents' => 0];
    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array { return ['password' => 'hashed', 'large_expense_cents' => 'integer', 'monthly_savings_cents' => 'integer']; }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetAccountPassword($token));
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function accounts(): HasMany { return $this->hasMany(Account::class); }
    public function categories(): HasMany { return $this->hasMany(Category::class); }
    public function budgets(): HasMany { return $this->hasMany(Budget::class); }
    public function fixedExpenses(): HasMany { return $this->hasMany(FixedExpense::class); }
    public function transfers(): HasMany { return $this->hasMany(Transfer::class); }
    public function assistantExchanges(): HasMany { return $this->hasMany(AssistantExchange::class); }
    public function movements(): HasMany { return $this->hasMany(Movement::class); }
}
