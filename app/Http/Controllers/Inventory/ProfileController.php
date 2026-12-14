<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\RequestEmailChangeRequest;
use App\Http\Requests\Inventory\UpdateProfilePasswordRequest;
use App\Http\Requests\Inventory\UpdateProfilePreferencesRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\Sessions\SessionRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $sessions = DB::table('active_sessions')
            ->where('user_id', $request->user()->id)
            ->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) {
                $userAgent = strtolower((string) ($session->user_agent ?? ''));
                $isMobile = preg_match('/mobile|android|iphone|ipad|ipod|tablet/', $userAgent) === 1;
                $session->device = $isMobile ? 'Celular' : 'Computadora';
                [$session->browser, $session->browser_icon] = match (true) {
                    str_contains($userAgent, 'opr/') || str_contains($userAgent, 'opera') => ['Opera', 'opera'],
                    str_contains($userAgent, 'edg/') || str_contains($userAgent, 'edgios') => ['Microsoft Edge', 'edge'],
                    str_contains($userAgent, 'firefox/') || str_contains($userAgent, 'fxios') => ['Mozilla Firefox', 'firefox'],
                    str_contains($userAgent, 'samsungbrowser/') => ['Samsung Internet', 'browser'],
                    str_contains($userAgent, 'vivaldi') => ['Vivaldi', 'vivaldi'],
                    str_contains($userAgent, 'brave') => ['Brave', 'brave'],
                    str_contains($userAgent, 'chrome') || str_contains($userAgent, 'crios') => ['Google Chrome', 'chrome'],
                    str_contains($userAgent, 'safari/') => ['Safari', 'safari'],
                    default => ['Navegador', 'browser'],
                };
                $session->device_icon = $isMobile ? 'smartphone' : $session->browser_icon;

                return $session;
            });

        return view('inventory.profile', [
            'sessions' => $sessions,
            'currentSessionId' => $request->session()->getId(),
        ]);
    }

    public function requestEmailChange(RequestEmailChangeRequest $request)
    {
        $user = $request->user();
        $data = $request->validated();

        $email = trim($data['email']);
        if (strcasecmp($email, $user->email) === 0) {
            return back()->with('success', 'Ese correo ya está asociado a tu cuenta.');
        }

        $user->pending_email = $email;
        $user->save();

        $relativeUrl = URL::temporarySignedRoute(
            'inventory.profile.email.verify',
            now()->addHour(),
            ['user' => $user->id, 'hash' => sha1(Str::lower($email))],
            false
        );
        $verificationUrl = rtrim(config('app.url'), '/').$relativeUrl;

        Mail::raw(
            "Para confirmar el correo de tu cuenta de Inventario Carrizal, abre este enlace dentro de la próxima hora:\n\n{$verificationUrl}\n\nSi no solicitaste este cambio, ignora este mensaje.",
            fn ($message) => $message->to($email)->subject('Confirma tu nuevo correo electrónico')
        );

        AuditLog::record('Confirmación de correo solicitada');

        return back()->with('success', 'Enviamos un enlace de confirmación a '.$email.'. Tu correo actual seguirá activo hasta que lo confirmes.');
    }

    public function confirmEmailChange(int $user, string $hash)
    {
        $account = User::query()->lockForUpdate()->findOrFail($user);
        $pendingEmail = $account->pending_email;

        abort_unless($pendingEmail && hash_equals(sha1(Str::lower($pendingEmail)), $hash), 403);
        abort_if(User::where('email', $pendingEmail)->where('id', '!=', $account->id)->exists(), 409);

        $account->email = $pendingEmail;
        $account->pending_email = null;
        $account->email_verified_at = now();
        $account->save();

        AuditLog::record('Correo electrónico confirmado');

        return redirect()->route(auth()->check() ? 'inventory.profile.edit' : 'login')
            ->with('success', 'Correo electrónico confirmado y actualizado.');
    }

    public function updatePassword(UpdateProfilePasswordRequest $request, SessionRegistry $sessions)
    {
        $data = $request->validated();

        $user = $request->user();
        $user->password = Hash::make($data['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $sessions->forget($request->session()->getId());
        $request->session()->regenerate();
        AuditLog::record('Contraseña actualizada');

        return back()->with('success', 'Contraseña actualizada.');
    }

    public function updatePreferences(UpdateProfilePreferencesRequest $request)
    {
        $data = $request->validated();

        $user = $request->user();
        $user->forceFill($data)->save();
        $request->session()->put($data);
        app()->setLocale($data['locale']);
        config(['app.timezone' => $data['timezone']]);
        date_default_timezone_set($data['timezone']);
        AuditLog::record('Preferencias del perfil actualizadas');

        return back()->with('success', 'Preferencias actualizadas.');
    }

    public function logoutOtherSessions(Request $request, SessionRegistry $sessions)
    {
        $sessions->closeOtherSessions($request);

        AuditLog::record('Sesiones cerradas', 'Se cerraron las demás sesiones del usuario');

        return back()->with('success', 'Sesiones cerradas en otros dispositivos.');
    }

    public function logoutSession(Request $request, string $session, SessionRegistry $sessions)
    {
        abort_if(hash_equals($request->session()->getId(), $session), 403);
        abort_unless($sessions->closeSession($request, $session), 404);
        AuditLog::record('Sesión cerrada', 'Se cerró una sesión desde el perfil');

        return back()->with('success', 'Se cerró la sesión seleccionada.');
    }
}
