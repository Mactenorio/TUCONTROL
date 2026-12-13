<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class VoiceTranscription
{
    public const VOICE_MIME_TYPES = [
        'audio/webm' => 'webm', 'video/webm' => 'webm',
        'audio/mp4' => 'mp4', 'video/mp4' => 'mp4', 'audio/x-m4a' => 'mp4',
        'audio/ogg' => 'ogg', 'application/ogg' => 'ogg',
    ];

    public function enabled(): bool
    {
        return config('voice.local') || filled(config('voice.key'));
    }

    public function transcribe(UploadedFile $audio): array
    {
        if (config('voice.local')) {
            if (config('voice.whisper')) {
                $preview = config('voice.preview_url') ? $this->pooledPreview($audio) : null;
                if ($preview) {
                    $heard = \Illuminate\Support\Str::ascii(mb_strtolower(trim($preview['transcript'])));
                    if (preg_match('/^cuanto (?:gaste|he gastado|recibi|cobre) (?:ayer|hoy|anteayer|este mes|el mes pasado)$/D', $heard)) {
                        return ['transcript' => '¿'.trim($preview['transcript']).'?', 'review' => false];
                    }
                }
                $result = $this->whisper($audio);
                if ($result && $preview && $preview['review']) {
                    $heard = \Illuminate\Support\Str::ascii(mb_strtolower($result['transcript']));
                    if (preg_match('/\d/', $heard) && str_word_count($heard) > 3
                        && !preg_match('/\b(?:gaste|pague|compre|recibi|cobre|costo|costaron|pagaron|depositaron|transferi|fueron)\b/', $heard)) {
                        $result['review'] = true;
                    }
                }
                if ($result !== null) {
                    return $result;
                }
            }
            return $this->localPreview($audio);
        }

        return $this->external($audio);
    }

    public function localPreview(UploadedFile $audio): array
    {
        $preview = $this->pooledPreview($audio);
        if ($preview !== null) {
            return $preview;
        }
        return $this->standalonePreview($audio);
    }

    private function pooledPreview(UploadedFile $audio): ?array
    {
        if ($url = config('voice.preview_url')) {
            try {
                $response = Http::connectTimeout(1)->timeout(6)->withBody($audio->getContent(), 'application/octet-stream')->post($url);
                if ($response->successful() && is_string($response->json('transcript'))) {
                    return ['transcript' => mb_substr($response->json('transcript'), 0, 500), 'review' => (bool) $response->json('review', true)];
                }
            } catch (ConnectionException) {
                // Standalone installations can use the bundled recognizer directly.
            }
        }
        return null;
    }

    private function standalonePreview(UploadedFile $audio): array
    {
        $process = new Process(['/opt/voice/bin/python', base_path('scripts/transcribe.py')]);
        $process->setTimeout(35)->setInput($audio->getContent())->run();
        abort_unless($process->isSuccessful(), 422, 'No se pudo leer el audio. Graba otra vez.');
        $result = json_decode($process->getOutput(), true);
        abort_unless(is_array($result) && is_string($result['transcript'] ?? null), 502, 'No se pudo interpretar la grabación.');
        return ['transcript' => mb_substr(trim($result['transcript']), 0, 500), 'review' => $result['review'] ?? true];
    }

    private function external(UploadedFile $audio): array
    {
        $mime = $audio->getMimeType();
        try {
            $response = $this->client()->timeout(30)
                ->attach('file', $audio->getContent(), 'dictado.'.self::VOICE_MIME_TYPES[$mime], ['Content-Type' => $mime])
                ->post('https://api.openai.com/v1/audio/transcriptions', [
                    'model' => 'gpt-transcribe',
                    'language' => 'es',
                    'prompt' => 'Finanzas personales en Honduras. Lempiras, efectivo, tarjeta, transferencia, gasolina, almuerzo, supermercado, recarga, salario, quincena.',
                ]);
        } catch (ConnectionException) {
            abort(502, 'TUCONTROL no pudo conectarse con OpenAI. Intenta de nuevo o escribe el gasto.');
        }

        $this->checkProvider($response);
        $text = $response->json('text');

        return ['transcript' => is_string($text) ? mb_substr(trim($text), 0, 500) : '', 'review' => false];
    }

    private function whisper(UploadedFile $audio): ?array
    {
        $convert = new Process(['ffmpeg', '-v', 'error', '-protocol_whitelist', 'pipe',
            '-format_whitelist', 'matroska,webm,mov,m4a,mp4,ogg', '-i', 'pipe:0', '-t', '25',
            '-vn', '-ac', '1', '-ar', '16000', '-af', 'silenceremove=start_periods=1:start_duration=0.1:start_threshold=-48dB',
            '-f', 'wav', 'pipe:1']);
        $convert->setTimeout(15)->setInput($audio->getContent())->run();
        abort_unless($convert->isSuccessful(), 422, 'No se pudo leer la grabación.');
        $wav = $convert->getOutput();
        if (strlen($wav) < 6500) {
            return ['transcript' => '', 'review' => true];
        }
        try {
            $response = Http::connectTimeout(2)->timeout(45)->attach('file', $wav, 'voz.wav')
                ->post('http://speech:8080/inference', [
                    'language' => 'es',
                    'response_format' => 'verbose_json',
                    'temperature' => '0',
                    'prompt' => 'Finanzas personales en Honduras. Gasté, pagué, compré, recibí, cobré. Lempiras, efectivo, tarjeta, transferencia, barbería, gasolina, almuerzo, supermercado, pulpería, recarga, internet, salario, quincena, BAC, Atlántida, Ficohsa, Occidente, Banpaís.',
                ]);
        } catch (ConnectionException) {
            return null;
        }
        if (!$response->successful() || !is_string($response->json('text'))) {
            return null;
        }
        $segments = collect($response->json('segments') ?? []);
        $review = $segments->isEmpty() || $segments->contains(fn ($s) =>
            ($s['avg_logprob'] ?? -1) < -0.85 || ($s['no_speech_prob'] ?? 0) > 0.60);
        return ['transcript' => mb_substr(trim($response->json('text')), 0, 500), 'review' => $review];
    }

    private function client(): PendingRequest
    {
        return Http::withToken(config('voice.key'))->acceptJson()->withoutRedirecting()->connectTimeout(5);
    }

    private function checkProvider(Response $response): void
    {
        abort_unless($response->successful(), 502, match ($response->status()) {
            401, 403 => 'OpenAI rechazó el acceso. Revisa la clave y los permisos del proyecto.',
            404 => 'El proyecto de OpenAI no tiene disponible el modelo solicitado.',
            429 => 'OpenAI alcanzó un límite. Revisa el saldo y los límites del proyecto.',
            default => 'OpenAI no pudo procesar la solicitud. Intenta más tarde.',
        });
    }
}