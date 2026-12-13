@extends('layout')
@section('title', 'Capturar gastos')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/capture.css') }}">
    <script src="{{ asset('js/capture.js') }}" defer></script>
@endpush

@section('shell-class', 'module-screen module-capture')
@section('content')
<header class="page-heading module-heading">
    @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M6 2h12v20l-3-2-3 2-3-2-3 2z M9 7h6m-6 4h6m-6 4h3'])
    <p class="eyebrow">REGISTRO ASISTIDO</p>
    <h1>Capturar gastos</h1>
    <p>Sube una factura o dicta lo que gastaste. Revisa los datos y decide cuándo guardar.</p>
</header>
<div class="finance-grid capture-grid">
    <section class="panel finance-card">
        <header class="section-head">
            <div><p class="eyebrow">FACTURA</p><h2>Leer un comprobante</h2></div>
            @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M6 3h12v18l-3-2-3 2-3-2-3 2z M9 8h6 M9 12h6 M9 16h3'])
        </header>
        <p class="text-body-secondary">Sube una foto clara o un PDF. Buscaremos el total y la fecha en la primera página.</p>
        <form method="post" action="{{ route('capture.prepare') }}" enctype="multipart/form-data" class="stack" data-capture-form>
            @csrf
            <input type="hidden" name="kind" value="receipt">
            <div class="receipt-picker receipt-workspace">
            @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M12 16V3m-5 5 5-5 5 5 M3 15v5h18v-5'])
            <label class="form-label" for="receipt-file">Archivo de la factura</label>
            <input type="file" class="form-control" id="receipt-file" name="receipt" accept="image/jpeg,image/png,application/pdf" required aria-describedby="receipt-help">
            </div>
            <small id="receipt-help" class="text-body-secondary">JPG, PNG o PDF de hasta 6 MB. La lectura se hace en TUCONTROL y el archivo no queda guardado.</small>
            <button class="btn btn-primary">Leer factura</button>
            <p class="mb-0 text-body-secondary" role="status" data-capture-status></p>
        </form>
    </section>

    <section class="panel finance-card">
        <header class="section-head">
            <div><p class="eyebrow">VOZ</p><h2>Dictar un gasto</h2></div>
            @include('finance.today-icon', ['tone' => 'violet', 'path' => 'M9 6a3 3 0 0 1 6 0v5a3 3 0 0 1-6 0z M5 11a7 7 0 0 0 14 0 M12 18v4 M9 22h6'])
        </header>
        <p class="text-body-secondary">Por ejemplo, «Gasté 180 lempiras en gasolina ayer».</p>
        <form method="post" action="{{ route('capture.prepare') }}" class="stack" data-voice-form>
            @csrf
            <input type="hidden" name="kind" value="voice">
            <div>
@include('finance.dictation')
            </div>
            <label class="form-label transcript-box">Lo que gastaste
                <textarea name="transcript" class="form-control" rows="3" maxlength="500" required data-transcript placeholder="Escribe aquí o usa el micrófono">{{ old('transcript', $kind === 'voice' ? $text : '') }}</textarea>
            </label>
            <details class="capture-help"><summary>Ayuda con el micrófono</summary><small id="dictation-help" class="text-body-secondary">El micrófono se activa al pulsar el botón. Si usas el dictado del navegador, este puede enviar el audio a su servicio. También puedes escribir en el campo o usar el dictado de Windows con <kbd>Win</kbd> + <kbd>H</kbd>.</small></details>
            <button class="btn btn-primary" formaction="{{ route('assistant.reply') }}">Continuar con el asistente</button>
            <button class="btn btn-outline-secondary">Interpretar gasto</button>
        </form>
    </section>
</div>

@if($draft !== null || old('from') === 'capture')
    <section id="revisar" class="panel finance-card capture-review mt-3">
        <header class="section-head"><div><p class="eyebrow">PASO FINAL</p><h2>Revisa el gasto antes de guardarlo</h2></div><span class="soft-pill">Borrador</span></header>
        @if($captureError)<p class="alert alert-warning">{{ $captureError }}</p>@endif
        @if($draft !== null && ($draft['amount'] === null || $draft['occurred_on'] === null))
            <p class="text-body-secondary">Completa los campos que quedaron vacíos. Verifica que el monto esté en lempiras.</p>
        @endif
        @if($kind === 'receipt' && $text !== '')
            <details class="capture-text mb-3"><summary>Ver texto leído de la factura</summary><pre>{{ $text }}</pre></details>
        @endif
        <form method="post" action="{{ route('movements.store') }}" class="stack">
            @csrf
            <input type="hidden" name="from" value="capture">
            <input type="hidden" name="type" value="expense">
            <div class="form-pair">
                <label class="form-label">Monto (L)<input name="amount" class="form-control" inputmode="decimal" maxlength="10" value="{{ old('amount', $draft['amount'] ?? '') }}" placeholder="0.00" required></label>
                <label class="form-label">Fecha<input type="date" class="form-control" name="occurred_on" max="{{ today()->toDateString() }}" value="{{ old('occurred_on', $draft['occurred_on'] ?? '') }}" required></label>
            </div>
            <div class="form-pair">
                <label class="form-label">Cuenta o tarjeta<select class="form-select" name="account_id" required>
                    <option value="">Selecciona dónde pagaste</option>
                    @foreach($accounts as $account)<option value="{{ $account->id }}" @selected(old('account_id') == $account->id)>{{ $account->name }}</option>@endforeach
                </select></label>
                <label class="form-label">Categoría<select class="form-select" name="category_id" required>
                    <option value="">Selecciona una categoría</option>
                    @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $draft['category_id'] ?? null) == $category->id)>{{ $category->name }}</option>@endforeach
                </select></label>
            </div>
            <label class="form-label">Nota<input name="note" class="form-control" maxlength="160" value="{{ old('note', $draft['note'] ?? '') }}" placeholder="Opcional"></label>
            <button class="btn btn-primary">Confirmar y guardar gasto</button>
        </form>
    </section>
@endif
@endsection
