@php
    use App\Support\Money;
    $priorityBudget = $budgets->first();
    $cards = $accounts->where('kind', 'card');
    $cardCredit = $cards->sum(fn ($card) => max(0, $card->net_cents));
    $partialCard = $partialCards->first();
    $progress = $savings['target'] ? min(100, max(0, 100 * $savings['saved'] / $savings['target'])) : 0;
@endphp
<section aria-labelledby="today-heading" class="today-section">
    <header class="section-head"><div><h2 id="today-heading">Lo más importante hoy</h2><p class="today-intro">Tus presupuestos, tu ahorro y tus tarjetas en un vistazo.</p></div></header>
    <div class="today-grid">
        <article class="panel today-card">
            <div class="today-label">
                @include('finance.today-icon', ['tone' => 'blue', 'path' => 'M4 7h16v13H4z M7 7V4h10v3 M8 11h8 M8 15h5'])
                <span>Presupuesto</span>
            </div>
            @if($priorityBudget)
                <h3>{{ $priorityBudget->category->name }}</h3>
                <p><strong>{{ Money::display($priorityBudget->spent_cents) }}</strong> de {{ Money::display($priorityBudget->limit_cents) }}</p>
                <progress max="100" value="{{ min(100, $priorityBudget->usage) }}" class="{{ $priorityBudget->usage >= 100 ? 'meter-over' : ($priorityBudget->usage >= 80 ? 'meter-near' : '') }}" aria-label="Presupuesto de {{ $priorityBudget->category->name }}"></progress>
                <p>{{ number_format($priorityBudget->usage, 0) }} % usado · {{ $priorityBudget->usage >= 100 ? 'Límite alcanzado' : Money::display($priorityBudget->limit_cents - $priorityBudget->spent_cents).' disponibles' }}</p>
            @else
                <h3>Ponle un límite a tus gastos</h3>
                <p>Empieza con una categoría, como casa o universidad.</p>
            @endif
            <a class="today-action" href="{{ route('budgets.index') }}">{{ $priorityBudget ? 'Ver mis presupuestos' : 'Crear mi primer presupuesto' }} <span aria-hidden="true">→</span></a>
        </article>
        <article class="panel today-card">
            <div class="today-label">
                @include('finance.today-icon', ['tone' => 'mint', 'path' => 'M12 21v-9 M12 15c-5 0-8-3-8-8 5 0 8 3 8 8z M12 12c0-5 3-8 8-8 0 5-3 8-8 8z'])
                <span>Ahorro</span>
            </div>
            <h3>{{ $savings['target'] ? 'Tu meta mensual' : 'Empieza a ahorrar a tu ritmo' }}</h3>
            @if($savings['target'] && $savings['configured'])
                <p><strong>{{ Money::display($savings['saved']) }}</strong> de {{ Money::display($savings['target']) }}</p>
                <progress max="100" value="{{ $progress }}" aria-label="Progreso de la meta de ahorro"></progress>
                <p>{{ $progress >= 100 ? '¡Alcanzaste tu meta de este mes!' : 'Registra tus aportes como transferencias.' }}</p>
            @elseif(! $savings['configured'])
                <p>Elige una cuenta bancaria de ahorro para ver cuánto has apartado este mes.</p>
                <a href="{{ route('accounts.index') }}">Elegir cuenta de ahorro <span aria-hidden="true">→</span></a>
            @else
                <p>Elige cuánto quieres apartar cada mes.</p>
            @endif
            <details class="today-action">
                <summary>{{ $savings['target'] ? 'Cambiar mi meta' : 'Fijar mi meta' }}</summary>
                <form method="post" action="{{ route('savings.goal') }}" class="inline-form mt-2">
                    @csrf
                    <label class="form-label mb-0">Meta mensual (L)
                        <input class="form-control" name="goal" inputmode="decimal" maxlength="10" value="{{ old('goal', $savings['target'] ? Money::decimal($savings['target']) : '') }}" placeholder="0.00">
                    </label>
                    <button class="btn btn-outline-primary">Guardar</button>
                </form>
            </details>
        </article>
        <article class="panel today-card">
            <div class="today-label">
                @include('finance.today-icon', ['tone' => 'violet', 'path' => 'M3 5h18v14H3z M3 9h18 M6 15h4'])
                <span>Tarjetas de crédito</span>
            </div>
            @if($cards->isEmpty())
                <h3>Tus tarjetas en un solo lugar</h3>
                <p>Agrega una tarjeta para consultar lo que debes y el crédito que te queda.</p>
            @else
                <h3 class="today-balance">{{ Money::display($debt) }}</h3>
                <p>{{ $debt ? 'Deuda total registrada' : 'Sin deuda registrada' }}</p>
                @if($cardCredit > 0)<p><strong>{{ Money::display($cardCredit) }}</strong> de saldo a favor.</p>@endif
                @if($partialCard)<p>Tu último abono fue parcial. Quedan <strong>{{ Money::display(-$partialCard->net_cents) }}</strong> en {{ $partialCard->name }}.</p>@endif
            @endif
            <a class="today-action" href="{{ route('cards.index') }}">Ver los saldos en las tarjetas de crédito <span aria-hidden="true">→</span></a>
        </article>
    </div>
</section>
