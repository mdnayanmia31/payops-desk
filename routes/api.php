<?php

use App\Http\Controllers\IngestWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/ingest/{source}', IngestWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.ingest');
