@extends('auth-shell')
@section('title', $register ? 'Crear cuenta' : 'Iniciar sesión')

@section('auth-form')
<header class="auth-access-header">
    <span class="auth-caption">{{ $register ? 'CONTABILIDAD PERSONAL' : 'CONTABILIDAD PERSONAL' }}</span>
    <h1 id="access-heading">{{ $register ? 'Crea tu cuenta.' : 'Entra a tu cuenta.' }}</h1>
    <p>{{ $register ? 'Empieza a llevar tus cuentas en un espacio privado.' : 'Tus saldos, gastos y metas en un solo lugar.' }}</p>
</header>
<form method="post" action="{{ $register ? route('register') : route('login') }}" class="auth-form" data-auth-form>
    @csrf
    <input type="hidden" name="theme" value="{{ old('theme') }}" data-login-theme>
    @if($register)
        <label class="auth-field" for="auth-name">Nombre</label>
        <input class="form-control" id="auth-name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" placeholder="Tu nombre" required>
    @endif
    <label class="auth-field" for="auth-email">Correo electrónico</label>
    <input class="form-control" id="auth-email" type="email" name="email" value="{{ old('email') }}" maxlength="254" autocomplete="username" placeholder="tu@correo.com" required>
    <label class="auth-field" for="auth-password">Contraseña</label>
    <div class="auth-password">
        <input class="form-control" id="auth-password" type="password" name="password" maxlength="72" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if($register) minlength="10" aria-describedby="auth-password-help" @endif required>
        <button type="button" class="auth-password-toggle" data-password-toggle aria-controls="auth-password" hidden>Mostrar</button>
    </div>
    @if($register)
        <small class="auth-password-help" id="auth-password-help">Usa al menos 10 caracteres.</small>
        <label class="auth-field" for="auth-confirmation">Confirma tu contraseña</label>
        <input class="form-control" id="auth-confirmation" type="password" name="password_confirmation" minlength="10" maxlength="72" autocomplete="new-password" required>
    @else
        <a class="auth-forgot" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
    @endif
    @include('auth.feedback')
    <button type="submit" class="btn btn-primary auth-submit">{{ $register ? 'Crear mi cuenta' : 'Iniciar sesión' }} <span aria-hidden="true">↗</span></button>
</form>
<div class="auth-switch">
    <span>{{ $register ? '¿Ya tienes cuenta?' : '¿Es tu primera vez por aquí?' }}</span>
    <a href="{{ $register ? route('login') : route('register') }}">{{ $register ? 'Inicia sesión' : 'Crea tu cuenta' }}</a>
</div>
<p class="auth-access-footer">Tu espacio para organizar tus cuentas personales.</p>
@endsection

@section('auth-transition')
<div class="auth-transition" data-auth-transition hidden>
    <div class="auth-transition-card" role="status" aria-live="polite">
        <div class="auth-book" aria-hidden="true">
            <span class="auth-book-spine"></span>
            <span class="auth-book-line"></span>
            <span class="auth-book-line"></span>
            <span class="auth-book-line"></span>
        </div>
        <p class="auth-transition-title">{{ $register ? 'Creando tu espacio contable' : 'Abriendo tu libro contable' }}</p>
        <p class="auth-transition-copy">{{ $register ? 'Estamos preparando tu cuenta.' : 'Estamos verificando tu acceso.' }}</p>
    </div>
</div>
@endsection
