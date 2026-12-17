<?php

namespace App\Console\Commands;

use App\Support\AdminAlerts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VerifyScheduledBackup extends Command
{
    protected $signature = 'inventory:verify-backup';

    protected $description = 'Verifica que se haya generado el respaldo diario esperado.';

    public function handle(): int
    {
        $date = now()->format('Ymd');
        $exists = collect(Storage::disk('private')->files('backups'))
            ->contains(fn ($path) => preg_match('/^respaldo-'.$date.'-\d{6}\.json$/', basename($path)) === 1);

        if ($exists) {
            $this->info('El respaldo diario está disponible.');

            return self::SUCCESS;
        }

        $title = 'Respaldo programado no generado';
        if (! DB::table('user_notifications')->where('title', $title)->where('created_at', '>=', now()->startOfDay())->exists()) {
            AdminAlerts::notify(
                $title,
                'No se encontró el respaldo diario esperado. Revisa el planificador, el almacenamiento y los registros técnicos.',
                route('inventory.backups.index')
            );
        }
        $this->error('Falta el respaldo diario esperado.');

        return self::FAILURE;
    }
}
