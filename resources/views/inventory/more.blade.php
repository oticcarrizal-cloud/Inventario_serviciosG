@extends('inventory.layout')
@section('title', 'Más')
@section('content')
@php($u = auth()->user())
@php($nav = \App\Support\Nav::for($u))
<div class="card more-user u-mb-16">
    <span class="av">{{ $u->initial() }}</span>
    <div><b>{{ $u->name }}</b><small>{{ $u->roleLabel() }} · {{ $u->email }}</small></div>
</div>

@foreach($nav['groups'] as $group => $items)
    <div class="sec"><h2>{{ $group }}</h2></div>
    <div class="card u-p-8">
        @foreach($items as $item)
            <a class="nav-link {{ $item['active'] ? 'on' : '' }}" href="{{ route($item['route']) }}">
                <x-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                <span class="badge" data-live-badge="{{ $item['key'] }}" @if($item['badge'] === 0) hidden @endif>{{ $item['badge'] }}</span>
            </a>
        @endforeach
    </div>
@endforeach

<form method="post" action="{{ route('logout') }}" class="u-mt-22">@csrf
    <button class="btn danger block"><x-icon name="out" /> Cerrar sesión</button>
</form>
@endsection
