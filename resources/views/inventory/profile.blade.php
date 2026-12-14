@extends('inventory.layout')
@section('title','Administrar perfil')
@section('content')
@php($user = auth()->user())
<div class="head">
    <div><h1>Administrar perfil</h1><p>Gestiona tus datos personales, seguridad y preferencias.</p></div>
</div>

<div class="profile-layout">
    <section class="card profile-main">
        <div class="profile-main-head">
            <span class="profile-avatar">{{ $user->initial() }}</span>
            <div><h2>Datos personales</h2><p class="muted">Información asociada a tu cuenta.</p></div>
        </div>

        <div class="row2">
            <div class="profile-detail"><span>Nombre</span><b>{{ $user->name }}</b></div>
            <div class="profile-detail"><span>Apellido</span><b>{{ $user->surname ?: 'No especificado' }}</b></div>
        </div>
        <div class="row2">
            <div class="profile-detail"><span>Usuario</span><b>{{ $user->username }}</b></div>
            <div class="profile-detail profile-email-detail">
                <span>Correo electrónico</span>
                <div class="profile-email-value"><b>{{ $user->email }}</b>
                    <button class="icon-btn profile-email-edit" type="button" data-dialog="dlg-email-change" aria-label="Editar correo electrónico" title="Editar correo electrónico"><x-icon name="edit" /></button>
                </div>
                @if($user->pending_email)<small class="profile-pending-email">Pendiente de confirmar: {{ $user->pending_email }}</small>@endif
            </div>
        </div>

        <div class="profile-account-meta">
            <div><span>Rol</span><b>{{ $user->roleLabel() }}</b></div>
            <div><span>Estado</span><b class="profile-status">{{ $user->is_active ? 'Activo' : 'Deshabilitado' }}</b></div>
        </div>
    </section>

    <aside class="profile-side">
        <section class="card profile-side-card">
            <h2>Seguridad y acceso</h2>
            <p class="muted profile-card-lead">Protege el acceso a tu cuenta.</p>
            <button class="btn sm" type="button" data-dialog="dlg-profile-password"><x-icon name="edit" /> Cambiar contraseña</button>

            <div class="profile-session-block">
                <div class="profile-section-title"><h3>Sesiones activas</h3><span class="chip info">{{ $sessions->count() }}</span></div>
                <div class="profile-sessions">
                    @forelse($sessions as $session)
                        @if($session->id === $currentSessionId)
                            <div class="profile-session profile-session-current">
                                <span class="profile-session-icon"><x-icon :name="$session->device_icon" class="profile-browser-icon profile-browser-{{ $session->device_icon }}" /></span>
                                <div><b>{{ $session->browser }}</b><small>{{ $session->device }} · {{ $session->ip_address ?: 'IP desconocida' }} · Actual</small></div>
                                <span class="chip ok">Actual</span>
                            </div>
                        @else
                            <details class="profile-session-swipe">
                                <summary class="profile-session">
                                    <span class="profile-session-icon"><x-icon :name="$session->device_icon" class="profile-browser-icon profile-browser-{{ $session->device_icon }}" /></span>
                                    <div><b>{{ $session->browser }}</b><small>{{ $session->device }} · {{ $session->ip_address ?: 'IP desconocida' }} · {{ \Illuminate\Support\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</small></div>
                                </summary>
                                <form class="profile-session-action" method="post" action="{{ route('inventory.profile.sessions.logout', $session->id) }}">
                                    @csrf
                                    <button type="submit" aria-label="Cerrar sesión en {{ $session->browser }}"><x-icon name="out" /><span>Cerrar</span></button>
                                </form>
                            </details>
                        @endif
                    @empty
                        <p class="muted">No hay otras sesiones registradas.</p>
                    @endforelse
                </div>
                @if($sessions->where('id','!=',$currentSessionId)->isNotEmpty())
                    <form method="post" action="{{ route('inventory.profile.sessions.logout-other') }}">
                        @csrf
                        <button class="btn ghost profile-close-sessions" type="submit" data-confirm="¿Cerrar sesión en todos los demás dispositivos?">Cerrar sesión en otros dispositivos</button>
                    </form>
                @endif
            </div>
        </section>

        <section class="card profile-side-card">
            <h2>Preferencias del sistema</h2>
            <form method="post" action="{{ route('inventory.profile.preferences.update') }}">
                @csrf @method('PUT')
                <label class="f">Idioma
                    <select name="locale">
                        <option value="es" @selected(($user->locale ?? 'es') === 'es')>Español</option>
                        <option value="en" @selected(($user->locale ?? 'es') === 'en')>English</option>
                    </select>
                </label>
                <label class="f">Zona horaria
                    <select name="timezone">
                        @foreach(['America/Caracas','America/Bogota','America/Lima','America/Santiago','America/Mexico_City','UTC'] as $timezone)
                            <option value="{{ $timezone }}" @selected(($user->timezone ?? 'America/Caracas') === $timezone)>{{ str_replace('_',' ', $timezone) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="f">Tema
                    <select name="theme">
                        <option value="light" @selected(($user->theme ?? 'light') === 'light')>Claro</option>
                        <option value="dark" @selected(($user->theme ?? 'light') === 'dark')>Oscuro</option>
                    </select>
                </label>
                <button class="btn sm" type="submit">Guardar preferencias</button>
            </form>
        </section>
    </aside>
</div>

<dialog id="dlg-profile-password" class="profile-centered-dialog" aria-labelledby="dlg-profile-password-title" @if($errors->has('password') || $errors->has('current_password')) data-autoopen @endif>
    <div class="dlg-head">
        <h2 id="dlg-profile-password-title">Cambiar contraseña</h2>
        <button class="icon-btn" type="button" data-close aria-label="Cerrar"><x-icon name="x" /></button>
    </div>
    <div class="dlg-body">
        <p class="dlg-sub">Confirma tu contraseña actual y elige una nueva de al menos 10 caracteres.</p>
        <form method="post" action="{{ route('inventory.profile.password.update') }}">
            @csrf @method('PUT')
            <label class="f">Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
            @error('current_password')<div class="field-error">{{ $message }}</div>@enderror
            <label class="f">Nueva contraseña<input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
            @error('password')<div class="field-error">{{ $message }}</div>@enderror
            <label class="f">Confirmar nueva contraseña<input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required></label>
            <div class="btn-row confirm-actions">
                <button class="btn ghost" type="button" data-close>Cancelar</button>
                <button class="btn" type="submit">Actualizar contraseña</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="dlg-email-change" class="profile-email-dialog" aria-labelledby="dlg-email-change-title" @if($errors->has('email')) data-autoopen @endif>
    <div class="dlg-head">
        <h2 id="dlg-email-change-title">Cambiar correo electrónico</h2>
        <button class="icon-btn" type="button" data-close aria-label="Cerrar"><x-icon name="x" /></button>
    </div>
    <div class="dlg-body">
        <p class="dlg-sub">Enviaremos un enlace a la nueva dirección. El correo actual no cambiará hasta que confirmes que puedes recibir mensajes allí.</p>
        <form method="post" action="{{ route('inventory.profile.email.request') }}">
            @csrf
            <label class="f">Nuevo correo electrónico
                <input type="email" name="email" value="{{ old('email', $user->pending_email) }}" autocomplete="email" required maxlength="190">
            </label>
            @error('email')<div class="field-error">{{ $message }}</div>@enderror
            <div class="btn-row confirm-actions">
                <button class="btn ghost" type="button" data-close>Cancelar</button>
                <button class="btn" type="submit">Enviar enlace</button>
            </div>
        </form>
    </div>
</dialog>
@endsection
