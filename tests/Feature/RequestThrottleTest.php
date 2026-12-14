<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_requests_are_limited_per_ip(): void
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post(route('password.email'), ['email' => 'unknown@example.test'])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => 'unknown@example.test'])->assertTooManyRequests();
    }

    public function test_report_exports_and_backup_creation_are_throttled(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->administrator()->create());

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->get(route('inventory.export', ['tipo' => 'inventario', 'formato' => 'csv']))->assertOk();
        }

        $this->get(route('inventory.export', ['tipo' => 'inventario', 'formato' => 'csv']))->assertTooManyRequests();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->post(route('inventory.backups.create'))->assertRedirect();
        }

        $this->post(route('inventory.backups.create'))->assertTooManyRequests();
    }
}
