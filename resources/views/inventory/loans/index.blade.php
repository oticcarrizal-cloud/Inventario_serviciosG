@extends('inventory.layout')
@section('title', 'Préstamos')
@section('content')
@include('inventory.partials.inventory-tabs')
<div class="head loan-head">
    <div><h1>Préstamos y devoluciones</h1><p>Registra las salidas y verifica el estado al recibir las herramientas.</p></div>
    <form class="acts" method="get" action="{{ route('inventory.loans.index') }}">
        <button class="btn sm" type="button" data-dialog="dlg-loan"><x-icon name="plus" /> Nuevo préstamo</button>
        <select class="inventory-loan-filter" name="ver" data-autosubmit aria-label="Filtrar préstamos">
            <option value="todos" @selected($view === 'todos')>Todos</option>
            <option value="activos" @selected($view === 'activos')>En préstamo</option>
            <option value="historial" @selected($view === 'historial')>Recibidos</option>
        </select>
    </form>
</div>

<div class="record-table-wrap">
    <table class="record-table loan-table">
        <thead>
            <tr>
                <th scope="col">Activo</th>
                <th scope="col">Prestatario</th>
                <th scope="col">Departamento</th>
                <th scope="col">Cantidad</th>
                <th scope="col">Fecha de salida</th>
                <th scope="col">Estado</th>
                <th scope="col">Acciones</th>
            </tr>
        </thead>
        <tbody>
    @forelse($loans as $loan)
        @php($late = ! $loan->returned_at && $loan->issued_at->lt(now()->subDays(\App\Http\Controllers\Inventory\ReportController::OVERDUE_DAYS)))
        <tr>
            <td data-label="Activo">
                <b>{{ $loan->tool?->name ?? 'Activo eliminado' }}</b>
                <small class="mobile-record-subtitle">{{ $loan->borrower_name }}</small>
                <details class="mobile-record-details">
                    <summary>Más detalles</summary>
                    <dl>
                        <div><dt>Documento</dt><dd>{{ $loan->borrower_id_number }}</dd></div>
                        <div><dt>Departamento</dt><dd>{{ $loan->department ?: 'Sin departamento' }}</dd></div>
                        <div><dt>Cantidad</dt><dd>{{ $loan->quantity }} {{ $loan->tool?->unit ?? 'unidades' }}</dd></div>
                        <div><dt>Fecha de salida</dt><dd>{{ $loan->issued_at->format('d/m/Y H:i') }}</dd></div>
                    </dl>
                </details>
            </td>
            <td data-label="Prestatario">{{ $loan->borrower_name }}<small>{{ $loan->borrower_id_number }}</small></td>
            <td data-label="Departamento">{{ $loan->department ?: 'Sin departamento' }}</td>
            <td data-label="Cantidad">{{ $loan->quantity }} {{ $loan->tool?->unit ?? 'unidades' }}</td>
            <td data-label="Fecha de salida">{{ $loan->issued_at->format('d/m/Y H:i') }}</td>
            <td data-label="Estado">
                @if($loan->returned_at)
                    <span class="chip {{ $loan->return_condition === 'Buen estado' ? 'ok' : 'warn' }}">{{ $loan->return_condition }}</span>
                    <small>Recibido {{ $loan->returned_at->format('d/m/Y') }}</small>
                @else
                    @if($late)
                        <span class="chip bad">Fuera de plazo</span>
                        <small>{{ $loan->issued_at->diffForHumans(null, true) }} desde la salida</small>
                    @else
                        <span class="chip info">En préstamo</span>
                    @endif
                @endif
            </td>
            <td data-label="Acciones">
                @if(! $loan->returned_at)
                    <button class="icon-btn table-action" type="button" data-dialog="dlg-return" data-action="{{ route('inventory.loans.return', $loan) }}" data-title="{{ $loan->tool?->name }} · {{ $loan->borrower_name }}" aria-label="Registrar devolución de {{ $loan->tool?->name }} para {{ $loan->borrower_name }}" title="Registrar devolución">
                        <x-icon name="check" />
                    </button>
                @else
                    <span class="muted">—</span>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="record-empty">No hay préstamos en esta vista.</td></tr>
    @endforelse
        </tbody>
    </table>
</div>
{{ $loans->links() }}

@include('inventory.partials.loan-dialog', ['fixed' => null])
@include('inventory.partials.return-dialog')
@endsection

@section('fab')<button class="fab" data-dialog="dlg-loan" aria-label="Nuevo préstamo"><x-icon name="plus" /></button>@endsection
