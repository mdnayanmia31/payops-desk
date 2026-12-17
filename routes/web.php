<?php

use App\Http\Controllers\AiReviewController;
use App\Http\Controllers\EscalateTicketController;
use App\Http\Controllers\OverviewController;
use App\Http\Controllers\StoreTicketMessageController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TriageRuleController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WebhookTicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::get('/', fn (Request $request) => to_route($request->user() ? 'tickets.index' : 'login'))->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
    Route::post('/webhooks/{webhookEvent}/replay', [WebhookController::class, 'replay'])->name('webhooks.replay');
    Route::post('/webhooks/{webhookEvent}/ticket', WebhookTicketController::class)->name('webhooks.ticket');

    Route::resource('tickets', TicketController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('/tickets/{ticket}/messages', StoreTicketMessageController::class)->name('tickets.messages.store');
    Route::post('/tickets/{ticket}/escalate', EscalateTicketController::class)->name('tickets.escalate');

    Route::post('/tickets/{ticket}/drafts', [AiReviewController::class, 'store'])->name('tickets.drafts.store');

    Route::get('/ai-reviews', [AiReviewController::class, 'index'])->name('ai-reviews.index');
    Route::patch('/ai-reviews/{message}', [AiReviewController::class, 'update'])->name('ai-reviews.update');

    Route::resource('rules', TriageRuleController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('/rules/{rule}/toggle', [TriageRuleController::class, 'toggle'])->name('rules.toggle');

    Route::get('/dashboard', OverviewController::class)->name('dashboard');
});
