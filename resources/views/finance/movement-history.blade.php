@extends('layout')
@section('title', 'Historial del movimiento')

@section('content')
<header class="page-heading">
    <p class="eyebrow">MOVIMIENTOS</p>
    <h1>{{ $movement->category->name }}</h1>
    <p>{{ $movement->account->name }} · {{ $movement->occurred_on->format('d/m/Y') }} · {{ \App\Support\Money::display($movement->amount_cents) }}</p>
    <a class="btn btn-outline-primary mt-3" href="{{ route('movements.index', $movement->trashed() ? ['estado' => 'anulados'] : []) }}#historial">Volver a movimientos</a>
</header>
<section class="panel finance-card">
    <header class="section-head">
        <h2>Detalle del movimiento</h2>
        <span class="badge {{ $movement->trashed() ? 'text-bg-secondary' : 'text-bg-success' }}">{{ $movement->trashed() ? 'Anulado' : 'Activo' }}</span>
    </header>
    <p class="mb-2">{{ $movement->type === 'income' ? 'Ingreso' : 'Gasto' }}@if($movement->note) · {{ $movement->note }}@endif</p>
    @if($movement->trashed())
        <p class="text-body-secondary">Al recuperarlo, volverá a contar en tus saldos y en los totales del período.</p>
        <form method="post" action="{{ route('movements.restore', $movement) }}">
            @csrf
            <button class="btn btn-primary">Recuperar movimiento</button>
        </form>
    @else
        <p class="text-body-secondary">Al anularlo, se retirará de tus saldos y de los totales del período. Podrás recuperarlo después.</p>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('movements.edit', $movement) }}">Editar movimiento</a>
            <form method="post" action="{{ route('movements.annul', $movement) }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger">Anular movimiento</button>
            </form>
        </div>
    @endif
</section>
<section class="panel finance-card mt-3">
    <header class="section-head"><h2>Registro de cambios</h2></header>
    @forelse($changes as $change)
        <article class="border rounded-3 p-3 mb-3">
            <div class="d-flex flex-wrap gap-2 justify-content-between mb-2">
                <strong>{{ match ($change->action) { 'edited' => 'Editado', 'annulled' => 'Anulado', 'restored' => 'Recuperado' } }}</strong>
                <time class="text-body-secondary" datetime="{{ $change->created_at->toIso8601String() }}">{{ $change->created_at->format('d/m/Y H:i') }}</time>
            </div>
            <dl class="row mb-0">
                @foreach(['Antes' => $change->previous, 'Después' => $change->current] as $label => $snapshot)
                    @if($snapshot)
                        <dt class="col-sm-2">{{ $label }}</dt>
                        <dd class="col-sm-10">
                            {{ $snapshot['type'] === 'income' ? 'Ingreso' : 'Gasto' }} · {{ $snapshot['account'] }} · {{ $snapshot['category'] }} ·
                            {{ \App\Support\Money::display($snapshot['amount_cents']) }} · {{ $snapshot['occurred_on'] }}
                            @if($snapshot['note'])<small class="d-block text-body-secondary">{{ $snapshot['note'] }}</small>@endif
                        </dd>
                    @endif
                @endforeach
            </dl>
        </article>
    @empty
        <p class="empty mb-0">Este movimiento aún no tiene cambios registrados.</p>
    @endforelse
    @include('finance.pager', ['pager' => $changes])
</section>
@endsection
