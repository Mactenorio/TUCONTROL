<?php

namespace App\Http\Controllers;

use App\Models\Budget;
use App\Services\Finance;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController
{
    public function accounts(Request $request, Finance $finance): View
    {
        return view('accounts', ['accounts' => $finance->accounts($request->user())->where('kind', '!=', 'card')]);
    }

    public function cards(Request $request, Finance $finance): View
    {
        return view('cards', ['cards' => $finance->accounts($request->user())->where('kind', 'card')]);
    }

    public function budgets(Request $request, Finance $finance): View
    {
        $user = $request->user();
        $month = $this->month($request);
        return view('budgets', [
            'month' => $month,
            'categories' => $user->categories()->where('type', 'expense')->orderBy('name')->get(),
            'budgets' => $finance->budgets($user, $month),
        ]);
    }

    public function saveBudget(Request $request): RedirectResponse
    {
        $user = $request->user();
        $month = $this->month($request);
        $data = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $user->id)->where('type', 'expense')],
            'limit' => Money::rules(),
        ]);

        Budget::upsert([[
            'user_id' => $user->id,
            'category_id' => $data['category_id'],
            'month' => $month->toDateString(),
            'limit_cents' => Money::cents($data['limit']),
        ]], ['user_id', 'month', 'category_id'], ['limit_cents']);

        return to_route('budgets.index', ['month' => $month->format('Y-m')])->with('status', 'Presupuesto guardado.');
    }

    public function deleteBudget(Request $request, int $budget): RedirectResponse
    {
        $item = $request->user()->budgets()->findOrFail($budget);
        $month = $item->month->format('Y-m');
        $item->delete();
        return to_route('budgets.index', ['month' => $month])->with('status', 'Presupuesto eliminado.');
    }

    public function category(Request $request): RedirectResponse
    {
        $user = $request->user();
        $type = $request->input('type');
        $data = $request->validate([
            'type' => ['required', Rule::in(['income', 'expense'])],
            'name' => ['required', 'string', 'max:70', Rule::unique('categories')->where('user_id', $user->id)
                ->where('type', in_array($type, ['income', 'expense'], true) ? $type : '')],
        ]);
        $user->categories()->create($data);
        return back()->with('status', 'Categoría creada.');
    }

    public function savingsGoal(Request $request): RedirectResponse
    {
        $data = $request->validate(['goal' => Money::rules(true)]);
        $request->user()->forceFill(['monthly_savings_cents' => Money::cents($data['goal'] ?? null)])->save();

        return to_route('dashboard')->with('status', 'Meta mensual de ahorro actualizada.');
    }

    public function threshold(Request $request): RedirectResponse
    {
        $data = $request->validate(['threshold' => Money::rules()]);
        $request->user()->forceFill(['large_expense_cents' => Money::cents($data['threshold'])])->save();
        return back()->with('status', 'Umbral de alerta actualizado.');
    }

    public function report(Request $request, Finance $finance): View
    {
        $user = $request->user();
        $month = $this->month($request);
        $accountId = $this->accountId($request);

        return view('reports', [
            'month' => $month,
            'accountId' => $accountId,
            'accounts' => $user->accounts()->orderBy('name')->get(),
            'summary' => $finance->summary($user, $month, $accountId),
        ]);
    }

    public function csv(Request $request, Finance $finance): StreamedResponse
    {
        $month = $this->month($request);
        $accountId = $this->accountId($request);
        $query = $finance->during($request->user()->movements(), $month)
            ->when($accountId, fn ($query) => $query->where('account_id', $accountId))
            ->with(['account', 'category'])->orderBy('occurred_on')->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Fecha', 'Tipo', 'Cuenta', 'Categoría', 'Monto (HNL)', 'Nota'], ',', '"', '');
            foreach ($query->lazy(300) as $row) {
                fputcsv($stream, [
                    $row->occurred_on->format('Y-m-d'),
                    $row->type === 'income' ? 'Ingreso' : 'Gasto',
                    $this->csvText($row->account->name),
                    $this->csvText($row->category->name),
                    Money::decimal($row->amount_cents),
                    $this->csvText($row->note ?? ''),
                ], ',', '"', '');
            }
            fclose($stream);
        }, 'tucontrol-'.$month->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function month(Request $request): Carbon
    {
        $value = $request->validate(['month' => ['nullable', 'date_format:Y-m', 'regex:/^[1-9]\d{3}-\d{2}$/']])['month'] ?? null;
        return $value ? Carbon::createFromFormat('!Y-m', $value) : today()->startOfMonth();
    }

    private function accountId(Request $request): ?int
    {
        $value = $request->validate(['account_id' => ['nullable', 'integer',
            Rule::exists('accounts', 'id')->where('user_id', $request->user()->id),
        ]])['account_id'] ?? null;
        return $value === null ? null : (int) $value;
    }

    private function csvText(string $text): string
    {
        return preg_match('/^(?:[\x00-\x20]*[=+@-]|[\t\r\n])/u', $text) ? "'".$text : $text;
    }
}
