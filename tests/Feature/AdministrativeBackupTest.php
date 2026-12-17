<?php

namespace Tests\Feature;

use App\Http\Controllers\Inventory\BackupController;
use App\Models\Tool;
use App\Models\User;
use App\Support\InventoryBackup;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdministrativeBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_backup_is_written_without_passwords_and_notifies_administrators(): void
    {
        Storage::fake('private');
        $admin = $this->administrator();

        $this->assertSame(Command::SUCCESS, Artisan::call('inventory:backup'));

        $files = Storage::disk('private')->files('backups');
        $this->assertCount(1, $files);
        $snapshot = json_decode(Storage::disk('private')->get($files[0]), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayNotHasKey('password', $snapshot['users'][0]);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $admin->id,
            'title' => 'Respaldo programado creado',
        ]);
    }

    public function test_restore_replaces_inventory_and_notifies_administrators(): void
    {
        Storage::fake('private');
        $admin = $this->administrator();
        $tool = Tool::create([
            'code' => 'RESTORE-001',
            'name' => 'Herramienta para restaurar',
            'quantity' => 4,
            'status' => 'Disponible',
        ]);

        $filename = InventoryBackup::create(BackupController::TABLES, 'Prueba');
        $restorePath = tempnam(sys_get_temp_dir(), 'inventario-backup-');
        if ($restorePath === false) {
            $this->fail('No se pudo crear el archivo temporal de respaldo.');
        }

        try {
            file_put_contents($restorePath, Storage::disk('private')->get('backups/'.$filename));
            $tool->update(['quantity' => 12]);

            $this->assertSame(Command::SUCCESS, Artisan::call('inventory:restore', [
                'file' => $restorePath,
                '--force' => true,
            ]));

            $this->assertSame(4, $tool->fresh()->quantity);
            $this->assertDatabaseHas('audit_logs', [
                'action' => 'Respaldo restaurado',
                'details' => basename($restorePath),
            ]);
            $this->assertDatabaseHas('user_notifications', [
                'user_id' => $admin->id,
                'title' => 'Respaldo restaurado correctamente',
            ]);
        } finally {
            if (is_file($restorePath)) {
                unlink($restorePath);
            }
        }
    }

    public function test_missing_scheduled_backup_alert_is_not_duplicated(): void
    {
        Storage::fake('private');
        $admin = $this->administrator();

        $this->assertSame(Command::FAILURE, Artisan::call('inventory:verify-backup'));
        $this->assertSame(Command::FAILURE, Artisan::call('inventory:verify-backup'));

        $this->assertSame(1, DB::table('user_notifications')
            ->where('user_id', $admin->id)
            ->where('title', 'Respaldo programado no generado')
            ->count());
    }

    private function administrator(): User
    {
        return User::create([
            'name' => 'Administrador de prueba',
            'username' => 'admin-prueba',
            'email' => 'admin-prueba@carrizal.test',
            'password' => 'ClaveDePrueba#2026',
            'role' => 'administrador',
            'is_active' => true,
        ]);
    }
}
