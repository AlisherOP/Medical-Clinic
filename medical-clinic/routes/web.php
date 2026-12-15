<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MaintenanceNoticeController;
use App\Http\Controllers\OperationScheduleController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Guest Routes (Accessible only when unauthenticated)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

// Authenticated Routes (Accessible only when signed in)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', function (Request $request) {
        if (! $request->user()?->canAccessDashboardSection()) {
            return redirect()->route($request->user()->homeRouteName());
        }

        return app(DashboardController::class)->index($request);
    })->name('dashboard');

    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard/export', [DashboardController::class, 'export'])->name('dashboard.export');
    Route::post('/dashboard/broadcast', [DashboardController::class, 'broadcast'])->name('dashboard.broadcast');
    Route::delete('/dashboard/broadcast', [DashboardController::class, 'dismissBroadcast'])->name('dashboard.broadcast.dismiss');

    Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::get('/doctors/{doctor}/appointments/{appointment}', [DoctorController::class, 'appointmentSummary'])->name('doctors.appointments.show');
    Route::get('/doctors/{doctor}', [DoctorController::class, 'show'])->name('doctors.show');
    Route::get('/users', [UserController::class, 'index'])->name('users.index');

    Route::prefix('appointments')->name('appointments.')->group(function () {
        Route::get('/', [AppointmentController::class, 'index'])->name('index');
        Route::post('/', [AppointmentController::class, 'store'])->name('store');
        Route::patch('/{appointment}/check-in', [AppointmentController::class, 'checkIn'])->name('check-in');
        Route::patch('/{appointment}/start', [AppointmentController::class, 'start'])->name('start');
        Route::patch('/{appointment}/complete', [AppointmentController::class, 'complete'])->name('complete');
        Route::patch('/{appointment}/cancel', [AppointmentController::class, 'cancel'])->name('cancel');
        Route::patch('/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->name('reschedule');
    });

    Route::prefix('operations')->name('operations.')->group(function () {
        Route::get('/', [OperationScheduleController::class, 'index'])->name('index');
        Route::post('/', [OperationScheduleController::class, 'store'])->name('store');
        Route::patch('/{appointment}/start', [OperationScheduleController::class, 'start'])->name('start');
        Route::patch('/{appointment}/complete', [OperationScheduleController::class, 'complete'])->name('complete');
        Route::patch('/{appointment}/cancel', [OperationScheduleController::class, 'cancel'])->name('cancel');
    });

    Route::get('/reports', fn () => redirect()->route('analytics.index'))->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

    Route::post('/maintenance-notice', [MaintenanceNoticeController::class, 'store'])->name('maintenance-notice.store');
    Route::delete('/maintenance-notice', [MaintenanceNoticeController::class, 'destroy'])->name('maintenance-notice.destroy');
});
