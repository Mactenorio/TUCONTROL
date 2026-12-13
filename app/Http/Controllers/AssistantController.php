<?php

namespace App\Http\Controllers;

use App\Models\AssistantExchange;
use App\Services\DemoAssistant;
use App\Services\FinancialAssistant;
use App\Services\MovementInput;
use App\Services\OpenAiAssistant;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssistantController
{
    public function speak(Request $request): \Illuminate\Http\Response
    {
        abort_unless(config('voice.narration'), 503, 'Las voces locales no están instaladas.');
        $data = $request->validate([
            'text' => ['required', 'string', 'max:2400'],
            'speaker' => ['required', 'integer', 'in:0,1'],
        ]);
        try {
            $audio = \Illuminate\Support\Facades\Http::connectTimeout(3)->timeout(55)->post('http://narration:5000/speak', [
                'text' => $data['text'], 'speaker' => (int) $data['speaker'],
            ]);
        } catch (\Illuminate\Http\Client\ConnectionException) {
            abort(503, 'La voz local aún no está disponible.');
        }
        abort_unless($audio->successful() && str_starts_with($audio->body(), 'RIFF'), 503, 'No se pudo generar la voz local.');
        return response($audio->body(), 200, ['Content-Type' => 'audio/wav', 'Cache-Control' => 'no-store']);
    }

    public function index(Request $request): View
    {
        return view('assistant', [
            'voiceAiEnabled' => app(\App\Services\VoiceTranscription::class)->enabled(),
            'mode' => config('assistant.mode'),
            'voiceAccounts' => $request->user()->accounts()->orderBy('name')->pluck('name'),
            'draftFields' => $this->draftFields($request->user(), null),
            'example' => DemoAssistant::EXAMPLE,
            'history' => $request->user()->assistantExchanges()->latest('id')->limit(30)->get()->reverse(),
        ]);
    }

    public function reply(Request $request, FinancialAssistant $assistant, DemoAssistant $demo, OpenAiAssistant $openAi): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        if ($request->input('kind') === 'voice' && !$request->has('message')) {
            $request->merge(['message' => $request->input('transcript')]);
        }
        $data = $request->validate(['message' => ['required', 'string', 'max:1000']]);
        $user = $request->user();
        $message = $data['message'];

        if (in_array(config('assistant.mode'), ['local', 'demo'], true)) {
            $this->reopenForCorrection($user, $message);
        }

        $clarification = app(\App\Services\MovementClarification::class);
        $normalized = app(\App\Services\MoneyNormalizer::class)->normalize($message);
        $intent = app(\App\Services\IntentClassifier::class)->classify($normalized);
        $aside = session('assistant.verify.'.$user->id.'.expires', 0) >= now()->timestamp
            && session('assistant.verify.'.$user->id.'.step') === 'concept'
            && in_array($intent, ['dashboard','advice','prediction','month_projection'], true)
            && preg_match('/^[¿?]|^(?:cu[aá]nto|qu[eé]|c[oó]mo|d[oó]nde|analiza|resume|por qu[eé])/iu', $message);

        $decision = $assistant->expenseFollowup($user, $message) ?? ($aside ? null : $clarification->respond($user, $message));

        if ($decision === null && preg_match('/\b\d+[.,]\d+\s+mil\b|\b\d+\s+mil\s+(?:[a-z]+cientos|cien|ciento|diez|veint\w*|treinta|cuarenta|cincuenta|sesenta|setenta|ochenta|noventa)\b/iu', $message)) {
            $decision = ['reply' => '¿Puedes repetir el movimiento con el importe completo en cifras y en lempiras?'];
        }
        if ($decision === null && !str_contains($message, '|')) {
            $decision = match ($intent) {
                'advice' => ['reply' => app(\App\Services\OllamaAssistant::class)->reply($user, $message)],
                'month_projection' => ['reply' => app(\App\Services\PredictionService::class)->monthProjection($user)],
                'prediction' => ['reply' => app(\App\Services\PredictionService::class)->reply($user)],
                'dashboard' => ['reply' => $assistant->reply($user, $normalized)],
                'savings' => preg_match('/(?:cu[aá]nto|mi meta|mi ahorro mensual)/iu', $message)
                    ? ['reply' => $assistant->savingsReport($user)] : null,
                default => null,
            };
            if ($decision === null && $intent === 'transfer' && preg_match('/^(?:yo )?(?:met[ií]|saqu[eé]|invert[ií])\b/iu', $message)) {
                $decision = $clarification->askDirection($user, $normalized);
            }
        }
        $decision ??= match (config('assistant.mode')) {
            'local' => app(\App\Services\ConversationalAssistant::class)->decide($user, $normalized),
            'demo' => $demo->decide($user, $normalized),
            'openai' => session()->has('assistant.dialog.'.$user->id) ? $demo->decide($user, $normalized) : $openAi->decide($user, $normalized),
            default => abort(503, 'El modo del asistente no está configurado correctamente.'),
        };

        foreach ($decision['movements'] ?? [] as $row) {
            if (is_string($row['note'] ?? null) && $clarification::foreign($row['note'])) {
                $decision = $clarification->respond($user, $row['note']);
                break;
            }
        }

        $draft = null;
        if (array_key_exists('movements', $decision)) {
            Validator::make($decision, [
                'movements' => ['required', 'array', 'list', 'min:1', 'max:10'],
                'movements.*' => ['required', 'array:type,amount,account_id,category_id,occurred_on,note'],
                'movements.*.amount' => ['required', 'string'],
            ])->validate();
            $lines = [];
            foreach ($decision['movements'] as $index => $row) {
                try {
                    $movement = MovementInput::validate($user, $row);
                } catch (ValidationException $exception) {
                    throw ValidationException::withMessages([
                        'movements' => 'Movimiento '.($index + 1).': '.$exception->validator->errors()->first(),
                    ]);
                }
                $draft[] = $movement;
                $type = $movement['type'] === 'income' ? 'Ingreso' : 'Gasto';
                $account = $user->accounts()->findOrFail($movement['account_id'])->name;
                $category = $user->categories()->findOrFail($movement['category_id'])->name;
                $amount = Money::display($movement['amount_cents']);
                $lines[] = "$type · $amount · $account · $category · {$movement['occurred_on']}".$this->note($movement['note']);
            }
            $explicitBatch = str_contains($message, '|') && in_array(config('assistant.mode'), ['local', 'demo'], true)
                && collect($decision['movements'])->every(fn ($row) => filled($row['note'] ?? null));
            $allHaveNote = collect($decision['movements'])->every(fn ($row) => filled($row['note'] ?? null));

            if (empty($decision['concept_verified']) && !$explicitBatch && !$allHaveNote) {
                $reply = $clarification->askConcept($user, $decision['movements'])['reply'];
                $draft = null;
            } else {
                $reply = "Moneda: lempiras (HNL). Revisa cada concepto y confirma para guardar:\n".implode("\n", $lines);
            }
        } elseif (isset($decision['reply'])) {
            $reply = $clarification::foreign($decision['reply']) && !$clarification::foreign($message)
                ? 'TUCONTROL lleva tus cuentas en lempiras (HNL). ¿Quieres consultar un importe o registrar un movimiento?'
                : $decision['reply'];
        } elseif (is_string($decision['question'] ?? null)) {
            $reply = $assistant->reply($user, $decision['question']);
        } else {
            $reply = 'No estoy segura de haber entendido. ¿Quieres registrar un gasto o ingreso, o consultar tus saldos y movimientos?';
        }

        if ($aside) {
            $reply .= "\n\nCuando quieras retomar el movimiento, dime el concepto para el registro.";
        }
        $exchange = $user->assistantExchanges()->create([
            'message' => $message, 'reply' => $reply, 'draft' => $draft, 'status' => $draft ? 'pending' : null,
        ]);

        if (config('assistant.mode') === 'openai') {
            $key = 'assistant.openai.recent.'.$user->id;
            $recent = session($key, []);
            $turns = ($recent['expires'] ?? 0) > now()->timestamp ? $recent['turns'] : [];
            $turns[] = ['user' => $message, 'assistant' => mb_substr($reply, 0, 1500), 'status_at_reply' => $exchange->status];
            session()->put($key, ['turns' => array_slice($turns, -6), 'expires' => now()->addMinutes(15)->timestamp]);
        }
        if (!$request->expectsJson()) {
            return to_route('assistant');
        }

        return response()->json([
            'reply' => $reply,
            'ledger_url' => $decision['ledger_url'] ?? null,
            'draft_fields' => $this->draftFields($user, $draft),
            'review_url' => $draft ? route('assistant.review', $exchange->id) : null,
        ])->header('Cache-Control', 'no-store');
    }

    private function draftFields(\App\Models\User $user, ?array $draft): ?array
    {
        $verify = session('assistant.verify.'.$user->id, []);
        $dialog = session('assistant.dialog.'.$user->id, []);
        $row = $draft[0] ?? null;
        $concept = $row['note'] ?? null;
        if (!$row && ($verify['expires'] ?? 0) >= now()->timestamp && ($verify['step'] ?? '') === 'concept') {
            $row = $verify['rows'][$verify['index']];
            $concept = $verify['suggestion'] ?? null;
        }
        if (!$row && ($dialog['expires'] ?? 0) >= now()->timestamp) $row = $dialog['row'] ?? null;
        if (!$row || count($draft ?? []) > 1) return null;
        $amount = $row['amount_cents'] ?? (filled($row['amount'] ?? null) ? Money::cents($row['amount']) : null);
        return ['Monto' => $amount !== null ? Money::display($amount) : null, 'Concepto' => $concept,
            'Cuenta' => $user->accounts()->whereKey($row['account_id'] ?? 0)->value('name'),
            'Fecha' => $row['occurred_on'] ?? null];
    }

    private function reopenForCorrection(\App\Models\User $user, string $message): void
    {
        $text = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii(trim($message)));
        if (!preg_match('/^(?:no\b|no estoy segur[oa]|no se si|espera\b|mejor no|no lo guardes|cancel[ae]|descarta|perdon\b|corrige|eran\b|me equivoque|en realidad|quise decir|cambia\b)/', $text)) {
            return;
        }
        DB::transaction(function () use ($user): void {
            $entry = $user->assistantExchanges()->latest('id')->lockForUpdate()->first();
            if ($entry?->status !== 'pending' || $entry->created_at->lt(now()->subMinutes(15))) {
                return;
            }
            $entry->update(['status' => 'cancelled']);
            if (count($entry->draft) === 1) {
                $row = $entry->draft[0];
                $row['amount'] = Money::decimal($row['amount_cents']);
                unset($row['amount_cents']);
                session()->put('assistant.dialog.'.$user->id, ['row' => $row, 'expires' => now()->addMinutes(15)->timestamp]);
            }
        });
    }

    public function review(Request $request, int $exchange): JsonResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:confirm,cancel']]);
        $user = $request->user();

        $status = DB::transaction(function () use ($data, $exchange, $user): string {
            /** @var AssistantExchange $entry */
            $entry = $user->assistantExchanges()->lockForUpdate()->findOrFail($exchange);
            abort_if($entry->status === null, 404);
            if ($entry->status !== 'pending') {
                return $entry->status;
            }
            if ($data['decision'] === 'cancel' || $entry->created_at->lt(now()->subMinutes(15))) {
                $entry->update(['status' => 'cancelled']);

                return 'cancelled';
            }

            if (\App\Services\MovementClarification::foreign($entry->message)
                || collect($entry->draft)->contains(fn ($row) => \App\Services\MovementClarification::foreign($row['note'] ?? ''))) {
                $entry->update(['status' => 'cancelled']);
                return 'cancelled';
            }
            $accountIds = array_column($entry->draft, 'account_id');
            $user->accounts()->whereKey($accountIds)->orderBy('id')->lockForUpdate()->get();
            foreach ($entry->draft as $row) {
                $row['amount'] = Money::decimal($row['amount_cents']);
                $user->movements()->create(MovementInput::validate($user, $row));
            }
            $entry->update(['status' => 'confirmed']);

            return 'confirmed';
        }, 3);

        return response()->json([
            'status' => $status,
            'reply' => $status === 'confirmed' ? 'Movimientos registrados.' : 'Propuesta cancelada o vencida.',
        ])->header('Cache-Control', 'no-store');
    }

    private function note(?string $note): string
    {
        return $note === null ? '' : " · $note";
    }
}