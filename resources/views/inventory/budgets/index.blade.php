@extends('inventory.layout')
@section('title', 'Presupuesto')
@section('content')
@php($money = fn ($n) => 'Bs. '.number_format((float) $n, 2, ',', '.'))
<div class="head">
    <div><h1>Presupuesto de reposición y mantenimiento</h1><p>Asigna recursos por departamento y sigue cuánto se ha comprometido.</p></div>
</div>

<form class="toolbar" method="get">
    <select name="anio" data-autosubmit aria-label="Año">
        @foreach(range(now()->year + 1, now()->year - 3) as $y)<option @selected($year === $y)>{{ $y }}</option>@endforeach
    </select>
</form>

<div class="grid g3 stats-2">
    <div class="stat"><b>{{ $money($totalAssigned) }}</b><span>Asignado</span></div>
    <div class="stat"><b>{{ $money($totalCommitted) }}</b><span>Comprometido</span></div>
    <div class="stat"><b>{{ $money($totalAssigned - $totalCommitted) }}</b><span>Disponible</span></div>
</div>

<div class="grid g2 u-mt-14">
    <div class="stat"><b>{{ $money($replacementNeed) }}</b><span>Reposición estimada (pérdidas, faltantes y bajas)</span></div>
    <div class="stat"><b>{{ $money($maintenanceCost) }}</b><span>Gasto en mantenimiento {{ $year }}</span></div>
</div>

<div class="sec"><h2>Asignación por departamento</h2></div>
<form method="post" action="{{ route('inventory.budgets.update') }}" class="stack">
    @csrf
    <input type="hidden" name="year" value="{{ $year }}">
    @foreach($rows as $row)
        @php($pct = $row['amount'] > 0 ? min(100, round(100 * $row['committed'] / $row['amount'])) : 0)
        <div class="card">
            <div class="budget-row">
                <b class="u-text-16">{{ $row['department'] }}</b>
                <label class="sr" for="amt-{{ $row['id'] }}">Monto asignado a {{ $row['department'] }}</label>
                <input id="amt-{{ $row['id'] }}" class="budget-amount" type="number" min="0" step="0.01" name="amounts[{{ $row['id'] }}]" value="{{ old('amounts.'.$row['id'], $row['amount']) }}" placeholder="Monto (Bs.)">
            </div>
            <div class="bar budget-progress {{ $row['available'] < 0 ? 'over' : '' }}"><progress class="progress-fill budget-progress-value {{ $row['available'] < 0 ? 'progress-over' : '' }}" max="100" value="{{ $pct }}" aria-label="{{ $pct }}% del presupuesto comprometido"></progress></div>
            <small class="muted">Comprometido {{ $money($row['committed']) }} ·
                <b class="{{ $row['available'] < 0 ? 'budget-negative' : 'budget-positive' }}">Disponible {{ $money($row['available']) }}</b></small>
        </div>
    @endforeach
    <div class="btn-row"><button class="btn">Guardar presupuesto</button></div>
    <p class="hint">Comprometido = costos de mantenimiento del año.</p>
</form>
@endsection
