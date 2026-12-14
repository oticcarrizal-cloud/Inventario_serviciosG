@extends('inventory.layout')
@section('title', 'Atenciones externas')
@section('content')
@include('inventory.partials.inventory-tabs')
<div class="head">
    <div><h1>Atenciones externas</h1><p>Salidas de materiales y herramientas a trabajos fuera de la Alcaldía.</p></div>
    <div class="acts"><a class="btn sm" href="{{ route('inventory.attentions.create') }}"><x-icon name="plus" /> Registrar atención</a></div>
</div>

<div class="record-table-wrap">
    <table class="record-table attention-table">
        <thead>
            <tr>
                <th scope="col">Lugar</th>
                <th scope="col">Registrada por</th>
                <th scope="col">Fecha de salida</th>
                <th scope="col">Descripción</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
    @forelse($attentions as $attention)
        @php($creator = trim(($attention->creator_name ?? '').' '.($attention->creator_surname ?? '')))
        <tr>
            <td data-label="Lugar">
                <b>{{ $attention->location }}</b>
                <small class="mobile-record-subtitle">{{ \Illuminate\Support\Carbon::parse($attention->started_at)->format('d/m/Y H:i') }}</small>
                <details class="mobile-record-details">
                    <summary>Más detalles</summary>
                    <dl>
                        <div><dt>Registrada por</dt><dd>{{ $creator ?: 'Usuario no disponible' }}</dd></div>
                        <div><dt>Descripción</dt><dd>{{ $attention->description ?: 'Sin descripción' }}</dd></div>
                    </dl>
                </details>
            </td>
            <td data-label="Registrada por">{{ $creator ?: 'Usuario no disponible' }}</td>
            <td data-label="Fecha de salida">{{ \Illuminate\Support\Carbon::parse($attention->started_at)->format('d/m/Y H:i') }}</td>
            <td class="attention-record-description" data-label="Descripción">{{ $attention->description ?: 'Sin descripción' }}</td>
            <td data-label="Estado">
                <span class="chip {{ $attention->status === 'En curso' ? 'warn' : 'ok' }}">{{ $attention->status }}</span>
            </td>
            <td data-label="Acciones">
                <div class="table-actions">
                    @if($attention->status === 'En curso')
                        <a class="icon-btn table-action" href="{{ route('inventory.attentions.arrival', $attention->id) }}" aria-label="Registrar llegada de {{ $attention->location }}" title="Registrar llegada">
                            <x-icon name="check" />
                        </a>
                    @endif
                    <a class="icon-btn table-action" href="{{ route('inventory.attentions.show', $attention->id) }}" aria-label="Ver detalles de {{ $attention->location }}" title="Ver detalles">
                        <x-icon name="eye" />
                    </a>
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="record-empty">Aún no hay atenciones externas registradas.</td></tr>
    @endforelse
        </tbody>
    </table>
</div>
{{ $attentions->links() }}
@endsection

@section('fab')<a class="fab" href="{{ route('inventory.attentions.create') }}" aria-label="Registrar atención"><x-icon name="plus" /></a>@endsection
