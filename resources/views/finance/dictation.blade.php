                @if($voiceAiEnabled)
                    <div data-ai-dictation hidden class="mb-2">
                        <label class="d-block mb-2"><input type="checkbox" class="form-check-input" data-audio-consent @checked(config('voice.local'))> {{ config('voice.local') ? 'Transcribir esta grabación en TUCONTROL' : 'Acepto enviar esta grabación a OpenAI para convertirla en texto.' }}</label>
                        <button type="button" class="btn btn-primary" data-record-url="{{ route('capture.transcribe') }}" @if(config('voice.local')) data-preview-url="{{ route('capture.preview') }}" @endif aria-describedby="dictation-help" disabled>Grabar con IA</button>
                    </div>
                @endif
                <button type="button" class="btn btn-outline-primary" data-dictate hidden aria-describedby="dictation-help">Dictar con el navegador</button>
                <p class="text-body-secondary mb-0 mt-2" role="status" data-dictation-status></p>

