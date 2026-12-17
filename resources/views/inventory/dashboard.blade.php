@extends('inventory.layout')
@section('title', 'Inicio')
@section('content')
@php($u = auth()->user())
@php($pct = $stats['total'] > 0 ? round(100 * $stats['available'] / $stats['total']) : 0)

@if($u->hasPermission('dashboard.admin'))
<div class="admin-dashboard-top">
    <section class="hero admin-hero">
        <div class="hero-row"><div><div class="big">{{ number_format($stats['available']) }}</div><div class="hero-sub">unidades disponibles de {{ number_format($stats['total']) }}</div></div><p class="hero-note">Panel de control del sistema municipal de inventario.</p></div>
        <div class="meter"><progress class="progress-fill meter-progress" value="{{ $pct }}" max="100" aria-label="{{ $pct }}% disponible"></progress></div>
    </section>
    <div class="admin-kpis">
        @if($u->hasPermission('loans.manage'))<a class="stat" href="{{ route('inventory.loans.index') }}"><b>{{ $stats['loaned'] }}</b><span>Unidades prestadas</span></a>@endif
        @if($u->hasPermission('tools.manage'))<a class="stat" href="{{ route('inventory.tools.index', ['status' => 'En mantenimiento']) }}"><b>{{ $stats['maintenance'] }}</b><span>En mantenimiento</span></a>@endif
        @if($u->hasPermission('users.manage'))<a class="stat" href="{{ route('inventory.admin.users') }}"><b>{{ $activeUsers }}</b><span>Usuarios activos</span></a>@endif
        @if($u->hasPermission('incidents.manage'))<a class="stat" href="{{ route('inventory.incidents.index') }}"><b>{{ $stats['incidents'] }}</b><span>Incidencias pendientes</span></a>@endif
    </div>
</div>
<div class="admin-dashboard-layout">
    <div class="admin-dashboard-main">
        <div class="sec"><h2>Actividad del sistema</h2></div>
        <div class="grid g2">
            <div class="card"><h3>Usuarios activos por rol</h3>
                @php($roleMax = max(1, (int) $adminMetrics['roles']->max('users_count')))
                <div class="admin-bars">
                    @foreach($adminMetrics['roles'] as $role)
                        @php($value = (int) $role->users_count)
                        <div class="admin-bar-row"><span>{{ $role->name }}</span><div class="admin-bar"><progress class="progress-fill admin-bar-progress" value="{{ $value }}" max="{{ $roleMax }}" aria-label="{{ $value }} de {{ $roleMax }}"></progress></div><b>{{ $value }}</b></div>
                    @endforeach
                </div>
            </div>
            <div class="card"><h3>Soporte técnico</h3>
                <div class="admin-big-number">{{ $adminMetrics['ticketsOpen'] }}</div><p class="muted">Tickets abiertos o en proceso</p>
                <div class="admin-progress"><progress class="progress-fill admin-progress-value" value="{{ $adminMetrics['ticketsTotal'] - $adminMetrics['ticketsOpen'] }}" max="{{ max(1, $adminMetrics['ticketsTotal']) }}" aria-label="Tickets resueltos"></progress></div>
                <small class="muted">{{ $adminMetrics['ticketsTotal'] }} tickets registrados en total</small>
                @if($u->hasPermission('support.view'))<p class="u-mt-12"><a href="{{ route('inventory.support') }}">Atender solicitudes →</a></p>@endif
            </div>
            @if($u->hasPermission('backups.manage'))<div class="card"><h3>Base de datos</h3><div class="admin-big-number">{{ $adminMetrics['tables'] }}</div><p class="muted">Tablas detectadas en el motor actual</p><p class="u-mt-12"><a href="{{ route('inventory.backups.index') }}">Ver respaldos y diagnóstico →</a></p></div>@endif
            <div class="card"><h3>Incidencias de inventario</h3><div class="admin-big-number">{{ $stats['incidents'] }}</div><p class="muted">Pendientes de atención</p><p class="u-mt-12"><a href="{{ route('inventory.incidents.index') }}">Revisar incidencias →</a></p></div>
        </div>
    </div>
    <aside class="admin-quick-rail"><div class="sec"><h2>Accesos rápidos</h2></div>
        @if($u->hasPermission('users.manage'))<a class="qa" href="{{ route('inventory.admin.users') }}"><x-icon name="users" />Usuarios</a>@endif
        @if($u->hasPermission('roles.manage'))<a class="qa" href="{{ route('inventory.admin.roles') }}"><x-icon name="shield" />Roles y permisos</a>@endif
        @if($u->hasPermission('warehouses.view'))<a class="qa" href="{{ route('inventory.warehouses.index') }}"><x-icon name="map-pin" />Almacenes</a>@endif
        @if($u->hasPermission('backups.manage'))<a class="qa" href="{{ route('inventory.backups.index') }}"><x-icon name="db" />Respaldos</a>@endif
        @if($u->hasPermission('audit.view'))<a class="qa" href="{{ route('inventory.admin.audit') }}"><x-icon name="shield" />Auditoría</a>@endif
        @if($u->hasPermission('support.view'))<a class="qa" href="{{ route('inventory.support') }}"><x-icon name="life-buoy" />Soporte técnico</a>@endif
    </aside>
