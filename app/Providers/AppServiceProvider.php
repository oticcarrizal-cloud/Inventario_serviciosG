<?php

namespace App\Providers;

use App\Listeners\NotifyAdministratorsOfFailedJobs;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Event::listen(JobFailed::class, NotifyAdministratorsOfFailedJobs::class);

        // Paginación propia (no depende de Tailwind)
        Paginator::defaultView('inventory.pagination');
        Paginator::defaultSimpleView('inventory.pagination');

        RateLimiter::for('password-reset-request', fn (Request $request) => [
            Limit::perMinute(3)->by('ip:'.$request->ip()),
            Limit::perHour(10)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('password-reset-form', fn (Request $request) => Limit::perMinute(30)->by('ip:'.$request->ip()));
        RateLimiter::for('password-reset-submit', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perHour(60)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('report-exports', fn (Request $request) => [
            Limit::perMinute(10)->by('user:'.$request->user()?->id),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('backup-create', fn (Request $request) => [
            Limit::perMinute(3)->by('user:'.$request->user()?->id),
            Limit::perHour(20)->by('ip:'.$request->ip()),
        ]);
        RateLimiter::for('backup-download', fn (Request $request) => Limit::perMinute(20)->by('user:'.$request->user()?->id));
        RateLimiter::for('backup-delete', fn (Request $request) => Limit::perMinute(5)->by('user:'.$request->user()?->id));

        if (config('app.force_https')) {
            URL::forceScheme('https');
            config(['session.secure' => true]);
        }

        ResetPassword::createUrlUsing(function ($user, string $token): string {
            $path = route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false);

            return rtrim(config('app.url'), '/').$path;
        });
    }
}
