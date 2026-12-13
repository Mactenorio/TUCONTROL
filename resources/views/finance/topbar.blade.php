@php
    $theme = auth()->user()->theme;
    $dark = $theme === 'dark';
@endphp
<header class="workspace-topbar">
    <div class="workspace-topbar-leading">
        <button class="workspace-menu-toggle" type="button" data-nav-toggle aria-controls="workspace-menu" aria-expanded="false" aria-label="Abrir menú" hidden>
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <span class="workspace-topbar-title">Tu espacio contable</span>
    </div>
    <div class="workspace-topbar-actions">
        <form method="post" action="{{ route('theme') }}" class="workspace-theme-form">
            @csrf
            <button type="submit" class="workspace-theme" role="switch" aria-label="Modo oscuro" aria-checked="{{ $dark ? 'true' : 'false' }}" name="theme" value="{{ $dark ? 'light' : 'dark' }}" title="{{ $dark ? 'Cambiar al modo claro' : 'Cambiar al modo oscuro' }}">
                <span class="workspace-theme-track" aria-hidden="true">
                    <span class="{{ $dark ? '' : 'selected' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/></svg></span>
                    <span class="{{ $dark ? 'selected' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linejoin="round"><path d="M20 15a8 8 0 0 1-11-11 8.5 8.5 0 1 0 11 11Z"/></svg></span>
                </span>
                <span class="workspace-theme-label" aria-hidden="true">{{ $dark ? 'Oscuro' : 'Claro' }}</span>
            </button>
        </form>
        <div class="workspace-person">
            <span class="workspace-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="workspace-user-name">{{ auth()->user()->name }}</span>
        </div>
    </div>
</header>
