<?php

use App\Http\Controllers\Inventory\AdminController;
use App\Http\Controllers\Inventory\AuthController;
use App\Http\Controllers\Inventory\BackupController;
use App\Http\Controllers\Inventory\BudgetController;
use App\Http\Controllers\Inventory\DashboardController;
use App\Http\Controllers\Inventory\IncidentController;
use App\Http\Controllers\Inventory\LoanController;
use App\Http\Controllers\Inventory\LocalWorkController;
use App\Http\Controllers\Inventory\MaintenanceController;
use App\Http\Controllers\Inventory\OperationsController;
use App\Http\Controllers\Inventory\PortalController;
use App\Http\Controllers\Inventory\ProfileController;
use App\Http\Controllers\Inventory\ReportController;
use App\Http\Controllers\Inventory\StockController;
use App\Http\Controllers\Inventory\StockCountController;
use App\Http\Controllers\Inventory\ToolController;
use App\Http\Controllers\Inventory\WarehouseController;
use App\Http\Middleware\SetPostgresRlsContext;
use App\Http\Middleware\TrackUserSession;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'inventory.dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/recuperar-clave', [AuthController::class, 'forgot'])->name('password.request');
    Route::post('/recuperar-clave', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset-request')->name('password.email');
    Route::get('/restablecer-clave/{token}', [AuthController::class, 'resetForm'])
        ->middleware('throttle:password-reset-form')->name('password.reset');
    Route::post('/restablecer-clave', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:password-reset-submit')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/inventario/perfil/correo/confirmar/{user}/{hash}', [ProfileController::class, 'confirmEmailChange'])
    ->whereNumber('user')
    ->middleware('signed:relative')
    ->name('inventory.profile.email.verify');

Route::middleware(['auth', SetPostgresRlsContext::class, TrackUserSession::class])->prefix('inventario')->name('inventory.')->group(function () {
    Route::middleware('permission:inventory.access')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/mas', [DashboardController::class, 'more'])->name('more');
    });

    Route::middleware('permission:profile.manage')->group(function () {
        Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/perfil/correo', [ProfileController::class, 'requestEmailChange'])->name('profile.email.request');
        Route::put('/perfil/clave', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
        Route::put('/perfil/preferencias', [ProfileController::class, 'updatePreferences'])->name('profile.preferences.update');
        Route::post('/perfil/sesiones/cerrar-otras', [ProfileController::class, 'logoutOtherSessions'])->name('profile.sessions.logout-other');
        Route::post('/perfil/sesiones/{session}/cerrar', [ProfileController::class, 'logoutSession'])->name('profile.sessions.logout');
    });

    Route::middleware('permission:notifications.manage')->group(function () {
        Route::get('/notificaciones', [PortalController::class, 'notifications'])->name('notifications.index');
        Route::post('/notificaciones/{id}/leida', [PortalController::class, 'read'])->whereNumber('id')->name('notifications.read');
        Route::post('/notificaciones/leidas-todas', [PortalController::class, 'readAll'])->name('notifications.read-all');
    });

    Route::middleware('permission:support.view')->get('/soporte', [PortalController::class, 'support'])->name('support');
    Route::post('/soporte', [PortalController::class, 'ticket'])->middleware('permission:support.create')->name('support.ticket');
    Route::post('/soporte/{ticket}/responder', [PortalController::class, 'respondTicket'])->whereNumber('ticket')->middleware('permission:support.manage')->name('support.respond');
    Route::get('/legal/{page}', [PortalController::class, 'legal'])->middleware('permission:legal.view')->name('legal');

    Route::middleware('permission:tools.manage')->group(function () {
        Route::get('/herramientas', [ToolController::class, 'index'])->name('tools.index');
        Route::get('/herramientas/{tool}/foto', [ToolController::class, 'photo'])->whereNumber('tool')->name('tools.photo');
        Route::get('/herramientas/{tool}', [ToolController::class, 'show'])->whereNumber('tool')->name('tools.show');
        Route::get('/herramientas/crear', [ToolController::class, 'create'])->name('tools.create');
        Route::post('/herramientas', [ToolController::class, 'store'])->name('tools.store');
        Route::get('/herramientas/{tool}/editar', [ToolController::class, 'edit'])->whereNumber('tool')->name('tools.edit');
        Route::put('/herramientas/{tool}', [ToolController::class, 'update'])->whereNumber('tool')->name('tools.update');
    });

    Route::get('/almacenes', [WarehouseController::class, 'index'])->middleware('permission:warehouses.view')->name('warehouses.index');

    Route::middleware('permission:loans.manage')->group(function () {
        Route::get('/prestamos', [LoanController::class, 'index'])->name('loans.index');
        Route::post('/prestamos', [LoanController::class, 'store'])->name('loans.store');
        Route::post('/prestamos/{loan}/devolver', [LoanController::class, 'return'])->name('loans.return');
    });

    Route::middleware('permission:incidents.manage')->group(function () {
        Route::get('/incidencias', [IncidentController::class, 'index'])->name('incidents.index');
        Route::post('/incidencias', [IncidentController::class, 'store'])->name('incidents.store');
        Route::post('/incidencias/{incident}/resolver', [IncidentController::class, 'resolve'])->whereNumber('incident')->name('incidents.resolve');
    });

    Route::middleware('permission:maintenance.manage')->group(function () {
        Route::post('/herramientas/{tool}/mantenimiento', [MaintenanceController::class, 'store'])->whereNumber('tool')->name('maintenance.store');
    });

    Route::middleware('permission:stock.manage')->group(function () {
        Route::get('/ingreso', [StockController::class, 'index'])->name('stock.index');
        Route::post('/ingreso', [StockController::class, 'store'])->name('stock.store');
    });

    Route::middleware('permission:counts.manage')->group(function () {
        Route::get('/conteos', [StockCountController::class, 'index'])->name('counts.index');
        Route::post('/conteos', [StockCountController::class, 'store'])->name('counts.store');
        Route::get('/conteos/{count}', [StockCountController::class, 'show'])->whereNumber('count')->name('counts.show');
        Route::put('/conteos/{count}', [StockCountController::class, 'update'])->whereNumber('count')->name('counts.update');
    });

    Route::middleware('permission:local_works.manage')->group(function () {
        Route::get('/trabajo-local', [LocalWorkController::class, 'index'])->name('local-works.index');
        Route::get('/trabajo-local/crear', [LocalWorkController::class, 'create'])->name('local-works.create');
        Route::post('/trabajo-local', [LocalWorkController::class, 'store'])->name('local-works.store');
        Route::get('/trabajo-local/{id}', [LocalWorkController::class, 'show'])->whereNumber('id')->name('local-works.show');
        Route::get('/trabajo-local/{id}/culminar', [LocalWorkController::class, 'completionForm'])->whereNumber('id')->name('local-works.completion');
        Route::post('/trabajo-local/{id}/culminar', [LocalWorkController::class, 'complete'])->whereNumber('id')->name('local-works.complete');
    });

    Route::middleware('permission:attentions.manage')->group(function () {
        Route::get('/atenciones-externas', [OperationsController::class, 'attentions'])->name('attentions.index');
        Route::get('/atenciones-externas/crear', [OperationsController::class, 'createAttentionForm'])->name('attentions.create');
        Route::post('/atenciones-externas', [OperationsController::class, 'createAttention'])->name('attentions.store');
        Route::get('/atenciones-externas/{id}/llegada', [OperationsController::class, 'arrivalAttention'])->whereNumber('id')->name('attentions.arrival');
        Route::get('/atenciones-externas/{id}', [OperationsController::class, 'showAttention'])->whereNumber('id')->name('attentions.show');
        Route::post('/atenciones-externas/{id}/culminar', [OperationsController::class, 'closeAttention'])->whereNumber('id')->name('attentions.close');
    });

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reportes', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/exportar', [ReportController::class, 'export'])->middleware('throttle:report-exports')->name('export');
    });

    Route::middleware('permission:users.create_assistant')->group(function () {
        Route::get('/asistentes/crear', [AdminController::class, 'createAssistant'])->name('assistants.create');
        Route::post('/asistentes', [AdminController::class, 'directorCreateAssistant'])->name('assistants.store');
    });

    Route::middleware('permission:budgets.manage')->group(function () {
        Route::get('/presupuesto', [BudgetController::class, 'index'])->name('budgets.index');
        Route::post('/presupuesto', [BudgetController::class, 'update'])->name('budgets.update');
    });

    Route::middleware('permission:catalogs.manage,warehouses.manage')->group(function () {
        Route::post('/catalogos/{type}', [AdminController::class, 'catalogStore'])->whereIn('type', ['category', 'warehouse', 'department', 'status'])->name('catalogs.store');
        Route::patch('/catalogos/{type}/{id}', [AdminController::class, 'catalogToggle'])->whereIn('type', ['category', 'warehouse', 'department', 'status'])->whereNumber('id')->name('catalogs.toggle');
    });

    Route::middleware('permission:users.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/usuarios', [AdminController::class, 'users'])->name('users');
        Route::post('/usuarios', [AdminController::class, 'saveUser'])->name('users.save');
        Route::patch('/usuarios/{user}', [AdminController::class, 'updateUser'])->whereNumber('user')->name('users.update');
    });

    Route::middleware('permission:roles.manage')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/roles', [AdminController::class, 'roles'])->name('roles');
        Route::post('/roles', [AdminController::class, 'saveRole'])->name('roles.save');
        Route::put('/roles/{role}', [AdminController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [AdminController::class, 'deleteRole'])->name('roles.delete');
    });

    Route::get('/admin/auditoria', [AdminController::class, 'audit'])
        ->middleware('permission:audit.view')->name('admin.audit');

    Route::middleware('permission:backups.manage')->prefix('respaldos')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/', [BackupController::class, 'create'])->middleware('throttle:backup-create')->name('create');
        Route::get('/{file}', [BackupController::class, 'download'])->middleware('throttle:backup-download')->name('download');
        Route::delete('/{file}', [BackupController::class, 'destroy'])->middleware('throttle:backup-delete')->name('destroy');
    });
});
