@if($movements->isEmpty())
    <p class="empty mb-0">{{ ($annulled ?? false) ? 'No hay movimientos anulados en esta vista.' : 'Todavía no hay movimientos para mostrar.' }}</p>
@else
    <div class="table-responsive">
        <table class="table finance-table align-middle mb-0">
            <thead><tr><th scope="col">Detalle</th><th scope="col">Cuenta</th><th scope="col">Fecha</th><th scope="col" class="text-end">Monto</th>@if($showActions ?? false)<th scope="col" class="text-end">Acciones</th>@endif</tr></thead>
            <tbody>
                @foreach($movements as $movement)
                    <tr>
                        <td><strong>{{ $movement->category->name }}</strong>@if($movement->note)<small class="d-block text-body-secondary">{{ $movement->note }}</small>@endif</td>
                        <td>{{ $movement->account->name }}</td>
                        <td class="text-nowrap">{{ $movement->occurred_on->format('d/m/Y') }}</td>
                        <td class="text-end text-nowrap {{ $movement->type === 'income' ? 'amount-income' : 'amount-expense' }}">{{ $movement->type === 'income' ? '+' : '−' }}{{ \App\Support\Money::display($movement->amount_cents) }}</td>
                        @if($showActions ?? false)
                            <td class="text-end">
                                <div class="d-flex flex-wrap gap-2 justify-content-end">
                                    @unless($movement->trashed())
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('movements.edit', $movement) }}">Editar</a>
                                    @endunless
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('movements.history', $movement) }}">{{ $movement->trashed() ? 'Ver y recuperar' : 'Detalle e historial' }}</a>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
