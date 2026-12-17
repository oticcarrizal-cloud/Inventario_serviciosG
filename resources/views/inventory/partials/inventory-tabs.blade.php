<nav class="subtabs inventory-tabs" aria-label="Secciones de inventario">
    @if($includeTypeSelector ?? false)
        <select class="subtab on inventory-tab-select" name="tipo" form="inventory-filters" data-autosubmit aria-label="Tipo de activo">
            <option value="" @selected(! in_array(request('tipo'), ['material', 'herramienta'], true))>Insumos y equipos</option>
            <option value="material" @selected(request('tipo') === 'material')>Insumos</option>
            <option value="herramienta" @selected(request('tipo') === 'herramienta')>Equipos</option>
        </select>
    @else
        <a class="subtab {{ request()->routeIs('inventory.tools.*') ? 'on' : '' }}" href="{{ route('inventory.tools.index') }}"><x-icon name="box" /> Insumos y equipos</a>
    @endif
    @if(auth()->user()->hasPermission('stock.manage'))
        <a class="subtab {{ request()->routeIs('inventory.stock.*') ? 'on' : '' }}" href="{{ route('inventory.stock.index') }}"><x-icon name="plusbox" /> Ingreso de stock</a>
    @endif
    @if(auth()->user()->hasPermission('counts.manage'))
        <a class="subtab {{ request()->routeIs('inventory.counts.*') ? 'on' : '' }}" href="{{ route('inventory.counts.index') }}"><x-icon name="count" /> Conteo físico</a>
    @endif
    @if(auth()->user()->hasPermission('warehouses.view'))<a class="subtab {{ request()->routeIs('inventory.warehouses.*') ? 'on' : '' }}" href="{{ route('inventory.warehouses.index') }}"><x-icon name="map-pin" /> Almacenes</a>@endif
    @if(auth()->user()->hasPermission('loans.manage'))<a class="subtab {{ request()->routeIs('inventory.loans.*') ? 'on' : '' }}" href="{{ route('inventory.loans.index') }}"><x-icon name="swap" /> Préstamos</a>@endif
    @if(auth()->user()->hasPermission('attentions.manage'))<a class="subtab {{ request()->routeIs('inventory.attentions.*') ? 'on' : '' }}" href="{{ route('inventory.attentions.index') }}"><x-icon name="truck" /> Atenciones externas</a>@endif
    @if(auth()->user()->hasPermission('local_works.manage'))<a class="subtab {{ request()->routeIs('inventory.local-works.*') ? 'on' : '' }}" href="{{ route('inventory.local-works.index') }}"><x-icon name="wrench" /> Trabajo local</a>@endif
</nav>
<div class="inventory-mobile-controls">
    <details class="inventory-mobile-menu">
        <summary aria-label="Secciones de inventario" title="Secciones de inventario"><x-icon name="more-vertical" /></summary>
        <nav class="inventory-mobile-options" aria-label="Secciones de inventario">
            <a class="inventory-mobile-option {{ request()->routeIs('inventory.tools.*') ? 'on' : '' }}" href="{{ route('inventory.tools.index') }}"><x-icon name="box" /> Insumos y equipos</a>
            @if(auth()->user()->hasPermission('stock.manage'))
                <a class="inventory-mobile-option {{ request()->routeIs('inventory.stock.*') ? 'on' : '' }}" href="{{ route('inventory.stock.index') }}"><x-icon name="plusbox" /> Ingreso de stock</a>
            @endif
            @if(auth()->user()->hasPermission('counts.manage'))
                <a class="inventory-mobile-option {{ request()->routeIs('inventory.counts.*') ? 'on' : '' }}" href="{{ route('inventory.counts.index') }}"><x-icon name="count" /> Conteo físico</a>
            @endif
            @if(auth()->user()->hasPermission('warehouses.view'))<a class="inventory-mobile-option {{ request()->routeIs('inventory.warehouses.*') ? 'on' : '' }}" href="{{ route('inventory.warehouses.index') }}"><x-icon name="map-pin" /> Almacenes</a>@endif
            @if(auth()->user()->hasPermission('loans.manage'))<a class="inventory-mobile-option {{ request()->routeIs('inventory.loans.*') ? 'on' : '' }}" href="{{ route('inventory.loans.index') }}"><x-icon name="swap" /> Préstamos</a>@endif
            @if(auth()->user()->hasPermission('attentions.manage'))<a class="inventory-mobile-option {{ request()->routeIs('inventory.attentions.*') ? 'on' : '' }}" href="{{ route('inventory.attentions.index') }}"><x-icon name="truck" /> Atenciones externas</a>@endif
            @if(auth()->user()->hasPermission('local_works.manage'))<a class="inventory-mobile-option {{ request()->routeIs('inventory.local-works.*') ? 'on' : '' }}" href="{{ route('inventory.local-works.index') }}"><x-icon name="wrench" /> Trabajo local</a>@endif
        </nav>
    </details>
    <form class="search inventory-mobile-search" method="get">
        @foreach(['status', 'warehouse_id', 'tipo', 'ver'] as $filter)
            @if(request()->filled($filter))<input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">@endif
        @endforeach
        <label class="sr" for="inventory-mobile-query">Buscar en esta vista</label>
        <x-icon name="search" />
        <input id="inventory-mobile-query" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar">
    </form>
</div>
