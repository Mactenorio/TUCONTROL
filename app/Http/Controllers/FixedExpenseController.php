<?php

namespace App\Http\Controllers;

use App\Models\FixedExpense;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FixedExpenseController
{
    public function index(Request $request): View
    {
        $expenses = $request->user()->fixedExpenses();

        return view('fixed-expenses', [
            'pending' => (clone $expenses)->whereNull('completed_at')->orderBy('due_on')->orderBy('id')->simplePaginate(12),
            'completed' => $expenses->whereNotNull('completed_at')->latest('completed_at')->limit(5)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->fixedExpenses()->create($this->details($request));

        return to_route('fixed.index')->with('status', 'Gasto fijo programado.');
    }

    public function edit(Request $request, int $expense): View
    {
        return view('fixed-edit', ['expense' => $request->user()->fixedExpenses()->findOrFail($expense)]);
    }

    public function update(Request $request, int $expense): RedirectResponse
    {
        $expected = $request->validate(['expected_due' => ['required', 'date_format:Y-m-d']])['expected_due'];
        DB::transaction(function () use ($request, $expense, $expected): void {
            $item = $request->user()->fixedExpenses()->lockForUpdate()->findOrFail($expense);
            if ($item->due_on->toDateString() !== $expected) {
                throw \Illuminate\Validation\ValidationException::withMessages(['due_on' => 'La fecha cambió. Vuelve a abrir el gasto y revisa el vencimiento.']);
            }

            $item->update($this->details($request, $item) + ['completed_at' => null]);
        }, 3);

        return to_route('fixed.index')->with('status', 'Gasto fijo actualizado.');
    }

    public function complete(Request $request, int $expense): RedirectResponse
    {
        $date = $request->validate(['due_on' => ['required', 'date_format:Y-m-d']])['due_on'];

        $message = DB::transaction(function () use ($request, $expense, $date): string {
            $item = $request->user()->fixedExpenses()->lockForUpdate()->findOrFail($expense);
            if ($item->completed_at || $item->due_on->toDateString() !== $date) {
                return 'Ese vencimiento ya cambió. Revisa la fecha actual.';
            }

            if ($item->monthly_day) {
                $nextMonth = $item->due_on->startOfMonth()->addMonth();
                $item->update(['due_on' => $nextMonth->day(min($item->monthly_day, $nextMonth->daysInMonth))]);
                return 'Vencimiento atendido. Se programó el siguiente mes.';
            }

            $item->update(['completed_at' => now()]);
            return 'Vencimiento atendido.';
        }, 3);

        return to_route('fixed.index')->with('status', $message);
    }

    public function destroy(Request $request, int $expense): RedirectResponse
    {
        $request->user()->fixedExpenses()->findOrFail($expense)->delete();

        return to_route('fixed.index')->with('status', 'Gasto fijo eliminado de la agenda.');
    }

    private function details(Request $request, ?FixedExpense $previous = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:90'],
            'amount' => Money::rules(),
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
            'frequency' => ['required', 'in:monthly,once'],
            'remind_days' => ['required', 'integer', 'between:0,30'],
        ]);

        $due = Carbon::createFromFormat('!Y-m-d', $data['due_on']);

        return [
            'name' => $data['name'],
            'amount_cents' => Money::cents($data['amount']),
            'due_on' => $data['due_on'],
            'monthly_day' => $data['frequency'] === 'monthly'
                ? ($previous && $previous->due_on->toDateString() === $data['due_on'] ? ($previous->monthly_day ?? $due->day) : $due->day)
                : null,
            'remind_days' => $data['remind_days'],
        ];
    }
}
