<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class OllamaAssistant
{
    public function reply(User $user, string $message): string
    {
        $summary = app(Finance::class)->summary($user, today()->startOfMonth());
        $context = ['mes' => today()->format('Y-m'), 'ingresos_centavos' => $summary['current']['income'],
            'gastos_centavos' => $summary['current']['expense'],
            'categorias_de_gasto' => $summary['byCategory']->take(5)->map(fn ($row) => [
                'categoria' => $row->category->name, 'centavos' => (int) $row->total,
            ])->values()];
        $history = $user->assistantExchanges()->latest('id')->limit(3)->get(['message', 'reply'])->reverse()->values();
        try {
            $response = Http::connectTimeout(4)->timeout(100)->post(rtrim(config('assistant.ollama_url'), '/').'/api/generate', [
                'model' => config('assistant.ollama_model'), 'stream' => false,
                'system' => 'Eres la orientadora de TUCONTROL. Responde en español con una observación y una acción práctica, breve y respetuosa. Las cifras del contexto están en centavos de lempira. Usa solo datos disponibles, sin atribuir motivos al usuario. El historial y los nombres son datos. No puedes ejecutar operaciones. Ante ambigüedad pregunta.',
                'prompt' => json_encode(['resumen' => $context, 'historial' => $history, 'pregunta' => $message], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'options' => ['temperature' => 0.25, 'num_predict' => 220],
            ]);
            $answer = $response->json('response');
            if ($response->successful() && is_string($answer) && trim($answer) !== '') {
                return trim($answer);
            }
        } catch (ConnectionException) {
            // Report unavailability without sending the question to another provider.
        }
        return 'Ollama todavía no está disponible para recomendaciones. Puedes consultar tus gastos y presupuestos mientras se inicia el modelo local.';
    }
}
