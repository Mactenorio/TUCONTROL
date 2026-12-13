<aside id="workspace-menu" class="workspace-menu" data-workspace-menu aria-label="Navegación de TUCONTROL">
    <div class="workspace-menu-inner">
        <a class="workspace-brand" href="{{ route('dashboard') }}" aria-label="TUCONTROL · Resumen">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span class="workspace-wordmark">TUCONTROL<small>Tu espacio contable</small></span>
        </a>
        <p class="workspace-menu-caption" aria-hidden="true">FINANZAS PERSONALES</p>
        <nav class="workspace-links" aria-label="Menú principal">
            @foreach([
                ['dashboard', 'Resumen', 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
                ['movements.index', 'Movimientos', 'M3 7h17l-4-4 M21 17H4l4 4'],
                ['capture.index', 'Capturar gastos', 'M7 3h10l3 3v15H4V3z M8 10h8 M8 14h8 M8 18h5'],
                ['accounts.index', 'Bancos y efectivo', 'M3 9h18L12 3z M5 10v8 M12 10v8 M19 10v8 M3 21h18'],
                ['cards.index', 'Tarjetas de crédito', 'M3 5h18v14H3z M3 9h18 M6 15h4'],
                ['budgets.index', 'Presupuestos', 'M4 4h16v16H4z M8 9h8 M8 13h8 M8 17h5'],
                ['fixed.index', 'Gastos fijos', 'M3 6h18v15H3z M7 3v6 M17 3v6 M3 11h18 M7 15h3 M14 15h3'],
                ['reports.index', 'Análisis y reportes', 'M4 3v17h17 M8 16v-5 M13 16V7 M18 16V4'],
                ['assistant', 'Asistente virtual', 'M4 4h16v12H9l-5 4z M8 9h8 M8 12h5'],
            ] as [$name, $label, $icon])
                <a class="workspace-nav-item" href="{{ route($name) }}" title="{{ $label }}" @if(request()->routeIs($name)) aria-current="page" @endif>
                    <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $icon }}"/></svg>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
            @if(auth()->user()->isAdmin())
                <a class="workspace-nav-item" href="{{ route('admin') }}" title="Administración" @if(request()->routeIs('admin')) aria-current="page" @endif>
                    <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65"><path d="M12 3 4 6v5c0 5 3 8 8 10 5-2 8-5 8-10V6z M9 12l2 2 4-4"/></svg>
                    <span>Administración</span>
                </a>
            @endif
        </nav>
        <form class="workspace-signout" method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="workspace-nav-item" title="Cerrar sesión">
                <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5H4v14h7 M8 12h12m-4-4 4 4-4 4"/></svg>
                <span>Cerrar sesión</span>
            </button>
        </form>
    </div>
</aside>
<button class="workspace-scrim" type="button" data-nav-close aria-label="Cerrar menú" tabindex="-1" hidden></button>
