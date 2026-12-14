@php($nav = \App\Support\Nav::for(auth()->user()))
@php($notifCount = (int) (collect($nav['groups'])->flatten(1)->firstWhere('key', 'notifications')['badge'] ?? 0))
<!doctype html>
@php($profileTheme = auth()->check() ? (auth()->user()->theme ?? 'light') : 'light')
@php($profileLocale = auth()->check() ? (auth()->user()->locale ?? 'es') : 'es')
<html lang="{{ $profileLocale }}" data-theme="{{ $profileTheme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f3b2e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="{{ asset('inventory/manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('inventory/icon-192.png') }}">
    <title>@yield('title', $nav['title']) · Inventario Carrizal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite('resources/js/inventory.js')
</head>
<body>
<div class="shell">

    @include('inventory.Common.sidebar')

    <div class="wrap">
        {{-- Navbar: título, notificaciones y menú del usuario (mi perfil / cerrar sesión) --}}
        <header class="topbar">
            @hasSection('back')
                <a class="back" href="@yield('back')" aria-label="Volver"><x-icon name="back" /></a>
            @else
                <img class="mark" src="{{ asset('inventory/emblema.png') }}" alt="">
            @endif
            <h1>@yield('heading', $nav['title'])</h1>

            <span class="live-status" data-live-status="connecting" title="Conectando actualizaciones en tiempo real">Conectando</span>
            <a class="icon-btn bell" href="{{ route('inventory.notifications.index') }}" aria-label="Notificaciones" title="Notificaciones">
                <x-icon name="bell" />
                <span class="badge" data-live-badge="notifications" @if($notifCount === 0) hidden @endif>{{ $notifCount }}</span>
            </a>

            <details class="usermenu">
                <summary aria-label="Menú de usuario">
                    <span class="av">{{ auth()->user()->initial() }}</span>
                    <span class="who"><b>{{ trim(auth()->user()->name.' '.auth()->user()->surname) }}</b><small>{{ auth()->user()->roleLabel() }}</small></span>
                </summary>
                <div class="menu">
                    <div class="menu-head"><b>{{ trim(auth()->user()->name.' '.auth()->user()->surname) }}</b><small>{{ auth()->user()->email }}</small></div>
                    <a class="menu-item" href="{{ route('inventory.profile.edit') }}"><x-icon name="user" /> Mi perfil</a>
                    <form method="post" action="{{ route('logout') }}">@csrf
                        <button class="menu-item" type="submit"><x-icon name="out" /> Cerrar sesión</button>
                    </form>
                </div>
            </details>
        </header>

        <main class="main">
            <div class="page">
                @if(session('success'))<div class="toast" role="status">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="toast err" role="alert">{{ $errors->first() }}</div>@endif
                @yield('content')
            </div>
        </main>

        <footer class="foot">
            <div class="page">
                <small><a href="{{ route('inventory.legal','privacidad') }}">Privacidad</a> · <a href="{{ route('inventory.legal','terminos') }}">Términos</a> · <a href="{{ route('inventory.legal','cookies') }}">Cookies</a> · <a href="{{ route('inventory.support') }}">Soporte técnico</a></small>
            </div>
        </footer>
    </div>

    @yield('fab')

    <dialog id="dlg-confirm" aria-labelledby="dlg-confirm-title" aria-describedby="dlg-confirm-message">
        <div class="dlg-head"><h2 id="dlg-confirm-title">Confirmar acción</h2></div>
        <div class="dlg-body">
            <p class="dlg-sub" id="dlg-confirm-message" data-confirm-message></p>
            <div class="btn-row confirm-actions">
                <button class="btn ghost" type="button" data-close>Cancelar</button>
                <button class="btn danger" type="button" data-confirm-accept>Confirmar</button>
            </div>
        </div>
    </dialog>

    {{-- Barra de pestañas (celular) --}}
    <nav class="tabbar" aria-label="Navegación principal">
        @foreach($nav['bar'] as $item)
            <a class="tab {{ $item['active'] ? 'on' : '' }}" href="{{ route($item['route']) }}">
                <x-icon :name="$item['icon']" />
                <span>{{ $item['label'] }}</span>
                <span class="badge" data-live-badge="{{ $item['key'] }}" @if($item['badge'] === 0) hidden @endif>{{ $item['badge'] }}</span>
            </a>
        @endforeach
        <a class="tab {{ $nav['more_active'] ? 'on' : '' }}" href="{{ route('inventory.more') }}">
            <x-icon name="more" />
            <span>Más</span>
            <span class="badge" data-live-badge="more" @if($nav['more_badge'] === 0) hidden @endif>{{ $nav['more_badge'] }}</span>
        </a>
    </nav>
</div>
@vite('resources/js/app.js')
</body>
</html>
