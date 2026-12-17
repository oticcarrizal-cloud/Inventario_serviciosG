@extends('inventory.layout')
@section('title', 'Roles y permisos')
@section('content')
<div class="head">
    <div><h1>Roles y permisos</h1><p>Los permisos determinan qué secciones y acciones están disponibles para cada rol.</p></div>
    <div class="acts">@if(auth()->user()->hasPermission('users.manage'))<a class="btn ghost" href="{{ route('inventory.admin.users') }}">Usuarios</a>@endif</div>
</div>

@if($errors->any())
    <div class="alert error" role="alert">{{ $errors->first() }}</div>
@endif

<section class="card u-mb-16">
    <h2>Crear rol</h2>
    <form method="post" action="{{ route('inventory.admin.roles.save') }}">
        @csrf
        <input type="hidden" name="_form" value="role-new">
        <div class="row2">
            <label class="f">Nombre<input name="name" value="{{ old('_form') === 'role-new' ? old('name') : '' }}" maxlength="100" required></label>
            <label class="f">Identificador<input name="slug" value="{{ old('_form') === 'role-new' ? old('slug') : '' }}" maxlength="80" pattern="[a-z][a-z0-9_-]*" placeholder="ej. supervisor" required><small>Minúsculas, números, guiones y guion bajo.</small></label>
        </div>
        @foreach($permissionsByCategory as $category => $permissions)
            <fieldset class="u-mt-12">
                <legend>{{ $category }}</legend>
                <div class="grid g2">
                    @foreach($permissions as $permission)
                        <label class="check"><input type="checkbox" name="permissions[]" value="{{ $permission->slug }}" @checked(old('_form') === 'role-new' && in_array($permission->slug, old('permissions', []), true))> {{ $permission->name }}</label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <button class="btn u-mt-12">Crear rol</button>
    </form>
</section>

<div class="stack">
    @forelse($roles as $role)
        @php($editing = old('_role') === (string) $role->id)
        @php($selectedPermissions = $editing ? old('permissions', []) : $role->permissions->pluck('slug')->all())
        <section class="card">
            <div class="head">
                <div><h2>{{ $role->name }}</h2><p><code>{{ $role->slug }}</code> · {{ $role->users_count }} usuario(s){{ $role->is_system ? ' · rol del sistema' : '' }}</p></div>
            </div>
            <form method="post" action="{{ route('inventory.admin.roles.update', $role) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_role" value="{{ $role->id }}">
                <label class="f">Nombre del rol<input name="name" value="{{ $editing ? old('name') : $role->name }}" maxlength="100" required></label>
                @foreach($permissionsByCategory as $category => $permissions)
                    <fieldset class="u-mt-12">
                        <legend>{{ $category }}</legend>
                        <div class="grid g2">
                            @foreach($permissions as $permission)
                                <label class="check"><input type="checkbox" name="permissions[]" value="{{ $permission->slug }}" @checked(in_array($permission->slug, $selectedPermissions, true))> {{ $permission->name }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <button class="btn u-mt-12">Guardar permisos</button>
            </form>
            @if(! $role->is_system && $role->users_count === 0)
                <form method="post" action="{{ route('inventory.admin.roles.delete', $role) }}" class="u-mt-12" onsubmit="return confirm('¿Eliminar este rol?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn danger small">Eliminar rol</button>
                </form>
            @endif
        </section>
    @empty
        <div class="empty">No hay roles configurados.</div>
    @endforelse
</div>
@endsection
