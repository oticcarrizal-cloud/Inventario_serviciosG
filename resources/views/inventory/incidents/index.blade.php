@extends('inventory.layout')
@section('title', 'Incidencias')
@section('content')
@php($canResolve = auth()->user()->hasRole('administrador','director','asistente'))
<div class="head incident-head">
    <div><h1>Incidencias</h1><p>Pérdidas, robos, averías y faltantes del inventario.</p></div>
    <div class="acts incident-actions">
        <button class="btn sm" data-dialog="dlg-incident"><x-icon name="plus" /> Reportar incidencia</button>
        <form class="incident-filter" method="get" action="{{ route('inventory.incidents.index') }}">
            <select class="incident-filter-select" name="ver" data-autosubmit aria-label="Filtrar incidencias">
                <option value="pendientes" @selected($view === 'pendientes')>Pendientes ({{ $pendingCount }})</option>
                <option value="resueltas" @selected($view === 'resueltas')>Resueltas ({{ $resolvedCount }})</option>
                <option value="todas" @selected($view === 'todas' || ! in_array($view, ['pendientes', 'resueltas', 'todas'], true))>Todas</option>
            </select>
        </form>
    </div>
</div>

<div class="record-table-wrap">
    <table class="record-table incident-table">
        <thead>
            <tr>
                <th scope="col">Tipo / Activo</th>
                <th scope="col">Descripción</th>
                <th scope="col">Reportada por</th>
                <th scope="col">Fecha</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
    @forelse($incidents as $i)
        <tr>
            <td>
                <b>{{ $i->type }}{{ $i->quantity > 1 ? ' · '.$i->quantity.' und.' : '' }}</b>
                <small>{{ $i->tool?->name ?? 'Sin activo asociado' }}</small>
            </td>
            <td class="incident-table-description">
                {{ $i->description }}
                @if($i->status === 'Resuelta')<small class="incident-resolution">Resuelta por {{ $i->resolver?->name }}: {{ $i->resolution }}</small>@endif
            </td>
            <td>{{ $i->reporter?->name ?? 'Usuario no disponible' }}</td>
            <td>{{ $i->created_at->format('d/m/Y H:i') }}</td>
            <td>
                <span class="chip {{ $i->status === 'Resuelta' ? 'ok' : 'warn' }}">{{ $i->status }}</span>
            </td>
            <td>
                @if($canResolve && $i->status === 'Pendiente')
                    <button class="btn sm soft" data-dialog="dlg-resolve" data-action="{{ route('inventory.incidents.resolve', $i) }}" data-title="{{ $i->type }} · {{ $i->tool?->name ?? 'Sin activo' }}">Resolver</button>
                @else
                    <span class="muted">—</span>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="record-empty">No hay incidencias en esta vista.</td></tr>
    @endforelse
        </tbody>
    </table>
</div>
{{ $incidents->links() }}

<dialog id="dlg-incident" @if(old('_form') === 'incident' || request('nueva')) data-autoopen @endif>
    <div class="dlg-head"><h2>Reportar incidencia</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <form method="post" action="{{ route('inventory.incidents.store') }}">
            @csrf
            <input type="hidden" name="_form" value="incident">
            <label class="f">Tipo
                <select name="type" required>@foreach($types as $t)<option @selected(old('type') === $t)>{{ $t }}</option>@endforeach</select>
            </label>
            <label class="f">Activo relacionado
                <select name="tool_id">
                    <option value="">No aplica / sin identificar</option>
                    @foreach($tools as $t)<option value="{{ $t->id }}" @selected(old('tool_id') == $t->id)>{{ $t->code }} · {{ $t->name }}</option>@endforeach
                </select>
            </label>
            <label class="f">Unidades afectadas<input type="number" min="1" name="quantity" value="{{ old('quantity', 1) }}" required></label>
            <label class="f">Descripción<textarea name="description" required placeholder="Qué ocurrió, cuándo y dónde…">{{ old('description') }}</textarea></label>
            <button class="btn block">Enviar reporte</button>
        </form>
    </div>
</dialog>

@if($canResolve)
<dialog id="dlg-resolve">
    <div class="dlg-head"><h2>Resolver incidencia</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <p class="dlg-sub" data-dialog-title>Incidencia</p>
        <form method="post" action="#">
            @csrf
            <label class="f">Resolución<textarea name="resolution" required placeholder="Qué se hizo para resolverla"></textarea></label>
            <label class="check"><input type="checkbox" name="adjust_stock" value="1"> Descontar las unidades perdidas del inventario</label>
            <p class="hint">Aplica a pérdidas, robos y faltantes con una herramienta asociada.</p>
            <button class="btn block">Marcar como resuelta</button>
        </form>
    </div>
</dialog>
@endif
@endsection

@section('fab')<button class="fab incident-fab" data-dialog="dlg-incident" aria-label="Reportar incidencia"><x-icon name="plus" /></button>@endsection
