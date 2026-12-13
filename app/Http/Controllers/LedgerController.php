<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Movement;
use App\Services\Finance;
use App\Services\MovementInput;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LedgerController
{
    public function dashboard(Request $request, Finance $finance): View
    {
        $user = $request->user();
        $month = today()->startOfMonth();
        $accounts = $finance->accounts($user);
        $budgets = $finance->budgets($user, $month);
        $summary = $finance->summary($user, $month);

        return view('dashboard', [
            'month' => $month,
            'summary' => $summary,
            'accounts' => $accounts,
            'budgets' => $budgets,
            'savings' => $finance->savings($user, $month, $accounts),
            'partialCards' => $finance->partialCards($user, $accounts),
            'alerts' => $finance->alerts($user, $month, $accounts, $budgets),
            'movements' => $user->movements()->with(['account', 'category'])->latest('occurred_on')->latest('id')->limit(5)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'account_id' => ['nullable', 'integer', Rule::exists('accounts', 'id')->where('user_id', $user->id)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('user_id', $user->id)->where('type', 'expense')],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'estado' => ['nullable', Rule::in(['activos', 'anulados'])],
        ]);
        $accountId = $filters['account_id'] ?? null;
        $annulled = ($filters['estado'] ?? null) === 'anulados';

        return view('movements', [
            'accounts' => $user->accounts()->orderBy('name')->get(),
            'categories' => $user->categories()->orderBy('name')->get(),
            'accountId' => $accountId,
            'annulled' => $annulled,
            'movements' => $user->movements()->with(['account', 'category'])
                ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('type', 'expense')->where('category_id', $id))
                ->when($filters['desde'] ?? null, fn ($q, $date) => $q->where('occurred_on', '>=', $date))
                ->when($filters['hasta'] ?? null, fn ($q, $date) => $q->where('occurred_on', '<=', $date))
                ->when($annulled, fn ($query) => $query->onlyTrashed())
                ->when($accountId, fn ($query) => $query->where('account_id', $accountId))
                ->latest('occurred_on')->latest('id')->simplePaginate(15)->withQueryString(),
            'transfers' => $user->transfers()->with(['source', 'destination'])
                ->when($accountId, fn ($query) => $query->where(function ($query) use ($accountId) {
                    $query->where('source_id', $accountId)->orWhere('destination_id', $accountId);
                }))
                ->latest('occurred_on')->latest('id')->simplePaginate(10, ['*'], 'transfers_page')->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->movementData($request);

        DB::transaction(function () use ($user, $data): void {
            $user->accounts()->lockForUpdate()->findOrFail($data['account_id']);
            $user->movements()->create($data);
        }, 3);

        $message = 'Movimiento registrado.';
        if ($data['type'] === 'expense' && $data['amount_cents'] >= $user->large_expense_cents) {
            $message .= ' Este gasto alcanza tu umbral de alerta.';
        }
        return to_route(match ($request->input('from')) {
            'movements' => 'movements.index',
            'capture' => 'capture.index',
            default => 'dashboard',
        })
            ->with('status', $message);
    }

    public function editMovement(Request $request, int $movement): View
    {
        $user = $request->user();

        return view('finance.edit-movement', [
            'movement' => $user->movements()->findOrFail($movement),
            'accounts' => $user->accounts()->orderBy('name')->get(),
            'categories' => $user->categories()->orderBy('name')->get(),
        ]);
    }

    public function updateMovement(Request $request, int $movement): RedirectResponse
    {
        $user = $request->user();
        $updated = DB::transaction(function () use ($user, $request, $movement): bool {
            $item = $user->movements()->lockForUpdate()->findOrFail($movement);
            $data = $this->movementData($request, $item);
            $user->accounts()->whereKey([$item->account_id, $data['account_id']])
                ->orderBy('id')->lockForUpdate()->get();

            $previous = $this->movementSnapshot($item);
            $item->fill($data);
            if (! $item->isDirty()) {
                return false;
            }

            $item->save();
            $item->changes()->create([
                'action' => 'edited',
                'previous' => $previous,
                'current' => $this->movementSnapshot($item->load(['account', 'category'])),
            ]);

            return true;
        }, 3);

        return to_route('movements.history', $movement)
            ->with('status', $updated ? 'Movimiento corregido.' : 'El movimiento sigue igual.');
    }

    public function movementHistory(Request $request, int $movement): View
    {
        $item = $request->user()->movements()->withTrashed()
            ->with(['account', 'category'])->findOrFail($movement);

        return view('finance.movement-history', [
            'movement' => $item,
            'changes' => $item->changes()->latest('id')->simplePaginate(10),
        ]);
    }

    public function annulMovement(Request $request, int $movement): RedirectResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $movement): void {
            $item = $user->movements()->lockForUpdate()->findOrFail($movement);
            $user->accounts()->lockForUpdate()->findOrFail($item->account_id);
            $item->delete();
            $item->changes()->create(['action' => 'annulled', 'previous' => $this->movementSnapshot($item)]);
        }, 3);

        return to_route('movements.history', $movement)->with('status', 'Movimiento anulado. Puedes recuperarlo desde el historial.');
    }

    public function restoreMovement(Request $request, int $movement): RedirectResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $movement): void {
            $item = $user->movements()->onlyTrashed()->lockForUpdate()->findOrFail($movement);
            $user->accounts()->lockForUpdate()->findOrFail($item->account_id);
            $item->restore();
            $item->changes()->create(['action' => 'restored', 'current' => $this->movementSnapshot($item)]);
        }, 3);

        return to_route('movements.history', $movement)->with('status', 'Movimiento recuperado.');
    }

    private function movementData(Request $request, ?Movement $movement = null): array
    {
        return MovementInput::validate($request->user(), $request->all(), $movement);
    }


    private function movementSnapshot(Movement $movement): array
    {
        return [
            'type' => $movement->type,
            'account' => $movement->account->name,
            'category' => $movement->category->name,
            'amount_cents' => $movement->amount_cents,
            'occurred_on' => $movement->occurred_on->toDateString(),
            'note' => $movement->note,
        ];
    }

    public function account(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:70', Rule::unique('accounts')->where('user_id', $user->id)],
            'kind' => ['required', Rule::in(array_keys(Account::KIND_LABELS))],
            'opening' => Money::rules(true),
            'credit_limit' => Money::rules(true),
            'closing_day' => ['nullable', 'integer', 'between:1,31'],
            'due_day' => ['nullable', 'integer', 'between:1,31'],
        ]);

        $card = $data['kind'] === 'card';
        $request->user()->accounts()->create([
            'name' => $data['name'],
            'kind' => $data['kind'],
            'opening_cents' => Money::cents($data['opening'] ?? null),
            'credit_limit_cents' => $card ? (Money::cents($data['credit_limit'] ?? null) ?: null) : null,
            'closing_day' => $card ? ($data['closing_day'] ?? null) : null,
            'due_day' => $card ? ($data['due_day'] ?? null) : null,
        ]);

        return to_route(match ($request->input('from')) {
            'cards' => 'cards.index',
            'accounts' => 'accounts.index',
            default => 'dashboard',
        })->with('status', 'Cuenta creada.');
    }

    public function updateOpening(Request $request, int $account): RedirectResponse
    {
        $item = $request->user()->accounts()->where('kind', '!=', 'card')->findOrFail($account);
        $data = $request->validate(['opening' => Money::rules(true)]);
        $item->update(['opening_cents' => Money::cents($data['opening'] ?? null)]);

        return to_route('accounts.index')->with('status', 'Saldo inicial actualizado.');
    }

    public function updateSavingsAccount(Request $request, int $account): RedirectResponse
    {
        $item = $request->user()->accounts()->where('kind', 'bank')->findOrFail($account);
        $data = $request->validate(['is_savings' => ['required', 'boolean']]);
        $item->update($data);

        return to_route('accounts.index')->with('status', 'Preferencia de ahorro actualizada.');
    }

    public function updateCard(Request $request, int $account): RedirectResponse
    {
        $card = $request->user()->accounts()->where('kind', 'card')->findOrFail($account);
        $data = $request->validate([
            'credit_limit' => Money::rules(true),
            'opening' => Money::rules(true),
            'closing_day' => ['nullable', 'integer', 'between:1,31'],
            'due_day' => ['nullable', 'integer', 'between:1,31'],
        ]);
        $card->update([
            'opening_cents' => array_key_exists('opening', $data) ? Money::cents($data['opening']) : $card->opening_cents,
            'credit_limit_cents' => Money::cents($data['credit_limit'] ?? null) ?: null,
            'closing_day' => $data['closing_day'] ?? null,
            'due_day' => $data['due_day'] ?? null,
        ]);
        return to_route('cards.index')->with('status', 'Datos de la tarjeta actualizados.');
    }

    public function theme(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::in(['light', 'dark'])]]);
        $request->user()->forceFill($data)->save();
        return back();
    }
}
