@extends('inventory.layout')
@section('title', 'Reportes')
@section('content')
<div class="head reports-head">
    <div><h1>Reportes generados</h1><p>Historial de reportes exportados por la Dirección.</p></div>
    <details class="report-picker">
        <summary><x-icon name="download" /> Exportar reportes</summary>
        <div class="report-options" aria-label="Opciones de exportación">
            @foreach(['inventario' => 'Inventario', 'prestamos' => 'Préstamos', 'mantenimiento' => 'Mantenimiento', 'perdidas' => 'Pérdidas', 'general' => 'General (todo)'] as $type => $label)
                <div class="report-option"><span>{{ $label }}</span><span class="report-option-actions">
                    <a class="export-file export-pdf" href="{{ route('inventory.export', ['tipo' => $type, 'formato' => 'pdf']) }}" data-no-skeleton aria-label="Exportar {{ $label }} en PDF" title="PDF"><x-icon name="file-pdf" /></a>
                    <a class="export-file export-csv" href="{{ route('inventory.export', ['tipo' => $type, 'formato' => 'csv']) }}" data-no-skeleton aria-label="Exportar {{ $label }} en CSV" title="CSV"><x-icon name="file-spreadsheet" /></a>
                </span></div>
            @endforeach
        </div>
    </details>
</div>
<div class="record-table-wrap">
    <table class="record-table">
        <thead><tr><th>Fecha</th><th>Director</th><th>Reporte</th><th>Formato</th></tr></thead>
        <tbody>
        @forelse($reports as $report)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($report->generated_at)->format('d/m/Y H:i') }}</td><td>{{ $report->director_name }}</td><td><b>{{ ucfirst($report->report_type) }}</b></td><td><span class="chip info">{{ strtoupper($report->format) }}</span></td></tr>
        @empty
            <tr><td colspan="4" class="record-empty">Todavía no hay reportes generados por la Dirección.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $reports->links() }}
@endsection
