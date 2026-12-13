@php
    use App\Support\Money;
@endphp
<dialog open data-auto-dialog class="finance-dialog welcome-dialog" aria-labelledby="login-reminders-title">
    <div class="dialog-heading">
        <div><p class="eyebrow">TU RESUMEN DE HOY</p><h2 id="login-reminders-title">Hola, {{ auth()->user()->name }}</h2><p>Esto es lo que tienes por revisar.</p></div>
        <form method="dialog"><button class="dialog-close" aria-label="Cerrar recordatorios" autofocus>×</button></form>
    </div>
    <div class="dialog-content">
        @if($reminders['fixed'])
            <section aria-labelledby="fixed-reminder-title">
                <h3 id="fixed-reminder-title">Tus próximos pagos y vencimientos</h3>
                @foreach(array_slice($reminders['fixed'], 0, 5) as $item)
                    <div class="reminder-row">
                        <div><strong>{{ $item['name'] }}</strong><small>{{ $item['date'] }} · {{ $item['days'] < 0 ? 'Vencido' : ($item['days'] === 0 ? 'Vence hoy' : 'Faltan '.$item['days'].' días') }}</small></div>
                        <span><strong>{{ Money::display($item['amount']) }}</strong></span>
                    </div>
                @endforeach
                @if(count($reminders['fixed']) > 5)<p class="text-body-secondary mb-0">Hay más vencimientos en la agenda.</p>@endif
                <a href="{{ route('fixed.index') }}">Ver gastos fijos →</a>
            </section>
        @endif
        @if($reminders['budgets'])
            <section>
                <h3>Presupuestos para revisar</h3>
                @foreach($reminders['budgets'] as $item)
                    <div class="reminder-row"><strong>{{ $item['name'] }}</strong><span>{{ $item['usage'] }} % usado</span></div>
                @endforeach
                <a href="{{ route('budgets.index') }}">Ver presupuestos →</a>
            </section>
        @endif
        @if($reminders['cards'])
            <section>
                <h3>Tarjetas que requieren atención</h3>
                @foreach($reminders['cards'] as $item)
                    <div class="reminder-row">
                        <div><strong>{{ $item['name'] }}</strong><small>{{ $item['partial'] ? 'Último pago parcial' : 'Pago próximo' }}{{ $item['due'] ? ' · '.$item['due'] : '' }}</small></div>
                        <span>{{ Money::display($item['debt']) }} de deuda</span>
                    </div>
                @endforeach
                <a href="{{ route('cards.index') }}">Ver los saldos en las tarjetas de crédito →</a>
            </section>
        @endif
        @if($reminders['savings'] !== null)
            <section>
                <h3>Recordatorio mensual de ahorro</h3>
                @if($reminders['savings']['target'] && $reminders['savings']['configured'])
                    <p>Has apartado {{ Money::display($reminders['savings']['saved']) }} de tu meta de {{ Money::display($reminders['savings']['target']) }} este mes.</p>
                @else
                    <p>Elige cuánto quieres apartar este mes y revisa tu meta en el Resumen.</p>
                @endif
                <a href="{{ route('dashboard') }}#today-heading">Ver mi meta →</a>
            </section>
        @endif
    </div>
    <footer class="dialog-footer"><form method="dialog"><button class="btn btn-primary">Ir al resumen</button></form></footer>
</dialog>
