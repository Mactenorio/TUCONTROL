<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\User;
use App\Services\Finance;
use App\Support\Money;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TransferController
{
    public function store(Request $request, Finance $finance): RedirectResponse|View
    {
        return $this->saveTransfer($request, $finance);
    }

    public function paymentForm(Request $request, Finance $finance, int $account): View
    {
        $accounts = $finance->accounts($request->user());
        $card = $accounts->where('kind', 'card')->firstWhere('id', $account);
        abort_if($card === null, 404);

        return view('finance.card-payment', [
            'card' => $card,
            'sources' => $accounts->whereIn('kind', ['bank', 'cash']),
        ]);
    }

    public function storePayment(Request $request, Finance $finance, int $account): RedirectResponse|View
    {
        $request->user()->accounts()->where('kind', 'card')->findOrFail($account);
        $request->merge(['destination_id' => $account]);

        return $this->saveTransfer($request, $finance, fromCards: true);
    }

    private function saveTransfer(Request $request, Finance $finance, bool $fromCards = false): RedirectResponse|View
    {
        $user = $request->user();
        $data = $request->validate([
            'source_id' => ['required', 'integer', Rule::exists('accounts', 'id')->where('user_id', $user->id)->whereNot('kind', 'card')],
            'destination_id' => ['required', 'integer', 'different:source_id', Rule::exists('accounts', 'id')->where('user_id', $user->id)],
            'amount' => Money::rules(),
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:160'],
        ]);

        $data['amount_cents'] = Money::cents($data['amount']);
        unset($data['amount']);

        return $this->record($user, $data, $finance, fromCards: $fromCards);
    }

    public function confirm(Request $request, Finance $finance): RedirectResponse|View
    {
        $data = $request->validate(['review' => ['required', 'string', 'max:5000']]);

        try {
            $review = json_decode(Crypt::decryptString($data['review']), true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $review = null;
        }

        if (($review['user_id'] ?? null) !== $request->user()->id || $review['expires_at'] < now()->timestamp) {
            return to_route('movements.index')->withErrors(['review' => 'La revisión del pago venció o no es válida. Registra el pago de nuevo.']);
        }

        return $this->record($request->user(), $review['transfer'], $finance, $review, $review['from_cards'] ?? false);
    }

    private function record(User $user, array $data, Finance $finance, ?array $review = null, bool $fromCards = false): RedirectResponse|View
    {
        return DB::transaction(function () use ($user, $data, $finance, $review, $fromCards): RedirectResponse|View {
            $destination = $user->accounts()->lockForUpdate()->findOrFail($data['destination_id']);
            if ($destination->kind !== 'card') {
                $user->transfers()->create($data);
                return to_route('movements.index')->with('status', 'Transferencia registrada.');
            }

            $returnTo = $fromCards ? 'cards.index' : 'movements.index';
            if ($review && $user->transfers()->where('confirmation_id', $review['id'])->exists()) {
                return to_route($returnTo)->with('status', 'Este pago ya estaba registrado.');
            }

            $card = $finance->accounts($user)->firstWhere('id', $destination->id);
            $net = (int) $card->net_cents;
            $debt = max(0, -$net);
            $amount = $data['amount_cents'];
            $after = $net + $amount;
            $paymentKind = match ($amount <=> $debt) {
                -1 => 'partial',
                0 => 'full',
                1 => 'over',
            };

            $balanceChanged = $review !== null && $review['net'] !== $net;
            if ($balanceChanged || ($review === null && $paymentKind !== 'full')) {
                return $this->review($user, $data, $card, $after, $balanceChanged, $fromCards);
            }

            $user->transfers()->create($data + [
                'confirmation_id' => $review['id'] ?? null,
                'card_payment_kind' => $paymentKind,
            ]);
            $message = match ($paymentKind) {
                'partial' => 'Pago parcial registrado. Aún queda '.Money::display(-$after).' de deuda registrada.',
                'over' => 'Pago registrado. Tu saldo a favor es '.Money::display($after).'.',
                default => 'Pago registrado. La deuda registrada quedó en cero.',
            };

            return to_route($returnTo)->with('status', $message);
        }, 3);
    }

    private function review(User $user, array $transfer, Account $card, int $after, bool $balanceChanged, bool $fromCards): View
    {
        $source = $user->accounts()->findOrFail($transfer['source_id']);
        $token = Crypt::encryptString(json_encode([
            'user_id' => $user->id,
            'id' => (string) Str::uuid(),
            'expires_at' => now()->addMinutes(10)->timestamp,
            'net' => (int) $card->net_cents,
            'transfer' => $transfer,
            'from_cards' => $fromCards,
        ], JSON_THROW_ON_ERROR));
        $cancelUrl = $fromCards
            ? route('cards.payment.form', $card)
            : route('movements.index', ['account_id' => $card->id]).'#transferencia';

        return view('confirm-payment', compact('transfer', 'card', 'source', 'after', 'balanceChanged', 'token', 'cancelUrl'));
    }
}
