@php
    use App\Support\Money;
    $parts = $summary['byCategory']->take(4)->map(fn ($row) => [
        'label' => $row->category->name, 'value' => (int) $row->total,
    ])->values();
    $remaining = $expense - $parts->sum('value');
    if ($remaining > 0) {
        $parts->push(['label' => 'Otras categorías', 'value' => $remaining]);
    }
    $colors = ['#4272f4', '#0ca9c9', '#8974e9', '#4698eb', '#6f87b5'];
@endphp
<section class="panel overview-panel overview-breakdown">
    <header class="section-head">
        <div><p class="eyebrow">ESTE MES</p><h2>Gastos por categoría</h2></div>
    </header>
    @if($expense > 0 && $parts->isNotEmpty())
        <div class="overview-donut">
            <canvas data-breakdown="{{ $parts->toJson(JSON_THROW_ON_ERROR) }}" data-colors="{{ json_encode($colors, JSON_THROW_ON_ERROR) }}" aria-hidden="true"></canvas>
            <div class="overview-donut-total"><small>Total del mes</small><strong>{{ Money::display($expense) }}</strong></div>
        </div>
        <ul class="overview-breakdown-list" aria-label="Desglose de gastos">
            @foreach($parts as $index => $part)
                <li><span class="overview-category"><i style="--segment-color: {{ $colors[$index] }}" aria-hidden="true"></i>{{ $part['label'] }}</span><strong>{{ Money::display($part['value']) }}</strong></li>
            @endforeach
        </ul>
    @else
        <p class="empty mb-0">Registra un gasto para ver cómo se distribuye por categoría.</p>
    @endif
</section>
