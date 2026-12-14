@extends('inventory.layout')
@section('title', 'Ingreso de stock')
@section('content')
@include('inventory.partials.inventory-tabs')
<div class="head">
    <div><h1>Ingreso de stock</h1><p>Registra las entradas de materiales y herramientas.</p></div>
    <div class="acts">
        <a class="btn ghost" href="{{ route('inventory.tools.create') }}"><x-icon name="plus" /> Nuevo activo en catálogo</a>
        <button class="btn" data-dialog="dlg-stock"><x-icon name="plusbox" /> Registrar entrada</button>
    </div>
</div>

<div class="cols u-mt-6">
    <div>
        <div class="sec"><h2>Stock bajo</h2></div>
        <div class="stack">
            @forelse($lowStock as $t)
                <a class="item" href="{{ route('inventory.stock.index', ['tool' => $t->id]) }}">
                    <span class="tile warn"><x-icon :name="$t->icon" /></span>
                    <span class="item-main"><b>{{ $t->name }}</b><small>{{ $t->code }} · {{ $t->warehouse?->name ?? 'Sin almacén' }}</small></span>
                    <span class="item-end"><b>{{ $t->quantity }}</b><small>mín. {{ $t->minimum_stock }}</small></span>
                </a>
            @empty
                <div class="empty">Ningún activo está por debajo del mínimo.</div>
            @endforelse
        </div>
    </div>
    <div>
        <div class="sec"><h2>Últimas entradas</h2></div>
        <div class="stack">
            @forelse($recent as $log)
                <div class="item"><span class="item-main"><b>{{ $log->details }}</b><small>{{ $log->user?->name }} · {{ $log->created_at?->format('d/m/Y H:i') }}</small></span></div>
            @empty
                <div class="empty">Aún no hay entradas registradas.</div>
            @endforelse
        </div>
    </div>
</div>

<dialog id="dlg-stock" @if(old('_form') === 'stock' || $preselect) data-autoopen @endif>
    <div class="dlg-head"><h2>Registrar entrada</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <form method="post" action="{{ route('inventory.stock.store') }}">
            @csrf
            <input type="hidden" name="_form" value="stock">
            <label class="f">Activo del catálogo
                <select name="tool_id" required>
                    <option value="">Selecciona</option>
                    @foreach($tools as $t)<option value="{{ $t->id }}" @selected(old('tool_id', $preselect) == $t->id)>{{ $t->code }} · {{ $t->name }} (hay {{ $t->quantity }})</option>@endforeach
                </select>
            </label>
            <p class="hint">¿No está en el catálogo? Primero regístralo con «Nuevo activo en catálogo».</p>
            <label class="f">Unidades recibidas<input type="number" min="1" name="quantity" value="{{ old('quantity', 1) }}" required></label>
            <button class="btn block">Sumar al inventario</button>
        </form>
    </div>
</dialog>
@endsection

@section('fab')<button class="fab" data-dialog="dlg-stock" aria-label="Registrar entrada"><x-icon name="plus" /></button>@endsection
