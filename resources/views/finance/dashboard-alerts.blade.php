@php
    use App\Support\Money;
@endphp
<section class="panel finance-card">
        <header class="section-head"><div><p class="eyebrow">SEGUIMIENTO</p><h2>Alertas</h2></div><span class="soft-pill">Este mes</span></header>
        @foreach($alerts['limits'] as $budget)
            <div class="alert-item"><span class="signal {{ $budget->usage >= 100 ? 'signal-red' : '' }}"></span><div><strong>{{ $budget->category->name }}</strong><small>{{ $budget->usage >= 100 ? 'Límite alcanzado' : 'Cerca del límite' }} · {{ number_format($budget->usage, 0) }} % usado</small></div></div>
        @endforeach
        @foreach($alerts['cards'] as $card)
            <div class="alert-item"><span class="signal"></span><div><strong>{{ $card->name }}</strong><small>
                @if($card->credit_limit_cents && -$card->net_cents >= .8 * $card->credit_limit_cents) Uso alto del crédito. @endif
                @if($card->next_due && $card->next_due->lte(today()->addDays(7))) Vence {{ $card->next_due->format('d/m') }}. @endif
            </small></div></div>
        @endforeach
        @foreach($alerts['large'] as $item)
            <div class="alert-item"><span class="signal signal-red"></span><div><strong>Gasto alto · {{ Money::display($item->amount_cents) }}</strong><small>{{ $item->category->name }} · {{ $item->account->name }} · {{ $item->occurred_on->format('d/m') }}</small></div></div>
        @endforeach
        @if(! $alerts['limits']->count() && ! $alerts['cards']->count() && ! $alerts['large']->count())
            <p class="empty">Sin alertas con tus límites y movimientos actuales.</p>
        @endif
        <form method="post" action="{{ route('alerts.threshold') }}" class="inline-form mt-3">
            @csrf
            <label class="form-label mb-0">Alertar por gasto desde (L)
                <input class="form-control" name="threshold" inputmode="decimal" value="{{ old('threshold', Money::decimal(auth()->user()->large_expense_cents)) }}" required>
            </label>
            <button class="btn btn-outline-primary">Guardar</button>
        </form>
    </section>