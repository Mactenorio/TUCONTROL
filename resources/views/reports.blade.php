@extends('layout')
@section('title', 'Análisis y reportes')
@include('finance.chart-assets')
@section('content')
@php
    use App\Support\Money;
    $totals = $summary['current'];
    $previous = $summary['previous'];
    $filter = ['month' => $month->format('Y-m'), 'account_id' => $accountId];
@endphp
<header class="page-heading">
    <p class="eyebrow">ANÁLISIS</p><h1>Análisis y reportes</h1>
    <p>{{ ucfirst($month->locale('es')->translatedFormat('F Y')) }} · {{ $accountId ? $accounts->firstWhere('id', $accountId)->name : 'Todas las cuentas' }}.</p>
</header>
<div class="panel report-toolbar mb-3">
    <form method="get" action="{{ route('reports.index') }}" class="inline-form">
        <label class="form-label mb-0">Mes<input class="form-control" type="month" name="month" value="{{ $month->format('Y-m') }}" required></label>
        <label class="form-label mb-0">Cuenta<select class="form-select" name="account_id">
            <option value="">Todas</option>
            @foreach($accounts as $account)<option value="{{ $account->id }}" @selected($accountId === $account->id)>{{ $account->name }}</option>@endforeach
        </select></label>
        <button class="btn btn-primary">Aplicar</button>
    </form>
    <div class="credit-actions">
        <a class="btn btn-outline-primary" href="{{ route('reports.csv', $filter) }}">Descargar CSV</a>
        <button class="btn btn-outline-secondary" type="button" data-print>Imprimir / PDF</button>
    </div>
</div>
<div class="kpi-grid kpi-three">
    <section class="panel kpi"><span class="kpi-label">Ingresos</span><strong class="amount-income">{{ Money::display($totals['income']) }}</strong><small>Mes anterior {{ Money::display($previous['income']) }}</small></section>
    <section class="panel kpi"><span class="kpi-label">Gastos</span><strong class="amount-expense">{{ Money::display($totals['expense']) }}</strong><small>Mes anterior {{ Money::display($previous['expense']) }}</small></section>
    <section class="panel kpi"><span class="kpi-label">Resultado del mes</span><strong>{{ Money::display($summary['net']) }}</strong><small>Ingresos menos gastos</small></section>
</div>
<div class="finance-grid">
    <section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">SEIS MESES</p><h2>Evolución mensual</h2></div></header>
        @include('finance.trend', ['timeline' => $summary['timeline']])
        <small class="text-body-secondary d-block mt-3">El mes en curso muestra lo registrado hasta hoy. Los saldos iniciales y las transferencias no se incluyen en estos totales.</small>
    </section>
    <section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">DISTRIBUCIÓN</p><h2>Gasto por categoría</h2></div></header>
        @forelse($summary['byCategory'] as $row)
            @php($share = 100 * $row->total / $totals['expense'])
            <div class="budget-meter">
                <div class="meter-heading"><strong>{{ $row->category->name }}</strong><span>{{ Money::display((int) $row->total) }}</span></div>
                <progress max="100" value="{{ $share }}" aria-label="Porcentaje de {{ $row->category->name }}"></progress>
                <small>{{ number_format($share, 1) }} % del gasto del mes</small>
            </div>
        @empty
            <p class="empty mb-0">No hay gastos para este mes y cuenta.</p>
        @endforelse
    </section>
</div>
@endsection
