@extends('inventory.layout')
@section('title', 'Respaldos')
@section('content')
<div class="head">
    <div><h1>Respaldos y datos</h1><p>Copias de seguridad, integridad y estado operativo de la base de datos.</p></div>
    <div class="acts">
        <form method="post" action="{{ route('inventory.backups.create') }}">@csrf<button class="btn"><x-icon name="db" /> Crear respaldo ahora</button></form>
    </div>
</div>

<nav class="subtabs" aria-label="Secciones de respaldos">
    <a class="subtab on" href="#tab-respaldos" data-backup-tab="respaldos">Respaldos</a>
    <a class="subtab" href="#tab-datos" data-backup-tab="datos">Datos y base de datos</a>
</nav>
<section id="tab-respaldos" data-backup-panel="respaldos">
<div class="cols">
    <div>
        <div class="sec u-mt-0"><h2>Copias de seguridad</h2></div>
        <div class="stack">
            @forelse($backups as $b)
                <div class="item">
                    <span class="tile"><x-icon name="db" /></span>
                    <span class="item-main"><b>{{ $b['name'] }}</b><small>{{ $b['date']->format('d/m/Y H:i') }} · {{ number_format($b['size'] / 1024, 1, ',', '.') }} KB</small></span>
                    <a class="icon-btn" data-no-skeleton href="{{ route('inventory.backups.download', $b['name']) }}" aria-label="Descargar"><x-icon name="download" /></a>
                    <form method="post" action="{{ route('inventory.backups.destroy', $b['name']) }}">@csrf @method('DELETE')
                        <button class="icon-btn" data-confirm="¿Eliminar este respaldo?" aria-label="Eliminar"><x-icon name="trash" /></button>
                    </form>
                </div>
            @empty
                <div class="empty">Aún no hay respaldos. Crea el primero.</div>
            @endforelse
        </div>
        <div class="card u-mt-14">
            <b>Restaurar un respaldo</b>
            <p class="muted u-mt-6 u-mb-8">Por seguridad se hace desde el servidor, nunca desde la web:</p>
            <code>php artisan inventory:restore respaldo-AAAAMMDD-HHMMSS.json</code>
            <p class="hint u-mt-10 u-mb-0">Reemplaza los datos operativos incluidos y conserva las cuentas de usuario. Solo acepta respaldos v2 firmados con la misma APP_KEY. Descarga los respaldos y guárdalos fuera del servidor.</p>
        </div>
    </div>

    <div>
        <div class="sec u-mt-0"><h2>Integridad de los datos</h2></div>
        <div class="integrity-summary {{ count($issues) === 0 ? 'is-ok' : 'is-warning' }}">
            <span class="integrity-summary-icon"><x-icon name="{{ count($issues) === 0 ? 'check' : 'alert' }}" /></span>
            <span><b>{{ count($issues) === 0 ? 'Integridad correcta' : count($issues).' observación(es) por revisar' }}</b><small>{{ count($issues) === 0 ? 'No se detectaron datos incompletos.' : 'Se encontraron registros que requieren revisión.' }}</small></span>
        </div>
        @if(count($issues) > 0)
            <div class="integrity-issues">
                @foreach($issues as $issue)
                    <a class="integrity-issue" href="{{ route('inventory.tools.edit', $issue['tool']) }}">
                        <span><b>{{ $issue['title'] }}</b><small>{{ $issue['tool']->code }} · {{ $issue['tool']->name }}</small></span>
                        <x-icon name="next" />
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
</section>
<section id="tab-datos" data-backup-panel="datos" hidden>
    <div class="grid g3 stats-2">
        <div class="stat"><b><span class="chip {{ $healthStatus === 'ok' ? 'ok' : ($healthStatus === 'warning' ? 'warn' : 'off') }}">{{ $healthStatus === 'ok' ? 'Bien' : ($healthStatus === 'warning' ? 'Advertencia' : 'Crítico') }}</span></b><span>Estado de integridad</span><small>{{ count($issues) }} hallazgo(s) · {{ $criticalIssues }} crítico(s)</small></div>
        <div class="stat"><b><span class="chip ok">Conectada</span></b><span>Conexión con el motor de datos</span><small>La pantalla pudo consultar la base de datos.</small></div>
        <div class="stat"><b><span class="chip off">Sin monitoreo</span></b><span>Detección de intrusiones</span><small>No hay IDS/antimalware integrado.</small></div>
    </div>
    <div class="card u-mt-14">
        <h2>Diagnóstico de base de datos</h2>
        <p class="muted u-mt-8">La aplicación actual revisa inconsistencias de inventario, pero todavía no recopila métricas históricas de latencia, bloqueos, crecimiento o eventos de seguridad. Por eso no se muestra un gráfico de velas inventado ni se declara que un ataque esté detectado.</p>
        <p class="u-mt-10"><b>Recomendación:</b> incorporar una tarea programada que registre métricas periódicas y alertas verificables. Con esos datos podrá construirse un gráfico temporal real. Un gráfico OHLC/velas solo tendría sentido para representar rangos de latencia o carga por intervalo; para disponibilidad y alertas es más legible un gráfico de líneas.</p>
    </div>
    <div class="card u-mt-14">
        <h2>Qué significa cada estado</h2>
        <div class="stack u-mt-10">
            <div class="item"><span class="chip ok">Bien</span><span class="item-main"><b>Operación normal</b><small>Conexión disponible y verificaciones sin hallazgos.</small></span></div>
            <div class="item"><span class="chip warn">Advertencia</span><span class="item-main"><b>Irregularidades</b><small>Errores de integridad, respaldos atrasados o métricas fuera de umbral.</small></span></div>
            <div class="item"><span class="chip off">Crítico</span><span class="item-main"><b>Riesgo elevado</b><small>Fallo de conexión, corrupción confirmada o hallazgo crítico como un bien dado de baja que aún figura prestado. Las alertas de seguridad deben provenir de un monitor externo.</small></span></div>
        </div>
        <p class="hint u-mt-10">La detección de malware o intrusiones requiere controles externos del servidor, análisis de archivos, registros de acceso y monitoreo; no puede deducirse únicamente de las tablas SQL.</p>
    </div>
</section>
@endsection
