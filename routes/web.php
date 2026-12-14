<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// Redirect root to login
Route::get('/', function () {
    return redirect()->route('login');
})->name('inicio');

Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');

// Compatibility Redirect
Route::get('/dashboard', function () {
    $user = auth()->user();
    if ($user && $user->hasRole('Coach')) {
        return redirect()->route('coach.dashboard');
    }
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'active']);

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:15,1');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Admin Protected Routes
Route::middleware(['auth', 'active', 'prevent-back-history'])->prefix('admin')->group(function () {
    // Profile Management
    Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [\App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Module Notificaciones (AJAX)
    Route::get('/notifications', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [\App\Http\Controllers\Admin\NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifications/{id}/dismiss', [\App\Http\Controllers\Admin\NotificationController::class, 'dismiss'])->name('notifications.dismiss');

    // Rutas protegidas solo para Admin/SuperAdmin
    Route::middleware(['role:Admin|SuperAdmin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

        // Module Usuarios
        Route::post('/users/{user}/reset-password', [\App\Http\Controllers\Admin\UserController::class, 'resetPasswordToCi'])->name('users.reset-password');
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);

        // Module Pagos (Gestión e Historial Financiero)
        Route::get('/payments', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/export/pdf',   [\App\Http\Controllers\Admin\PaymentController::class, 'exportPdf'])->name('payments.export.pdf');
        Route::get('/payments/export/excel', [\App\Http\Controllers\Admin\PaymentController::class, 'exportExcel'])->name('payments.export.excel');
        Route::resource('payments', \App\Http\Controllers\Admin\PaymentController::class)->only(['destroy']);

        // Module Reportes y Cierre de Caja
        Route::get('/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('admin.reports.index');
        Route::get('/reports/export', [\App\Http\Controllers\Admin\ReportController::class, 'exportExcel'])->name('admin.reports.export.excel');
        Route::get('/reports/export-pdf', [\App\Http\Controllers\Admin\ReportController::class, 'exportPdf'])->name('admin.reports.export.pdf');
        Route::get('/reports/cierre-caja', [\App\Http\Controllers\Admin\ReportController::class, 'cierreCaja'])->name('admin.reports.cierre-caja');
        Route::get('/reports/cierre-caja/pdf', [\App\Http\Controllers\Admin\ReportController::class, 'cierreCajaPdf'])->name('admin.reports.cierre-caja.pdf');

        // Module Cobros (panel de venta independiente)
        Route::get('/cobros', [\App\Http\Controllers\Admin\CobrosController::class, 'index'])->name('cobros.index');
        Route::get('/cobros/search', [\App\Http\Controllers\Admin\CobrosController::class, 'search'])->name('cobros.search');
        Route::get('/cobros/atleta/{athlete}', [\App\Http\Controllers\Admin\CobrosController::class, 'getAtleta'])->name('cobros.atleta');
        Route::post('/cobros/cobrar', [\App\Http\Controllers\Admin\CobrosController::class, 'cobrar'])->name('cobros.cobrar');
        Route::get('/cobros/nota/{id}', [\App\Http\Controllers\Admin\CobrosController::class, 'nota'])->name('cobros.nota');

        // Papelera de Recuperación (Admin y SuperAdmin pueden ver/restaurar; borrado definitivo solo SuperAdmin)
        Route::get('/papelera', [\App\Http\Controllers\Admin\TrashController::class, 'index'])->name('superadmin.papelera.index');
        Route::post('/papelera/atletas/{id}/restaurar', [\App\Http\Controllers\Admin\TrashController::class, 'restoreAthlete'])->name('superadmin.papelera.athletes.restore');
        Route::post('/papelera/pagos/{id}/restaurar', [\App\Http\Controllers\Admin\TrashController::class, 'restorePayment'])->name('superadmin.papelera.payments.restore');

        // Acciones administrativas de atletas
        Route::get('/athletes/export', [\App\Http\Controllers\Admin\AthleteController::class, 'export'])->name('athletes.export');
        Route::get('/athletes/export/pdf', [\App\Http\Controllers\Admin\AthleteController::class, 'exportPdf'])->name('athletes.export.pdf');
        Route::post('/athletes/import', [\App\Http\Controllers\Admin\AthleteController::class, 'import'])->name('athletes.import');
        Route::post('/athletes/{athlete}/toggle-habilitado', [\App\Http\Controllers\Admin\AthleteController::class, 'toggleHabilitado'])->name('athletes.toggle-habilitado');
        Route::resource('athletes', \App\Http\Controllers\Admin\AthleteController::class)->except(['index', 'show']);
    });

    // Rutas accesibles para Coach, Admin y SuperAdmin
    Route::middleware(['role:Coach|Admin|SuperAdmin'])->group(function () {
        Route::get('/athletes', [\App\Http\Controllers\Admin\AthleteController::class, 'index'])->name('athletes.index');
        Route::get('/athletes/{athlete}', [\App\Http\Controllers\Admin\AthleteController::class, 'show'])->name('athletes.show');
        Route::post('/athletes/export/selected', [\App\Http\Controllers\Admin\AthleteController::class, 'exportSelected'])->name('athletes.export.selected');

        // Module Planificaciones (Trainings)
        Route::resource('trainings', \App\Http\Controllers\Admin\TrainingController::class);

        // Module Coach
        Route::get('/coach/dashboard', [\App\Http\Controllers\Admin\CoachController::class, 'dashboard'])->name('coach.dashboard');
        Route::get('/coach/atletas', [\App\Http\Controllers\Admin\CoachController::class, 'atletas'])->name('coach.atletas');
        Route::get('/coach/planificaciones', [\App\Http\Controllers\Admin\CoachController::class, 'planificaciones'])->name('coach.planificaciones');
    });

    // Module SuperAdmin
    Route::middleware(['role:SuperAdmin'])->prefix('superadmin')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\SuperAdminController::class, 'index'])->name('superadmin.index');
        Route::get('/export/atletas/pdf',    [\App\Http\Controllers\Admin\SuperAdminController::class, 'exportAtletasPdf'])->name('superadmin.export.atletas.pdf');
        Route::get('/export/pagos/pdf',      [\App\Http\Controllers\Admin\SuperAdminController::class, 'exportPagosPdf'])->name('superadmin.export.pagos.pdf');
        Route::get('/export/atletas/excel',  [\App\Http\Controllers\Admin\SuperAdminController::class, 'exportAtletasExcel'])->name('superadmin.export.atletas.excel');
        Route::get('/export/pagos/excel',    [\App\Http\Controllers\Admin\SuperAdminController::class, 'exportPagosExcel'])->name('superadmin.export.pagos.excel');
        Route::get('/export/usuarios/excel', [\App\Http\Controllers\Admin\SuperAdminController::class, 'exportUsuariosExcel'])->name('superadmin.export.usuarios.excel');
        Route::post('/import/atletas',       [\App\Http\Controllers\Admin\SuperAdminController::class, 'importAtletas'])->name('superadmin.import.atletas');
        Route::get('/backup/sql',            [\App\Http\Controllers\Admin\SuperAdminController::class, 'backup'])->name('superadmin.backup.sql');
        Route::post('/backup/email',         [\App\Http\Controllers\Admin\SuperAdminController::class, 'backupToEmail'])->name('superadmin.backup.email');
        Route::get('/backup/excel',          [\App\Http\Controllers\Admin\SuperAdminController::class, 'backupExcel'])->name('superadmin.backup.excel');
        Route::post('/restore/sql',          [\App\Http\Controllers\Admin\SuperAdminController::class, 'restore'])->name('superadmin.restore.sql');
        
        // Bitácora de Actividades
        Route::get('/activity-logs', [\App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('admin.activity-logs.index');

        // Borrado definitivo en Papelera (solo SuperAdmin)
        Route::delete('/papelera/atletas/{id}/definitivo', [\App\Http\Controllers\Admin\TrashController::class, 'forceDeleteAthlete'])->name('superadmin.papelera.athletes.force-delete');
        Route::delete('/papelera/pagos/{id}/definitivo', [\App\Http\Controllers\Admin\TrashController::class, 'forceDeletePayment'])->name('superadmin.papelera.payments.force-delete');
    });
});

// Public Routes for Receipts (External Access - UUID only, rate limited)
Route::get('/nota-publica/{external_id}', [\App\Http\Controllers\Admin\CobrosController::class, 'notaPublica'])
    ->middleware('throttle:30,1')
    ->name('cobros.nota_publica');
Route::get('/nota-pdf/{external_id}', [\App\Http\Controllers\Admin\CobrosController::class, 'downloadPublicPdf'])
    ->middleware('throttle:10,1')
    ->name('cobros.download_pdf');
