@extends('inventory.layout')
@section('title','Reportes')
@section('content')
<div class="head reports-head">
<div><h1>Reportes</h1><p>Exporta la información operativa del inventario.</p></div>
<details class="report-picker">
<summary><x-icon name="download" /> Exportar reportes</summary>
<div class="report-options" aria-label="Opciones de exportación">
@foreach(['inventario' => 'Inventario', 'prestamos' => 'Préstamos', 'mantenimiento' => 'Mantenimiento', 'perdidas' => 'Pérdidas', 'general' => 'General (todo)'] as $type => $label)
<div class="report-option">
<span>{{ $label }}</span>
<span class="report-option-actions">
<a class="export-file export-pdf" href="{{ route('inventory.export', ['tipo' => $type, 'formato' => 'pdf']) }}" data-no-skeleton aria-label="Exportar {{ $label }} en PDF" title="PDF"><x-icon name="file-pdf" /></a>
<a class="export-file export-csv" href="{{ route('inventory.export', ['tipo' => $type, 'formato' => 'csv']) }}" data-no-skeleton aria-label="Exportar {{ $label }} en CSV" title="CSV"><x-icon name="file-spreadsheet" /></a>
</span>
</div>
@endforeach
</div>
</details>
</div>
<div class="grid g4 stats-2 reports-stats">
<div class="stat"><b>{{ number_format($kpis['total']) }}</b><span>Unidades registradas</span></div>
<div class="stat"><b>{{ $kpis['availability'] }}%</b><span>Disponibilidad</span></div>
<div class="stat"><b>{{ $kpis['loaned'] }}</b><span>Unidades prestadas</span></div>
<div class="stat"><b>{{ number_format($kpis['maintenance']) }}</b><span>En mantenimiento</span></div>
</div>
<div class="sec"><h2>Uso por departamento ({{ $year }})</h2></div>
<div class="card">
@php($maxLoans=max(1,(int)$usage->max('loans')))
@forelse($usage as $row)<div class="barrow"><span>{{ $row->department ?: 'Sin departamento' }}</span><div class="bar"><progress class="progress-fill chart-progress" value="{{ $row->loans }}" max="{{ $maxLoans }}" aria-label="{{ $row->loans }} de {{ $maxLoans }} préstamos"></progress></div><b>{{ $row->loans }} <small class="muted">({{ $row->units }} und.)</small></b></div>
@empty<p class="muted">No hay préstamos registrados este año.</p>@endforelse
</div>
<div class="sec"><h2>Préstamos pendientes de devolución</h2></div>
<div class="stack">@forelse($overdue as $loan)<div class="item"><span class="item-main"><b>{{ $loan->tool?->name }}</b><small>{{ $loan->borrower_name }} · {{ $loan->department }} · {{ $loan->quantity }} und.</small></span><span class="chip warn">{{ $loan->issued_at->diffForHumans(null,true) }}</span></div>@empty<div class="empty">No hay préstamos vencidos.</div>@endforelse</div>
@endsection
