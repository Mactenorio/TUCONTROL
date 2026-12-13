<?php

namespace App\Services;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Finance
{
    public function during(HasMany $query, Carbon $month): HasMany
    {
        return $this->duringDates($query, $month, $month->copy()->endOfMonth());
    }

    public function duringDates(HasMany $query, Carbon $start, Carbon $end): HasMany
    {
        return $query->where('occurred_on', '>=', $start->toDateString())
            ->where('occurred_on', '<', $end->copy()->addDay()->toDateString());
    }


    public function accounts(User $user): Collection
    {
        $movements = $user->movements()->selectRaw("account_id, SUM(CASE WHEN type = 'income' THEN amount_cents ELSE -CAST(amount_cents AS DECIMAL(20, 0)) END) AS net")
            ->groupBy('account_id')->pluck('net', 'account_id');
        $sent = $user->transfers()->selectRaw('source_id, SUM(amount_cents) AS total')
            ->groupBy('source_id')->pluck('total', 'source_id');
        $received = $user->transfers()->selectRaw('destination_id, SUM(amount_cents) AS total')
            ->groupBy('destination_id')->pluck('total', 'destination_id');

        return $user->accounts()->orderBy('name')->get()->map(function (Account $account) use ($movements, $sent, $received): Account {
            $isCard = $account->kind === 'card';
            $account->net_cents = ($isCard ? -$account->opening_cents : $account->opening_cents)
                + (int) ($movements[$account->id] ?? 0)
                + (int) ($received[$account->id] ?? 0) - (int) ($sent[$account->id] ?? 0);
            $account->next_due = $this->nextDate($account->due_day);
            $account->next_closing = $this->nextDate($account->closing_day);
            return $account;
        });
    }

    public function summary(User $user, Carbon $month, ?int $accountId = null): array
    {
        $firstMonth = $month->copy()->subMonths(5);
        $rows = $this->duringDates($user->movements(), $firstMonth, $month->copy()->endOfMonth())
            ->when($accountId, fn ($query) => $query->where('account_id', $accountId))
            ->selectRaw('occurred_on, type, SUM(amount_cents) AS total')
            ->groupBy('occurred_on', 'type')->get();

        $timeline = [];
        for ($offset = 0; $offset <= 5; $offset++) {
            $date = $firstMonth->copy()->addMonths($offset);
            $timeline[$date->format('Y-m')] = [
                'label' => $date->locale('es')->translatedFormat('M y'),
                'income' => 0,
                'expense' => 0,
            ];
        }
        foreach ($rows as $row) {
            $timeline[$row->occurred_on->format('Y-m')][$row->type] += (int) $row->total;
        }

        $current = $timeline[$month->format('Y-m')];
        $previous = $timeline[$month->copy()->subMonth()->format('Y-m')];
        $byCategory = $this->during($user->movements(), $month)
            ->when($accountId, fn ($query) => $query->where('account_id', $accountId))
            ->where('type', 'expense')->with('category')
            ->selectRaw('category_id, SUM(amount_cents) AS total')
            ->groupBy('category_id')->orderByDesc('total')->orderBy('category_id')->get();

        return compact('current', 'previous', 'byCategory') + [
            'timeline' => array_values($timeline),
            'net' => $current['income'] - $current['expense'],
        ];
    }

    public function budgets(User $user, Carbon $month): Collection
    {
        $spent = $this->during($user->movements(), $month)->where('type', 'expense')
            ->selectRaw('category_id, SUM(amount_cents) AS total')
            ->groupBy('category_id')->pluck('total', 'category_id');

        return $user->budgets()->where('month', $month->toDateString())->with('category')->get()
            ->map(function ($budget) use ($spent) {
                $budget->spent_cents = (int) ($spent[$budget->category_id] ?? 0);
                $budget->usage = 100 * $budget->spent_cents / $budget->limit_cents;
                return $budget;
            })->sortByDesc('usage')->values();
    }

    public function alerts(User $user, Carbon $month, Collection $accounts, Collection $budgets): array
    {
        $large = $this->during($user->movements(), $month)->where('type', 'expense')
            ->where('amount_cents', '>=', $user->large_expense_cents)
            ->with(['account', 'category'])->orderByDesc('amount_cents')->limit(5)->get();
        $limits = $budgets->filter(fn ($budget) => $budget->usage >= 80);
        $cards = $accounts->filter(fn (Account $account) => $account->kind === 'card' && $account->net_cents < 0
            && (($account->credit_limit_cents && -$account->net_cents >= .8 * $account->credit_limit_cents)
                || ($account->next_due && $account->next_due->lte(today()->addDays(7)))));
        return compact('large', 'limits', 'cards');
    }

    public function savings(User $user, Carbon $month, Collection $accounts): array
    {
        $savingsAccounts = $accounts->filter(fn (Account $account) => $account->isSavingsBank())->pluck('id')->all();
        $monthly = $this->during($user->transfers(), $month);
        $deposits = (clone $monthly)->whereIn('destination_id', $savingsAccounts)
            ->whereNotIn('source_id', $savingsAccounts)->sum('amount_cents');
        $withdrawals = $monthly->whereIn('source_id', $savingsAccounts)
            ->whereNotIn('destination_id', $savingsAccounts)->sum('amount_cents');

        return [
            'target' => $user->monthly_savings_cents,
            'saved' => (int) $deposits - (int) $withdrawals,
            'configured' => $savingsAccounts !== [],
        ];
    }

    public function partialCards(User $user, Collection $accounts): Collection
    {
        $cardIds = $accounts->filter(fn (Account $account) => $account->kind === 'card' && $account->net_cents < 0)->pluck('id');
        $latestPayments = $user->transfers()->whereIn('destination_id', $cardIds)
            ->selectRaw('MAX(id)')->groupBy('destination_id')->getQuery();
        $partialIds = $user->transfers()->whereIn('id', $latestPayments)
            ->where('card_payment_kind', 'partial')->pluck('destination_id');

        return $accounts->whereIn('id', $partialIds);
    }

    private function nextDate(?int $day): ?Carbon
    {
        if ($day === null) {
            return null;
        }
        $month = today()->startOfMonth();
        $date = $month->copy()->day(min($day, $month->daysInMonth));
        if ($date->isPast() && ! $date->isToday()) {
            $month->addMonth();
            $date = $month->copy()->day(min($day, $month->daysInMonth));
        }
        return $date;
    }
}
