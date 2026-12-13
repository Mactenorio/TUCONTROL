<?php

namespace App\Support;

use Closure;

final class Money
{
    public static function rules(bool $zeroAllowed = false): array
    {
        return ['bail', $zeroAllowed ? 'nullable' : 'required', 'regex:/^\d{1,7}(?:[.,]\d{1,2})?$/D',
            function (string $attribute, mixed $value, Closure $fail) use ($zeroAllowed): void {
                if (! $zeroAllowed && self::cents($value) === 0) {
                    $fail('El monto debe ser mayor que cero.');
                }
            }];
    }

    public static function cents(string|int|null $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', str_replace(',', '.', (string) $amount), 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function display(int $cents): string
    {
        return 'L '.number_format($cents / 100, 2, '.', ',');
    }

    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
