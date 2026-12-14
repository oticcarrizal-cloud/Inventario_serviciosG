@extends('inventory.layout')
@section('title', 'Registrar asistente')
@section('content')
<div class="head">
    <div><h1>Registrar asistente</h1><p>Crea una cuenta para el personal asistente.</p></div>
</div>
<div class="card">
    <form method="post" action="{{ route('inventory.assistants.store') }}">@csrf
        <div class="row2">
            <label class="f">Nombre<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="given-name"></label>
            <label class="f">Apellido<input name="surname" value="{{ old('surname') }}" required maxlength="100" autocomplete="family-name"></label>
            <label class="f">Correo electrónico<input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
            <label class="f">Usuario<input name="username" value="{{ old('username') }}" required minlength="3" maxlength="60" autocomplete="username"></label>
            <label class="f">Contraseña<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
            <label class="f">Confirmar contraseña<input type="password" name="password_confirmation" required minlength="10" autocomplete="new-password"></label>
        </div>
        <button class="btn" type="submit">Crear cuenta de asistente</button>
    </form>
</div>
@endsection
