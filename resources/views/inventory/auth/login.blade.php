<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#0f3b2e">
    <link rel="manifest" href="{{ asset('inventory/manifest.webmanifest') }}">
    <title>Acceso · Inventario Carrizal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/js/inventory.js')
</head>
<body class="auth">
<main class="glass">
    <img class="auth-logo" src="{{ asset('inventory/logo.png') }}" alt="Alcaldía de Carrizal">
    <h1>Bienvenido</h1>
    @if(session('success'))<div class="alert ok" role="status">{{ session('success') }}</div>@endif
    <p class="lead">Ingresa con tu cuenta para gestionar el inventario de herramientas.</p>

    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label class="fld">
            <span class="sr">Usuario o correo</span>
            <input name="login" value="{{ old('login') }}" placeholder="Usuario o correo" autocomplete="username" autocapitalize="none" required autofocus>
            <x-icon name="user" />
        </label>
        <label class="fld">
            <span class="sr">Contraseña</span>
            <input type="password" id="clave" name="password" placeholder="Contraseña" autocomplete="current-password" required>
            <button type="button" data-toggle-password="clave" aria-label="Mostrar contraseña">
                <x-icon name="eye" class="ico on" /><x-icon name="eyeoff" class="ico off" />
            </button>
        </label>
        @error('login')<div class="field-error">{{ $message }}</div>@enderror

        <label class="check"><input type="checkbox" name="remember" value="1"> Mantener sesión iniciada</label>
        <button class="btn grad block">Ingresar</button>
    </form>
<p><a href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a></p>

    <p class="auth-foot">¿Sin acceso? Solicítalo al administrador del sistema.<span>Alcaldía del Municipio Carrizal</span></p>
</main>
</body>
</html>
