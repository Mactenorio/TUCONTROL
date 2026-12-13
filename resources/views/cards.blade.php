@extends('layout')
@section('title', 'Tarjetas de crédito')
@section('shell-class', 'module-screen module-cards')
@section('content')
@php
    use App\Support\Money;
@endphp
<header class="page-heading module-heading">
    @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M3 5h18v14H3z M3 9h18 M6 15h4'])
    <p class="eyebrow">CRÉDITO</p><h1>Tarjetas de crédito</h1>
    <p>Consulta cuánto debes, tu saldo a favor y el crédito que te queda en cada tarjeta.</p>
</header>
<div class="finance-grid">
    <section class="panel finance-card">
        <header class="section-head"><h2>Mis tarjetas</h2></header>
        @forelse($cards as $card)
            @php
                $debt = max(0, -$card->net_cents);
                $usage = $card->credit_limit_cents ? 100 * $debt / $card->credit_limit_cents : 0;
            @endphp
            <article class="credit-card">
                <div class="section-head credit-face">
                    <div><span class="card-chip" aria-hidden="true"></span><h3>{{ $card->name }}</h3></div>
                    <div class="text-end"><small>Deuda registrada</small><strong class="d-block">{{ Money::display($debt) }}</strong></div>
                </div>
                @if($card->credit_limit_cents)
                    <progress max="100" value="{{ min(100, $usage) }}" aria-label="Uso de crédito de {{ $card->name }}" class="{{ $usage >= 100 ? 'meter-over' : ($usage >= 80 ? 'meter-near' : '') }}"></progress>
                    <div class="credit-figures"><span>Crédito utilizado<strong>{{ number_format($usage, 0) }} %</strong></span><span>Disponible<strong>{{ Money::display(max(0, $card->credit_limit_cents + $card->net_cents)) }}</strong></span><span>Límite<strong>{{ Money::display($card->credit_limit_cents) }}</strong></span></div>
                @else
                    <p class="mb-2 text-body-secondary">Configura el límite para ver el crédito disponible.</p>
                @endif
                @if($card->net_cents > 0)<p class="mb-2">Saldo a favor: {{ Money::display($card->net_cents) }}</p>@endif
                <div class="card-dates"><span>Corte <strong>{{ $card->next_closing?->format('d/m/Y') ?? 'Sin configurar' }}</strong></span><span>Pago <strong>{{ $card->next_due?->format('d/m/Y') ?? 'Sin configurar' }}</strong></span></div>
                <div class="credit-actions">
                    <a class="btn btn-primary" href="{{ route('cards.payment.form', $card) }}">Registrar pago</a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('reports.index', ['account_id' => $card->id]) }}">Analizar gastos</a>
                </div>
                <details class="mt-3">
                    <summary>Editar límite, deuda inicial y fechas</summary>
                    <form method="post" action="{{ route('cards.update', $card) }}" class="stack mt-3">
                        @csrf @method('PATCH')
                        <label class="form-label">Límite de crédito (L)<input class="form-control" name="credit_limit" inputmode="decimal" maxlength="10" value="{{ $card->credit_limit_cents ? Money::decimal($card->credit_limit_cents) : '' }}"></label>
                        <label class="form-label">Deuda inicial (L)<input name="opening" class="form-control" inputmode="decimal" maxlength="10" value="{{ Money::decimal($card->opening_cents) }}"></label>
                        <div class="form-pair">
                            <label class="form-label">Día de corte<input class="form-control" type="number" name="closing_day" min="1" max="31" value="{{ $card->closing_day }}"></label>
                            <label class="form-label">Día de pago<input class="form-control" type="number" name="due_day" min="1" max="31" value="{{ $card->due_day }}"></label>
                        </div>
                        <button class="btn btn-outline-primary">Actualizar tarjeta</button>
                    </form>
                </details>
            </article>
        @empty
            <p class="empty mb-0">Agrega una tarjeta para empezar a controlar el crédito.</p>
        @endforelse
    </section>
    <section class="panel finance-card entry-panel entry-credit" data-entry-panel>
        @include('finance.entry-heading', ['title' => 'Agregar tarjeta', 'caption' => 'Límite de crédito', 'amountField' => 'credit_limit', 'icon' => 'M3 5h18v14H3z M3 9h18 M6 15h4'])
        <form method="post" action="{{ route('accounts.store') }}" class="stack">
            @csrf
            <input type="hidden" name="from" value="cards"><input type="hidden" name="kind" value="card">
            <label class="form-label">Nombre<input class="form-control" name="name" maxlength="70" value="{{ old('name') }}" placeholder="Ej. Tarjeta principal" required></label>
            <div class="form-pair">
                <label class="form-label">Límite de crédito (L)<input class="form-control" name="credit_limit" inputmode="decimal" maxlength="10" value="{{ old('credit_limit') }}"></label>
                <label class="form-label">Deuda inicial (L)<input class="form-control" name="opening" inputmode="decimal" maxlength="10" placeholder="0.00" value="{{ old('opening') }}"></label>
            </div>
            <fieldset class="entry-group"><legend>Ciclo de facturación</legend>
            <div class="form-pair">
                <label class="form-label">Día de corte<input class="form-control" type="number" name="closing_day" min="1" max="31" value="{{ old('closing_day') }}"></label>
                <label class="form-label">Día de pago<input class="form-control" type="number" name="due_day" min="1" max="31" value="{{ old('due_day') }}"></label>
            </div>
            <small class="text-body-secondary">Usa el día de cada mes según el estado de cuenta. En meses más cortos se mostrará el último día.</small></fieldset>
            <button class="btn btn-primary">Guardar tarjeta</button>
        </form>
    </section>
</div>
@endsection
