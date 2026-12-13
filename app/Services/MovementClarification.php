<?php

namespace App\Services;

use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Str;

final class MovementClarification
{
    public static function foreign(string $text): bool
    {
        $ascii = Str::ascii($text);
        if (preg_match('/[$€£¥]/u', $text) === 1) {
            return true;
        }
        return (bool) preg_match('/\b(?:usd|eur|gbp|mxn|dolar(?:es)?|euros?|libras?|quetzales?|cordobas?|pesos?\s+(?:mexicanos?|colombianos?|argentinos?|chilenos?))\b/i', $ascii);
    }

    public function askDirection(User $user, string $message): array
    {
        $amount = app(ExpenseDraft::class)->voice($message, collect())['amount'];
        if ($amount) {
            session()->put('assistant.verify.'.$user->id, ['step' => 'type', 'amount' => $amount, 'expires' => now()->addMinutes(15)->timestamp]);
        }
        return ['reply' => '¿Fue un ingreso, un gasto o un traslado entre tus cuentas?'.($amount ? ' Entendí '.Money::display(Money::cents($amount)).'.' : ' Dime también el importe en lempiras.')];
    }

    public function respond(User $user, string $message): ?array
    {
        $key = 'assistant.verify.'.$user->id;
        $text = Str::lower(Str::ascii(trim($message)));
        $state = session($key);
        if ($state && $state['expires'] < now()->timestamp) {
            session()->forget($key);
            $state = null;
        }
        if ($state && preg_match('/^(?:cancelar|cancela|descarta|mejor no|salir)[.!]?$/', $text)) {
            session()->forget($key);
            return ['reply' => 'Anotación descartada.'];
        }
        if (self::foreign($message)) {
            if (!$state && preg_match('/^[¿?]|^(?:que es|cuanto vale|explicame|como funciona)/', $text)) {
                return ['reply' => 'TUCONTROL lleva la contabilidad en lempiras (HNL). Para registrar una operación en otra moneda necesito el importe exacto que se cobró o recibió en lempiras.'];
            }
            $type = preg_match('/\b(ingreso|recibi|cobre|salario)\b/', $text) ? 'income'
                : (preg_match('/\b(gasto|gaste|pague|compre)\b/', $text) ? 'expense' : ($state['type'] ?? session('assistant.dialog.'.$user->id.'.row.type')));
            session()->forget(['assistant.dialog.'.$user->id, 'assistant.interpretation.'.$user->id, 'assistant.openai.clarification.'.$user->id]);
            session()->put($key, ['step' => 'currency', 'type' => $type, 'expires' => now()->addMinutes(15)->timestamp]);
            return ['reply' => '¿Qué importe exacto figura en lempiras (HNL)? Dime el monto junto con «lempiras». Si el dictado cambió la moneda, puedes corregirlo aquí.'];
        }
        if (!$state) return null;
        if ($state['step'] === 'currency') {
            $normalized = app(MoneyNormalizer::class)->normalize($message);
            $amount = app(ExpenseDraft::class)->voice($normalized, collect())['amount'];
            if (!$amount || preg_match('/\b(?:o|aproximadamente|quizas|creo|unos|tal vez)\b/', $text)) {
                return ['reply' => 'Para continuar necesito el importe exacto en lempiras. Por ejemplo, «cinco mil lempiras». También puedes cancelar.'];
            }
            session()->forget($key);
            $clean = $amount.' lempiras';
            if (!$state['type']) {
                session()->put($key, ['step' => 'type', 'amount' => $amount, 'expires' => now()->addMinutes(15)->timestamp]);
                return ['reply' => 'Entendí '.Money::display(Money::cents($amount)).'. ¿Fue un gasto o un ingreso?'];
            }
            return app(DemoAssistant::class)->decide($user, ($state['type'] === 'income' ? 'Recibí ' : 'Gasté ').$clean);
        }
        if ($state['step'] === 'type') {
            if (preg_match('/\b(traslado|transferencia|traspaso)\b/', $text)) {
                session()->forget($key);
                return ['reply' => 'Para trasladar dinero abre Transferencias y selecciona la cuenta de origen y la de destino.'];
            }
            if (!preg_match('/^(?:fue (?:un )?)?(gasto|ingreso)[.!]?$/', $text, $match)) {
                return ['reply' => '¿Fue un gasto o un ingreso?'];
            }
            session()->forget($key);
            return app(DemoAssistant::class)->decide($user, ($match[1] === 'ingreso' ? 'Recibí ' : 'Gasté ').$state['amount'].' lempiras');
        }
        $rows = $state['rows'];
        $index = $state['index'];
        if (preg_match('/^(?:perdon|corrige|eran\b|me equivoque|en realidad|quise decir)/', $text) && count($rows) === 1) {
            session()->forget($key);
            session()->put('assistant.dialog.'.$user->id, ['row' => $rows[$index], 'expires' => now()->addMinutes(15)->timestamp]);
            return app(DemoAssistant::class)->decide($user, $message);
        }
        $category = $user->categories()->findOrFail($rows[$index]['category_id']);
        if (!empty($state['suggestion']) && preg_match('/^(?:si|correcto|asi esta bien)[.!]?$/', $text)) {
            $rows[$index]['note'] = $state['suggestion'];
            return $this->askConcept($user, $rows, $index + 1);
        }
        if (str_contains($message, '?') || mb_strlen(trim($text, ' .!')) < 2 || mb_strlen($message) > 160
            || trim($text, ' .!') === Str::lower(Str::ascii($category->name))
            || preg_match('/^(?:si|claro|confirmar|confirmo|guardar|correcto|no|efectivo|hoy|ayer|ok|otros ingresos|otros gastos|\d+)\s*[.!]?$/', $text)) {
            return ['reply' => 'Necesito una descripción concreta de hasta 160 caracteres. ¿Por qué recibiste o pagaste ese dinero? Puedes decir «pago por reparar una bicicleta» o cancelar.'];
        }
        if (preg_match('/\b(?:gaste|recibi|pague|registre)\b.*\d/', $text) || preg_match('/^(?:perdon|corrige|me equivoque|eran |en realidad|no estoy segur)/', $text)) {
            session()->forget($key);
            return ['reply' => 'Descarté los datos pendientes. Dime de nuevo el movimiento con el importe correcto en lempiras.'];
        }
        $rows[$index]['note'] = Str::ucfirst(trim($message, " \t\n\r\0\x0B.!"));
        return $this->askConcept($user, $rows, $index + 1);
    }

    public function askConcept(User $user, array $rows, int $index = 0): array
    {
        $key = 'assistant.verify.'.$user->id;
        if (!isset($rows[$index])) {
            session()->forget($key);
            return ['movements' => $rows, 'concept_verified' => true];
        }
        $suggestion = app(ExpenseDraft::class)->extractConcept($rows[$index]['note'] ?? '', $user->accounts()->get());
        if ($suggestion !== null) {
            $rows[$index]['note'] = $suggestion;
            return $this->askConcept($user, $rows, $index + 1);
        }

        session()->put($key, ['step' => 'concept', 'rows' => $rows, 'index' => $index, 'suggestion' => null, 'expires' => now()->addMinutes(15)->timestamp]);
        $income = $rows[$index]['type'] === 'income';
        $amount = Money::display(Money::cents($rows[$index]['amount']));
        return ['reply' => ($income ? '¿Por qué recibiste ' : '¿Para qué pagaste ').$amount.'? Dime el concepto que quieres guardar.'.($income ? ' Por ejemplo, «venta de libros».' : ' Por ejemplo, «combustible para ir a clases».')];
    }
}