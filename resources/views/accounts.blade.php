@extends('layout')
@section('title', 'Bancos y efectivo')
@section('shell-class', 'module-screen module-accounts')
@section('content')
@php
    use App\Support\Money;
@endphp
<header class="page-heading module-heading">
    @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M2 9l10-6 10 6H2z M5 11v7m5-7v7m4-7v7m5-7v7M3 21h18'])
    <p class="eyebrow">MIS CUENTAS</p><h1>Bancos y efectivo</h1>
    <p>Saldos calculados con tus movimientos. Marca las cuentas bancarias que usas para ahorrar.</p>
</header>
<div class="kpi-grid kpi-three">
    <section class="panel kpi"><span class="kpi-label">Total registrado</span><strong>{{ Money::display($accounts->sum('net_cents')) }}</strong></section>
    <section class="panel kpi"><span class="kpi-label">En bancos</span><strong>{{ Money::display($accounts->where('kind', 'bank')->sum('net_cents')) }}</strong></section>
    <section class="panel kpi"><span class="kpi-label">En efectivo</span><strong>{{ Money::display($accounts->where('kind', 'cash')->sum('net_cents')) }}</strong></section>
</div>
<div class="finance-grid">
    <section class="panel finance-card">
        <header class="section-head"><h2>Mis saldos</h2></header>
        @forelse($accounts as $account)
            <article class="wallet-account"><div class="account-row">
                <div><span class="soft-pill">{{ \App\Models\Account::KIND_LABELS[$account->kind] }}</span><h3>{{ $account->name }}</h3></div>
                <div class="text-end"><strong>{{ Money::display($account->net_cents) }}</strong><a class="d-block" href="{{ route('movements.index', ['account_id' => $account->id]) }}">Ver movimientos →</a></div>
            </div>
            <details class="pb-3">
                <summary>Editar saldo inicial</summary>
                <form method="post" action="{{ route('accounts.opening', $account) }}" class="inline-form mt-2">
                    @csrf @method('PATCH')
                    <label class="form-label mb-0">Saldo inicial (L)<input name="opening" class="form-control" inputmode="decimal" maxlength="10" value="{{ Money::decimal($account->opening_cents) }}"></label>
                    <button class="btn btn-outline-primary">Actualizar</button>
                </form>
            </details>
            @if($account->kind === 'bank')
                <form method="post" action="{{ route('accounts.savings', $account) }}" class="pb-3">
                    @csrf @method('PATCH')
                    <input type="hidden" name="is_savings" value="{{ $account->is_savings ? '0' : '1' }}">
                    <button class="btn btn-sm btn-outline-primary">{{ $account->is_savings ? 'Quitar marca de ahorro' : 'Marcar como cuenta de ahorro' }}</button>
                    @if($account->is_savings)<span class="soft-pill ms-1">Cuenta de ahorro</span>@endif
                </form>
            @endif
            </article>
        @empty
            <p class="empty mb-0">Agrega una cuenta para empezar.</p>
        @endforelse
    </section>
    <section class="panel finance-card entry-panel entry-bank" data-entry-panel>
        @include('finance.entry-heading', ['title' => 'Agregar cuenta', 'caption' => 'Saldo inicial', 'amountField' => 'opening', 'icon' => 'M2 9l10-6 10 6H2z M5 11v7m5-7v7m4-7v7m5-7v7M3 21h18'])
        <form method="post" action="{{ route('accounts.store') }}" class="stack">
            @csrf
            <input type="hidden" name="from" value="accounts">
            <label class="form-label">Nombre de la cuenta<input class="form-control" name="name" maxlength="70" value="{{ old('name') }}" placeholder="Ej. Banco principal" required></label>
            <label class="form-label">Tipo<select class="form-select" name="kind">
                <option value="bank">Banco</option><option value="cash" @selected(old('kind') === 'cash')>Efectivo</option>
            </select></label>
            <fieldset class="entry-group"><legend>Saldo de apertura</legend>
            <label class="form-label">Saldo inicial (L)<input class="form-control" name="opening" inputmode="decimal" maxlength="10" placeholder="0.00" value="{{ old('opening') }}"></label>
            <small class="text-body-secondary">Ingresa el saldo al comenzar tu registro. El saldo inicial no forma parte de los ingresos del mes.</small></fieldset>
            <button class="btn btn-primary">Crear cuenta</button>
        </form>
    </section>
</div>
@endsection
