<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DetailsController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;

require __DIR__ . '/auth.php';

Route::middleware(['auth', 'NoBackHistory'])->group(function () {

    Route::get('/', function () {
        if (Auth::user()->role === 'admin') {
            return redirect()->route('details.index');
        } else {
            return redirect()->route('details.create');
        }
    })->name('home');

    Route::get('details/my', [DetailsController::class, 'myDetails'])->name('details.my');
    Route::get('details/create', [DetailsController::class, 'create'])->name('details.create');
    Route::post('details', [DetailsController::class, 'store'])->name('details.store');

    Route::middleware(['IsAdmin'])->group(function () {

        Route::resource('details', DetailsController::class)->except(['create', 'store']);

        // التقارير اليومية
        Route::get('reports/daily', [ReportController::class, 'daily'])->name('reports.daily');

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
