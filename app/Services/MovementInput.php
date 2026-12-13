<?php

namespace App\Services;

use App\Models\Movement;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class MovementInput
{
    public static function validate(User $user, array $input, ?Movement $movement = null): array
    {
        $type = $input['type'] ?? null;
        $categoryType = in_array($type, ['income', 'expense'], true) ? $type : '';
        $accountRule = Rule::exists('accounts', 'id')->where('user_id', $user->id);
        $keepsIncomeAccount = $movement?->type === 'income'
            && in_array($input['account_id'] ?? null, [$movement->account_id, (string) $movement->account_id], true);
        if ($type === 'income' && ! $keepsIncomeAccount) {
            $accountRule->whereNot('kind', 'card');
        }

        $data = Validator::make($input, [
            'type' => ['required', 'string', Rule::in(['income', 'expense'])],
            'account_id' => ['bail', 'required', 'integer', $accountRule],
            'category_id' => ['bail', 'required', 'integer', Rule::exists('categories', 'id')->where('user_id', $user->id)->where('type', $categoryType)],
            'amount' => Money::rules(),
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:160'],
        ], ['account_id.exists' => 'Elige una cuenta propia. Los ingresos se registran en bancos o efectivo.'])->validate();

        $data['amount_cents'] = Money::cents($data['amount']);
        $data['note'] ??= null;
        unset($data['amount']);

        return $data;
    }
}
