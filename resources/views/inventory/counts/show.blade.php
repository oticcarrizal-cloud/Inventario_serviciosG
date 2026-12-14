@extends('inventory.layout')
@section('title', 'Conteo físico')
@section('heading', 'Conteo físico')
@section('back', route('inventory.counts.index'))
@section('content')
@php($open = $count->status === 'En curso')
<a class="back hide-m" href="{{ route('inventory.counts.index') }}"><x-icon name="back" /> Conteos</a>
<div class="head">
    <div><h1>{{ $count->warehouse?->name }}</h1><p>{{ $open ? 'Cuenta cada herramienta y registra la cantidad que encuentras.' : 'Cerrado el '.$count->closed_at?->format('d/m/Y H:i') }}</p></div>
    <span class="chip {{ $open ? 'warn' : 'ok' }}">{{ $count->status }}</span>
</div>

@if($open)
<form method="post" action="{{ route('inventory.counts.update', $count) }}">
    @csrf @method('PUT')
    <input type="hidden" name="page" value="{{ $items->currentPage() }}">
@endif

<div class="count-columns">
    @php($columnSize = max(1, (int) ceil($items->count() / 2)))
    @foreach($items->getCollection()->chunk($columnSize) as $columnItems)
        <div class="stack">
            @foreach($columnItems as $item)
                @php($diff = $item->difference())
                <div class="item">
                    <span class="tile"><x-icon :name="$item->tool->icon" /></span>
                    <span class="item-main"><b>{{ $item->tool->name }}</b><small>{{ $item->tool->code }} · en sistema: {{ $item->expected_quantity }}</small></span>
                    @if($open)
                        <input class="count-input" type="number" min="0" inputmode="numeric" name="counted[{{ $item->id }}]" value="{{ old('counted.'.$item->id, $item->counted_quantity) }}" placeholder="—" aria-label="Cantidad contada de {{ $item->tool->name }}">
                    @else
                        <span class="item-end">
                            <b>{{ $item->counted_quantity }}</b>
                            <span class="chip {{ $diff === 0 ? 'ok' : ($diff < 0 ? 'bad' : 'info') }}">{{ $diff === 0 ? 'Coincide' : ($diff < 0 ? 'Faltan '.abs($diff) : 'Sobran '.$diff) }}</span>
                        </span>
                    @endif
                </div>
            @endforeach
        </div>
    @endforeach
</div>
{{ $items->links() }}

@if($open)
    <label class="f u-mt-16">Observaciones<textarea name="notes" placeholder="Opcional">{{ old('notes', $count->notes) }}</textarea></label>
    <p class="hint">Al cerrar, los faltantes se envían automáticamente como incidencias para que el administrador las revise.</p>
    <div class="btn-row">
        <button class="btn ghost" name="action" value="save">Guardar avance</button>
        <button class="btn" name="action" value="close" data-confirm="¿Cerrar el conteo? Ya no podrá modificarse.">Cerrar conteo</button>
    </div>
</form>
@elseif($count->notes)
    <div class="card u-mt-16"><b>Observaciones</b><p class="muted">{{ $count->notes }}</p></div>
@endif
@endsection
