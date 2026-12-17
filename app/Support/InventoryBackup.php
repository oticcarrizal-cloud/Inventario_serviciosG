<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class InventoryBackup
{
    public static function create(array $tables, string $generatedBy): string
    {
        $tableData = [];
        foreach ($tables as $table) {
            $tableData[$table] = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
        }

        $snapshot = [
            'app' => 'Inventario de herramientas · Alcaldía de Carrizal',
            'version' => 2,
            'generated_at' => now()->toIso8601String(),
            'generated_by' => $generatedBy,
            'users' => DB::table('users')
                ->get(['id', 'name', 'username', 'email', 'role', 'is_active'])
                ->map(fn ($user) => (array) $user)
                ->all(),
            'tables' => $tableData,
        ];
        $snapshot['checksum'] = hash_hmac(
            'sha256',
            json_encode($tableData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            (string) config('app.key')
        );

        $filename = 'respaldo-'.now()->format('Ymd-His').'.json';
        $encoded = json_encode(
            $snapshot,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );
        if (! Storage::disk('private')->put('backups/'.$filename, $encoded)) {
            throw new RuntimeException('No se pudo guardar el archivo de respaldo.');
        }

        return $filename;
    }
}
