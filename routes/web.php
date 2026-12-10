<?php

use App\Http\Controllers\OpsDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OpsDashboardController::class, 'index'])->name('dashboard');
Route::post('/emails/ingest', [OpsDashboardController::class, 'ingestEmail'])->name('emails.ingest');
Route::post('/policies/ingest', [OpsDashboardController::class, 'ingestPolicy'])->name('policies.ingest');
Route::post('/assistant/ask', [OpsDashboardController::class, 'askAssistant'])->name('assistant.ask');