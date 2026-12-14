<?php

namespace App\Services\Sessions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SessionRegistry
{
    public function track(Request $request): void
    {
        $user = $request->user();
        if (! $user) {
            return;
        }

        DB::table('active_sessions')
            ->where('last_activity', '<', now()->subMinutes(config('session.lifetime'))->timestamp)
            ->delete();

        DB::table('active_sessions')->updateOrInsert(
            ['id' => $request->session()->getId()],
            [
                'user_id' => $user->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'last_activity' => now()->timestamp,
            ]
        );
    }

    public function forget(string $sessionId): void
    {
        DB::table('active_sessions')->where('id', $sessionId)->delete();
    }

    public function closeOtherSessions(Request $request): void
    {
        $user = $request->user();
        $currentId = $request->session()->getId();
        $sessionIds = DB::table('active_sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentId)
            ->pluck('id');

        $this->destroySessions($request, $sessionIds->all(), (int) $user->getAuthIdentifier());
    }

    public function closeSession(Request $request, string $sessionId): bool
    {
        $user = $request->user();
        $exists = DB::table('active_sessions')
            ->where('id', $sessionId)
            ->where('user_id', $user->id)
            ->exists();

        if (! $exists) {
            return false;
        }

        $this->destroySessions($request, [$sessionId], (int) $user->getAuthIdentifier());

        return true;
    }

    private function destroySessions(Request $request, array $sessionIds, int $userId): void
    {
        $handler = $request->session()->getHandler();

        foreach ($sessionIds as $sessionId) {
            if (! $handler->destroy($sessionId)) {
                throw new RuntimeException('No se pudo invalidar la sesión '.$sessionId.'.');
            }

            DB::table('active_sessions')
                ->where('id', $sessionId)
                ->where('user_id', $userId)
                ->delete();
        }
    }
}
