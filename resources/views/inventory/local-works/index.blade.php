@extends('inventory.layout')
@section('title', 'Trabajo local')
@section('content')
@include('inventory.partials.inventory-tabs')
<div class="head">
    <div><h1>Trabajo local</h1><p>Materiales y herramientas utilizados en trabajos dentro de la Alcaldía.</p></div>
    <div class="acts"><a class="btn sm" href="{{ route('inventory.local-works.create') }}"><x-icon name="plus" /> Registrar trabajo</a></div>
</div>

<div class="record-table-wrap">
    <table class="record-table attention-table local-work-table">
        <thead>
            <tr>
                <th scope="col">Trabajo</th>
                <th scope="col">Registrado por</th>
                <th scope="col">Fecha de inicio</th>
                <th scope="col">Descripción</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
        @forelse($works as $work)
            @php($creator = trim(($work->creator_name ?? '').' '.($work->creator_surname ?? '')))
            <tr>
                <td data-label="Trabajo">
                    <b>{{ $work->work_name }}</b>
                    <small class="mobile-record-subtitle">{{ \Illuminate\Support\Carbon::parse($work->started_at)->format('d/m/Y H:i') }}</small>
                    <details class="mobile-record-details">
                        <summary>Más detalles</summary>
                        <dl>
                            <div><dt>Registrado por</dt><dd>{{ $creator ?: 'Usuario no disponible' }}</dd></div>
                            <div><dt>Descripción</dt><dd>{{ $work->description ?: 'Sin descripción' }}</dd></div>
                        </dl>
                    </details>
                </td>
                <td data-label="Registrado por">{{ $creator ?: 'Usuario no disponible' }}</td>
                <td data-label="Fecha de inicio">{{ \Illuminate\Support\Carbon::parse($work->started_at)->format('d/m/Y H:i') }}</td>
                <td data-label="Descripción" class="attention-record-description">{{ $work->description ?: 'Sin descripción' }}</td>
                <td data-label="Estado"><span class="chip {{ $work->status === 'En curso' ? 'warn' : 'ok' }}">{{ $work->status }}</span></td>
                <td data-label="Acciones">
                    <div class="table-actions">
                        @if($work->status === 'En curso')
                            <a class="icon-btn table-action" href="{{ route('inventory.local-works.completion', $work->id) }}" aria-label="Culminar trabajo {{ $work->work_name }}" title="Culminar trabajo"><x-icon name="check" /></a>
                        @endif
                        <a class="icon-btn table-action" href="{{ route('inventory.local-works.show', $work->id) }}" aria-label="Ver trabajo {{ $work->work_name }}" title="Ver detalles"><x-icon name="eye" /></a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="record-empty">Aún no hay trabajos locales registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $works->links() }}
@endsection

@section('fab')<a class="fab" href="{{ route('inventory.local-works.create') }}" aria-label="Registrar trabajo"><x-icon name="plus" /></a>@endsection