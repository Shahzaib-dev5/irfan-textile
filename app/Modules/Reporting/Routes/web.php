<?php
use App\Modules\Reporting\Http\Controllers\ReportingController;
use Illuminate\Support\Facades\Route;
Route::middleware(['auth','active.user','permission:reporting.view'])->prefix('reporting')->name('reporting.')->group(function (): void { Route::get('/', [ReportingController::class, 'index'])->name('index'); });
