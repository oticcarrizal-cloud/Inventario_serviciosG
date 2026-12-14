@extends('inventory.layout')
@section('title', 'Culminar trabajo local')
@section('heading', 'Trabajo local')
@section('back', route('inventory.local-works.show', $work->id))
@section('content')
<a class="back hide-m" href="{{ route('inventory.local-works.show', $work->id) }}"><x-icon name="back" /> Detalle del trabajo</a>
<div class="head">
    <div><h1>Culminar trabajo</h1><p>{{ $work->work_name }}</p></div>
    <span class="chip warn">En curso</span>
</div>

<form class="attention-arrival" method="post" action="{{ route('inventory.local-works.complete', $work->id) }}">
    @csrf
    <p class="hint">Registra las herramientas recibidas y la cantidad de material que quedó disponible al terminar el trabajo.</p>
    <div class="stack">
        @foreach($items as $item)
            <div class="item attention-return-item">
                <span class="item-main">
                    <b>{{ $item->tool_name }}</b>
                    <small>{{ $item->tool_code }} · Se utilizaron {{ $item->quantity_taken }} {{ $item->unit }}</small>
                </span>
                <label class="f">{{ $item->asset_type === 'material' ? 'Cantidad restante' : 'Cantidad recibida' }}
                    <input type="number" name="returned[{{ $item->id }}]" value="{{ old('returned.'.$item->id, '') }}" min="0" max="{{ $item->quantity_taken }}" placeholder="{{ $item->asset_type === 'material' ? '0 a '.$item->quantity_taken : $item->quantity_taken }}" required>
                </label>
            </div>
        @endforeach
    </div>
    @if($items->isNotEmpty())
        <button class="btn u-mt-14" data-confirm="¿Confirmas la culminación del trabajo y las cantidades registradas?">Culminar trabajo</button>
    @else
        <div class="empty">Este trabajo no tiene artículos registrados para culminar.</div>
    @endif
</form>
@endsection