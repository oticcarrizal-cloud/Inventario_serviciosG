<?php

namespace App\Console\Commands;

use App\Http\Controllers\Inventory\BackupController;
use App\Models\AuditLog;
use App\Support\AdminAlerts;
use App\Support\InventoryBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CreateScheduledBackup extends Command
{
    protected $signature = 'inventory:backup';

    protected $description = 'Crea el respaldo diario de inventario y aplica una retención de 30 días.';

    public function handle(): int
    {
        try {
            $filename = InventoryBackup::create(BackupController::TABLES, 'Tarea programada');
        } catch (Throwable $exception) {
            Log::error('Falló la creación del respaldo diario.', [
                'exception' => $exception::class,
            ]);
            AdminAlerts::notify(
                'Respaldo programado no generado',
                'Falló la copia diaria. Revisa los registros técnicos del sistema.',
                route('inventory.backups.index')
            );
            $this->error('No se pudo crear el respaldo diario.');

            return self::FAILURE;
        }

        AuditLog::record('Respaldo programado creado', $filename);
        AdminAlerts::notify(
            'Respaldo programado creado',
            $filename.' · copia diaria creada el '.now()->format('d/m/Y H:i').'.',
            route('inventory.backups.index')
        );
        $this->applyRetention();
        $this->info("Respaldo creado: {$filename}.");

        return self::SUCCESS;
    }

    private function applyRetention(): void
    {
        $disk = Storage::disk('private');
        $expiration = now()->subDays(30)->getTimestamp();

        foreach ($disk->files('backups') as $path) {
            if (! preg_match('/^respaldo-\d{8}-\d{6}\.json$/', basename($path))) {
                continue;
            }

            try {
                if ($disk->lastModified($path) < $expiration && ! $disk->delete($path)) {
                    throw new \RuntimeException('No se pudo eliminar un respaldo vencido.');
                }
            } catch (Throwable $exception) {
                Log::error('Falló la retención de un respaldo antiguo.', [
                    'exception' => $exception::class,
                ]);
                AdminAlerts::notify(
                    'No se pudo aplicar la retención de respaldos',
                    'No se pudo eliminar un respaldo con más de 30 días. Revisa los permisos del almacenamiento.',
                    route('inventory.backups.index')
                );
            }
        }
    }
}
