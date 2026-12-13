@extends('layout')
@section('title', 'Editar movimiento')

@section('content')
<header class="page-heading">
    <p class="eyebrow">MOVIMIENTOS</p>
    <h1>Editar movimiento</h1>
    <p>Al guardar, TUCONTROL actualizará el saldo de las cuentas y los totales del período.</p>
</header>
<section class="panel finance-card">
    <form method="post" action="{{ route('movements.update', $movement) }}" class="stack" id="movement-form">
        @csrf
        @method('PATCH')
        @include('finance.movement-fields')
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-primary">Guardar cambios</button>
            <a class="btn btn-outline-secondary" href="{{ route('movements.history', $movement) }}">Cancelar</a>
        </div>
    </form>
</section>
@endsection
