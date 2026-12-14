<?php

namespace Tests\Feature;

use App\Listeners\NotifyAdministratorsOfFailedJobs;
use App\Models\User;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class FailedQueueJobAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_queue_job_is_logged_and_notifies_administrators_once_per_job(): void
    {
        $admin = User::factory()->administrator()->create();
        $uuid = (string) Str::uuid();
        $job = Mockery::mock(Job::class);
        $job->shouldReceive('uuid')->twice()->andReturn($uuid);
        $job->shouldReceive('resolveName')->twice()->andReturn('App\\Jobs\\GenerateReport');
        $job->shouldReceive('getQueue')->andReturn('reports');

        $event = new JobFailed('redis', $job, new RuntimeException('worker failed'));
        $listener = app(NotifyAdministratorsOfFailedJobs::class);
        $listener->handle($event);
        $listener->handle($event);

        $this->assertDatabaseCount('user_notifications', 1);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $admin->id,
            'title' => 'Falló un proceso en segundo plano',
            'body' => 'App\\Jobs\\GenerateReport falló en la cola reports (RuntimeException). Revisa los registros técnicos.',
        ]);
    }
}
