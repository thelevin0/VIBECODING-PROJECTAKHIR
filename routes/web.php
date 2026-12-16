<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ServiceUnitController;
use App\Http\Controllers\Admin\SlaController as AdminSlaController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AnonymousReportController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FaqController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
});

// Publik: laporan anonim, lacak status, dan FAQ.
Route::get('/faq', [FaqController::class, 'index'])->name('faq.index');
Route::get('/report/anonymous', [AnonymousReportController::class, 'create'])->name('anonymous.create');
Route::post('/report/anonymous', [AnonymousReportController::class, 'store'])->name('anonymous.store');
Route::get('/report/anonymous/success', [AnonymousReportController::class, 'created'])->name('anonymous.created');

Route::middleware('throttle:track')->group(function () {
    Route::get('/track', [TrackController::class, 'create'])->name('track');
    Route::post('/track', [TrackController::class, 'show'])->name('track.show');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/created', [TicketController::class, 'created'])->name('tickets.created');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::post('/tickets/{ticket}/rate', [RatingController::class, 'store'])->name('tickets.rate');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Panel staff/admin.
Route::middleware(['auth', 'role:staff,admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/sla', [AdminSlaController::class, 'index'])->name('sla.index');
        Route::get('/tickets', [AdminTicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [AdminTicketController::class, 'show'])->name('tickets.show');
        Route::patch('/tickets/{ticket}/status', [AdminTicketController::class, 'updateStatus'])->name('tickets.status');
        Route::patch('/tickets/{ticket}/assign', [AdminTicketController::class, 'assign'])->name('tickets.assign');
        Route::patch('/tickets/{ticket}/move', [AdminTicketController::class, 'move'])->name('tickets.move');

        // Kelola data master dan rekap hanya untuk admin.
        Route::middleware('role:admin')->group(function () {
            Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');

            Route::resource('service-units', ServiceUnitController::class)->except('show');
            Route::resource('categories', CategoryController::class)->except('show');
            Route::resource('faqs', AdminFaqController::class)->except('show');
            Route::resource('users', UserController::class)->except('show');
        });
    });

require __DIR__.'/auth.php';
