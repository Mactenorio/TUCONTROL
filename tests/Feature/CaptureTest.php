<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CaptureTest extends TestCase
{
    use RefreshDatabase;

    public function test_spoken_query_skips_second_model_and_unclear_payment_needs_review(): void
    {
        config(['voice.local' => true, 'voice.whisper' => true, 'voice.preview_url' => 'http://voice-preview:8080/preview']);
        Http::fake([
            'http://voice-preview:8080/*' => Http::sequence()
                ->push(['transcript' => 'cuánto gaste ayer', 'review' => true])
                ->push(['transcript' => 'ayer padre trescientos en la barbería', 'review' => true]),
            'http://speech:8080/*' => Http::response(['text' => 'Ayer pa de 300 lempiras en la barbería.',
                'segments' => [['avg_logprob' => -0.3, 'no_speech_prob' => 0.1]]]),
        ]);
        $tone = new Process(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'sine=duration=1', '-f', 'webm', 'pipe:1']);
        try {
            $tone->mustRun();
        } catch (RuntimeException $e) {
            $this->markTestSkipped('Esta prueba de voz requiere ffmpeg.');
        }
        $audio = UploadedFile::fake()->createWithContent('consulta.webm', $tone->getOutput());
        $voice = app(\App\Services\VoiceTranscription::class);
        $this->assertSame(['transcript' => '¿cuánto gaste ayer?', 'review' => false], $voice->transcribe($audio));
        Http::assertSentCount(1);
        $this->assertTrue($voice->transcribe($audio)['review']);
        Http::assertSentCount(3);
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_audio_transcription_requires_permission_and_returns_only_a_draft_text(): void
    {
        config(['voice.local' => false]);
        Http::fake(['api.openai.com/v1/audio/transcriptions' => Http::response([
            'text' => 'Gasté 180 lempiras en gasolina ayer.',
        ])]);
        $headers = ['Accept' => 'application/json'];
        $fixture = UploadedFile::fake()->createWithContent(
            'dictado.webm',
            hex2bin('1a45dfa39f4286810142f7810142f2810442f381084282847765626d4287810242858102'),
        );
        $audio = new UploadedFile($fixture->getPathname(), 'dictado.webm', test: true);
        $invalid = UploadedFile::fake()->createWithContent('falso.webm', 'texto');
        $invalidAudio = new UploadedFile($invalid->getPathname(), 'falso.webm', test: true);
        $url = '/capturar/transcribir';
        $this->post($url, ['consent' => '1', 'audio' => $audio], $headers)->assertUnauthorized();
        $this->actingAs($this->member())->post($url, ['consent' => '1', 'audio' => $audio], $headers)
            ->assertServiceUnavailable();
        config(['voice.key' => 'fake-for-tests']);
        $this->get('/capturar')->assertOk()->assertSee('Grabar con IA');
        $this->post($url, ['audio' => $audio], $headers)->assertUnprocessable()->assertJsonValidationErrors('consent');
        $this->post($url, ['consent' => '1', 'audio' => $invalidAudio], $headers)
            ->assertUnprocessable()->assertJsonValidationErrors('audio');
        Http::assertNothingSent();

        $this->post($url, ['consent' => '1', 'audio' => $audio, 'balance' => 2500], $headers)
            ->assertOk()->assertJsonPath('transcript', 'Gasté 180 lempiras en gasolina ayer.');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) =>
            $request->url() === 'https://api.openai.com/v1/audio/transcriptions'
            && $request->isMultipart()
            && str_contains($request->body(), 'dictado.webm')
            && str_contains($request->body(), 'gpt-transcribe')
            && ! str_contains($request->body(), 'balance')
        );
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_voice_text_prepares_a_draft_and_only_the_review_form_saves_it(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15)->setTime(12, 0));
        $user = $this->member();
        $account = $user->accounts()->create(['name' => 'Banco de prueba', 'kind' => 'bank']);
        $category = $user->categories()->create(['name' => 'Transporte', 'type' => 'expense']);
        $this->get('/capturar')->assertRedirect('/entrar');

        $this->actingAs($user)->post('/capturar', [
            'kind' => 'voice', 'transcript' => 'Gasté ciento ochenta lempiras en gasolina ayer',
        ])->assertOk()->assertViewHas('draft', [
            'amount' => '180.00',
            'occurred_on' => '2026-03-14',
            'note' => 'Gasté ciento ochenta lempiras en gasolina ayer',
            'category_id' => $category->id,
        ]);
        $this->assertDatabaseCount('movements', 0);

        $this->post('/movimientos', [
            'from' => 'capture', 'type' => 'expense', 'amount' => '180.00', 'occurred_on' => '2026-03-14',
            'account_id' => $account->id, 'category_id' => $category->id, 'note' => 'Gasolina',
        ])->assertRedirect('/capturar');
        $this->assertDatabaseHas('movements', ['user_id' => $user->id, 'amount_cents' => 18000]);
    }

    public function test_ambiguous_voice_amount_and_wrong_file_type_do_not_create_expenses(): void
    {
        $this->actingAs($this->member())->post('/capturar', [
            'kind' => 'voice', 'transcript' => 'Gasté 180 lempiras en gasolina y 100 en comida',
        ])->assertOk()->assertViewHas('draft', fn ($draft) => $draft['amount'] === null);

        $this->post('/capturar', [
            'kind' => 'receipt', 'receipt' => UploadedFile::fake()->createWithContent('texto.txt', 'total 20.00'),
        ])->assertSessionHasErrors('receipt');
        $this->assertDatabaseCount('movements', 0);
    }

    public function test_ocr_reads_a_real_pdf_and_prefers_the_total_over_subtotal(): void
    {
        foreach ([['tesseract', '--version'], ['pdftoppm', '-v']] as $command) {
            try {
                $process = new Process($command, timeout: 5);
                $process->run();
            } catch (RuntimeException) {
                $this->markTestSkipped('Instala las herramientas OCR o ejecuta las pruebas con Docker.');
            }
            if (! $process->isSuccessful()) {
                $this->markTestSkipped('Instala las herramientas OCR o ejecuta las pruebas con Docker.');
            }
        }

        $this->travelTo(now()->setDate(2026, 3, 15)->setTime(12, 0));
        $pdf = UploadedFile::fake()->createWithContent('factura.pdf', $this->receiptPdf());
        $this->actingAs($this->member())->post('/capturar', ['kind' => 'receipt', 'receipt' => $pdf])
            ->assertOk()->assertViewHas('captureError', null)
            ->assertViewHas('draft', fn ($draft) => $draft['amount'] === '1245.50' && $draft['occurred_on'] === '2026-03-01')
            ->assertSee('Ver texto leído de la factura');
        $this->assertDatabaseCount('movements', 0);
    }

    private function member(): User
    {
        return User::create([
            'name' => 'Ana',
            'email' => 'ana@example.test',
            'password' => 'fixture-password',
        ]);
    }

    private function receiptPdf(): string
    {
        $text = 'BT /F1 26 Tf 45 270 Td (COMERCIO DE PRUEBA) Tj 0 -48 Td (FECHA: 01/03/2026) Tj '
            .'0 -48 Td (SUBTOTAL: L 1,100.00) Tj 0 -48 Td (TOTAL A PAGAR: L 1,245.50) Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 500 340] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($text)." >>\nstream\n".$text."\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $index = [];
        foreach ($objects as $i => $object) {
            $index[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($index as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
