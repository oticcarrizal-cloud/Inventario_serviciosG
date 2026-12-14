@extends('inventory.layout')
@section('title', 'Registrar atención')
@section('heading', 'Atenciones externas')
@section('back', route('inventory.attentions.index'))
@section('content')
@php($oldItems = is_array(old('items')) ? old('items') : [])
@php($oldToolIds = collect($oldItems)->filter(fn ($item) => is_array($item) && isset($item['tool_id']))->pluck('tool_id')->map(fn ($id) => (string) $id)->all())
@php($oldSelectedTools = $tools->filter(fn ($tool) => in_array((string) $tool->id, $oldToolIds, true)))

<a class="back hide-m" href="{{ route('inventory.attentions.index') }}"><x-icon name="back" /> Atenciones externas</a>
<div class="head">
    <div><h1>Registrar atención externa</h1><p>Indica el lugar, la descripción y los materiales o herramientas que saldrán.</p></div>
</div>

<div class="card">
    <form method="post" action="{{ route('inventory.attentions.store') }}" data-attention-form>
        @csrf
        <label class="f">Lugar donde se realizará la atención
            <input name="location" value="{{ old('location') }}" required maxlength="255" placeholder="Sector, comunidad, dirección o referencia">
        </label>
        <label class="f">Descripción
            <textarea name="description" maxlength="2000" placeholder="Describe el trabajo o la atención">{{ old('description') }}</textarea>
        </label>
        <label class="f">Materiales y herramientas
            <select data-attention-select @disabled($tools->isEmpty())>
                <option value="" selected disabled>Selecciona un material o herramienta</option>
                @foreach($tools as $tool)
                    <option value="{{ $tool->id }}"
                        data-tool-name="{{ $tool->name }}"
                        data-quantity="{{ $tool->quantity }}"
                        data-unit="{{ $tool->unit }}"
                        data-type="{{ $tool->asset_type === 'material' ? 'Material' : 'Herramienta' }}"
                        @disabled(in_array((string) $tool->id, $oldToolIds, true))>
                        {{ $tool->name }} · {{ $tool->quantity }} {{ $tool->unit }} disponibles
                    </option>
                @endforeach
            </select>
            @if($tools->isEmpty())<small>No hay materiales ni herramientas disponibles para salida.</small>@endif
        </label>
        <p class="hint">Al seleccionar un artículo aparecerá el campo para indicar cuántas unidades se llevarán.</p>
        <div class="attention-items" data-attention-items>
            @foreach($oldItems as $index => $oldItem)
                @if(is_array($oldItem))
                    @php($tool = $tools->firstWhere('id', (int) ($oldItem['tool_id'] ?? 0)))
                    @if($tool)
                        <div class="attention-item" data-attention-item data-item-index="{{ $index }}" data-tool-id="{{ $tool->id }}">
                            <input type="hidden" name="items[{{ $index }}][tool_id]" value="{{ $tool->id }}">
                            <div class="attention-item-info">
                                <b>{{ $tool->name }}</b>
                                <small>{{ $tool->asset_type === 'material' ? 'Material' : 'Herramienta' }} · {{ $tool->quantity }} {{ $tool->unit }} disponibles</small>
                            </div>
                            <label class="f">Cantidad a llevar
                                <input type="number" name="items[{{ $index }}][quantity]" value="{{ $oldItem['quantity'] ?? '' }}" min="1" max="{{ $tool->quantity }}" required>
                            </label>
                            <button class="btn sm ghost" type="button" data-remove-attention-item>Quitar</button>
                        </div>
                    @endif
                @endif
            @endforeach
        </div>
        <p class="empty" data-attention-empty @if($oldSelectedTools->isNotEmpty()) hidden @endif>Selecciona al menos un material o herramienta.</p>
        <div class="btn-row u-mt-14">
            <a class="btn ghost" href="{{ route('inventory.attentions.index') }}">Cancelar</a>
            <button class="btn" @disabled($tools->isEmpty())>Registrar salida</button>
        </div>
    </form>
</div>
@endsection
