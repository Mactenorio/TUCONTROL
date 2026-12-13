<div class="budget-meter">
    <div class="meter-heading"><strong>{{ $budget->category->name }}</strong><span>{{ number_format($budget->usage, 0) }} %</span></div>
    <progress class="{{ $budget->usage >= 100 ? 'meter-over' : ($budget->usage >= 80 ? 'meter-near' : '') }}" max="100" value="{{ min(100, $budget->usage) }}" aria-label="Presupuesto de {{ $budget->category->name }}"></progress>
    <small>{{ \App\Support\Money::display($budget->spent_cents) }} de {{ \App\Support\Money::display($budget->limit_cents) }} ·
        @if($budget->spent_cents > $budget->limit_cents)
            Exceso {{ \App\Support\Money::display($budget->spent_cents - $budget->limit_cents) }}
        @else
            Restan {{ \App\Support\Money::display($budget->limit_cents - $budget->spent_cents) }}
        @endif
    </small>
</div>
