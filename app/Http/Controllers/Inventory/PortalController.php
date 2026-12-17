<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\RespondSupportTicketRequest;
use App\Http\Requests\Inventory\StoreSupportTicketRequest;
use App\Support\RoleNotifications;
use Illuminate\Support\Facades\DB;

class PortalController extends Controller
{
    public function notifications()
    {
        return view('inventory.notifications', ['items' => DB::table('user_notifications')->where('user_id', auth()->id())->latest()->paginate(20)]);
    }

    public function read(int $id)
    {
        DB::table('user_notifications')->where('user_id', auth()->id())->where('id', $id)->update(['read_at' => now(), 'updated_at' => now()]);

        return back();
    }

    public function readAll()
    {
        DB::table('user_notifications')->where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Todas las notificaciones fueron marcadas como leídas.');
    }

    public function support()
    {
        $query = DB::table('support_tickets')
            ->join('users', 'users.id', '=', 'support_tickets.user_id')
            ->select('support_tickets.*', 'users.name as requester_name', 'users.email as requester_email');

        if (! auth()->user()->hasPermission('support.manage')) {
            $query->where('support_tickets.user_id', auth()->id());
        }

        $tickets = $query->orderByRaw("CASE support_tickets.status WHEN 'Abierto' THEN 0 WHEN 'En proceso' THEN 1 ELSE 2 END")
            ->orderByDesc('support_tickets.created_at')->paginate(15);

        return view('inventory.support', [
            'tickets' => $tickets,
            'adminMode' => auth()->user()->hasPermission('support.manage'),
        ]);
    }

    public function ticket(StoreSupportTicketRequest $r)
    {
        $d = $r->validated();
        $ticketId = DB::table('support_tickets')->insertGetId($d + ['user_id' => auth()->id(), 'status' => 'Abierto', 'created_at' => now(), 'updated_at' => now()]);
        RoleNotifications::toRole('administrador', 'Nuevo ticket de soporte', 'Se recibió: '.$d['subject'], route('inventory.support'), auth()->id());

        return back()->with('success', 'Solicitud de soporte registrada.');
    }

    public function respondTicket(RespondSupportTicketRequest $r, int $ticket)
    {
        $data = $r->validated();
        $updated = DB::table('support_tickets')->where('id', $ticket)->update([
            'admin_response' => $data['response'],
            'status' => $data['status'],
            'responded_by' => auth()->id(),
            'responded_at' => now(),
            'updated_at' => now(),
        ]);
        abort_unless($updated > 0, 404);
        $ownerId = (int) DB::table('support_tickets')->where('id', $ticket)->value('user_id');
        RoleNotifications::toUser($ownerId, 'Respuesta a tu ticket de soporte', 'El administrador respondió tu solicitud: '.mb_substr($data['response'], 0, 180), route('inventory.support'));

        return back()->with('success', 'Respuesta de soporte registrada.');
    }

    public function legal(string $page)
    {
        abort_unless(in_array($page, ['privacidad', 'terminos', 'cookies'], true), 404);

        return view('inventory.legal', compact('page'));
    }
}
