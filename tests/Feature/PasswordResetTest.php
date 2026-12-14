<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_latest_reset_link_works_and_replaced_link_is_rejected(): void
    {
        Notification::fake();
        $user = User::create([
            'name' => 'Asistente',
            'username' => 'asistente',
            'email' => 'asistente@carrizal.test',
            'password' => 'OldPassword#2026',
            'role' => 'asistente',
            'is_active' => true,
        ]);

        $this->from('/recuperar-clave')->post('/recuperar-clave', ['email' => $user->email])
            ->assertRedirect('/recuperar-clave')
            ->assertSessionHas('success');

        $notification = Notification::sent($user, ResetPassword::class)->first();
        $oldToken = $notification->token;
        $resetUrl = $notification->toMail($user)->actionUrl;
        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/restablecer-clave/', $resetUrl);

        Carbon::setTestNow(now()->addSeconds(61));
        $this->from('/recuperar-clave')->post('/recuperar-clave', ['email' => $user->email])
            ->assertRedirect('/recuperar-clave')
            ->assertSessionHas('success');
        Carbon::setTestNow();

        $newToken = Notification::sent($user, ResetPassword::class)->last()->token;

        $this->from('/restablecer-clave/'.$oldToken.'?email='.$user->email)
            ->post('/restablecer-clave', [
                'token' => $oldToken,
                'email' => $user->email,
                'password' => 'NewPassword#2026',
                'password_confirmation' => 'NewPassword#2026',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame(120, config('auth.passwords.users.expire'));
        Carbon::setTestNow(now()->addMinutes(61));
        $this->post('/restablecer-clave', [
            'token' => $newToken,
            'email' => $user->email,
            'password' => 'NewPassword#2026',
            'password_confirmation' => 'NewPassword#2026',
        ])->assertRedirect('/login')->assertSessionHas('success');
        Carbon::setTestNow();

        $this->assertTrue(Hash::check('NewPassword#2026', $user->fresh()->password));
    }

    public function test_short_password_validation_is_in_spanish(): void
    {
        Notification::fake();
        $user = User::create([
            'name' => 'Asistente',
            'username' => 'asistente',
            'email' => 'asistente@carrizal.test',
            'password' => 'OldPassword#2026',
            'role' => 'asistente',
            'is_active' => true,
        ]);

        $this->post('/recuperar-clave', ['email' => $user->email]);
        $token = Notification::sent($user, ResetPassword::class)->first()->token;

        $this->from('/restablecer-clave/'.$token.'?email='.$user->email)
            ->post('/restablecer-clave', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'corta',
                'password_confirmation' => 'corta',
            ])
            ->assertSessionHasErrors([
                'password' => 'La contraseña debe tener al menos 10 caracteres.',
            ]);
    }
}