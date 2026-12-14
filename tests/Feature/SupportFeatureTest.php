<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupportFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_support_page_lists_only_the_current_users_tickets_and_new_requests(): void
    {
        $user = User::create([
            'name' => 'Asistente',
            'username' => 'soporte-asistente',
            'email' => 'soporte-asistente@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'asistente',
            'is_active' => true,
        ]);
        $otherUser = User::create([
            'name' => 'Director',
            'username' => 'soporte-director',
            'email' => 'soporte-director@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'director',
            'is_active' => true,
        ]);
        User::create([
            'name' => 'Administrador',
            'username' => 'soporte-admin',
            'email' => 'soporte-admin@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'administrador',
            'is_active' => true,
        ]);
        $this->actingAs($user);

        DB::table('support_tickets')->insert([
            [
                'user_id' => $user->id,
                'subject' => 'Mi solicitud visible',
                'description' => 'No carga el inventario',
                'status' => 'Abierto',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'user_id' => $otherUser->id,
                'subject' => 'Solicitud privada de otra persona',
                'description' => 'Detalle privado',
                'status' => 'Abierto',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->get(route('inventory.support'))
            ->assertOk()
            ->assertSee('Mis solicitudes')
            ->assertSee('class="support-ticket-row"', false)
            ->assertSee('Mi solicitud visible')
            ->assertSee('No carga el inventario')
            ->assertDontSee('Solicitud privada de otra persona');

        $this->from(route('inventory.support'))
            ->post(route('inventory.support.ticket'), [
                'subject' => 'Nueva solicitud',
                'description' => 'Necesito asistencia',
            ])
            ->assertRedirect(route('inventory.support'));

        $this->get(route('inventory.support'))
            ->assertOk()
            ->assertSee('Nueva solicitud')
            ->assertSee('Necesito asistencia');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => User::where('role', 'administrador')->value('id'),
            'title' => 'Nuevo ticket de soporte',
        ]);
    }
    public function test_administrator_can_answer_a_ticket_and_requester_can_read_the_response(): void
    {
        $requester = User::create([
            'name' => 'Director de Prueba',
            'username' => 'director-ticket',
            'email' => 'director-ticket@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'director',
            'is_active' => true,
        ]);
        $admin = User::create([
            'name' => 'Administrador de Prueba',
            'username' => 'admin-ticket',
            'email' => 'admin-ticket@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'administrador',
            'is_active' => true,
        ]);
        $ticketId = DB::table('support_tickets')->insertGetId([
            'user_id' => $requester->id,
            'subject' => 'Error al guardar',
            'description' => 'La pantalla muestra un error.',
            'status' => 'Abierto',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('inventory.support'))
            ->assertOk()
            ->assertSee('Tickets recibidos')
            ->assertSee('Error al guardar')
            ->assertSee('Director de Prueba');

        $this->actingAs($admin)
            ->post(route('inventory.support.respond', $ticketId), [
                'response' => 'Se corrigió el permiso. Prueba nuevamente.',
                'status' => 'Resuelto',
            ])
            ->assertRedirect(route('inventory.support'));

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $requester->id,
            'title' => 'Respuesta a tu ticket de soporte',
        ]);

        $this->actingAs($requester)
            ->get(route('inventory.support'))
            ->assertOk()
            ->assertSee('Se corrigió el permiso. Prueba nuevamente.')
            ->assertSee('Resuelto');
    }

}
