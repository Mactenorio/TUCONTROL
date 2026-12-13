@extends('layout')
@section('title', 'Revisar pago de tarjeta')
@section('content')
@php
    use App\Support\Money;
    $debt = max(0, -$card->net_cents);
@endphp
<dialog open data-auto-dialog data-cancel-url="{{ $cancelUrl }}" class="finance-dialog payment-dialog" aria-labelledby="payment-review-title">
<header class="dialog-heading">
    <div>
    <p class="eyebrow">TARJETAS DE CRÉDITO</p>
    <h2 id="payment-review-title">Revisa el pago antes de guardarlo</h2>
    <p>{{ $source->name }} → {{ $card->name }} · {{ \Illuminate\Support\Carbon::parse($transfer['occurred_on'])->format('d/m/Y') }}</p>
    </div>
</header>
<div class="dialog-content">
    @if($balanceChanged)
        <p class="alert alert-warning">La deuda cambió mientras revisabas el pago. Comprueba estos importes y confirma de nuevo.</p>
    @endif
    <dl class="payment-amounts">
        <div><dt>Deuda registrada</dt><dd>{{ Money::display($debt) }}</dd></div>
        <div><dt>Pago que quieres registrar</dt><dd>{{ Money::display($transfer['amount_cents']) }}</dd></div>
        <div><dt>{{ $after > 0 ? 'Saldo a favor después del pago' : 'Deuda después del pago' }}</dt><dd>{{ Money::display(abs($after)) }}</dd></div>
    </dl>
    @if($after > 0)
        <p class="alert alert-warning">Estás pagando más que la deuda registrada. El excedente quedará como saldo a favor en TUCONTROL. Comprueba el monto en tu estado de cuenta antes de continuar.</p>
    @elseif($after < 0)
        <p class="alert alert-warning">Este abono deja deuda pendiente. Si no cubres el monto requerido para evitar intereses según tu estado de cuenta, el banco puede cobrar intereses. Revisa ese monto y la fecha límite con tu emisor.</p>
    @endif
    <div class="credit-actions">
        <form method="post" action="{{ route('transfers.confirm') }}">
            @csrf
            <input type="hidden" name="review" value="{{ $token }}">
            <button class="btn btn-primary">Sí, confirmar pago</button>
        </form>
        <a class="btn btn-outline-secondary" href="{{ $cancelUrl }}">Cancelar y revisar</a>
    </div>
</div>
</dialog>
@endsection
