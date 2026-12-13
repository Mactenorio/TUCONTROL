<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ExpenseDraft;
use App\Services\ReceiptOcr;
use App\Services\VoiceTranscription;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use RuntimeException;

class CaptureController
{
    public function index(Request $request): View
    {
        return $this->page($request->user());
    }

    public function preview(Request $request, VoiceTranscription $voice): JsonResponse
    {
        abort_unless(config('voice.local'), 404);
        $data = $request->validate([
            'consent' => ['required', 'accepted'],
            'audio' => ['required', 'file', 'max:4096', 'mimetypes:'.implode(',', array_keys(VoiceTranscription::VOICE_MIME_TYPES))],
        ]);
        return response()->json($voice->localPreview($data['audio']))->header('Cache-Control', 'no-store');
    }

    public function transcribe(Request $request, VoiceTranscription $voice): JsonResponse
    {
        abort_unless($voice->enabled(), 503, 'La transcripción con OpenAI todavía no está configurada.');
        $data = $request->validate([
            'consent' => ['required', 'accepted'],
            'audio' => ['required', 'file', 'max:4096', 'mimetypes:'.implode(',', array_keys(VoiceTranscription::VOICE_MIME_TYPES))],
        ], [
            'consent.accepted' => 'Acepta el envío de audio a OpenAI para transcribirlo.',
            'audio.mimetypes' => 'La grabación tiene un formato incompatible. Prueba el dictado del navegador.',
        ]);
        $result = $voice->transcribe($data['audio']);
        abort_if($result['transcript'] === '', 422, 'No se reconoció texto. Habla más cerca del micrófono y vuelve a intentarlo.');

        if ($request->boolean('practice') && config('voice.local')) {
            $normalized = app(\App\Services\MoneyNormalizer::class)->normalize($result['transcript']);
            $result['amount'] = app(\App\Services\ExpenseDraft::class)->voice($normalized, collect())['amount'];
        }
        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    public function prepare(Request $request, ReceiptOcr $ocr, ExpenseDraft $parser): View
    {
        $data = $request->validate([
            'kind' => ['required', 'in:receipt,voice'],
            'receipt' => ['exclude_unless:kind,receipt', 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:6144'],
            'transcript' => ['exclude_unless:kind,voice', 'required', 'string', 'max:500'],
        ]);
        $user = $request->user();
        $categories = $user->categories()->where('type', 'expense')->orderBy('name')->get();
        $error = null;
        $text = $data['transcript'] ?? '';

        if ($data['kind'] === 'receipt') {
            try {
                $text = $ocr->read($data['receipt']);
                if ($text === '') {
                    $error = 'No se encontró texto legible. Puedes completar el gasto abajo.';
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }

        $draft = $data['kind'] === 'receipt' ? $parser->receipt($text, $categories) : $parser->voice($text, $categories);

        return $this->page($user, $draft, $data['kind'], $text, $error);
    }

    private function page(User $user, ?array $draft = null, ?string $kind = null, string $text = '', ?string $captureError = null): View
    {
        return view('capture', compact('draft', 'kind', 'text', 'captureError') + [
            'voiceAiEnabled' => app(VoiceTranscription::class)->enabled(),
            'accounts' => $user->accounts()->orderBy('name')->get(),
            'categories' => $user->categories()->where('type', 'expense')->orderBy('name')->get(),
        ]);
    }
}
