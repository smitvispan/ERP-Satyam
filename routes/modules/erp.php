<?php

use App\Http\Controllers\Erp\FoundationController;
use App\Http\Controllers\Erp\OperationsController;
use App\Http\Controllers\Erp\SourceReportController;
use Illuminate\Support\Facades\Route;

Route::controller(SourceReportController::class)->prefix('erp/sources')->name('sources.')->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::get('/{id}', 'original')->whereNumber('id')->name('original');
    Route::get('/{id}/{tab}', 'sheet')->whereNumber(['id', 'tab'])->name('sheet');
    Route::post('/{id}/{tab}', 'sheet')->whereNumber(['id', 'tab'])->middleware('throttle:30,1,source')->name('save');
});

Route::controller(FoundationController::class)->prefix('erp')->name('erp.')->group(function (): void {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/search', 'search')->name('search');

    Route::get('/plants', 'plants')->name('plants.index');
    Route::post('/plants', 'storePlant')->name('plants.store');
    Route::patch('/plants/{plant}/toggle', 'togglePlant')->name('plants.toggle');

    Route::get('/departments', 'departments')->name('departments.index');
    Route::post('/departments', 'storeDepartment')->name('departments.store');

    Route::get('/roles', 'roles')->name('roles.index');
    Route::post('/roles', 'storeRole')->name('roles.store');
    Route::put('/roles/{role}/permissions', 'syncRolePermissions')->name('roles.permissions');

    Route::get('/settings', 'settings')->name('settings.index');
    Route::post('/settings', 'saveSettings')->name('settings.save');

    Route::get('/audit-logs', 'auditLogs')->name('audit.index');
});

Route::controller(OperationsController::class)->prefix('erp')->name('erp.')->group(function (): void {
    Route::get('/masters', 'masters')->name('masters.index');
    Route::post('/masters/items', 'storeItem')->name('masters.items.store');
    Route::post('/masters/aliases', 'storeAlias')->name('masters.aliases.store');
    Route::post('/masters/machines', 'storeMachine')->name('masters.machines.store');
    Route::post('/masters/instruments', 'storeInstrument')->name('masters.instruments.store');

    Route::get('/import', 'imports')->name('import.index');
    Route::post('/import', 'runImport')->name('import.run');

    Route::get('/stock-ledger', 'stockLedger')->name('stock.index');
    Route::get('/stock-ledger/pdf', 'downloadStockPdf')->name('stock.pdf');
    Route::post('/stock-ledger', 'storeStockMovement')->name('stock.store');

    Route::get('/production', 'production')->name('production.index');
    Route::get('/production/pdf', 'downloadHeatPdf')->name('production.pdf');
    Route::post('/production/heats', 'storeHeat')->name('production.heats.store');
    Route::post('/production/jobs', 'storeJobCard')->name('production.jobs.store');

    Route::get('/quality', 'quality')->name('quality.index');
    Route::get('/quality/pdf', 'downloadRejectionPdf')->name('quality.pdf');
    Route::post('/quality/rejections', 'storeRejection')->name('quality.rejections.store');

    Route::get('/analytics', 'analytics')->name('analytics.index');
});
