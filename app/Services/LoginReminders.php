<?php

namespace App\Services;

use App\Models\FixedExpense;
use App\Models\User;

class LoginReminders
{
    public function __construct(private Finance $finance)
    {
    }

    public function for(User $user): array
    {
        $today = today();
        $month = $today->copy()->startOfMonth();
        $monthKey = $month->format('Y-m');
        $showSavings = User::whereKey($user->id)->where(function ($query) use ($monthKey) {
            $query->whereNull('savings_reminder_month')->orWhere('savings_reminder_month', '!=', $monthKey);
        })->update(['savings_reminder_month' => $monthKey]) > 0;

        $fixed = $user->fixedExpenses()->whereNull('completed_at')
            ->whereDate('due_on', '<=', $today->copy()->addDays(30)->toDateString())
            ->orderBy('due_on')->orderBy('id')->lazy()
            ->filter(fn (FixedExpense $expense) => $expense->due_on->toDateString()
                <= $today->copy()->addDays($expense->remind_days)->toDateString())
            ->take(6)->map(fn (FixedExpense $expense) => [
                'name' => $expense->name,
                'amount' => $expense->amount_cents,
                'date' => $expense->due_on->format('d/m/Y'),
                'days' => (int) $today->diffInDays($expense->due_on),
            ])->values()->all();

        $accounts = $this->finance->accounts($user);
        $budgets = $this->finance->budgets($user, $month)->filter(fn ($item) => $item->usage >= 80)->take(3)
            ->map(fn ($item) => ['name' => $item->category->name, 'usage' => (int) round($item->usage)])->values()->all();
        $partialIds = $this->finance->partialCards($user, $accounts)->pluck('id');
        $cards = $accounts->filter(fn ($item) => $item->kind === 'card' && $item->net_cents < 0
                && ($partialIds->contains($item->id) || ($item->next_due && $item->next_due->lte($today->copy()->addDays(7)))))
            ->sortBy('next_due')->take(3)->map(fn ($item) => [
                'name' => $item->name,
                'debt' => -$item->net_cents,
                'due' => $item->next_due?->format('d/m/Y'),
                'partial' => $partialIds->contains($item->id),
            ])->values()->all();
        $savings = $showSavings ? $this->finance->savings($user, $month, $accounts) : null;

        if (! $fixed && ! $budgets && ! $cards && $savings === null) {
            return [];
        }

        return compact('fixed', 'budgets', 'cards', 'savings');
    }
}
