<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DetailsController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::middleware(['auth', 'active', 'NoBackHistory'])->group(function () {

    Route::get('/', function () {
        if (Auth::user()->role === 'admin') {
            return redirect()->route('dashboard');
        } else {
            return redirect()->route('details.create');
        }
    })->name('home');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('details/my', [DetailsController::class, 'myDetails'])->name('details.my');
    Route::get('details/create', [DetailsController::class, 'create'])->name('details.create');
    Route::post('details', [DetailsController::class, 'store'])->name('details.store');
    Route::view('account/password', 'auth.change-password')->name('account.password');

    Route::middleware(['IsAdmin'])->group(function () {

        Route::resource('employees', EmployeeController::class)->except(['show', 'destroy']);
        Route::get('activities', [ActivityController::class, 'index'])->name('activities.index');
        Route::get('backups', [BackupController::class, 'index'])->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])->middleware('throttle:6,1')->name('backups.store');
        Route::get('backups/{filename}', [BackupController::class, 'download'])->name('backups.download');
        Route::get('details/archive', [DetailsController::class, 'archive'])->name('details.archive');
        Route::post('details/archive/{id}/restore', [DetailsController::class, 'restore'])->whereNumber('id')->name('details.restore');
        Route::get('details/export-excel', [ReportController::class, 'exportFiltered'])->name('details.export');

        Route::resource('details', DetailsController::class)->except(['create', 'store']);

        // التقارير اليومية
        Route::get('reports/daily', [ReportController::class, 'daily'])->name('reports.daily');
        foreach (['excel' => 'exportExcel', 'pdf' => 'exportPdf', 'word' => 'exportWord'] as $format => $method) {
            Route::get('reports/daily/export-'.$format, [ReportController::class, $method])->name('reports.daily.export.'.$format)->defaults('type', 'daily');
        }

        // التقرير الأسبوعي
        Route::get('reports/weekly', [ReportController::class, 'weekly'])->name('reports.weekly');
        Route::get('reports/weekly/export-excel', [ReportController::class, 'exportExcel'])->name('reports.weekly.export.excel')->defaults('type', 'weekly');
        Route::get('reports/weekly/export-word', [ReportController::class, 'exportWord'])->name('reports.weekly.export.word')->defaults('type', 'weekly');
        Route::get('reports/weekly/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.weekly.export.pdf')->defaults('type', 'weekly');

        // التقرير الشهري
        Route::get('reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
        Route::get('reports/monthly/export-excel', [ReportController::class, 'exportExcel'])->name('reports.monthly.export.excel')->defaults('type', 'monthly');
        Route::get('reports/monthly/export-word', [ReportController::class, 'exportWord'])->name('reports.monthly.export.word')->defaults('type', 'monthly');
        Route::get('reports/monthly/export-pdf', [ReportController::class, 'exportPdf'])->name('reports.monthly.export.pdf')->defaults('type', 'monthly');
    });
});
