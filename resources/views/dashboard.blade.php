@extends('layout')
@section('title', 'Resumen')
@include('finance.chart-assets')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
    <script src="{{ asset('js/dashboard.js') }}" defer></script>
@endpush

@section('content')
@php
    use App\Support\Money;
    $income = $summary['current']['income'];
    $expense = $summary['current']['expense'];
    $liquidAccounts = $accounts->whereIn('kind', ['bank', 'cash']);
    $cashAccounts = $liquidAccounts->where('kind', 'cash');
    $savingsAccounts = $liquidAccounts->filter(fn ($account) => $account->isSavingsBank());
    $liquidity = $liquidAccounts->sum('net_cents');
    $debt = $accounts->where('kind', 'card')->sum(fn ($account) => max(0, -$account->net_cents));
    $incomeChange = $income - $summary['previous']['income'];
    $expenseChange = $expense - $summary['previous']['expense'];
    $mainCategory = $summary['byCategory']->first();
@endphp
<div class="overview">
    <header class="overview-header">
        <div>
            <p class="eyebrow">RESUMEN FINANCIERO</p>
            <h1>Hola, {{ auth()->user()->name }}</h1>
            <p>Tus saldos y movimientos en lempiras, en un solo lugar.</p>
        </div>
        <div class="overview-actions">
            <a class="overview-period" href="{{ route('reports.index', ['month' => $month->format('Y-m')]) }}" title="Consultar reportes por mes">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 6h16v14H4z M4 10h16 M8 3v5 M16 3v5"/></svg>
                {{ ucfirst($month->locale('es')->translatedFormat('F Y')) }}
            </a>
            <a class="btn btn-outline-primary" href="{{ route('assistant') }}">Registrar con asistente</a>
            <a class="btn btn-primary" href="{{ route('movements.index') }}#nuevo">+ Nuevo movimiento</a>
        </div>
    </header>

    <div class="overview-metrics">
        @foreach([
            ['Saldo total', $liquidity, 'Bancos y efectivo, incluido el ahorro', 'blue', 'M3 6h17v13H3z M16 11h5v4h-5z', 'accounts.index', null],
            ['Efectivo', $cashAccounts->sum('net_cents'), 'Saldo de tus cuentas en efectivo', 'blue', 'M3 6h18v12H3z M7 9H5v2 M17 15h2v-2 M14 12a2 2 0 1 1-4 0 2 2 0 0 1 4 0z', 'accounts.index', null],
            ['Cuentas de ahorro', $savingsAccounts->sum('net_cents'), $savingsAccounts->isEmpty() ? 'Marca una cuenta bancaria para ahorrar' : 'Saldo total en cuentas de ahorro', 'green', 'M12 21v-9 M12 15c-5 0-8-3-8-8 5 0 8 3 8 8z M12 12c0-5 3-8 8-8 0 5-3 8-8 8z', 'accounts.index', null],
            ['Ingresos del mes', $income, 'Comparado con el mes anterior', 'green', 'M6 6v12h12M6 18 19 5', 'reports.index', $incomeChange],
            ['Gastos del mes', $expense, 'Comparado con el mes anterior', 'rose', 'M5 19 18 6M6 6h12v12', 'reports.index', $expenseChange],
            ['Deuda en tarjetas', $debt, 'Consulta deuda y saldo a favor', 'violet', 'M3 5h18v14H3z M3 9h18 M6 15h4', 'cards.index', null],
        ] as [$label, $amount, $hint, $tone, $icon, $routeName, $change])
            <section class="panel overview-metric">
                <div class="overview-metric-heading">
                    <span class="overview-icon overview-{{ $tone }}" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg></span>
                    <a href="{{ route($routeName) }}">{{ $label }}</a>
                </div>
                <strong>{{ Money::display($amount) }}</strong>
                <div class="overview-metric-note">
                    @if($change)
                        <span class="overview-change {{ ($tone === 'rose' ? $change > 0 : $change < 0) ? 'amount-expense' : 'amount-income' }}">{{ $change > 0 ? '+' : '−' }}{{ Money::display(abs($change)) }}</span>
                    @endif
                    <small>{{ $change === 0 ? 'Sin cambio frente al mes anterior' : $hint }}</small>
                </div>
                @if($label === 'Cuentas de ahorro' && $savingsAccounts->isNotEmpty())
                    <details class="overview-account-detail">
                        <summary>Ver saldo por cuenta</summary>
                        <ul>
                            @foreach($savingsAccounts as $account)
                                <li>
                                    <a href="{{ route('movements.index', ['account_id' => $account->id]) }}">{{ $account->name }}</a>
                                    <strong>{{ Money::display($account->net_cents) }}</strong>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                @endif
            </section>
        @endforeach
    </div>

    <div class="overview-grid">
        <section class="panel overview-panel overview-flow">
            <header class="section-head">
                <div><p class="eyebrow">ÚLTIMOS SEIS MESES</p><h2>Flujo de dinero</h2></div>
                <a href="{{ route('reports.index') }}">Ver reportes →</a>
            </header>
            @include('finance.trend', ['timeline' => $summary['timeline'], 'chartStyle' => 'line'])
        </section>

        @include('finance.dashboard-breakdown')

        <section class="panel overview-panel overview-activity">
            <header class="section-head">
                <div><p class="eyebrow">ACTIVIDAD</p><h2>Últimos movimientos</h2></div>
                <a href="{{ route('movements.index') }}">Ver todos →</a>
            </header>
            @include('finance.movement-table')
        </section>

        <section class="panel overview-insight">
            <p class="eyebrow">LECTURA DEL MES</p>
            <h2>{{ $mainCategory ? 'Dónde se concentra tu gasto' : 'Empieza a ver tu actividad' }}</h2>
            @if($mainCategory && $expense > 0)
                <p><strong>{{ $mainCategory->category->name }}</strong> representa el {{ number_format(100 * $mainCategory->total / $expense, 0) }} % de tus gastos registrados este mes.</p>
            @else
                <p>Con tus primeros movimientos, aquí verás en qué categoría se concentra tu gasto.</p>
            @endif
            <div class="overview-insight-actions">
                <a href="{{ route('budgets.index') }}">Ver presupuestos</a>
                <a href="{{ route('assistant') }}">Asistente virtual <span aria-hidden="true">↗</span></a>
            </div>
        </section>
    </div>

    <div class="overview-grid overview-planning">
        @include('finance.dashboard-budgets')
        @include('finance.dashboard-alerts')
    </div>
    @include('finance.today')
</div>
@endsection
