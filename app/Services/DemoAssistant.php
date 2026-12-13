<?php

namespace App\Services;

use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Str;

final class DemoAssistant
{
    public const EXAMPLE = "ingreso | 1500 | Efectivo | Salario | Pago de práctica\ngasto | 85,50 | Efectivo | Alimentación | Almuerzo";

    private function conversation(User $user, string $message): array
    {
        $key = 'assistant.dialog.'.$user->id;
        $text = Str::lower(Str::ascii(trim($message)));
        $state = session($key);
        if ($state && $state['expires'] < now()->timestamp) {
            session()->forget($key);
            $state = null;
        }

        if (preg_match('/^(?:cancelar|cancela|descarta|olvidalo|salir|mejor no|no lo guardes|empecemos de nuevo|reiniciar)(?:lo| el registro)?[.!]?$/', $text)) {
            session()->forget($key);
            return ['reply' => 'De acuerdo, descarté ese borrador. ¿Qué deseas registrar o consultar ahora?'];
        }
        if (preg_match('/\b(?:no|nunca)\s+(?:gaste|pague|recibi|compre|cobre)\b/', $text)) {
            session()->forget($key);
            return ['reply' => 'Entendido. ¿Quieres consultar tus registros o empezar otra anotación?'];
        }
        if (str_contains($text, '?') || preg_match('/^(?:cuanto|cuantos|cual|que transferencias|dime mi saldo)\b/', $text)) {
            return ['question' => $message];
        }

        $income = preg_match('/\b(recibi|cobre|me pagaron|me depositaron|me devolvieron|me reembolsaron|me acreditaron|vendi|me cayo el pago|me dieron|gane|me entro|tuve un ingreso|registrar un ingreso|anota un ingreso|apunta un ingreso)\b/', $text);
        $expense = preg_match('/\b(gaste|pague|compre|desembolse|tuve un gasto|hice un gasto|registrar un gasto|anota un gasto|apunta un gasto|puse gasolina|eche gasolina|cargue gasolina|me costo|me salio|se me fueron|me cobraron|me descontaron|me toco pagar|acabo de pagar|acabo de comprar)\b/', $text);

        if (!$state && !$income && !$expense) {
            $probe = app(ExpenseDraft::class)->voice($message, $user->categories()->get(), $user->accounts()->get());
            if ($probe['amount'] || $probe['note']) {
                session()->put($key, [
                    'row' => [
                        'type' => 'expense',
                        'amount' => $probe['amount'],
                        'occurred_on' => $probe['occurred_on'],
                        'category_id' => $probe['category_id'],
                        'account_id' => null,
                        'note' => $probe['note'],
                    ],
                    'awaiting_intent' => true,
                    'expires' => now()->addMinutes(15)->timestamp,
                ]);
                $detail = [];
                if ($probe['amount']) {
                    $detail[] = Money::display(Money::cents($probe['amount']));
                }
                if ($probe['note']) {
                    $detail[] = '«'.$probe['note'].'»';
                }
                return ['reply' => 'No estoy segura de cómo registrarlo. Entendí '.implode(' por ', $detail).'. ¿Fue un gasto o un ingreso?'];
            }

            if (preg_match('/^(hola|buenas|ayuda|buenos dias|buenas tardes|buenas noches)\b/', $text)) {
                return ['reply' => 'Hola. Dime qué gastaste o recibiste (por ejemplo: «Gasté 500 lempiras hoy en el supermercado»), o pregúntame por tus saldos y movimientos.'];
            }

            return ['reply' => 'No logré entender si deseas registrar un movimiento o hacer una consulta. ¿Me puedes decir si fue un gasto, un ingreso o qué dato quieres revisar?'];
        }

        if ($income && $expense) {
            return ['reply' => 'Escuché un ingreso y un gasto en la misma frase. ¿Cuál registramos primero? Dime solo ese movimiento y su monto.'];
        }

        if ($state && ($state['awaiting_intent'] ?? false)) {
            if (!$income && !$expense && !preg_match('/\b(gasto|egreso|ingreso|entrada)\b/', $text)) {
                return ['reply' => 'Por favor confírmame si ese movimiento fue un gasto o un ingreso, o escribe «cancelar».'];
            }
            $resolvedType = ($income || preg_match('/\b(ingreso|entrada)\b/', $text)) ? 'income' : 'expense';
            $state['row']['type'] = $resolvedType;
            unset($state['awaiting_intent']);
        }

        $type = $state['row']['type'] ?? ($income ? 'income' : 'expense');
        $accounts = $user->accounts()->when($type === 'income', fn ($query) => $query->where('kind', '!=', 'card'))->get();
        $categories = $user->categories()->where('type', $type)->get();
        $draftService = app(ExpenseDraft::class);
        $parsed = $draftService->voice($message, $categories, $accounts);

        $row = $state['row'] ?? [
            'type' => $type,
            'amount' => null,
            'occurred_on' => null,
            'category_id' => null,
            'account_id' => null,
            'note' => null,
        ];

        $uncertain = preg_match('/\b(?:no estoy segur[oa]|no recuerdo|no se si|tal vez|creo que|quizas|aproximadamente|mas o menos|espera)\b/', $text);
        $differentMethods = preg_match('/\befectivo\b/', $text) && preg_match('/\b(tarjeta|transferencia|credito|debito)\b/', $text);
        $differentDates = preg_match_all('/\b(hoy|ayer|anteayer|antier)\b/', $text, $days) && count(array_unique($days[0])) > 1;
        $alternativeAmounts = preg_match('/\b(?:\d+(?:[.,]\d+)?|[a-z]+cientos)\s+(?:lps\s+|lempiras\s+)?o\s+(?:\d|[a-z]+cientos)/', $text);

        if ($uncertain || $differentMethods || $differentDates || $alternativeAmounts) {
            if ($differentMethods || preg_match('/\b(cuenta|tarjeta|efectivo|transferencia)\b/', $text) && !$parsed['amount']) {
                $field = 'account_id';
                $prompt = '¿Con qué cuenta o tarjeta pagaste finalmente? '.$this->formatAccountsList($accounts).'.';
            } elseif ($differentDates || preg_match('/\b(fecha|dia)\b/', $text) && !$parsed['amount']) {
                $field = 'occurred_on';
                $prompt = '¿Qué día fue exactamente?';
            } elseif ($parsed['amount'] || $alternativeAmounts || preg_match('/\b(monto|cuanto|importe)\b/', $text)) {
                $field = 'amount';
                $prompt = '¿Cuál fue el importe exacto en lempiras?';
            } else {
                session()->put($key, ['row' => $row, 'needs_detail' => true, 'expires' => now()->addMinutes(15)->timestamp]);
                return ['reply' => '¿Qué dato quieres corregir: el importe, el concepto, la cuenta, la fecha o la categoría?'];
            }
            if ($field !== 'amount') $row['amount'] ??= $parsed['amount'];
            if (!$differentDates && $field !== 'occurred_on' && preg_match('/\b(hoy|ayer|anteayer|antier)\b/', $text)) {
                $row['occurred_on'] = $parsed['occurred_on'];
            }
            $row['category_id'] ??= $parsed['category_id'];
            if ($parsed['note']) {
                $row['note'] ??= $parsed['note'];
            }
            $row[$field] = null;
            session()->put($key, ['row' => $row, 'expires' => now()->addMinutes(15)->timestamp]);
            return ['reply' => $prompt];
        }

        if ($state['needs_detail'] ?? false) {
            $field = match (true) {
                preg_match('/importe|monto|cantidad/', $text) === 1 => 'amount',
                preg_match('/cuenta|tarjeta|efectivo/', $text) === 1 => 'account_id',
                preg_match('/fecha|dia/', $text) === 1 => 'occurred_on',
                str_contains($text, 'categoria') => 'category_id',
                str_contains($text, 'concepto') || str_contains($text, 'nota') => 'note',
                default => null,
            };
            if (!$field) return ['reply' => 'Dime primero qué quieres corregir: importe, concepto, cuenta, fecha o categoría.'];
            $row[$field] = null;
        }

        $correction = $state && preg_match('/\b(perdon|corrige|correccion|quise decir|en realidad|eran|me equivoque|mejor dicho|en vez de|cambia)\b/', $text);
        $explicitConceptChange = $state && preg_match('/\b(concepto|nota|descripcion|quise decir|en realidad era|cambia el concepto)\b/', $text);

        if ($correction && $parsed['amount'] !== null) {
            $row['amount'] = $parsed['amount'];
        } else {
            $row['amount'] ??= $parsed['amount'];
        }

        if (preg_match('/\b(hoy|ayer|anteayer|antier)\b|\d{1,4}[-\/]\d{1,2}[-\/]\d{1,4}/', $text)) {
            $row['occurred_on'] = preg_match('/\b(anteayer|antier)\b/', $text) ? today()->subDays(2)->toDateString() : $parsed['occurred_on'];
        } elseif (!$state) {
            $row['occurred_on'] ??= $parsed['occurred_on'];
        }

        // Blindaje del concepto: si ya existe en $row['note'], NO se borra ni se sobrescribe al responder la cuenta
        $needsConcept = empty($row['note']);
        if ($parsed['note'] !== null && ($needsConcept || $explicitConceptChange)) {
            $row['note'] = $parsed['note'];
            $needsConcept = false;
        } elseif ($needsConcept && !$parsed['amount'] && !preg_match('/^(?:efectivo|tarjeta|banco|ayer|hoy|credito|debito|transferencia)[.!]?$/', $text)) {
            $isAccountReply = $accounts->contains(fn ($a) => str_contains($text, Str::lower(Str::ascii($a->name))));
            if (!$isAccountReply) {
                $fallbackNote = Str::limit(Str::ucfirst(trim($message, " \t\n\r\0\x0B.!")), 160, '');
                if (mb_strlen($fallbackNote) >= 2) {
                    $row['note'] = $fallbackNote;
                    $needsConcept = false;
                }
            }
        }

        $row['category_id'] ??= $parsed['category_id'];

        if (!$row['category_id'] && !empty($row['note'])) {
            $row['category_id'] = $draftService->voice($row['note'], $categories, $accounts)['category_id'];
        }

        $kind = $state['kind'] ?? null;
        if (preg_match('/\b(transferencia|debito|deposito|banco|cuenta bancaria)\b/', $text)) {
            $kind = 'bank';
        } elseif (preg_match('/\b(tarjeta|credito)\b/', $text)) {
            $kind = 'card';
        } elseif (str_contains($text, 'efectivo')) {
            $kind = 'cash';
        }
        if ($state && $kind !== ($state['kind'] ?? null)) {
            $row['account_id'] = null;
        }
        if ($correction && $parsed['category_id']) {
            $row['category_id'] = $parsed['category_id'];
        }

        $options = $kind ? $accounts->where('kind', $kind) : $accounts;
        $matches = $options->filter(fn ($account) => preg_match('/\b'.preg_quote(Str::lower(Str::ascii($account->name)), '/').'\b/', $text));
        if ($matches->isEmpty()) {
            $tokens = array_diff(str_word_count($text, 1), ['con', 'una', 'por', 'banco', 'cuenta', 'tarjeta', 'credito', 'debito', 'use', 'fue', 'pague', 'en', 'el', 'la', 'mi', 'de', 'al', 'del']);
            $matches = $options->filter(function ($account) use ($tokens) {
                $words = str_word_count(Str::lower(Str::ascii($account->name)), 1);
                return collect(array_intersect($tokens, $words))->contains(fn ($word) => strlen($word) >= 3);
            });
        }
        if ($matches->count() > 1) {
            $row['account_id'] = null;
            if ($matches->pluck('kind')->unique()->count() === 1) $kind = $matches->first()->kind;
            $options = $matches;
        }
        if ($matches->count() === 1) {
            $row['account_id'] = $matches->first()->id;
        }
        if ($kind === 'cash' && $options->count() === 1 && str_contains($text, 'efectivo')) {
            $row['account_id'] = $options->first()->id;
        }

        $summaryPrefix = '';
        if ($row['amount'] && !empty($row['note']) && !$state) {
            $summaryPrefix = 'Entendí un '.($type === 'income' ? 'ingreso' : 'gasto').' de '
                .Money::display(Money::cents($row['amount'])).' por «'.$row['note'].'». ';
        }

        if ($accounts->isEmpty()) {
            $accountPrompt = 'No tienes cuentas ni tarjetas registradas aún. Agrega una en el módulo Cuentas para poder guardar movimientos.';
        } elseif ($kind && $options->isEmpty()) {
            $accountPrompt = 'No tienes una cuenta de ese tipo registrada. Tus opciones disponibles son: '.$this->formatAccountsList($accounts).'. ¿Cuál usamos?';
        } else {
            $listToShow = ($kind && $options->isNotEmpty()) ? $options : $accounts;
            $accountPrompt = $summaryPrefix.($type === 'expense'
                ? '¿A qué cuenta o tarjeta se le restará? Tienes: '
                : '¿En qué cuenta se acreditará el ingreso? Tienes: ')
                .$this->formatAccountsList($listToShow).'.';
        }

        $prompt = match (true) {
            !$row['amount'] => '¿De cuánto fue el movimiento en lempiras?',
            $needsConcept => 'Entendí un '.($type === 'income' ? 'ingreso' : 'gasto').' de '.Money::display(Money::cents($row['amount'])).'. '.($type === 'income' ? '¿Por qué recibiste ese dinero?' : '¿En qué lo gastaste?'),
            !$row['account_id'] => $accountPrompt,
            !$row['occurred_on'] => '¿Cuándo fue? Puedes decir hoy, ayer o la fecha completa.',
            !$row['category_id'] => '¿En qué categoría lo ponemos? Tienes '.$categories->pluck('name')->join(', ', ' y ').'.',
            default => null,
        };

        if ($prompt) {
            session()->put($key, ['row' => $row, 'kind' => $kind, 'needs_concept' => $needsConcept, 'expires' => now()->addMinutes(15)->timestamp]);
            return ['reply' => $prompt];
        }

        session()->forget($key);
        return ['movements' => [$row], 'concept_verified' => true];
    }

