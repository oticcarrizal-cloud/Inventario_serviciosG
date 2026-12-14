<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfilePreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_updates_preferences_and_closes_other_sessions(): void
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

        $this->actingAs($user);

        $this->get(route('inventory.profile.edit'))
            ->assertOk()
            ->assertSee('data-dialog="dlg-profile-password"', false)
            ->assertSee('Cambiar contraseña')
            ->assertSee('Sesiones activas')
            ->assertSee('Preferencias del sistema');

        $this->withSession(['_token' => 'test'])
            ->put(route('inventory.profile.preferences.update'), [
                'locale' => 'en',
                'timezone' => 'UTC',
                'theme' => 'dark',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('en', $user->locale);
        $this->assertSame('UTC', $user->timezone);
        $this->assertSame('dark', $user->theme);

        $this->put(route('inventory.profile.password.update'), [
            'current_password' => 'incorrecta',
            'password' => 'NuevaClave#2026x',
            'password_confirmation' => 'otraClave#2026x',
        ])->assertSessionHasErrors([
            'current_password' => 'The current password is incorrect.',
            'password' => 'The password confirmation does not match.',
        ]);

        $user->locale = 'es';
        $user->save();
        $this->put(route('inventory.profile.password.update'), [
            'current_password' => 'Carrizal#2026x',
            'password' => 'NuevaClave#2026x',
            'password_confirmation' => 'otraClave#2026x',
        ])->assertSessionHasErrors([
            'password' => 'La confirmación de la contraseña no coincide.',
        ]);

        $this->put(route('inventory.profile.password.update'), [
            'current_password' => 'Carrizal#2026x',
            'password' => 'NuevaClave#2026x',
            'password_confirmation' => 'NuevaClave#2026x',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertTrue(Hash::check('NuevaClave#2026x', $user->fresh()->password));

        $this->get(route('inventory.profile.edit'))->assertOk();
        $currentSessionId = DB::table('active_sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->value('id');
        $this->assertNotNull($currentSessionId);

        DB::table('active_sessions')->where('id', $currentSessionId)->update([
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Chrome',
            'last_activity' => now()->timestamp + 10,
        ]);
        DB::table('active_sessions')->insert([
            ['id' => 'otra-sesion', 'user_id' => $user->id, 'ip_address' => '10.0.0.2', 'user_agent' => 'Firefox Mobile', 'last_activity' => now()->timestamp],
            ['id' => 'sesion-opera', 'user_id' => $user->id, 'ip_address' => '10.0.0.6', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36 OPR/106.0.0.0', 'last_activity' => now()->timestamp],
            ['id' => 'sesion-vieja', 'user_id' => $user->id, 'ip_address' => '10.0.0.5', 'user_agent' => 'Opera', 'last_activity' => now()->subHours(49)->timestamp],
        ]);

        $profileResponse = $this->get(route('inventory.profile.edit'))
            ->assertOk()
            ->assertSee('Celular')
            ->assertSee('profile-browser-chrome', false)
            ->assertSee('profile-browser-smartphone', false)
            ->assertSee('profile-browser-opera', false);
        $this->assertStringNotContainsString('10.0.0.5', $profileResponse->getContent());

        $this->post(route('inventory.profile.sessions.logout-other'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('active_sessions', ['id' => 'otra-sesion']);
        $this->assertGreaterThan(0, DB::table('active_sessions')->where('user_id', $user->id)->count());

        $otherUser = User::create([
            'name' => 'Director',
            'username' => 'director',
            'email' => 'director@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'director',
            'is_active' => true,
        ]);
        DB::table('active_sessions')->insert([
            ['id' => 'sesion-a-cerrar', 'user_id' => $user->id, 'ip_address' => '10.0.0.3', 'user_agent' => 'iPhone Mobile Safari', 'last_activity' => now()->timestamp],
            ['id' => 'sesion-ajena', 'user_id' => $otherUser->id, 'ip_address' => '10.0.0.4', 'user_agent' => 'Firefox', 'last_activity' => now()->timestamp],
        ]);

        $this->post(route('inventory.profile.sessions.logout', 'sesion-a-cerrar'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('active_sessions', ['id' => 'sesion-a-cerrar']);
        $this->assertDatabaseHas('active_sessions', ['id' => 'sesion-ajena', 'user_id' => $otherUser->id]);
        $this->assertGreaterThan(0, DB::table('active_sessions')->where('user_id', $user->id)->count());
    }
}
