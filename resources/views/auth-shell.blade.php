@extends('layout')
@section('shell-class', 'shell-auth')
@section('auth-inline-feedback', 'yes')

@push('pre-theme')
    <meta name="referrer" content="no-referrer">
    <script src="{{ asset('js/auth-theme.js') }}"></script>
@endpush

@push('head')
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <script src="{{ asset('js/auth.js') }}" defer></script>
@endpush

@section('guest-nav')
    <div class="auth-top-actions">
        <button type="button" class="auth-theme-button" data-auth-theme hidden>
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="8"/><path d="M12 4a8 8 0 0 0 0 16Z" fill="currentColor" stroke="none"/></svg>
            <span data-theme-label>Oscuro</span>
        </button>
    </div>
@endsection

@section('content')
<div class="auth-portal">
    <section class="auth-access" aria-labelledby="access-heading">
        <div class="auth-journal" aria-hidden="true">
            <svg viewBox="0 0 48 48" fill="none">
                <rect x="10" y="7" width="28" height="34" rx="5" stroke="currentColor" stroke-width="2"/>
                <path d="M17 7v34m-3-25h-7m7 8h-7m7 8h-7m16 0 4-5 4 2 4-7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        @yield('auth-form')
    </section>

    <section class="auth-receipt" aria-labelledby="receipt-heading">
        <div class="auth-receipt-caption">
            <h2 id="receipt-heading">Una mirada a tus cuentas</h2>
            <span>Ejemplo en HNL</span>
        </div>
        <dl class="auth-receipt-lines">
            <div><dt><span aria-hidden="true">↙</span> Ingresos</dt><dd>L 12,500.00</dd></div>
            <div><dt><span aria-hidden="true">↗</span> Gastos</dt><dd>L 4,850.00</dd></div>
            <div><dt><span aria-hidden="true">=</span> Saldo</dt><dd>L 7,650.00</dd></div>
        </dl>
    </section>
</div>
@yield('auth-transition')
@endsection
