@extends('inventory.layout')
@section('title','Soporte técnico')
@section('content')
<div class="head"><div><h1>Soporte técnico</h1><p>{{ $adminMode ? 'Selecciona un ticket del listado para revisar y responder.' : 'Registra solicitudes y consulta las respuestas del administrador.' }}</p></div></div>
@if(! $adminMode && auth()->user()->hasPermission('support.create'))
<div class="support-create"><details class="support-create-details"><summary class="btn"><x-icon name="plus" /> Nueva solicitud</summary>
    <form class="support-create-form" method="post" action="{{ route('inventory.support.ticket') }}">@csrf
        <label class="f">Asunto<input name="subject" maxlength="180" required></label>
        <label class="f">Descripción<textarea name="description" maxlength="3000" required placeholder="Indica qué estabas haciendo y qué ocurrió. No incluyas contraseñas ni claves de API."></textarea></label>
        <button class="btn">Enviar solicitud</button>
    </form>
</details></div>
@endif
<div class="support-list-header"><h2>{{ $adminMode ? 'Tickets recibidos' : 'Mis solicitudes' }}</h2></div>
<div class="support-list" role="list">
@forelse($tickets as $ticket)
    <details class="support-ticket-row" role="listitem">
        <summary>
            <span class="support-ticket-subject"><b>{{ $ticket->subject }}</b>@if($adminMode)<small>{{ $ticket->requester_name }} · {{ $ticket->requester_email }}</small>@endif</span>
            <span class="support-ticket-date">{{ \Illuminate\Support\Carbon::parse($ticket->created_at)->format('d/m/Y H:i') }}</span>
            <span class="chip {{ $ticket->status === 'Resuelto' ? 'ok' : ($ticket->status === 'En proceso' ? 'info' : 'warn') }}">{{ $ticket->status }}</span>
            <x-icon name="next" />
        </summary>
        <div class="support-ticket-detail">
            <p>{{ $ticket->description }}</p>
            @if(!empty($ticket->admin_response))<div class="support-response"><b>Respuesta del administrador</b><p>{{ $ticket->admin_response }}</p>@if(!empty($ticket->responded_at))<small>{{ \Illuminate\Support\Carbon::parse($ticket->responded_at)->format('d/m/Y H:i') }}</small>@endif</div>@endif
            @if($adminMode)
                <form method="post" action="{{ route('inventory.support.respond', $ticket->id) }}" class="support-reply-form">@csrf
                    <label class="f">Respuesta<textarea name="response" rows="3" maxlength="3000" required>{{ $ticket->admin_response }}</textarea></label>
                    <div class="support-reply-actions"><label class="f">Estado<select name="status"><option value="En proceso" @selected($ticket->status === 'En proceso')>En proceso</option><option value="Resuelto" @selected($ticket->status === 'Resuelto')>Resuelto</option></select></label><button class="btn">Enviar respuesta</button></div>
                </form>
            @endif
        </div>
    </details>
@empty
    <div class="empty">{{ $adminMode ? 'No hay tickets recibidos.' : 'Aún no has enviado solicitudes de soporte.' }}</div>
@endforelse
</div>
{{ $tickets->links() }}
@endsection
