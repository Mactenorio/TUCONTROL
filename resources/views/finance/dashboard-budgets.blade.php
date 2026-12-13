@php
    use App\Support\Money;
@endphp
<section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">PLANIFICACIÓN</p><h2>Presupuestos del mes</h2></div><a href="{{ route('budgets.index') }}">Gestionar →</a></header>
        @forelse($budgets->take(4) as $budget)
            @include('finance.budget-meter')
        @empty
            <p class="empty mb-0">Crea un límite para Universidad, Vivienda u otra categoría que quieras controlar.</p>
        @endforelse
    </section>