<?php

namespace App\Http\Middleware;

use App\Support\AdminAlerts;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        if (! $user || ! $user->hasPermission(...$permissions)) {
            $ip = $request->ip() ?? 'desconocida';
            $key = 'unauthorized-role-access:'.hash('sha256', $ip);
            RateLimiter::hit($key, 600);

            if (RateLimiter::attempts($key) === 5) {
                AdminAlerts::notify(
                    'Intentos reiterados de acceso no autorizado',
                    'Se detectaron 5 accesos denegados en 10 minutos desde la IP '.$ip
                        .' al recurso '.$request->method().' '.$request->route()?->uri().'.',
                    route('inventory.admin.audit')
                );
            }

            abort(403, 'No tienes permisos para esta sección.');
        }

        return $next($request);
    }
}
