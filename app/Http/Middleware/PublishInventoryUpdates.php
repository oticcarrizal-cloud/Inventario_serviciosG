<?php

namespace App\Http\Middleware;

use App\Events\InventoryUpdated;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublishInventoryUpdates
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (
            $request->is('inventario/*')
            && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && ($response->isSuccessful() || $response->isRedirection())
        ) {
            app()->terminating(static fn () => broadcast(new InventoryUpdated));
        }

        return $response;
    }
}
