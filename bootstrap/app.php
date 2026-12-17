<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if (! $request->is('api/*') || $response->getStatusCode() === 422) {
                return $response;
            }

            $code = $response->getStatusCode();
            $message = match ($code) {
                404 => 'Unknown webhook source.',
                409 => 'Event ID conflict.',
                413 => 'Webhook body exceeds 256 KiB.',
                429 => 'Too many requests.',
                default => 'Unable to process webhook.',
            };

            $response->setContent(json_encode(['message' => $message], JSON_THROW_ON_ERROR));
            $response->headers->set('Content-Type', 'application/json');

            return $response;
        });
    })->create();