    private function formatAccountsList($accounts): string
    {
        return $accounts->map(function ($account) {
            $typeLabel = match ($account->kind) {
                'cash' => 'efectivo',
                'card' => 'tarjeta',
                'bank' => 'cuenta bancaria',
                default => $account->kind,
            };
            return $account->name.' ('.$typeLabel.')';
        })->join(', ', ' y ');
    }

    public function decide(User $user, string $message): array
    {
        if (! str_contains($message, '|')) {
            return $this->conversation($user, $message);
        }

        $accounts = $user->accounts()->pluck('id', 'name');
        $categories = $user->categories()->get()->groupBy('type');
        $movements = [];
        foreach (preg_split('/\R/u', $message, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            $fields = array_map('trim', explode('|', $line));
            abort_unless(count($fields) === 5, 422, 'Usa una línea por movimiento: tipo | monto | cuenta | categoría | nota.');
            [$kind, $amount, $account, $category, $note] = $fields;
            $type = match (Str::lower($kind)) {
                'ingreso' => 'income',
                'gasto', 'egreso' => 'expense',
                default => null,
            };
            abort_unless($type, 422, 'El tipo de cada línea debe ser ingreso o gasto.');
            $movements[] = [
                'type' => $type,
                'amount' => $amount,
                'account_id' => $accounts[$account] ?? null,
                'category_id' => $categories->get($type)?->firstWhere('name', $category)?->id,
                'occurred_on' => today()->toDateString(),
                'note' => $note ?: null,
            ];
        }

        return ['movements' => $movements, 'concept_verified' => true];
    }
}