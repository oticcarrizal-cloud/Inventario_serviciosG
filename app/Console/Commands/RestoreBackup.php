<?php

namespace App\Console\Commands;

use App\Http\Controllers\Inventory\BackupController;
use App\Models\AuditLog;
use App\Support\AdminAlerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use JsonException;
use Throwable;

class RestoreBackup extends Command
{
    protected $signature = 'inventory:restore {file : Ruta del respaldo .json o su nombre dentro de storage/app/private/backups} {--force : No pedir confirmación}';

    protected $description = 'Restaura datos operativos desde un respaldo JSON firmado (no modifica las cuentas de usuario).';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_file($path)) {
            $path = storage_path('app/private/backups/'.basename($path));
        }
        if (! is_file($path)) {
            return $this->failRestore('No se encontró el archivo de respaldo.', basename($path));
        }

        try {
            $contents = file_get_contents($path);
            if ($contents === false) {
                return $this->failRestore('No se pudo leer el archivo de respaldo.', basename($path));
            }
            $data = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->failRestore('El archivo de respaldo contiene JSON inválido.', basename($path));
        }
        if (! is_array($data) || ! in_array($data['version'] ?? null, [1, 2], true) || ! isset($data['tables']) || ! is_array($data['tables'])) {
            return $this->failRestore('El archivo no tiene el formato de un respaldo válido.', basename($path));
        }

        $legacyTables = [
            'tool_categories', 'warehouses', 'departments', 'tool_statuses', 'tools', 'tool_loans',
            'tool_incidents', 'budgets', 'maintenance_records', 'stock_counts', 'stock_count_items', 'audit_logs',
        ];
        $tables = $data['version'] === 1 ? $legacyTables : BackupController::TABLES;
        foreach ($tables as $table) {
            if (! array_key_exists($table, $data['tables']) || ! is_array($data['tables'][$table])) {
                return $this->failRestore('El respaldo está incompleto o tiene una estructura inválida.', basename($path));
            }
        }
        if ($data['version'] === 2) {
            if (! isset($data['checksum'])) {
                return $this->failRestore('El respaldo no contiene firma de integridad.', basename($path));
            }
            $expected = hash_hmac('sha256', json_encode($data['tables'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (string) config('app.key'));
            if (! hash_equals($expected, (string) $data['checksum'])) {
                return $this->failRestore('La firma de integridad no coincide.', basename($path));
            }
            $this->warn('Respaldo v2: se verificó su firma de integridad.');
        } else {
            $this->warn('Respaldo v1 heredado: no contiene firma de integridad. Solo restaurará las tablas del formato anterior.');
        }

        if (! $this->option('force') && ! $this->confirm('Esto reemplazará TODOS los datos de inventario actuales por los del respaldo. ¿Continuar?')) {
            return self::FAILURE;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::selectOne("select set_config('app.current_user_role', 'administrador', false)");
        }

        try {
            DB::transaction(function () use ($data, $tables) {
                foreach (array_reverse($tables) as $table) {
                    DB::table($table)->delete();
                }
                foreach ($tables as $table) {
                    foreach (array_chunk($data['tables'][$table] ?? [], 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            });
        } catch (Throwable $exception) {
            Log::error('Falló la restauración de un respaldo.', [
                'exception' => $exception::class,
                'file' => basename($path),
            ]);
            AdminAlerts::notify(
                'Falló la restauración de un respaldo',
                basename($path).' · la transacción no se completó. Revisa los registros técnicos.',
                route('inventory.backups.index')
            );
            throw $exception;
        } finally {
            if (DB::getDriverName() === 'pgsql') {
                DB::selectOne("select set_config('app.current_user_role', '', false)");
            }
        }

        AuditLog::record('Respaldo restaurado', basename($path));
        AdminAlerts::notify(
            'Respaldo restaurado correctamente',
            basename($path).' · los datos de inventario fueron reemplazados por la copia el '
                .now()->format('d/m/Y H:i').'.',
            route('inventory.backups.index')
        );
        $this->info('Respaldo restaurado correctamente.');

        return self::SUCCESS;
    }

    private function failRestore(string $reason, string $filename): int
    {
        Log::warning('Se rechazó o no se pudo iniciar una restauración de respaldo.', [
            'reason' => $reason,
            'file' => $filename,
        ]);
        AdminAlerts::notify(
            'Falló la restauración de un respaldo',
            $filename.' · '.$reason,
            route('inventory.backups.index')
        );
        $this->error($reason);

        return self::FAILURE;
    }
}
