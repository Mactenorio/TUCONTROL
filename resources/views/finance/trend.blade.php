@if(collect($timeline)->sum('income') || collect($timeline)->sum('expense'))
    <div class="chart"><canvas data-chart-style="{{ $chartStyle ?? 'bar' }}" data-trend="{{ json_encode($timeline, JSON_THROW_ON_ERROR) }}" role="img" aria-label="Ingresos y gastos de los últimos seis meses"></canvas></div>
    <details class="chart-data mt-3"><summary>Ver los valores de la gráfica</summary>
        <table class="table table-sm mt-2">
            <thead><tr><th>Mes</th><th class="text-end">Ingresos</th><th class="text-end">Gastos</th></tr></thead>
            <tbody>@foreach($timeline as $row)
                <tr><td>{{ $row['label'] }}</td><td class="text-end">{{ \App\Support\Money::display($row['income']) }}</td><td class="text-end">{{ \App\Support\Money::display($row['expense']) }}</td></tr>
            @endforeach</tbody>
        </table>
    </details>
@else
    <p class="empty mb-0">Registra un ingreso o gasto para ver la tendencia de seis meses.</p>
@endif
