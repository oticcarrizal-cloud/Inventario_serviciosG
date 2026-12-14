<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProfileEmailChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_change_is_pending_until_signed_link_is_confirmed(): void
    {
        $user = User::create([
            'name' => 'Asistente',
            'surname' => 'Prueba',
            'username' => 'asistente',
            'email' => 'asistente@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'asistente',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('inventory.profile.edit'))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertDontSee('name="name"', false)
            ->assertDontSee('name="surname"', false)
            ->assertDontSee('name="username"', false);

        $this->post(route('inventory.profile.email.request'), ['email' => 'nuevo@carrizal.test'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('asistente@carrizal.test', $user->email);
        $this->assertSame('nuevo@carrizal.test', $user->pending_email);

        $signedUrl = URL::temporarySignedRoute(
            'inventory.profile.email.verify',
            now()->addHour(),
            ['user' => $user->id, 'hash' => sha1('nuevo@carrizal.test')],
            false
        );

        auth()->logout();
        $this->get($signedUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('nuevo@carrizal.test', $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNotNull($user->email_verified_at);
    }
}
