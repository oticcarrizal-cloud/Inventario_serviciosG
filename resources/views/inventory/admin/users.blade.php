@extends('inventory.layout')
@section('title', 'Usuarios')
@section('content')
@php($me = auth()->id())
<div class="head">
    <div><h1>Usuarios</h1><p>Crea cuentas, asigna roles o deshabilita el acceso.</p></div>
    <div class="acts">@if(auth()->user()->hasPermission('roles.manage'))<a class="btn ghost" href="{{ route('inventory.admin.roles') }}">Roles y permisos</a>@endif<button class="btn" data-dialog="dlg-user-new"><x-icon name="plus" /> Nuevo usuario</button></div>
</div>

<div class="record-table-wrap">
    <table class="record-table">
        <thead><tr><th>Usuario</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Conexión</th><th>Acción</th></tr></thead>
        <tbody>
        @forelse($users as $u)
            <tr>
                <td><b>{{ $u->name }}</b><small>{{ $u->username ? '@'.$u->username : 'Sin nombre de usuario' }}</small></td>
                <td>{{ $u->email }}</td>
                <td><span class="chip info">{{ $u->roleLabel() }}</span></td>
                <td><span class="chip {{ $u->is_active ? 'ok' : 'off' }}">{{ $u->is_active ? 'Activo' : 'Deshabilitado' }}</span></td>
                <td><span class="presence {{ in_array((int) $u->id, $onlineUserIds, true) ? 'is-online' : 'is-offline' }}"><i aria-hidden="true"></i>{{ in_array((int) $u->id, $onlineUserIds, true) ? 'En línea' : 'Desconectado' }}</span></td>
                <td><button type="button" class="btn small ghost" data-dialog="dlg-user-{{ $u->id }}">Editar</button></td>
            </tr>
        @empty
            <tr><td class="record-empty" colspan="6">No hay usuarios registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $users->links() }}

<dialog id="dlg-user-new" @if(old('_form') === 'user-new') data-autoopen @endif>
    <div class="dlg-head"><h2>Nuevo usuario</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <form method="post" action="{{ route('inventory.admin.users.save') }}">
            @csrf
            <input type="hidden" name="_form" value="user-new">
            <label class="f">Nombre completo<input name="name" value="{{ old('_form') === 'user-new' ? old('name') : '' }}" required></label>
            <div class="row2">
                <label class="f">Usuario<input name="username" value="{{ old('_form') === 'user-new' ? old('username') : '' }}" autocapitalize="none" required></label>
                <label class="f">Rol
                    <select name="role">@foreach($roles as $role)<option value="{{ $role->slug }}" @selected(old('role', $defaultRole->slug) === $role->slug)>{{ $role->name }}</option>@endforeach</select>
                </label>
            </div>
            <label class="f">Correo institucional<input type="email" name="email" value="{{ old('_form') === 'user-new' ? old('email') : '' }}" required></label>
            <label class="f">Contraseña temporal<input type="password" name="password" minlength="10" autocomplete="new-password" required></label>
            <p class="hint">Mínimo 10 caracteres con mayúscula, minúscula, número y símbolo.</p>
            <button class="btn block">Crear usuario</button>
        </form>
    </div>
</dialog>

@foreach($users as $u)
@php($mine = old('_form') === 'user-'.$u->id)
<dialog id="dlg-user-{{ $u->id }}" @if($mine) data-autoopen @endif>
    <div class="dlg-head"><h2>{{ $u->name }}</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <form method="post" action="{{ route('inventory.admin.users.update', $u) }}">
            @csrf @method('PATCH')
            <input type="hidden" name="_form" value="user-{{ $u->id }}">
            <label class="f">Nombre completo<input name="name" value="{{ $mine ? old('name') : $u->name }}" required></label>
            <div class="row2">
                <label class="f">Usuario<input name="username" value="{{ $mine ? old('username') : $u->username }}" autocapitalize="none" required></label>
                <label class="f">Rol
                    <select name="role" @disabled($u->id === $me)>@foreach($roles as $role)<option value="{{ $role->slug }}" @selected($u->role === $role->slug)>{{ $role->name }}</option>@endforeach</select>
                </label>
            </div>
            <label class="f">Correo<input type="email" name="email" value="{{ $mine ? old('email') : $u->email }}" required></label>
            <label class="f">Nueva contraseña <small>(déjala vacía para no cambiarla)</small><input type="password" name="password" minlength="10" autocomplete="new-password"></label>
            @if($u->id === $me)
                <input type="hidden" name="role" value="{{ $u->role }}"><input type="hidden" name="is_active" value="1">
                <p class="hint">No puedes cambiar tu propio rol ni deshabilitarte.</p>
            @else
                <input type="hidden" name="is_active" value="0">
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> Cuenta activa</label>
            @endif
            <button class="btn block">Guardar cambios</button>
        </form>
    </div>
</dialog>
@endforeach
@endsection

@section('fab')<button class="fab" data-dialog="dlg-user-new" aria-label="Nuevo usuario"><x-icon name="plus" /></button>@endsection
