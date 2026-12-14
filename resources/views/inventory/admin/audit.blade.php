@extends('inventory.layout')
@section('title', 'Auditoría')
@section('content')
<div class="head"><div><h1>Registro de actividad</h1><p>Quién hizo cada acción en el sistema, cuándo y desde qué dirección IP.</p></div></div>

<form class="toolbar" method="get">
    <label class="search"><span class="sr">Buscar</span><x-icon name="search" /><input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar acción o detalle"></label>
    <select name="user" data-autosubmit aria-label="Usuario">
        <option value="">Todos los usuarios</option>
        @foreach($users as $u)<option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>@endforeach
    </select>
</form>

<div class="record-table-wrap">
    <table class="record-table">
        <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Detalle</th><th>IP</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr>
                <td>{{ $log->created_at?->format('d/m/Y') }}<small>{{ $log->created_at?->format('H:i:s') }}</small></td>
                <td>{{ $log->user?->name ?? 'Sistema / usuario eliminado' }}</td>
                <td><b>{{ $log->action }}</b></td>
                <td>{{ $log->details ?: '—' }}</td>
                <td>{{ $log->ip_address ?: '—' }}</td>
            </tr>
        @empty
            <tr><td class="record-empty" colspan="5">No hay actividad con este filtro.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $logs->links() }}
@endsection
