<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DetailsController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Auth;

require __DIR__ . '/auth.php';

Route::middleware(['auth','NoBackHistory'])->group(function () {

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
        Route::get('reports/daily', [ReportController::class, 'daily'])->name('reports.daily');
        Route::get('reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
        Route::get('reports/monthly/export-csv', [ReportController::class, 'exportMonthlyCsv'])->name('reports.monthly.export');
    });
});
