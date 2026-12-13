@extends('layout')
@section('title', 'Registrar pago de tarjeta')

@section('content')
@php
    use App\Support\Money;
    $debt = max(0, -$card->net_cents);
@endphp
<header class="page-heading">
    <p class="eyebrow">TARJETAS DE CRÉDITO</p>
    <h1>Registrar pago</h1>
    <p>Anota un pago que ya hiciste para actualizar tus saldos en TUCONTROL.</p>
    <a class="btn btn-outline-secondary mt-3" href="{{ route('cards.index') }}">Volver a tarjetas</a>
</header>
<section class="panel finance-card">
    <header class="section-head">
        <h2>{{ $card->name }}</h2>
        <div class="text-end">
            <small class="text-body-secondary">Deuda registrada</small>
            <strong class="d-block">{{ Money::display($debt) }}</strong>
        </div>
    </header>
    @if($sources->isEmpty())
        <p>Agrega una cuenta de banco o efectivo para indicar de dónde salió el pago.</p>
        <a class="btn btn-primary" href="{{ route('accounts.index') }}">Ir a Bancos y efectivo</a>
    @else
        <form method="post" action="{{ route('cards.payment.store', $card) }}" class="stack">
            @csrf
            <label class="form-label">¿De dónde salió el pago?
                <select class="form-select" name="source_id" required>
                    <option value="">Selecciona una cuenta</option>
                    @foreach($sources as $source)
                        <option value="{{ $source->id }}" @selected(old('source_id') == $source->id)>{{ $source->name }} · {{ Money::display($source->net_cents) }}</option>
                    @endforeach
                </select>
            </label>
            <div class="form-pair">
                <label class="form-label">Monto pagado (L)<input name="amount" class="form-control" inputmode="decimal" maxlength="10" placeholder="0.00" value="{{ old('amount') }}" required></label>
                <label class="form-label">Fecha del pago<input name="occurred_on" class="form-control" type="date" max="{{ today()->toDateString() }}" value="{{ old('occurred_on', today()->toDateString()) }}" required></label>
            </div>
            <label class="form-label">Nota<input name="note" class="form-control" maxlength="160" placeholder="Opcional" value="{{ old('note') }}"></label>
            <button class="btn btn-primary">Continuar con el pago</button>
        </form>
    @endif
</section>
@endsection
