<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#0f3b2e">
    <link rel="manifest" href="{{ asset('inventory/manifest.webmanifest') }}">
    <title>Recuperar contraseña · Inventario Carrizal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/js/inventory.js')
</head>
<body class="auth">
<main class="glass">
    <img class="auth-logo" src="{{ asset('inventory/logo.png') }}" alt="Alcaldía de Carrizal">
    <h1>Recuperar contraseña</h1>
    <p class="lead">Ingresa tu correo electrónico y te enviaremos un enlace para restablecerla.</p>

    @if(session('success'))<div class="alert ok" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert" role="alert">{{ session('error') }}</div>@endif

    <form method="post" action="{{ route('password.email') }}">
        @csrf
        <label class="fld">
            <span class="sr">Correo electrónico</span>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="Correo electrónico" autocomplete="email" autocapitalize="none" required autofocus>
            <x-icon name="user" />
        </label>
        @error('email')<div class="field-error">{{ $message }}</div>@enderror
        <button class="btn grad block">Enviar enlace</button>
    </form>

    <p class="auth-foot"><a href="{{ route('login') }}">Volver al inicio de sesión</a><span>Alcaldía del Municipio Carrizal</span></p>
</main>
</body>
</html>
