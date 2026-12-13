@extends('layout')
@section('title', 'Editar gasto fijo')
@section('content')
<header class="page-heading"><p class="eyebrow">AGENDA FINANCIERA</p><h1>Editar gasto fijo</h1><p>{{ $expense->name }}</p></header>
<section class="panel finance-card payment-review">
    @if($expense->completed_at)<p class="text-body-secondary">Este vencimiento ya se atendió. Guardar cambios lo vuelve a poner en la agenda.</p>@endif
    <form method="post" action="{{ route('fixed.update', $expense) }}" class="stack">
        @include('finance.fixed-form')
    </form>
    <div class="credit-actions mt-3">
        <a class="btn btn-outline-secondary" href="{{ route('fixed.index') }}">Volver a gastos fijos</a>
        <form method="post" action="{{ route('fixed.destroy', $expense) }}">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger">Eliminar recordatorio</button>
        </form>
    </div>
</section>
@endsection
