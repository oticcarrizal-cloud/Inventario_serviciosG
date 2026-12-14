@extends('inventory.layout')
@section('title', 'Conteo físico')
@section('content')
@include('inventory.partials.inventory-tabs')
<div class="head">
    <div><h1>Conteo físico</h1><p>Compara lo que hay en el almacén con lo registrado en el sistema.</p></div>
    <div class="acts"><button class="btn" data-dialog="dlg-count"><x-icon name="plus" /> Iniciar conteo</button></div>
</div>

<div class="stack">
    @forelse($counts as $c)
        <a class="item" href="{{ route('inventory.counts.show', $c) }}">
            <span class="tile {{ $c->status === 'Cerrado' ? '' : 'warn' }}"><x-icon name="count" /></span>
            <span class="item-main"><b>{{ $c->warehouse?->name }}</b><small>{{ $c->items_count }} ítems · inició {{ $c->starter?->name }} · {{ $c->created_at->format('d/m/Y H:i') }}</small></span>
            <span class="chip {{ $c->status === 'Cerrado' ? 'ok' : 'warn' }}">{{ $c->status }}</span>
        </a>
    @empty
        <div class="empty">Aún no se han hecho conteos físicos.</div>
    @endforelse
</div>
{{ $counts->links() }}

<dialog id="dlg-count" @if(old('_form') === 'count') data-autoopen @endif>
    <div class="dlg-head"><h2>Iniciar conteo</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <p class="dlg-sub">Se listarán todas las herramientas registradas en el almacén elegido para que cuentes cada una.</p>
        <form method="post" action="{{ route('inventory.counts.store') }}">
            @csrf
            <input type="hidden" name="_form" value="count">
            <label class="f">Almacén
                <select name="warehouse_id" required><option value="">Selecciona</option>@foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select>
            </label>
            <button class="btn block">Comenzar</button>
        </form>
    </div>
</dialog>
@endsection

@section('fab')<button class="fab" data-dialog="dlg-count" aria-label="Iniciar conteo"><x-icon name="plus" /></button>@endsection
