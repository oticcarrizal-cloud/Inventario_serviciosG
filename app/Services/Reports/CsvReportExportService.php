<?php

namespace App\Services\Reports;

use App\Models\AuditLog;
use App\Models\MaintenanceRecord;
use App\Models\Tool;
use App\Models\ToolIncident;
use App\Models\ToolLoan;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class CsvReportExportService
{
    public function export(Request $request): Response
    {
        $type = $request->query('tipo', 'inventario');
        $stamp = now()->format('Ymd');

        [$filename, $headers, $rows] = match ($type) {
            'prestamos' => $this->loans($stamp),
            'mantenimiento' => $this->maintenance($stamp),
            'perdidas' => $this->incidents($stamp),
            'general' => $this->general($stamp),
            default => $this->inventory($stamp),
        };

        $response = $this->csv($filename, $headers, $rows);
        DB::table('report_exports')->insert([
            'generated_by' => auth()->id(),
            'report_type' => $type,
            'format' => 'csv',
            'generated_at' => now(),
        ]);
        AuditLog::record('Exportación CSV', $type);

        return $response;
    }

    private function loans(string $stamp): array
    {
        $rows = ToolLoan::with('tool')->latest('issued_at')->get()->map(fn ($loan) => [
            $loan->tool?->code,
            $loan->tool?->name,
            $loan->borrower_name,
            $loan->borrower_id_number,
            $loan->department,
            $loan->quantity,
            $loan->issued_at->format('Y-m-d H:i'),
            $loan->returned_at?->format('Y-m-d H:i'),
            $loan->return_condition,
        ]);

        return ["prestamos-{$stamp}.csv", ['Código', 'Herramienta', 'Responsable', 'Cédula', 'Departamento', 'Cantidad', 'Salida', 'Devolución', 'Condición al devolver'], $rows];
    }

    private function maintenance(string $stamp): array
    {
        $rows = MaintenanceRecord::with('tool')->latest('performed_at')->get()->map(fn ($record) => [
            $record->tool?->code,
            $record->tool?->name,
            $record->department,
            $record->performed_at->format('Y-m-d'),
            $record->description,
        ]);

        return ["mantenimiento-{$stamp}.csv", ['Código', 'Activo', 'Departamento', 'Fecha', 'Trabajo realizado'], $rows];
    }

    private function incidents(string $stamp): array
    {
        $rows = ToolIncident::with('tool')->whereIn('type', ToolIncident::LOSS_TYPES)->latest()->get()->map(fn ($incident) => [
            $incident->created_at?->format('Y-m-d'),
            $incident->type,
            $incident->tool?->code,
            $incident->tool?->name,
            $incident->quantity,
            $incident->status,
            $incident->description,
        ]);

        return ["perdidas-{$stamp}.csv", ['Fecha', 'Tipo', 'Código', 'Activo', 'Unidades', 'Estado', 'Descripción'], $rows];
    }

    private function general(string $stamp): array
    {
        $rows = collect();
        foreach (Tool::with('warehouse')->orderBy('code')->get() as $tool) {
            $rows->push(['INVENTARIO', $tool->code, $tool->name, $tool->asset_type, $tool->unit, $tool->quantity, $tool->status, $tool->warehouse?->name]);
        }
        foreach (ToolLoan::with('tool')->latest('issued_at')->get() as $loan) {
            $rows->push(['PRESTAMO', $loan->tool?->code, $loan->tool?->name, $loan->borrower_name, $loan->department, $loan->quantity, $loan->returned_at ? 'Devuelto' : 'Pendiente',             $loan->issued_at->format('Y-m-d H:i')]);
        }
        foreach (MaintenanceRecord::with('tool')->latest('performed_at')->get() as $record) {
            $rows->push(['MANTENIMIENTO', $record->tool?->code, $record->tool?->name, $record->department, '',             $record->performed_at->format('Y-m-d'), $record->description, '']);
        }
        foreach (ToolIncident::with('tool')->latest()->get() as $incident) {
            $rows->push(['INCIDENCIA', $incident->tool?->code, $incident->tool?->name, $incident->type, '', $incident->quantity, $incident->status, $incident->description]);
        }

        return ["reporte-general-{$stamp}.csv", ['Sección', 'Código', 'Activo', 'Tipo / responsable', 'Unidad / departamento', 'Cantidad / fecha', 'Estado / descripción', 'Ubicación / detalle'], $rows];
    }

    private function inventory(string $stamp): array
    {
        $rows = Tool::with('warehouse')->orderBy('code')->get()->map(fn ($tool) => [
            $tool->code,
            $tool->name,
            $tool->asset_type,
            $tool->unit,
            json_encode($tool->specifications, JSON_UNESCAPED_UNICODE),
            $tool->status,
            $tool->condition,
            $tool->quantity,
            $tool->warehouse?->name,
            $tool->next_maintenance?->format('Y-m-d'),
        ]);

        return ["inventario-{$stamp}.csv", ['Código', 'Nombre', 'Tipo', 'Unidad', 'Especificaciones', 'Estado', 'Condición', 'Cantidad', 'Almacén', 'Próximo mantenimiento'], $rows];
    }

    private function csv(string $filename, array $header, iterable $rows): Response
    {
        $out = fopen('php://temp', 'r+');
        if ($out === false) {
            throw new \RuntimeException('No se pudo crear el flujo temporal para exportar CSV.');
        }

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ',', '"', '\\');
        foreach ($rows as $row) {
            fputcsv($out, array_map([$this, 'safe'], $row), ',', '"', '\\');
        }
        rewind($out);
        $body = stream_get_contents($out);
        fclose($out);
        if ($body === false) {
            throw new \RuntimeException('No se pudo leer el flujo temporal de exportación CSV.');
        }

        return response($body, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function safe(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
