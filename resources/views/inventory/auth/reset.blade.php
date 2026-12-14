<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#0f3b2e">
    <link rel="manifest" href="{{ asset('inventory/manifest.webmanifest') }}">
    <title>Restablecer contraseña · Inventario Carrizal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/js/inventory.js')
</head>
<body class="auth">
<main class="glass">
    <img class="auth-logo" src="{{ asset('inventory/logo.png') }}" alt="Alcaldía de Carrizal">
    <h1>Restablecer contraseña</h1>
    <p class="lead">Crea una contraseña nueva para recuperar el acceso a tu cuenta.</p>

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label class="fld">
            <span class="sr">Correo electrónico</span>
            <input type="email" name="email" value="{{ old('email',$email) }}" placeholder="Correo electrónico" autocomplete="email" autocapitalize="none" required autofocus>
            <x-icon name="user" />
        </label>
        @error('email')<div class="field-error">{{ $message }}</div>@enderror

        <label class="fld">
            <span class="sr">Nueva contraseña</span>
            <input type="password" id="password-new" name="password" placeholder="Nueva contraseña" autocomplete="new-password" required>
            <button type="button" data-toggle-password="password-new" aria-label="Mostrar contraseña">
                <x-icon name="eye" class="ico on" /><x-icon name="eyeoff" class="ico off" />
            </button>
        </label>
        @error('password')<div class="field-error">{{ $message }}</div>@enderror

        <label class="fld">
            <span class="sr">Confirmar contraseña</span>
            <input type="password" id="password-confirm" name="password_confirmation" placeholder="Confirmar contraseña" autocomplete="new-password" required>
            <button type="button" data-toggle-password="password-confirm" aria-label="Mostrar contraseña">
                <x-icon name="eye" class="ico on" /><x-icon name="eyeoff" class="ico off" />
            </button>
        </label>

        <button class="btn grad block">Guardar contraseña</button>
    </form>

    <p class="auth-foot"><a href="{{ route('login') }}">Volver al inicio de sesión</a><span>Alcaldía del Municipio Carrizal</span></p>
</main>
</body>
</html>
