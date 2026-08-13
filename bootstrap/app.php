<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\ForceJsonRequest;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // Kairi's routes live at the root — /v1/plan, not /api/v1/plan.
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->prepend(ForceJsonRequest::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every response from this app is JSON — there is no HTML surface.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => true);

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return response()->json(['error' => 'Not found. GET / lists available endpoints.'], 404);
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json(
                ['error' => 'This endpoint needs an API token. Send it as: Authorization: Bearer <token>'],
                401
            );
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            // Keep Retry-After and the X-RateLimit-* headers the client needs.
            return response()->json(
                ['error' => 'Too many requests — slow down a little.'],
                429,
                $e->getHeaders()
            );
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            return response()->json(
                ['error' => $e->getMessage() ?: 'Request could not be handled.'],
                $e->getStatusCode(),
                $e->getHeaders()
            );
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            report($e);

            return response()->json(
                ['error' => 'Something went wrong on our side — try again in a moment.'],
                500
            );
        });
    })->create();
