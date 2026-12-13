<!doctype html>
<html lang="es" data-bs-theme="{{ auth()->user()?->theme ?? 'dark' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') · TUCONTROL</title>
    @stack('pre-theme')
    <link rel="stylesheet" href="{{ asset('lib/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/finance.css') }}">
    @auth
        <link rel="stylesheet" href="{{ asset('css/workspace.css') }}">
        <script src="{{ asset('js/workspace.js') }}" defer></script>
    @endauth
    @stack('head')
    @hasSection('shell-class')
        <link rel="stylesheet" href="{{ asset('css/modules.css') }}">
        <script src="{{ asset('js/entry-preview.js') }}" defer></script>
    @endif
    <script src="{{ asset('js/finance.js') }}" defer></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
<div class="shell {{ auth()->check() ? 'shell-private' : '' }} @yield('shell-class')">
    @auth
        @include('finance.navigation')
    @else
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark" aria-hidden="true">T</span>TUCONTROL</a>
            @yield('guest-nav')
        </aside>
    @endauth
    <main class="main" tabindex="-1">
        @auth @include('finance.topbar') @endauth
        @sectionMissing('auth-inline-feedback')
        @if(session('status')) <div class="alert alert-success" role="status">{{ session('status') }}</div> @endif
        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Revisa estos datos:</strong>
                <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @endif
        @yield('content')
    </main>
</div>
@if(auth()->check() && session('loginReminders'))
    @include('finance.login-reminders', ['reminders' => session('loginReminders')])
@endif
</body>
</html>
