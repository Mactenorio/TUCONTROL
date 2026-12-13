<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class OpenAiAssistant
{
    public function decide(User $user, string $message): array
    {
        $key = config('assistant.key');
        $model = config('assistant.model');
        abort_unless($key && $model, 503, 'El modo OpenAI requiere una clave y un modelo configurados.');

        $catalog = [
            'today' => today()->toDateString(),
            'accounts' => $user->accounts()->get(['id', 'name', 'kind']),
            'categories' => $user->categories()->get(['id', 'name', 'type']),
        ];
        $movement = [
            'type' => ['type' => 'string', 'enum' => ['income', 'expense']],
            'amount' => ['type' => 'string', 'description' => 'Importe decimal en lempiras, sin símbolo'],
            'account_id' => ['type' => 'integer'],
            'category_id' => ['type' => 'integer'],
            'occurred_on' => ['type' => 'string', 'description' => 'Fecha AAAA-MM-DD'],
            'note' => ['type' => ['string', 'null'], 'description' => 'Concepto corto y limpio del movimiento, sin repetir el verbo ni el monto'],
        ];
        $contextKey = 'assistant.openai.clarification.'.$user->id;
        $turns = session($contextKey, []);
        $recent = session('assistant.openai.recent.'.$user->id, []);
        $history = ($recent['expires'] ?? 0) > now()->timestamp ? $recent['turns'] : [];
        $tools = [
            $this->tool('monthly_budgets', 'Consulta los presupuestos y lo disponible por categoría este mes.', [
                'period' => ['type' => 'string', 'enum' => ['current_month']],
            ]),
            $this->tool('recent_movements', 'Consulta los cinco movimientos más recientes.', [
                'type' => ['type' => 'string', 'enum' => ['all', 'income', 'expense']],
            ]),
            $this->tool('clarify', 'Pide un dato necesario para completar el movimiento.', [
                'field' => ['type' => 'string', 'enum' => ['amount', 'concept', 'date', 'account', 'category', 'type']],
            ]),
            $this->tool('prepare_movements', 'Prepara un lote de ingresos o gastos para revisión humana.', [
                'movements' => ['type' => 'array', 'items' => $this->schema($movement)],
            ]),
            $this->tool('query_ledger', 'Consulta gastos, ingresos, transferencias, efectivo o pagos pendientes de la agenda y tarjetas. Formula una pregunta en español con un solo indicador y un período explícito.', [
                'question' => ['type' => 'string'],
            ]),
        ];

        try {
            $response = Http::withToken($key)->acceptJson()->connectTimeout(5)->timeout(20)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'store' => false,
                    'parallel_tool_calls' => false,
                    'messages' => [
                        ['role' => 'system', 'content' => 'Eres la asistente conversacional de TUCONTROL en Honduras. Los registros están en lempiras (HNL). Si el usuario dice "pesos" sin aclarar otra moneda, interprétalo como lempiras (error común de dictado de voz). No conviertas importes. Contesta en español preguntas generales y conversa sobre ellas. Para consultas personales de saldos o movimientos usa únicamente las herramientas y nunca inventes operaciones. Para una solicitud explícita de registro de hasta 10 movimientos con importes claros, usa prepare_movements una vez con el lote completo. En note guarda únicamente el concepto limpio (ej. "Gasolina", "Almuerzo", "Pago de internet"), nunca repitas "Gasté 2000 lempiras". Si el usuario ya dijo el concepto en su mensaje, NO vuelvas a preguntarlo. Si el usuario no indicó concepto alguno (ej. solo dijo "Gasté 500 lempiras"), usa clarify con field="concept". Si no dice fecha, asume today. Si falta el medio de pago y hay varias cuentas, usa clarify con field="account" para preguntar si fue efectivo, transferencia bancaria o tarjeta. Elige categorías existentes compatibles. Interpreta la respuesta tomando en cuenta clarifications y recent_conversation. Nunca registres pagos, transferencias, ediciones ni anulaciones directamente; solo prepara con prepare_movements.'],
                        ['role' => 'user', 'content' => json_encode(['catalog' => $catalog, 'message' => $message, 'clarifications' => $turns, 'recent_conversation' => $history], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)],
                    ],
                    'tools' => $tools,
                ]);
        } catch (ConnectionException) {
            throw new HttpException(503, 'OpenAI no respondió. Intenta de nuevo en unos momentos.');
        }
        if ($response->status() === 429) {
            abort(503, 'OpenAI alcanzó el límite de uso. Revisa la cuota del proyecto o vuelve a intentar en unos momentos.');
        }
        abort_unless($response->successful(), 503, 'OpenAI rechazó la solicitud. Revisa el modelo, la clave y la disponibilidad del proveedor.');
        $calls = $response->json('choices.0.message.tool_calls') ?? [];
        if ($calls === []) {
            $answer = $response->json('choices.0.message.content');
            return is_string($answer) && trim($answer) !== '' ? ['reply' => $answer] : [];
        }

        abort_unless(is_array($calls) && count($calls) === 1, 502, 'OpenAI devolvió una operación inválida.');
        $call = $calls[0]['function'] ?? [];
        $arguments = json_decode((string) ($call['arguments'] ?? ''), true);
        abort_unless(is_array($arguments), 502, 'OpenAI devolvió datos inválidos.');

        if (($call['name'] ?? '') === 'clarify') {
            $prompt = match ($arguments['field'] ?? '') {
                'amount' => '¿De cuántos lempiras estamos hablando?',
                'concept' => '¿En qué concepto fue este movimiento?',
                'date' => '¿Qué día fue?',
                'type' => '¿Fue un gasto o un ingreso?',
                'category' => '¿En qué categoría quieres registrarlo?',
                'account' => '¿Qué cuenta usaste? Tienes '.$user->accounts()->pluck('name')->join(', ', ' y ').'.',
                default => throw new HttpException(502, 'El proveedor pidió un dato desconocido.'),
            };
            $turns[] = ['message' => $message, 'question' => $prompt];
            session()->put($contextKey, array_slice($turns, -6));
            return ['reply' => $prompt];
        }
        session()->forget($contextKey);
        return match ($call['name'] ?? '') {
            'monthly_budgets' => ['reply' => app(FinancialAssistant::class)->monthlyBudgets($user)],
            'recent_movements' => ['reply' => app(FinancialAssistant::class)->recentMovements($user, match ($arguments['type'] ?? '') {
                'all' => null, 'income' => 'income', 'expense' => 'expense',
                default => throw new HttpException(502, 'El proveedor indicó un tipo desconocido.'),
            })],
            'prepare_movements' => [
                'movements' => $arguments['movements'] ?? [],
                'concept_verified' => collect($arguments['movements'] ?? [])->every(fn ($m) => filled($m['note'] ?? null)),
            ],
            'query_ledger' => ['question' => $arguments['question'] ?? null],
            default => throw new HttpException(502, 'OpenAI devolvió una herramienta desconocida.'),
        };
    }

    private function tool(string $name, string $description, array $properties): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'strict' => true,
                'parameters' => $this->schema($properties),
            ],
        ];
    }

    private function schema(array $properties): array
    {
        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys($properties), 'additionalProperties' => false];
    }
}