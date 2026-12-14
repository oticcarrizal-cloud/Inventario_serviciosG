@php($nav = \App\Support\Nav::for(auth()->user()))
    {{-- Menú lateral (escritorio) --}}
    <aside class="side">
        <a class="brand" href="{{ route('inventory.dashboard') }}"><img src="{{ asset('inventory/logo.png') }}" alt="Alcaldía de Carrizal"></a>
        @foreach($nav['groups'] as $group => $items)
            @php($items = array_values(array_filter($items, fn ($i) => ! in_array($i['key'], ['notifications', 'profile', 'loans', 'attentions', 'settings'], true))))
            @continue(empty($items))
            <div class="side-title">{{ $group }}</div>
            @foreach($items as $item)
                <a class="nav-link {{ $item['active'] ? 'on' : '' }}" href="{{ route($item['route']) }}">
                    <x-icon :name="$item['icon']" />
                    <span>{{ $item['label'] }}</span>
                    <span class="badge" data-live-badge="{{ $item['key'] }}" @if($item['badge'] === 0) hidden @endif>{{ $item['badge'] }}</span>
                </a>
            @endforeach
        @endforeach
    </aside>

