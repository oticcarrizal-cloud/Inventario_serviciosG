<?php

use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\PublishInventoryUpdates;
use App\Http\Middleware\SecurityHeaders;
use App\Support\AdminAlerts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES', '127.0.0.1');
        $middleware->trustProxies(
            at: $trustedProxies,
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
        );
        $middleware->appendToGroup('web', SecurityHeaders::class);
        $middleware->appendToGroup('web', PublishInventoryUpdates::class);
        $middleware->alias([
            'permission' => PermissionMiddleware::class,
        ]);
        // Un usuario ya autenticado que abre /login va directo al panel
        $middleware->redirectUsersTo('/inventario');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $exception): void {
            if (app()->runningUnitTests()) {
                return;
            }

            if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
                return;
            }

            $request = request();
            $location = $request->route()?->uri() ?? $request->method().' '.$request->path();
            $fingerprint = hash('sha256', $exception::class.'|'.$location);

            try {
                $firstOccurrence = Cache::store('file')->add(
                    'admin-system-error:'.$fingerprint,
                    true,
                    now()->addMinutes(10)
                );
            } catch (Throwable $cacheException) {
                Log::error('No se pudo limitar la frecuencia de alertas de errores del sistema.', [
                    'exception' => $cacheException::class,
                ]);
                $firstOccurrence = true;
            }

            if (! $firstOccurrence) {
                return;
            }

            if (Route::has('inventory.admin.audit')) {
                AdminAlerts::notify(
                    'Error crítico del sistema',
                    'Se produjo un error '.class_basename($exception).' en '.$location
                        .'. Revisa los registros técnicos para conocer la causa.',
                    route('inventory.admin.audit')
                );

                return;
            }

            Log::error('No se pudo enviar la alerta administrativa porque la ruta de auditoría no está registrada.', [
                'exception' => $exception::class,
            ]);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
