@extends('inventory.layout')
@section('title', 'Verificar llegada')
@section('heading', 'Atenciones externas')
@section('back', route('inventory.attentions.show', $attention->id))
@section('content')

<a class="back hide-m" href="{{ route('inventory.attentions.show', $attention->id) }}"><x-icon name="back" /> Detalle de atención</a>
<div class="head">
    <div><h1>Verificar llegada</h1><p>{{ $attention->location }}</p></div>
    <span class="chip warn">En curso</span>
</div>

<form class="attention-arrival" method="post" action="{{ route('inventory.attentions.close', $attention->id) }}">
    @csrf
    <p class="hint">Verifica cada artículo: las herramientas deben regresar completas y en los materiales indica cuánto quedó disponible.</p>
    <div class="stack">
        @foreach($items as $item)
            <div class="item attention-return-item">
                <span class="item-main">
                    <b>{{ $item->tool_name }}</b>
                    <small>{{ $item->tool_code }} · Salieron {{ $item->quantity_taken }} {{ $item->unit }}</small>
                </span>
                <label class="f">{{ $item->asset_type === 'material' ? 'Cantidad restante' : 'Cantidad recibida' }}
                    <input type="number" name="returned[{{ $item->id }}]" value="{{ old('returned.'.$item->id, '') }}" min="0" max="{{ $item->quantity_taken }}" placeholder="{{ $item->asset_type === 'material' ? '0 a '.$item->quantity_taken : $item->quantity_taken }}" required>
                </label>
            </div>
        @endforeach
    </div>
    @if($items->isNotEmpty())
        <button class="btn u-mt-14" data-confirm="¿Confirmas las cantidades recibidas y el material restante?">Verificar y marcar llegada</button>
    @else
        <div class="empty">Esta atención no tiene artículos registrados para verificar.</div>
    @endif
</form>
@endsection
