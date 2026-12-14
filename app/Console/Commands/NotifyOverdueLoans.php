<?php

namespace App\Console\Commands;

use App\Events\InventoryUpdated;
use App\Http\Controllers\Inventory\ReportController;
use App\Models\ToolLoan;
use App\Support\RoleNotifications;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyOverdueLoans extends Command
{
    protected $signature = 'inventory:notify-overdue-loans';

    protected $description = 'Notifica los préstamos que superaron el plazo de devolución.';

    public function handle(): int
    {
        $today = now()->startOfDay();
        $notified = 0;
        $sixDaysAgo = now()->subDays(ReportController::OVERDUE_DAYS - 1);
        $sevenDaysAgo = now()->subDays(ReportController::OVERDUE_DAYS);

        ToolLoan::with('tool')
            ->whereNull('returned_at')
            ->where('issued_at', '<=', $sixDaysAgo)
            ->where('issued_at', '>', $sevenDaysAgo)
            ->orderBy('issued_at')
            ->chunkById(100, function ($loans) use (&$notified) {
                foreach ($loans as $loan) {
                    $title = 'Próxima devolución de préstamo';
                    $dueDate = $loan->issued_at->copy()->addDays(ReportController::OVERDUE_DAYS);
                    $body = 'Préstamo #'.$loan->id.' · '.$loan->tool->name
                        .' · '.$loan->quantity.' unidad(es) a '.$loan->borrower_name
                        .' ('.$loan->department.'). Fecha estimada de devolución: '.$dueDate->format('d/m/Y').'.';
                    if ($this->notifyLoan($loan, $title, $body)) {
                        $notified++;
                    }
                }
            });

        ToolLoan::with('tool')
            ->whereNull('returned_at')
            ->where('issued_at', '<=', $sevenDaysAgo)
            ->orderBy('issued_at')
            ->chunkById(100, function ($loans) use (&$notified) {
                foreach ($loans as $loan) {
                    $title = 'Préstamo vencido';
                    $body = 'Préstamo #'.$loan->id.' · '.$loan->tool->name
                        .' · '.$loan->quantity.' unidad(es) a '.$loan->borrower_name
                        .' ('.$loan->department.'). Salida: '.$loan->issued_at->format('d/m/Y').'.';
                    if ($this->notifyLoan($loan, $title, $body)) {
                        $notified++;
                    }
                }
            });

        if ($notified > 0) {
            broadcast(new InventoryUpdated);
        }

        $this->info("Préstamos vencidos notificados: {$notified}.");

        return self::SUCCESS;
    }

    private function notifyLoan(ToolLoan $loan, string $title, string $body): bool
    {
        if (DB::table('user_notifications')
            ->where('title', $title)
            ->where('body', $body)
            ->where('created_at', '>=', now()->startOfDay())
            ->exists()) {
            return false;
        }

        $url = route('inventory.loans.index', ['ver' => 'activos']);
        RoleNotifications::toRole('asistente', $title, $body, $url);
        RoleNotifications::toRole('director', $title, $body, $url);
        RoleNotifications::toRole('administrador', $title, $body, $url);

        return true;
    }
}