</div>
@else
<section class="hero"><div class="hero-row"><div><div class="big">{{ number_format($stats['available']) }}</div><div class="hero-sub">unidades disponibles de {{ number_format($stats['total']) }}</div></div><p class="hero-note">@if($u->hasPermission('dashboard.director')) Resumen de la gestión y decisiones pendientes. @else Tu operación de hoy: préstamos, ingresos y conteos. @endif</p></div><div class="meter"><progress class="progress-fill meter-progress" value="{{ $pct }}" max="100" aria-label="{{ $pct }}% disponible"></progress></div></section>
<div class="grid g4 stats-2 u-mt-14">
    @if($u->hasPermission('loans.manage'))<a class="stat" href="{{ route('inventory.loans.index') }}"><b>{{ $stats['loaned'] }}</b><span>Unidades prestadas</span></a>@endif
    @if($u->hasPermission('tools.manage'))<a class="stat" href="{{ route('inventory.tools.index', ['status' => 'En mantenimiento']) }}"><b>{{ $stats['maintenance'] }}</b><span>En mantenimiento</span></a>@endif
    @if($u->hasPermission('stock.manage'))<a class="stat" href="{{ route('inventory.stock.index') }}"><b>{{ $lowStock }}</b><span>Con stock bajo</span></a>@endif
</div>
<nav class="quick quick-rail {{ $u->hasPermission('dashboard.assistant') ? 'quick-assistant' : '' }}" aria-label="Accesos rápidos">
    @if($u->hasPermission('reports.view'))<a class="qa" href="{{ route('inventory.reports.index') }}"><x-icon name="chart" /><span class="tip">Reportes</span></a>@endif
    @if($u->hasPermission('warehouses.view'))<a class="qa" href="{{ route('inventory.warehouses.index') }}"><x-icon name="map-pin" /><span class="tip">Almacenes</span></a>@endif
    @if($u->hasPermission('loans.manage'))<a class="qa" href="{{ route('inventory.loans.index', ['nuevo' => 1]) }}"><x-icon name="swap" /><span class="tip">Registrar préstamo</span></a>@endif
    @if($u->hasPermission('stock.manage'))<a class="qa" href="{{ route('inventory.stock.index') }}"><x-icon name="plusbox" /><span class="tip">Ingreso de stock</span></a>@endif
    @if($u->hasPermission('incidents.manage'))<a class="qa" href="{{ route('inventory.incidents.index', ['nueva' => 1]) }}"><x-icon name="alert" /><span class="tip">Reportar incidencia</span></a>@endif
    @if($u->hasPermission('counts.manage'))<a class="qa" href="{{ route('inventory.counts.index') }}"><x-icon name="count" /><span class="tip">Conteo físico</span></a>@endif
    @if($u->hasPermission('tools.manage'))<a class="qa" href="{{ route('inventory.tools.create') }}"><x-icon name="plus" /><span class="tip">Registrar activo</span></a>@endif
    @if($u->hasPermission('attentions.manage'))<a class="qa" href="{{ route('inventory.attentions.index') }}"><x-icon name="map-pin" /><span class="tip">Atenciones externas</span></a>@endif
</nav>
@endif

@if($u->hasPermission('dashboard.director'))
<div class="sec"><h2>Mantenimiento</h2><a href="{{ route('inventory.tools.index', ['status'=>'En mantenimiento']) }}">Ver inventario</a></div>
<div class="stack">
    @forelse($dueMaintenance as $tool)
        @php($days = (int) now()->startOfDay()->diffInDays($tool->next_maintenance->startOfDay(), false))
        <a class="item" href="{{ route('inventory.tools.show', $tool) }}">
            <span class="tile {{ $days < 0 ? 'bad' : 'warn' }}"><x-icon name="wrench" /></span>
            <span class="item-main"><b>{{ $tool->name }}</b><small>{{ $tool->code }} · {{ $tool->next_maintenance->format('d/m/Y') }}</small></span>
        </a>
    @empty<div class="empty">No hay mantenimientos próximos.</div>@endforelse
</div>
@endif

@if($u->hasPermission('dashboard.assistant'))
    <div class="sec"><h2>Préstamos en curso</h2><a href="{{ route('inventory.loans.index') }}">Ver todos</a></div>
    <div class="stack">
        @forelse($activeLoans as $loan)
            <a class="item" href="{{ route('inventory.loans.index') }}">
                <span class="tile info"><x-icon :name="$loan->tool?->icon ?? 'wrench'" /></span>
                <span class="item-main"><b>{{ $loan->tool?->name }}</b><small>{{ $loan->borrower_name }} · {{ $loan->department }}</small></span>
                <span class="item-end"><small>{{ $loan->issued_at->diffForHumans() }}</small></span>
            </a>
        @empty
            <div class="empty">No hay préstamos abiertos.</div>
        @endforelse
    </div>
@endif


@endsection
