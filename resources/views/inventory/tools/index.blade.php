@extends('inventory.layout')
@section('title', 'Inventario')
@section('content')
@php($canEdit = auth()->user()->hasRole('administrador', 'asistente', 'director'))
<form id="inventory-filters" method="get">
    @if(request('warehouse_id'))<input type="hidden" name="warehouse_id" value="{{ request('warehouse_id') }}">@endif
</form>
<div class="inventory-top-row">
    @include('inventory.partials.inventory-tabs', ['includeTypeSelector' => true])
</div>
<div class="head inventory-head">
    <div><h1>Insumos y Equipos</h1><p>Consulta existencias de materiales y herramientas.</p></div>
    <div class="acts inventory-head-actions">
        <label class="search inventory-search inventory-register-search"><span class="sr">Buscar</span><x-icon name="search" /><input type="search" name="q" form="inventory-filters" value="{{ request('q') }}" placeholder="Buscar"></label>
        @if($canEdit)<a class="btn sm" href="{{ route('inventory.tools.create') }}"><x-icon name="plus" /> Registrar activo</a>@endif
        <select class="inventory-status-select" name="status" form="inventory-filters" data-autosubmit aria-label="Estado">
            <option value="">Todos los estados</option>
            @foreach(['Disponible','Agotado','En mantenimiento','Dada de baja'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>@endforeach
        </select>
    </div>
</div>
<div class="tools">
    @forelse($tools as $tool)
        <a class="item" href="{{ route('inventory.tools.show', $tool) }}">
            @if($tool->photo_path)
                <span class="inventory-thumb" data-inventory-thumb>
                    <img src="{{ route('inventory.tools.photo', $tool) }}" alt="Fotografía de {{ $tool->name }}" loading="lazy" data-inventory-photo>
                    <span class="tile" data-inventory-fallback hidden><x-icon :name="$tool->icon" /></span>
                </span>
            @else
                <span class="tile"><x-icon :name="$tool->icon" /></span>
            @endif
            <span class="item-main"><b>{{ $tool->name }}</b><small>{{ $tool->code }} · {{ $tool->asset_type === 'material' ? 'Material de cuadrilla' : 'Herramienta' }}</small><small>{{ $tool->unit }} · {{ $tool->warehouse?->name ?? 'Sin almacén' }}</small></span>
            <span class="item-end"><span class="chip {{ $tool->status_class }}">{{ $tool->display_status }}</span><small>{{ $tool->quantity }} {{ $tool->unit }}@if((int) $tool->out_qty > 0) · {{ (int) $tool->out_qty }} prest.@endif</small></span>
        </a>
    @empty
        <div class="empty u-grid-span-full">No se encontraron activos con este filtro.</div>
    @endforelse
</div>
{{ $tools->links() }}
@endsection

@section('fab')<a class="fab" href="{{ route('inventory.tools.create') }}" aria-label="Registrar activo"><x-icon name="plus" /></a>@endsection
