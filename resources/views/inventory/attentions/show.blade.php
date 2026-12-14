@extends('inventory.layout')
@section('title', 'Detalle de atención')
@section('heading', 'Atenciones externas')
@section('back', route('inventory.attentions.index'))
@section('content')
@php($creator = trim(($attention->creator_name ?? '').' '.($attention->creator_surname ?? '')))
@php($inProgress = $attention->status === 'En curso')

<a class="back hide-m" href="{{ route('inventory.attentions.index') }}"><x-icon name="back" /> Atenciones externas</a>
<div class="head">
    <div><h1>{{ $attention->location }}</h1><p>{{ $inProgress ? 'Atención en curso' : 'Atención culminada' }}</p></div>
    <span class="chip {{ $inProgress ? 'warn' : 'ok' }}">{{ $attention->status }}</span>
</div>

<div class="grid g2 attention-details">
    <div class="card">
        <h2>Datos de la atención</h2>
        <p><b>Lugar:</b> {{ $attention->location }}</p>
        <p><b>Descripción:</b> {{ $attention->description ?: 'Sin descripción' }}</p>
        <p><b>Registrada:</b> {{ \Illuminate\Support\Carbon::parse($attention->started_at)->format('d/m/Y H:i') }}</p>
    </div>
    <div class="card">
        <h2>Responsable de la salida</h2>
        <p>{{ $creator ?: 'Usuario no disponible' }}</p>
        @if($attention->completed_at)
            <p class="muted">Llegada registrada: {{ \Illuminate\Support\Carbon::parse($attention->completed_at)->format('d/m/Y H:i') }}</p>
        @endif
    </div>
</div>

<div class="sec"><h2>Materiales y herramientas</h2></div>
@if($items->isNotEmpty())
    @php($columnSize = max(1, (int) ceil($items->count() / 2)))
    <div class="attention-detail-columns">
        @foreach($items->chunk($columnSize) as $columnItems)
            <div class="stack">
                @foreach($columnItems as $item)
                    <div class="item attention-detail-item">
                        <span class="tile"><x-icon :name="$item->asset_type === 'material' ? 'package' : 'wrench'" /></span>
                        <span class="item-main">
                            <b>{{ $item->tool_name }}</b>
                            <small>{{ $item->tool_code }} · {{ $item->asset_type === 'material' ? 'Material' : 'Herramienta' }}</small>
                            <small>Salieron {{ $item->quantity_taken }} {{ $item->unit }}</small>
                            @if(! $inProgress)
                                @if($item->asset_type === 'material')
                                    <small>Quedaron {{ $item->quantity_returned }} {{ $item->unit }} · usados {{ $item->quantity_taken - $item->quantity_returned }}</small>
                                @else
                                    <small>Llegaron {{ $item->quantity_returned }} de {{ $item->quantity_taken }}</small>
                                @endif
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
@else
    <div class="empty">Esta atención no tiene artículos registrados.</div>
@endif

@if($inProgress)
    <div class="btn-row u-mt-18">
        <a class="btn" href="{{ route('inventory.attentions.arrival', $attention->id) }}">Verificar llegada</a>
    </div>
@endif

@endsection
