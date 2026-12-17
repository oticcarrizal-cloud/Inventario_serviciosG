@extends('inventory.layout')
@section('title', $tool->name)
@section('heading', 'Ficha del activo')
@section('back', route('inventory.tools.index'))
@section('content')
@php($u = auth()->user())
@php($canOps = $u->hasPermission('maintenance.manage'))
<a class="back hide-m" href="{{ route('inventory.tools.index') }}"><x-icon name="back" /> Inventario</a>

<div class="head">
    <div>
        <h1>{{ $tool->name }}</h1>
        <p>{{ $tool->code }} · {{ $tool->category?->name ?? 'Sin categoría' }}</p>
    </div>
    <div class="acts">
        @if($u->hasPermission('loans.manage') && $tool->status === 'Disponible' && $tool->quantity > 0)<button class="btn" data-dialog="dlg-loan"><x-icon name="swap" /> Prestar</button>@endif
        @if($u->hasPermission('stock.manage'))
            <a class="btn ghost" href="{{ route('inventory.stock.index', ['tool' => $tool->id]) }}"><x-icon name="plusbox" /> Ingreso de stock</a>
        @endif
        @if($u->hasPermission('tools.manage'))<a class="btn ghost" href="{{ route('inventory.tools.edit', $tool) }}"><x-icon name="edit" /> Editar</a>@endif
    </div>
</div>

<div class="cols">
    <div>
        <div class="card u-flex-row">
            @if($tool->photo_path)<img src="{{ route('inventory.tools.photo',$tool) }}" alt="Fotografía de {{ $tool->name }}" class="tool-photo">@else<span class="tile"><x-icon :name="$tool->icon" /></span>@endif
            <div class="u-flex-grow"><b class="u-text-17">{{ $tool->name }}</b><div class="muted">{{ $tool->warehouse?->name ?? 'Sin almacén asignado' }}</div></div>
            <span class="chip {{ $tool->status_class }}">{{ $tool->display_status }}</span>
        </div>

        <div class="grid g3 keep3 u-mb-14">
            <div class="stat"><b>{{ $tool->quantity }}</b><span>En almacén</span></div>
            <div class="stat"><b>{{ $activeLoans->sum('quantity') }}</b><span>Prestadas</span></div>
            <div class="stat"><b>{{ $tool->minimum_stock }}</b><span>Stock mínimo</span></div>
        </div>

        @if($tool->isLowStock())<div class="alert u-mb-14">Stock bajo: solo quedan {{ $tool->quantity }} unidad(es) y el mínimo es {{ $tool->minimum_stock }}.</div>@endif

        @if($tool->status === 'En mantenimiento' && $canOps)
            <div class="card u-mb-14">
                <b>Esta herramienta está en mantenimiento</b>
                <p class="muted maintenance-hint">Cuando termine la reparación registra el costo para volver a ponerla disponible.</p>
                <button class="btn soft" data-dialog="dlg-maint"><x-icon name="wrench" /> Finalizar mantenimiento</button>
            </div>
        @endif

        <div class="sec u-mt-6"><h2>Préstamos abiertos</h2></div>
        <div class="stack">
            @forelse($activeLoans as $loan)
                <div class="item">
                    <span class="tile info"><x-icon name="swap" /></span>
                    <span class="item-main"><b>{{ $loan->borrower_name }}</b><small>{{ $loan->department }} · {{ $loan->quantity }} und. · {{ $loan->issued_at->diffForHumans() }}</small></span>
                    @if($u->hasPermission('loans.manage'))<button class="btn sm" data-dialog="dlg-return" data-action="{{ route('inventory.loans.return', $loan) }}" data-title="{{ $tool->name }} · {{ $loan->borrower_name }}">Recibir</button>@endif
                </div>
            @empty
                <div class="empty">No hay unidades prestadas.</div>
            @endforelse
        </div>

        @if($history->isNotEmpty())
            <div class="sec"><h2>Últimas devoluciones</h2></div>
            <div class="stack">
                @foreach($history as $loan)
                    <div class="item">
                        <span class="item-main"><b>{{ $loan->borrower_name }}</b><small>{{ $loan->department }} · devuelto {{ $loan->returned_at->format('d/m/Y') }}</small></span>
                        <span class="chip {{ $loan->return_condition === 'Buen estado' ? 'ok' : 'warn' }}">{{ $loan->return_condition }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div>
        <div class="card">
            <h2>Detalles del activo</h2>
            <dl class="kv">
                <dt>Tipo</dt><dd>{{ $tool->asset_type === 'material' ? 'Material de Cuadrilla' : 'Herramienta' }}</dd>
                <dt>Presentación</dt><dd>{{ $tool->unit }}</dd>
                <dt>Condición</dt><dd>{{ $tool->condition }}</dd>
                <dt>Adquisición</dt><dd>{{ $tool->acquisition_date?->format('d/m/Y') ?? '—' }}</dd>
            </dl>
            <p class="muted tool-description"><b>Descripción:</b> {{ $tool->description ?: 'Sin descripción.' }}</p>
        </div>

        @if($canOps && $tool->status !== 'Dada de baja')
        @endif

        <div class="sec"><h2>Mantenimientos</h2></div>
        <div class="stack">
            @forelse($maintenance as $m)
                <div class="item">
                    <span class="tile warn"><x-icon name="wrench" /></span>
                    <span class="item-main"><b>{{ $m->description }}</b><small>{{ $m->performed_at->format('d/m/Y') }}{{ $m->department ? ' · '.$m->department : '' }}</small></span>
                    @if((float) $m->cost > 0)<span class="item-end"><b>Bs. {{ number_format($m->cost, 2, ',', '.') }}</b></span>@endif
                </div>
            @empty
                <div class="empty">Sin mantenimientos registrados.</div>
            @endforelse
        </div>
    </div>
</div>

@if($u->hasPermission('loans.manage'))
    @include('inventory.partials.loan-dialog', ['tools' => collect(), 'departments' => $departments, 'fixed' => $tool])
    @include('inventory.partials.return-dialog')
@endif

@if($canOps)
<dialog id="dlg-maint" @if(old('_form') === 'maint') data-autoopen @endif>
    <div class="dlg-head"><h2>Finalizar mantenimiento</h2><button type="button" class="icon-btn" data-close aria-label="Cerrar"><x-icon name="x" /></button></div>
    <div class="dlg-body">
        <form method="post" action="{{ route('inventory.maintenance.store', $tool) }}">
            @csrf
            <input type="hidden" name="_form" value="maint">
            <label class="f">Trabajo realizado<textarea name="description" required>{{ old('description') }}</textarea></label>
            <label class="f">Próxima revisión<input type="date" name="next_maintenance" value="{{ old('next_maintenance') }}"></label>
            <button class="btn block">Registrar y dejar disponible</button>
        </form>
    </div>
</dialog>
@endif
@endsection
