@extends('auth-shell')
@section('title', isset($token) ? 'Restablecer contraseña' : 'Recuperar contraseña')

@section('auth-form')
<header class="auth-access-header">
    <span class="auth-caption">RECUPERA TU ACCESO</span>
    <h1 id="access-heading">{{ isset($token) ? 'Elige una contraseña nueva.' : '¿Olvidaste tu contraseña?' }}</h1>
    <p>{{ isset($token) ? 'Después podrás iniciar sesión con tu nueva contraseña.' : 'Escribe el correo de tu cuenta para solicitar un enlace.' }}</p>
</header>
<form method="post" action="{{ isset($token) ? route('password.update') : route('password.email') }}" class="auth-form">
    @csrf
    @if(isset($token))<input type="hidden" name="token" value="{{ $token }}">@endif
    <label class="auth-field" for="recovery-email">Correo electrónico</label>
    <input class="form-control" id="recovery-email" type="email" name="email" value="{{ old('email', $email ?? '') }}" maxlength="254" autocomplete="username" placeholder="tu@correo.com" required>
    @if(isset($token))
        <label class="auth-field" for="recovery-password">Contraseña nueva</label>
        <div class="auth-password">
            <input class="form-control" id="recovery-password" type="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" aria-describedby="recovery-help" required>
            <button type="button" class="auth-password-toggle" data-password-toggle aria-controls="recovery-password" hidden>Mostrar</button>
        </div>
        <small class="auth-password-help" id="recovery-help">Usa al menos 10 caracteres.</small>
        <label class="auth-field" for="recovery-confirmation">Confirma tu contraseña</label>
        <input class="form-control" id="recovery-confirmation" type="password" name="password_confirmation" minlength="10" maxlength="72" autocomplete="new-password" required>
    @endif
    @include('auth.feedback')
    <button type="submit" class="btn btn-primary auth-submit">{{ isset($token) ? 'Guardar contraseña nueva' : 'Solicitar enlace' }} <span aria-hidden="true">↗</span></button>
</form>
<div class="auth-switch">
    <a href="{{ route('login') }}">Volver al inicio de sesión</a>
    @if(isset($token))<a href="{{ route('password.request') }}">Solicitar otro enlace</a>@endif
</div>
@if(! isset($token) && session('status') && config('app.env') === 'local' && config('mail.preview_url'))
    <p class="auth-access-footer"><a href="{{ config('mail.preview_url') }}" target="_blank" rel="noopener noreferrer">Abrir la bandeja de correo de prueba ↗</a></p>
@endif
@endsection
