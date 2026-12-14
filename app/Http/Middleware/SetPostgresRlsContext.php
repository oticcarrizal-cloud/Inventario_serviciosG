<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SetPostgresRlsContext
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            $locale = in_array($request->user()->locale ?? 'es', ['es', 'en'], true) ? $request->user()->locale : 'es';
            $timezone = $request->user()->timezone ?: 'America/Caracas';
            app()->setLocale($locale);
            date_default_timezone_set($timezone);
            config(['app.timezone' => $timezone]);
        }

        if (DB::getDriverName() !== 'pgsql' || ! $request->user()) {
            return $next($request);
        }

        // Contexto de sesión de la conexión; se limpia incluso si el controlador falla.
        DB::selectOne("select set_config('app.current_user_id', ?, false)", [(string) $request->user()->id]);
        DB::selectOne("select set_config('app.current_user_role', ?, false)", [(string) $request->user()->role]);

        try {
            return $next($request);
        } finally {
            DB::selectOne("select set_config('app.current_user_id', '', false)");
            DB::selectOne("select set_config('app.current_user_role', '', false)");
        }
    }
}
