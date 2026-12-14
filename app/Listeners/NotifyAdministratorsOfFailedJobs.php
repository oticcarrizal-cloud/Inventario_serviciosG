<?php

namespace App\Listeners;

use App\Support\AdminAlerts;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotifyAdministratorsOfFailedJobs
{
    public function handle(JobFailed $event): void
    {
        $jobId = $event->job->uuid() ?: $event->job->getJobId();
        $jobName = $event->job->resolveName();
        $fingerprint = hash('sha256', $event->connectionName.'|'.$jobName.'|'.$jobId);

        try {
            $firstOccurrence = Cache::store('file')->add(
                'admin-failed-job:'.$fingerprint,
                true,
                now()->addMinutes(30)
            );
        } catch (Throwable $cacheException) {
            Log::error('No se pudo limitar la frecuencia de alertas de trabajos fallidos.', [
                'exception' => $cacheException::class,
            ]);
            $firstOccurrence = true;
        }

        Log::critical('Falló un trabajo de cola.', [
            'connection' => $event->connectionName,
            'queue' => $event->job->getQueue(),
            'job' => $jobName,
            'job_id' => $jobId,
            'exception' => $event->exception::class,
        ]);

        if (! $firstOccurrence) {
            return;
        }

        AdminAlerts::notify(
            'Falló un proceso en segundo plano',
            $jobName.' falló en la cola '.$event->job->getQueue()
                .' ('.$event->exception::class.'). Revisa los registros técnicos.',
            route('inventory.admin.audit')
        );
    }
}
