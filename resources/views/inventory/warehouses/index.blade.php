@extends('inventory.layout')
@section('title', 'Almacenes')
@section('content')
@include('inventory.partials.inventory-tabs')
@php($canManage = auth()->user()->hasRole('administrador', 'director'))

<div class="head warehouse-head">
    <div><h1>Almacenes</h1><p>Consulta y administra los almacenes y depósitos del inventario.</p></div>
    @if($canManage)<div class="acts"><button class="btn sm" type="button" data-dialog="dlg-warehouse"><x-icon name="plus" /> Registrar almacén</button></div>@endif
</div>

<div class="warehouse-table-wrap">
    <table class="warehouse-table">
        <thead>
            <tr>
                <th scope="col">Almacén</th>
                <th scope="col">Ubicación</th>
                <th scope="col">Activos</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($warehouses as $warehouse)
                <tr>
                    <td><b>{{ $warehouse->name }}</b><small class="warehouse-mobile-location">{{ $warehouse->location ?: 'Sin ubicación registrada' }}</small></td>
                    <td>{{ $warehouse->location ?: 'Sin ubicación registrada' }}</td>
                    <td><span class="chip info warehouse-assets-count">{{ $warehouse->tools_count }} activos</span></td>
                    <td><span class="chip {{ $warehouse->active ? 'ok' : 'off' }}">{{ $warehouse->active ? 'Activo' : 'Deshabilitado' }}</span></td>
                    <td>
                        @if($canManage)
                            <form class="warehouse-toggle-form" method="post" action="{{ route('inventory.catalogs.toggle', ['type' => 'warehouse', 'id' => $warehouse->id]) }}">@csrf @method('PATCH')
                                @if($warehouse->active && $warehouse->tools_count > 0)
                                    @php($destinations = $warehouses->where('active', true)->where('id', '!=', $warehouse->id))
                                    @if($destinations->isNotEmpty())
                                        <label class="sr" for="warehouse-destination-{{ $warehouse->id }}">Almacén de destino para los activos de {{ $warehouse->name }}</label>
                                        <select id="warehouse-destination-{{ $warehouse->id }}" class="warehouse-destination-select" name="destination_warehouse_id" required>
                                            <option value="" selected disabled>Trasladar a...</option>
                                            @foreach($destinations as $destination)<option value="{{ $destination->id }}">{{ $destination->name }}</option>@endforeach
                                        </select>
                                        <button class="icon-btn table-action" type="submit" aria-label="Deshabilitar almacén {{ $warehouse->name }}" title="Deshabilitar almacén">
                                            <x-icon name="x" />
                                        </button>
                                    @else
                                        <span class="muted">Activa otro almacén para trasladar estos activos.</span>
                                        <button class="icon-btn table-action" type="submit" aria-label="Deshabilitar almacén {{ $warehouse->name }}" title="Deshabilitar almacén" disabled>
                                            <x-icon name="x" />
                                        </button>
                                    @endif
                                @else
                                    <button class="icon-btn table-action" type="submit" aria-label="{{ $warehouse->active ? 'Deshabilitar' : 'Activar' }} almacén {{ $warehouse->name }}" title="{{ $warehouse->active ? 'Deshabilitar' : 'Activar' }} almacén">
                                        <x-icon :name="$warehouse->active ? 'x' : 'check'" />
                                    </button>
                                @endif
                            </form>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="warehouse-empty">No hay almacenes registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($canManage)
    <dialog id="dlg-warehouse" @if(old('_form') === 'warehouse') data-autoopen @endif>
        <div class="dlg-head"><h2>Registrar almacén</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
        <div class="dlg-body">
            <form method="post" action="{{ route('inventory.catalogs.store', ['type' => 'warehouse']) }}">
                @csrf
                <input type="hidden" name="_form" value="warehouse">
                <label class="f">Nombre del almacén<input name="name" value="{{ old('name') }}" maxlength="120" required></label>
                <label class="f">Ubicación física (opcional)<input name="location" value="{{ old('location') }}" maxlength="180"></label>
                <button class="btn sm block"><x-icon name="plus" /> Registrar almacén</button>
            </form>
        </div>
    </dialog>
@endif
@endsection
