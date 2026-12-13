@extends('layout')
@section('title', 'Movimientos')

@section('content')
<header class="page-heading">
    <p class="eyebrow">REGISTRO</p><h1>Movimientos</h1>
    <p>Registra ingresos, compras, transferencias y pagos de tarjeta.</p>
    <a class="btn btn-outline-primary mt-3" href="{{ route('capture.index') }}">Capturar desde factura o voz</a>
</header>
<div class="finance-grid">
    <section class="panel finance-card" id="nuevo">
        <header class="section-head"><h2>Nuevo ingreso o gasto</h2></header>
        <form method="post" action="{{ route('movements.store') }}" class="stack" id="movement-form">
            @csrf
            <input type="hidden" name="from" value="movements">
            @include('finance.movement-fields', ['movement' => null])
            <button class="btn btn-primary">Guardar movimiento</button>
        </form>
    </section>
    <section class="panel finance-card" id="transferencia">
        <header class="section-head"><h2>Transferencia o pago de tarjeta</h2></header>
        <p class="text-body-secondary">Elige la cuenta que envía el dinero y la cuenta o tarjeta que lo recibe. El pago reduce el saldo del banco y la deuda de la tarjeta.</p>
        @if($accounts->count() >= 2 && $accounts->contains(fn ($account) => $account->kind !== 'card'))
            <form method="post" action="{{ route('transfers.store') }}" class="stack">
                @csrf
                <div class="form-pair">
                    <label class="form-label">Origen<select class="form-select" name="source_id" required>
                        <option value="">Selecciona la cuenta</option>
                        @foreach($accounts->where('kind', '!=', 'card') as $account)<option value="{{ $account->id }}" @selected(old('source_id') == $account->id)>{{ $account->name }}</option>@endforeach
                    </select></label>
                    <label class="form-label">Destino<select class="form-select" name="destination_id" required>
                        <option value="">Selecciona el destino</option>
                        @foreach($accounts as $account)<option value="{{ $account->id }}" @selected(old('destination_id', $accountId) == $account->id)>{{ $account->name }}</option>@endforeach
                    </select></label>
                </div>
                <div class="form-pair">
                    <label class="form-label">Monto (L)<input class="form-control" name="amount" inputmode="decimal" maxlength="10" required></label>
                    <label class="form-label">Fecha<input class="form-control" type="date" name="occurred_on" max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" required></label>
                </div>
                <label class="form-label">Nota<input name="note" class="form-control" maxlength="160" placeholder="Opcional"></label>
                <button class="btn btn-outline-primary">Registrar transferencia</button>
            </form>
        @else
            <p class="empty mb-0">Agrega otra cuenta o una <a href="{{ route('cards.index') }}">tarjeta</a> para registrar una transferencia.</p>
        @endif
    </section>
</div>

<section class="panel finance-card mt-3" id="historial">
    <header class="section-head"><h2>Historial de ingresos y gastos</h2>
        <form method="get" action="{{ route('movements.index') }}" class="inline-form">
            @if(request('category_id'))
                <span>{{ $categories->firstWhere('id', request('category_id'))?->name }} · {{ request('desde') }} — {{ request('hasta') }}</span>
                @foreach(['category_id','desde','hasta'] as $key)<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endforeach
                <a href="{{ route('movements.index') }}#historial">Quitar filtros</a>
            @endif
            <label class="form-label mb-0">Cuenta<select name="account_id" class="form-select">
                <option value="">Todas</option>
                @foreach($accounts as $account)<option value="{{ $account->id }}" @selected($accountId == $account->id)>{{ $account->name }}</option>@endforeach
            </select></label>
            <label class="form-label mb-0">Estado<select name="estado" class="form-select">
                <option value="activos" @selected(! $annulled)>Activos</option>
                <option value="anulados" @selected($annulled)>Anulados</option>
            </select></label>
            <button class="btn btn-outline-primary">Filtrar</button>
        </form>
    </header>
    @include('finance.movement-table', ['showActions' => true])
    @include('finance.pager', ['pager' => $movements])
</section>
<section class="panel finance-card mt-3">
    <header class="section-head"><h2>Transferencias y pagos</h2></header>
    @if($transfers->isEmpty())
        <p class="empty mb-0">Todavía no hay transferencias para mostrar.</p>
    @else
        <div class="table-responsive"><table class="table finance-table mb-0">
            <thead><tr><th>Fecha</th><th>Origen</th><th>Destino</th><th>Nota</th><th class="text-end">Monto</th></tr></thead>
            <tbody>@foreach($transfers as $item)
                <tr><td>{{ $item->occurred_on->format('d/m/Y') }}</td><td>{{ $item->source->name }}</td><td>{{ $item->destination->name }}</td><td>{{ $item->note }}</td><td class="text-end">{{ \App\Support\Money::display($item->amount_cents) }}</td></tr>
            @endforeach</tbody>
        </table></div>
        @include('finance.pager', ['pager' => $transfers])
    @endif
</section>
@endsection
