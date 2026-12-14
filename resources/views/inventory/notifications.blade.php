@extends('inventory.layout')
@section('title','Notificaciones')
@section('content')
<div class="head"><div><h1>Notificaciones</h1><p>Alertas y avisos del sistema.</p></div><form method="post" action="{{ route('inventory.notifications.read-all') }}">@csrf<button class="btn ghost">Marcar todo como leído</button></form></div>
@forelse($items as $item)
<div class="item"><span class="item-main"><b>{{ $item->title }}</b><small>{{ $item->body }}</small><small>{{ \Illuminate\Support\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</small>@if(!empty($item->url))<small><a href="{{ $item->url }}">Abrir detalle</a></small>@endif</span>
<span class="item-end">@if(!$item->read_at)<form method="post" action="{{ route('inventory.notifications.read',$item->id) }}">@csrf<button class="icon-btn" title="Marcar como leído"><x-icon name="check" /></button></form>@else<span class="chip">Leída</span>@endif</span></div>
@empty<div class="empty">No tienes notificaciones.</div>@endforelse
{{ $items->links() }}
@endsection
