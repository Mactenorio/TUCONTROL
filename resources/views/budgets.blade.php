@extends('layout')
@section('title', 'Presupuestos')
@section('content')
<header class="page-heading">
    <p class="eyebrow">PLANIFICACIÓN</p><h1>Presupuestos</h1>
    <p>Fija límites por mes para estudios, vivienda y otras categorías.</p>
</header>
<form method="get" action="{{ route('budgets.index') }}" class="panel inline-form mb-3">
    <label class="form-label mb-0">Mes<input class="form-control" type="month" name="month" value="{{ $month->format('Y-m') }}" required></label>
    <button class="btn btn-outline-primary">Consultar</button>
</form>
<div class="finance-grid">
    <section class="panel finance-card">
        <header class="section-head"><h2>Límites de {{ $month->locale('es')->translatedFormat('F Y') }}</h2></header>
        @forelse($budgets as $budget)
            <div class="budget-row">
                @include('finance.budget-meter')
                <form method="post" action="{{ route('budgets.destroy', $budget) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" aria-label="Quitar presupuesto de {{ $budget->category->name }}">Quitar</button>
                </form>
            </div>
        @empty
            <p class="empty mb-0">Todavía no has creado un presupuesto para este mes.</p>
        @endforelse
    </section>
    <div class="stack">
        <section class="panel finance-card">
            <header class="section-head"><h2>Fijar un límite</h2></header>
            <form method="post" action="{{ route('budgets.store') }}" class="stack">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <label class="form-label">Categoría de gasto<select class="form-select" name="category_id" required>
                    @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>@endforeach
                </select></label>
                <label class="form-label">Límite mensual (L)<input class="form-control" name="limit" inputmode="decimal" maxlength="10" value="{{ old('limit') }}" placeholder="Ej. 2000.00" required></label>
                <small class="text-body-secondary">Si ya tienes un límite para esa categoría y mes, se actualiza. Las alertas aparecen en el panel desde el 80 %.</small>
                <button class="btn btn-primary">Guardar presupuesto</button>
            </form>
        </section>
        <section class="panel finance-card">
            <header class="section-head"><h2>Crear categoría</h2></header>
            <form method="post" action="{{ route('categories.store') }}" class="stack">
                @csrf
                <label class="form-label">Nombre<input class="form-control" name="name" maxlength="70" value="{{ old('name') }}" placeholder="Ej. Universidad" required></label>
                <label class="form-label">Tipo<select class="form-select" name="type"><option value="expense">Gasto</option><option value="income" @selected(old('type') === 'income')>Ingreso</option></select></label>
                <button class="btn btn-outline-primary">Agregar categoría</button>
            </form>
        </section>
    </div>
</div>
@endsection
