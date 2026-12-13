@extends('layout')
@section('title', 'Asistente financiero')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/assistant.css') }}">
    <script src="{{ asset('js/voice-lab.js') }}" defer></script>
    <script src="{{ asset('js/narration.js') }}" defer></script>
    <script src="{{ asset('js/capture.js') }}" defer></script>
@endpush
@section('shell-class', 'module-screen module-assistant')
@section('content')
<header class="page-heading module-heading">
    @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M4 13v-2m4 6V7m4 14V3m4 14V7m4 6v-2'])
    <p class="eyebrow">TUCONTROL</p>
    <h1>Asistente financiero</h1>
</header>
<div class="assistant-workspace">
<section class="panel assistant-thread" aria-label="Conversación">
    <div class="assistant-heading">
        <span class="assistant-wave" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        <div><h2>Conversación</h2><small>{{ $mode === 'openai' ? 'Conversación con OpenAI' : 'Tu conversación en TUCONTROL' }}</small></div>
    </div>
    <div id="chat-log" role="log" aria-label="Conversación">
        @if($history->isEmpty())
            <div class="assistant-welcome"><h3>¿Qué quieres revisar hoy?</h3><p>Prueba «¿Cuánto gasté ayer?» y continúa con «¿Y el mes pasado?».</p></div>
        @endif
        @php
            $activeTurns = $history->filter(fn ($turn) => $turn->id === $history->last()?->id || ($turn->status === 'pending' && $turn->created_at->gte(now()->subMinutes(15))));
            $olderTurns = $history->whereNotIn('id', $activeTurns->pluck('id'));
        @endphp
        @if($olderTurns->isNotEmpty())
            <details class="assistant-options"><summary>Ver conversación anterior ({{ $olderTurns->count() }})</summary>
                @foreach($olderTurns as $turn)
                    <article class="chat-exchange"><p class="chat-line chat-user"><strong>Tú</strong>{{ $turn->message }}</p>
                    <p class="chat-line"><strong>Asistente</strong>{{ $turn->reply }}</p></article>
                @endforeach
            </details>
        @endif
        @foreach($activeTurns as $entry)
            <article class="chat-exchange">
                <p class="chat-line chat-user"><strong>Tú</strong>{{ $entry->message }}</p>
                <p class="chat-line"><strong>Asistente</strong>{{ $entry->reply }}</p>
                @if($entry->status === 'pending' && $entry->created_at->gte(now()->subMinutes(15)))
                    <div class="chat-review" data-review-url="{{ route('assistant.review', $entry->id) }}">
                        <button class="btn btn-sm btn-primary" type="button" data-decision="confirm">Confirmar y guardar</button>
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-decision="cancel">Cancelar</button>
                    </div>
                @elseif($entry->status)
                    <p class="small text-body-secondary mb-0">{{ $entry->status === 'confirmed' ? 'Movimientos registrados' : 'Propuesta cancelada o vencida' }}</p>
                @endif
            </article>
        @endforeach
    </div>
    <section id="draft-preview" class="assistant-draft" @if(!$draftFields) hidden @endif aria-label="Borrador del movimiento">
        <strong>Borrador del movimiento</strong>
        <dl>@foreach(['Monto','Concepto','Cuenta','Fecha'] as $field)<div><dt>{{ $field }}</dt><dd data-field="{{ $field }}">{{ $draftFields[$field] ?? 'Por definir' }}</dd></div>@endforeach</dl>
    </section>
    <form id="chat-form" data-voice-form class="assistant-compose" action="{{ route('assistant.reply') }}" method="post">
        @csrf
        <div class="compose-box"><label class="compose-label" for="chat-message">Tu mensaje</label>
        <textarea data-transcript id="chat-message" name="message" rows="2" maxlength="1000" placeholder="Pregúntame por tus gastos o cuéntame qué pagaste…" required></textarea>
        <div class="assistant-actions">
            <button hidden type="button" data-conversation aria-pressed="false" class="btn btn-outline-primary">Conversar por voz</button>
            <button type="submit" class="btn btn-primary">Enviar</button>
        </div>
        </div>
        <details class="assistant-options voice-settings">
            <summary>Voz y opciones de dictado</summary>
        @if(config('voice.narration'))
            <div class="d-flex flex-wrap align-items-center gap-2" data-narration data-endpoint="{{ route('assistant.speak') }}" data-user="{{ auth()->id() }}">
                <label for="assistant-voice">Voz del asistente</label>
                <select id="assistant-voice" class="form-select form-select-sm w-auto">
                    <option value="1">Español · voz femenina</option>
                    <option value="0">Español · voz masculina</option>
                </select>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-preview>Escuchar muestra</button>
            </div>
        @endif

            @include('finance.dictation')
            <small id="dictation-help">Puedes revisar el texto usando el dictado de un solo mensaje.</small>
        </details>
        <p id="chat-status" role="status"></p>
        <p class="assistant-live" role="status" data-live-voice></p>
        @if($mode === 'openai')
            <small>OpenAI recibe tu mensaje, hasta seis intercambios recientes (pueden incluir importes) y tu catálogo de cuentas y categorías.</small>
        @endif
    </form>
</section>
<aside class="assistant-tools">
    <section class="panel">
        <h2>Consultas rápidas</h2>
        @foreach(['Gastos de ayer' => '¿Cuánto gasté ayer?', 'Pagos pendientes' => '¿Qué pagos pendientes tengo?', 'Gastos del mes' => '¿Cuánto gasté este mes?', 'Proyección de este mes' => 'Dame la proyección financiera de este mes', 'Revisar mi presupuesto' => '¿Cómo voy con mi presupuesto este mes?', 'Últimos movimientos' => 'Muéstrame mis últimos movimientos', 'Saldo en efectivo' => '¿Cuánto tengo en efectivo?'] as $label => $question)
            <button class="assistant-query" type="button" data-ask="{{ $question }}">{{ $label }} <span aria-hidden="true">↗</span></button>
        @endforeach
    </section>
    <section class="panel">
        @if(config('voice.local'))
        <details class="voice-lab" data-voice-lab data-final="{{ route('capture.transcribe') }}" data-partial="{{ route('capture.preview') }}">
            <summary>Probar mi micrófono</summary>
            <p>Lee la frase y detén la grabación. El audio se procesa en tu equipo. Esta prueba no crea movimientos.</p>
            <label>Cuenta para la prueba<select class="form-select" data-lab-account>@forelse($voiceAccounts as $name)<option>{{ $name }}</option>@empty<option>Efectivo</option>@endforelse</select></label>
            <strong data-lab-phrase></strong>
            <div><button type="button" class="btn btn-primary" data-lab-record>Grabar prueba</button>
            <button type="button" class="btn btn-outline-secondary" data-lab-next>Siguiente frase</button></div>
            <output data-lab-result aria-live="polite"></output>
        </details><hr>
        @endif
        <h2>Mis finanzas</h2>
        <a href="{{ route('movements.index') }}">Historial de movimientos →</a>
        <a href="{{ route('fixed.index') }}">Agenda de gastos fijos →</a>
    </section>
</aside>
</div>
@endsection