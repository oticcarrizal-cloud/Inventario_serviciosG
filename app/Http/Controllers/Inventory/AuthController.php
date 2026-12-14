<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\LoginRequest;
use App\Http\Requests\Inventory\ResetPasswordRequest;
use App\Http\Requests\Inventory\SendPasswordResetLinkRequest;
use App\Models\AuditLog;
use App\Services\Sessions\SessionRegistry;
use App\Support\AdminAlerts;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function show()
    {
        return view('inventory.auth.login');
    }

    public function login(LoginRequest $r)
    {
        $data = $r->validated();

        // Límite de intentos: 5 por minuto por usuario y dirección IP
        $key = Str::lower($data['login']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withErrors(['login' => "Demasiados intentos. Vuelve a intentarlo en {$seconds} segundos."])->onlyInput('login');
        }

        // Se puede entrar con el correo o con el nombre de usuario
        $field = str_contains($data['login'], '@') ? 'email' : 'username';

        $ok = Auth::attempt(
            [$field => $data['login'], 'password' => $data['password'], 'is_active' => true],
            $r->boolean('remember')
        );

        if (! $ok) {
            RateLimiter::hit($key, 60);
            if (RateLimiter::attempts($key) === 5) {
                $identifier = mb_substr(preg_replace('/[\x00-\x1F\x7F]/', ' ', trim($data['login'])) ?? '', 0, 100);
                AdminAlerts::notify(
                    'Intentos reiterados de inicio de sesión',
                    'Se registraron 5 intentos fallidos en un minuto para «'.$identifier
                        .'» desde la IP '.($r->ip() ?? 'desconocida').'.',
                    route('inventory.admin.audit')
                );
            }

            return back()->withErrors(['login' => 'Usuario o contraseña incorrectos, o la cuenta está deshabilitada.'])->onlyInput('login');
        }

        RateLimiter::clear($key);
        $r->session()->regenerate();
        AuditLog::record('Inicio de sesión');

        return redirect()->intended(route('inventory.dashboard'));
    }

    public function forgot()
    {
        return view('inventory.auth.forgot');
    }

    public function sendResetLink(SendPasswordResetLinkRequest $r)
    {
        $status = Password::sendResetLink($r->only('email'));
        $message = $status === Password::RESET_THROTTLED
            ? 'Espera un minuto antes de solicitar otro enlace.'
            : 'Si el correo corresponde a una cuenta, recibirás un enlace. Usa siempre el más reciente: solicitar otro invalida el anterior.';

        return back()->with($status === Password::RESET_THROTTLED ? 'error' : 'success', $message)
            ->withInput($r->only('email'));
    }

    public function resetForm(Request $r, string $token)
    {
        return view('inventory.auth.reset', ['token' => $token, 'email' => $r->query('email')]);
    }

    public function resetPassword(ResetPasswordRequest $r)
    {
        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
        });
        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('success', 'La contraseña se restableció correctamente.');
        }

        $message = match ($status) {
            Password::INVALID_TOKEN => 'El enlace venció, ya fue reemplazado por uno nuevo o ya se utilizó. Solicita otro enlace e intenta con el correo más reciente.',
            Password::RESET_THROTTLED => 'Espera un minuto antes de solicitar otro enlace.',
            default => 'No se pudo restablecer la contraseña. Verifica el correo e intenta solicitar un enlace nuevo.',
        };

        return back()->withErrors(['email' => $message]);
    }

    public function logout(Request $r, SessionRegistry $sessions)
    {
        $sessions->forget($r->session()->getId());
        AuditLog::record('Cierre de sesión');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }
}
