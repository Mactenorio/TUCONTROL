@extends('layout')
@section('title', 'Gastos fijos')
@section('shell-class', 'module-screen module-fixed-expenses')
@section('content')
<header class="page-heading module-heading">
    @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M3 5h18v16H3z M3 10h18 M7 3v4m10-4v4 M7 14h3m3 0h3m-9 3h3'])
    <p class="eyebrow">AGENDA FINANCIERA</p><h1>Gastos fijos</h1>
    <p>Programa tus pagos de internet, alquiler, universidad u otros compromisos.</p>
</header>
<div class="finance-grid">
    <section class="panel finance-card">
        <header class="section-head"><h2>Vencimientos pendientes</h2></header>
        @forelse($pending as $expense)
            @php
                $days = (int) today()->diffInDays($expense->due_on);
            @endphp
            <article class="fixed-row agenda-entry">
                <time class="agenda-date" datetime="{{ $expense->due_on->toDateString() }}"><span>{{ $expense->due_on->locale('es')->translatedFormat('M') }}</span><strong>{{ $expense->due_on->format('d') }}</strong></time>
                <div class="section-head">
                    <div><h3>{{ $expense->name }}</h3><span class="text-body-secondary">{{ $expense->monthly_day ? 'Mensual' : 'Una vez' }} · {{ $expense->due_on->format('d/m/Y') }}</span></div>
                    <div class="text-end"><strong>{{ \App\Support\Money::display($expense->amount_cents) }}</strong>
                        <small class="d-block {{ $days < 0 ? 'amount-expense' : 'text-body-secondary' }}">{{ $days < 0 ? 'Vencido' : ($days === 0 ? 'Vence hoy' : 'Faltan '.$days.' días') }}</small>
                    </div>
                </div>
                <div class="credit-actions">
                    <form method="post" action="{{ route('fixed.complete', $expense) }}">
                        @csrf
                        <input type="hidden" name="due_on" value="{{ $expense->due_on->toDateString() }}">
                        <button class="btn btn-sm btn-outline-primary">Marcar como atendido</button>
                    </form>
                    <a href="{{ route('fixed.edit', $expense) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
                </div>
            </article>
        @empty
            <p class="empty mb-0">Aquí aparecerán los gastos que programes.</p>
        @endforelse
        @include('finance.pager', ['pager' => $pending])
        @if($completed->isNotEmpty())
            <details class="mt-3"><summary>Últimos gastos únicos atendidos</summary>
                <ul class="mt-2 mb-0">@foreach($completed as $expense)
                    <li>{{ $expense->name }} · {{ $expense->due_on->format('d/m/Y') }} · <a href="{{ route('fixed.edit', $expense) }}">Ver</a></li>
                @endforeach</ul>
            </details>
        @endif
    </section>
    <section class="panel finance-card entry-panel entry-agenda" data-entry-panel>
        @include('finance.entry-heading', ['title' => 'Programar un gasto fijo', 'caption' => 'Monto previsto', 'amountField' => 'amount', 'icon' => 'M3 5h18v16H3z M3 10h18 M7 3v4m10-4v4 M7 14h3'])
        <form method="post" action="{{ route('fixed.store') }}" class="stack">
            @include('finance.fixed-form', ['expense' => null])
        </form>
        <p class="text-body-secondary mt-3 mb-0">Para registrar el pago en tu saldo, abre <a href="{{ route('movements.index') }}#nuevo">Movimientos</a>.</p>
    </section>
</div>
@endsection
