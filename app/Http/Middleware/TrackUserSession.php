<?php

namespace App\Http\Middleware;

use App\Services\Sessions\SessionRegistry;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackUserSession
{
    public function __construct(private readonly SessionRegistry $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->sessions->track($request);

        return $next($request);
    }
}
